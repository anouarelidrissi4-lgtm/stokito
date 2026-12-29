<?php

namespace Tests\Feature;

use App\Livewire\CommandeFournisseurs\Form;
use App\Livewire\CommandeFournisseurs\Index;
use App\Livewire\FacturesAchat\Form as FactureForm;
use App\Models\CommandeFournisseur;
use App\Models\Fournisseur;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Supplier delivery notes in « Achats » (2026-12-29). */
class BonLivraisonAchatTest extends TestCase
{
    use RefreshDatabase;

    private function save(Product $p, float $qty, float $price, array $params = [], array $set = []): CommandeFournisseur
    {
        $f = Fournisseur::firstOrCreate(['name' => 'Fournisseur BL']);
        $c = Livewire::test(Form::class, $params)->set('fournisseur_id', $f->id)
            ->set('items', [['product_id' => $p->id, 'quantity' => $qty, 'unit_price' => $price]]);
        foreach ($set as $k => $v) {
            $c->set($k, $v);
        }
        $c->call('save')->assertHasNoErrors();

        return CommandeFournisseur::orderByDesc('id')->first();
    }

    private function stock(Product $p): float
    {
        return (float) $p->fresh()->stock_qty;
    }

    public function test_a_delivery_note_is_received_at_once_and_has_its_own_number_and_list(): void
    {
        $this->companyUser('MA');
        $p = $this->product('BL-1', 10, 5);

        $bl = $this->save($p, 4, 7, ['bl' => true], ['status' => 'draft']);
        $this->assertTrue($bl->est_bl);
        $this->assertSame('received', $bl->status);
        $this->assertSame('BLF-00001', $bl->numero);
        $this->assertSame(14.0, $this->stock($p));
        $this->assertSame(7.0, (float) $p->fresh()->purchase_price);
        $this->assertSame('Bon de livraison BLF-00001', StockMovement::sole()->notes);
        $this->assertSame((float) $bl->total, $bl->fournisseur->solde());

        // the order numbering is its own
        $this->assertSame('CF-00001', $this->save($p, 1, 7)->numero);

        $this->assertSame([$bl->id], Livewire::test(Index::class, ['bl' => true])->viewData('commandes')->pluck('id')->all());
        $this->assertNotContains($bl->id, Livewire::test(Index::class)->viewData('commandes')->pluck('id')->all());

        // editing keeps it a delivery note
        $this->save($p, 6, 7, ['commandeId' => $bl->id]);
        $bl->refresh();
        $this->assertTrue($bl->est_bl);
        $this->assertSame('BLF-00001', $bl->numero);
        $this->assertSame(10.0 + 6 + 1, $this->stock($p));

        Livewire::test(Index::class, ['bl' => true])->call('delete', $bl->id);
        $this->assertSame(11.0, $this->stock($p));
    }

    public function test_the_pages_and_the_menu_show_delivery_notes(): void
    {
        $this->companyUser('MA');
        $bl = $this->save($this->product('BL-2'), 2, 7, ['bl' => true]);

        $this->get(route('bl-achats.index'))->assertOk()->assertSee('Bons de livraison fournisseur')->assertSee($bl->numero)
            ->assertSee(route('bl-achats.edit', $bl->id), false)->assertSee('Liste des bons de livraison fournisseur');
        $this->get(route('bl-achats.create'))->assertOk()->assertSee('Nouveau bon de livraison fournisseur')->assertDontSee('value="ordered"', false);
        $this->get(route('bl-achats.edit', $bl->id))->assertOk()->assertSee('Modifier le bon de livraison fournisseur');
        $this->get(route('commande-fournisseurs.index'))->assertOk()->assertDontSee($bl->numero);
        $this->get(route('commande-fournisseurs.create'))->assertOk()->assertSee('value="ordered"', false);
        $this->get(route('commande-fournisseurs.pdf', $bl->id))->assertOk();
    }

    public function test_turning_a_received_order_into_a_delivery_note_counts_the_goods_once(): void
    {
        $this->companyUser('MA');
        $p = $this->product('BL-3', 10, 5);
        $cf = $this->save($p, 4, 7);
        $this->assertSame(14.0, $this->stock($p));

        Livewire::test(Index::class)->call('transformer', $cf->id);
        $cf->refresh();
        $this->assertTrue($cf->est_bl);
        $this->assertSame('BLF-00001', $cf->numero);
        $this->assertSame('CF-00001', $cf->bc_numero);
        $this->assertSame(14.0, $this->stock($p));
        $this->assertSame('Bon de livraison BLF-00001', StockMovement::sole()->notes);
    }

    public function test_turning_a_draft_order_into_a_delivery_note_receives_it(): void
    {
        $this->companyUser('MA');
        $p = $this->product('BL-4', 10, 5);
        $cf = $this->save($p, 4, 7, [], ['status' => 'draft']);
        $this->assertSame(10.0, $this->stock($p));

        Livewire::test(Index::class)->call('transformer', $cf->id);
        $this->assertSame('received', $cf->fresh()->status);
        $this->assertSame(14.0, $this->stock($p));
        $this->assertSame(1, StockMovement::count());
    }

    public function test_the_invoice_made_from_a_delivery_note_leaves_the_stock_alone(): void
    {
        $this->companyUser('MA');
        $p = $this->product('BL-5', 10, 5);
        $bl = $this->save($p, 4, 7, ['bl' => true]);

        Livewire::test(FactureForm::class)->set('fournisseur_id', $bl->fournisseur_id)->call('toggleCommande', $bl->id)
            ->call('save')->assertHasNoErrors();

        $this->assertNotNull($bl->fresh()->facture_achat_id);
        $this->assertSame(14.0, $this->stock($p));
    }
}
