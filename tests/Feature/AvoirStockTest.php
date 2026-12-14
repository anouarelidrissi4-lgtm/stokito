<?php

namespace Tests\Feature;

use App\Livewire\AvoirsClients\Index;
use App\Models\AvoirClient;
use App\Models\BonLivraison;
use App\Models\Facture;
use App\Models\Product;
use App\Models\StockMovement;
use App\Support\AvoirStock;
use App\Support\Retours;
use App\Support\StockSync;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AvoirStockTest extends TestCase
{
    use RefreshDatabase;

    private Product $produit;

    private $client;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-05 10:00:00');
        $this->companyUser();
        $this->client = $this->client();
        $this->produit = $this->product('RS1', 100);
    }

    private function facture(array $extra = [], bool $sync = true): Facture
    {
        $f = Facture::create(array_merge(['client_id' => $this->client->id, 'numero' => 'FAC-'.uniqid(), 'date' => now(),
            'status' => 'envoyee', 'tva_rate' => 20, 'remise_type' => 'percent', 'remise_value' => 0], $extra));
        $f->items()->create(['product_id' => $this->produit->id, 'quantity' => 10, 'unit_price' => 10, 'tva_rate' => 20,
            'remise_type' => 'percent', 'remise_value' => 0, 'total' => 100]);
        $f->recalculateTotals();
        if ($sync) {
            StockSync::facture($f->fresh());
        }

        return $f->fresh();
    }

    private function bl(): BonLivraison
    {
        $bl = BonLivraison::create(['client_id' => $this->client->id, 'numero' => 'BL-1', 'date' => now(), 'status' => 'delivered',
            'tva_rate' => 20, 'remise_type' => 'percent', 'remise_value' => 0, 'show_prices' => true]);
        $bl->items()->create(['product_id' => $this->produit->id, 'quantity' => 10, 'unit_price' => 10, 'tva_rate' => 20,
            'remise_type' => 'percent', 'remise_value' => 0, 'total' => 100]);
        $bl->recalculateTotals();
        StockSync::bonLivraison($bl->fresh());

        return $bl->fresh();
    }

    private function form(Facture $f, $qty, $montant = 12)
    {
        return Livewire::test(Index::class)->call('create')->set('client_id', $this->client->id)->set('facture_id', $f->id)
            ->set('retour_stock', true)->set('retour.'.$this->produit->id, $qty)->set('montant', $montant)->call('save');
    }

    private function stock(): float
    {
        return (float) $this->produit->fresh()->stock_qty;
    }

    public function test_goods_come_back_then_follow_edit_and_delete(): void
    {
        $f = $this->facture();
        $this->assertEquals(90, $this->stock());

        $this->form($f, 4)->assertHasNoErrors();
        $this->assertEquals(94, $this->stock());
        $a = AvoirClient::firstOrFail();
        $this->assertSame(1, StockMovement::where('reference_type', 'avoir_client')->where('reference_id', $a->id)->count());

        $edit = Livewire::test(Index::class)->call('edit', $a->id)->assertSet('retour_stock', true)
            ->assertSee('La marchandise revient')->assertSee('Marchandise remise en stock');
        $edit->set('retour.'.$this->produit->id, '2')->call('save')->assertHasNoErrors();
        $this->assertEquals(92, $this->stock());

        Livewire::test(Index::class)->call('edit', $a->id)->set('retour_stock', false)->call('save')->assertHasNoErrors();
        $this->assertEquals(90, $this->stock());

        Livewire::test(Index::class)->call('edit', $a->id)->set('retour_stock', true)->call('toutRemettre')->call('save')->assertHasNoErrors();
        $this->assertEquals(100, $this->stock());

        Livewire::test(Index::class)->call('delete', $a->id);
        $this->assertEquals(90, $this->stock());
    }

    public function test_the_return_lines_show_selling_price_and_total(): void
    {
        $f = $this->facture();   // 10 x 10 HT, 20 % VAT: 12,00 TTC each

        Livewire::test(Index::class)->call('create')->set('client_id', $this->client->id)->set('facture_id', $f->id)
            ->set('retour', [$this->produit->id => 3])
            ->assertSee('Prix vente', false)->assertSee('Total de la vente', false)
            ->assertSeeInOrder(['RS1', '12,00', '36,00']);
    }

    public function test_typing_quantities_fills_the_amount_without_touching_stock_unless_ticked(): void
    {
        $f = $this->facture();
        $stock = (float) $this->produit->fresh()->stock;

        Livewire::test(Index::class)->call('create')->set('client_id', $this->client->id)->set('facture_id', $f->id)
            ->set('retour', [$this->produit->id => 3])->assertSet('montant', 36.0)
            ->call('save')->assertHasNoErrors();

        $this->assertEqualsWithDelta($stock, (float) $this->produit->fresh()->stock, 0.001, 'stock must not move when the box is not ticked');
        $this->assertSame(36.0, (float) AvoirClient::sole()->montant);
    }

    public function test_no_more_than_what_was_sold_across_credit_notes(): void
    {
        $f = $this->facture();
        $this->form($f, 11)->assertHasErrors('retour');
        $this->form($f, 0)->assertHasErrors('retour');
        $this->assertSame(0, AvoirClient::count());

        $this->form($f, 7)->assertHasNoErrors();
        $this->form($f, 4)->assertHasErrors('retour');
        $this->form($f, 3)->assertHasNoErrors();
        $this->assertEquals(100, $this->stock());
    }

    public function test_credit_note_without_the_box_leaves_stock_alone(): void
    {
        $f = $this->facture();
        Livewire::test(Index::class)->call('create')->set('client_id', $this->client->id)->set('facture_id', $f->id)
            ->set('montant', 12)->call('save')->assertHasNoErrors();
        $this->assertEquals(90, $this->stock());
    }

    public function test_nothing_comes_back_when_the_invoice_took_nothing_out(): void
    {
        $f = $this->facture([], false);
        $this->assertSame([], AvoirStock::retournable($f));
        $this->form($f, 1)->assertHasErrors('retour');
        $this->assertEquals(100, $this->stock());
    }

    public function test_deleting_the_invoice_does_not_count_the_goods_twice(): void
    {
        $f = $this->facture();
        $this->form($f, 4)->assertHasNoErrors();

        $f->delete();

        $this->assertEquals(100, $this->stock());
    }

    public function test_deleting_a_selection_of_invoices_gives_the_stock_back(): void
    {
        $a = $this->facture(['status' => 'brouillon']);
        $b = $this->facture(['status' => 'brouillon']);
        $this->assertEquals(80, $this->stock());

        Livewire::test(\App\Livewire\Factures\Index::class)->set('selected', [(string) $a->id, (string) $b->id])
            ->call('deleteSelected')->assertSet('selected', []);

        $this->assertSame(0, Facture::count());
        $this->assertEquals(100, $this->stock());
    }

    public function test_invoice_from_a_delivery_note_with_an_earlier_return(): void
    {
        $bl = $this->bl();
        Retours::enregistrer($bl, [$bl->items->first()->id => 3], null, now()->toDateString());
        $this->assertEquals(93, $this->stock());

        $f = $this->facture(['bon_livraison_id' => $bl->id], false);
        $f->items()->update(['quantity' => 7, 'total' => 70]);
        $f->recalculateTotals();
        $this->assertSame([$this->produit->id => 7.0], AvoirStock::retournable($f->fresh()));

        $this->form($f->fresh(), 5)->assertHasNoErrors();
        $this->assertEquals(98, $this->stock());
        $this->assertTrue(AvoirStock::existePourBl($bl->id));
    }

    public function test_delivery_note_of_a_returned_invoice_stays_delivered_and_deleting_it_is_neutral(): void
    {
        $bl = $this->bl();
        $f = $this->facture(['bon_livraison_id' => $bl->id], false);
        $this->form($f, 4)->assertHasNoErrors();
        $this->assertEquals(94, $this->stock());

        Livewire::test(\App\Livewire\BonLivraisons\Form::class, ['bonLivraisonId' => $bl->id])
            ->set('status', 'pending')->call('save')->assertHasErrors('items');
        $this->assertEquals(94, $this->stock());

        $bl->fresh()->delete();
        $this->assertEquals(100, $this->stock());
    }

    public function test_till_sale_is_left_to_the_ticket_cancellation(): void
    {
        $f = $this->facture([], false);
        $f->caisse_ticket_id = 999;   // not saved: only the rule is checked
        $this->assertSame([], AvoirStock::retournable($f));
    }
}
