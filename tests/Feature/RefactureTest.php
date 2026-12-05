<?php

namespace Tests\Feature;

use App\Livewire\AvoirsClients\Index as Avoirs;
use App\Livewire\Factures\Form;
use App\Models\AvoirClient;
use App\Models\BonLivraison;
use App\Models\Client;
use App\Models\Devis;
use App\Models\Facture;
use App\Models\Product;
use App\Models\ReglementClient;
use App\Support\Acompte;
use App\Support\PeriodStats;
use App\Support\StockSync;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RefactureTest extends TestCase
{
    use RefreshDatabase;

    private Client $c;

    private Product $p;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-05 10:00:00');
        $this->companyUser();
        $this->c = $this->client();
        $this->p = $this->product('RF1', 100);
    }

    /** a delivered delivery note: 10 x 100 HT at 20 % = 1 200 TTC */
    private function bl(?int $devisId = null): BonLivraison
    {
        $bl = BonLivraison::create(['client_id' => $this->c->id, 'devis_id' => $devisId, 'numero' => 'BL-1', 'date' => now(), 'status' => 'delivered',
            'tva_rate' => 20, 'remise_type' => 'percent', 'remise_value' => 0, 'show_prices' => true]);
        $bl->items()->create(['product_id' => $this->p->id, 'quantity' => 10, 'unit_price' => 100, 'tva_rate' => 20, 'remise_type' => 'percent', 'remise_value' => 0, 'total' => 1000]);
        $bl->recalculateTotals();
        StockSync::bonLivraison($bl->fresh());

        return $bl->fresh();
    }

    private function facturer(BonLivraison $bl): Facture
    {
        Livewire::test(Form::class, ['blId' => $bl->id])->set('status', 'envoyee')->call('save')->assertHasNoErrors();

        return Facture::where('bon_livraison_id', $bl->id)->orderByDesc('id')->firstOrFail();
    }

    private function avoir(Facture $f, ?float $montant = null, float $retour = 0): void
    {
        $t = Livewire::test(Avoirs::class)->call('create')->set('client_id', $this->c->id)->set('facture_id', $f->id)
            ->set('montant', $montant ?? (float) $f->total_ttc);
        if ($retour > 0) {
            $t->set('retour_stock', true)->set('retour.'.$this->p->id, $retour);
        }
        $t->call('save')->assertHasNoErrors();
    }

    private function stock(): float
    {
        return (float) $this->p->fresh()->stock_qty;
    }

    public function test_a_cancelled_invoice_is_redone_and_counted_once(): void
    {
        $bl = $this->bl();
        $f1 = $this->facturer($bl);
        ReglementClient::create(['client_id' => $this->c->id, 'facture_id' => $f1->id, 'montant' => 500, 'date' => now(), 'mode' => 'especes']);
        $f1->refreshStatus();
        $this->avoir($f1->fresh());
        $this->get(route('bon-livraisons.index'))->assertOk()->assertSee('Refacturer');

        $f2 = $this->facturer($bl->fresh());

        $this->assertNotSame($f1->id, $f2->id);
        $this->assertSame($f1->id, (int) $f2->remplace_facture_id);
        $this->assertSame($f2->id, $bl->fresh()->facture->id);
        $this->assertStringContainsString($f1->numero, $f2->objet);
        $this->assertEquals(90, $this->stock());                                   // the goods left once
        $this->assertEquals(500, (float) $f2->fresh()->montant_paye);              // the payment followed
        $this->assertEquals(0, (float) $f1->fresh()->montant_paye);
        $this->assertEquals(700, $this->c->fresh()->solde());                      // 1200 owed once, 500 paid
        $this->assertEquals(1200, PeriodStats::compute(now()->startOfDay(), now()->startOfDay())['ventes']);
        $this->assertEquals(1200, (float) $this->get(route('dashboard'))->assertOk()->viewData('caMois'));
        $this->get(route('factures.index'))->assertSee('Refaite : '.$f2->numero);
        $this->get(route('statistiques.index'))->assertOk();
        $this->get(route('bon-livraisons.index'))->assertDontSee('Refacturer');
    }

    public function test_not_without_a_full_credit_note(): void
    {
        $bl = $this->bl();
        $f1 = $this->facturer($bl);
        Livewire::test(Form::class, ['blId' => $bl->id])->assertRedirect(route('factures.edit', $f1->id));
        $this->avoir($f1, 600);
        $this->assertFalse($f1->fresh()->peutEtreRefacturee());
        Livewire::test(Form::class, ['blId' => $bl->id])->assertRedirect(route('factures.edit', $f1->id));
        $this->assertSame(1, Facture::count());
    }

    public function test_not_when_the_goods_came_back(): void
    {
        $bl = $this->bl();
        $f1 = $this->facturer($bl);
        $this->avoir($f1, null, 10);

        $this->assertEquals(100, $this->stock());
        $this->assertFalse($f1->fresh()->peutEtreRefacturee());
        $this->get(route('bon-livraisons.index'))->assertDontSee('Refacturer');
    }

    public function test_the_old_invoice_and_its_credit_note_are_frozen(): void
    {
        $bl = $this->bl();
        $f1 = $this->facturer($bl);
        $this->avoir($f1);
        $this->facturer($bl->fresh());
        $a = AvoirClient::firstOrFail();

        Livewire::test(Avoirs::class)->call('delete', $a->id);
        Livewire::test(Avoirs::class)->call('edit', $a->id)->assertSet('showModal', false);
        $this->assertSame(1, AvoirClient::count());
        Livewire::test(Form::class, ['factureId' => $f1->id])->assertRedirect(route('factures.index'));
    }

    public function test_the_deposit_is_deducted_again(): void
    {
        $d = Devis::create(['client_id' => $this->c->id, 'numero' => 'DEV-RF', 'date' => now(), 'status' => 'sent', 'tva_rate' => 20, 'remise_type' => 'percent', 'remise_value' => 0]);
        $d->items()->create(['product_id' => $this->p->id, 'quantity' => 10, 'unit_price' => 100, 'tva_rate' => 20, 'remise_type' => 'percent', 'remise_value' => 0, 'total' => 1000]);
        $d->recalculateTotals();
        Acompte::creer($d->fresh(), 360);
        $bl = $this->bl($d->id);
        $f1 = $this->facturer($bl);
        $this->assertEquals(840, (float) $f1->total_ttc);
        $this->avoir($f1);

        $f2 = $this->facturer($bl->fresh());

        $this->assertEquals(840, (float) $f2->total_ttc);
        $this->assertEquals(1200, $this->c->fresh()->solde());   // deposit 360 + final 840
    }
}
