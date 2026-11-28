<?php

namespace Tests\Feature;

use App\Livewire\FacturesAchat\Form;
use App\Livewire\FacturesAchat\Index;
use App\Models\CommandeFournisseur;
use App\Models\FactureAchat;
use App\Models\Fournisseur;
use App\Models\ReglementFournisseur;
use App\Models\StockMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Factures d'achat (2026-11-28): from received purchase orders (no stock change, payments follow) or direct (stock in). */
class FacturesAchatTest extends TestCase
{
    use RefreshDatabase;

    private function commandeRecue(Fournisseur $f, $product, float $qty, float $prix): CommandeFournisseur
    {
        $c = CommandeFournisseur::create(['fournisseur_id' => $f->id, 'numero' => 'CF-'.uniqid(), 'date' => now()->toDateString(), 'status' => 'ordered',
            'tva_rate' => 20, 'remise_type' => 'percent', 'remise_value' => 0]);
        $c->items()->create(['product_id' => $product->id, 'quantity' => $qty, 'unit_price' => $prix, 'total' => $qty * $prix]);
        $c->recalculateTotals();
        $c->load('items.product')->markReceived();

        return $c->fresh();
    }

    public function test_invoice_from_a_received_order_keeps_stock_and_moves_payments(): void
    {
        $this->companyUser('MA');
        $f = Fournisseur::create(['name' => 'Sonasid']);
        $p = $this->product('FER-08', 10, 50);
        $bc = $this->commandeRecue($f, $p, 20, 50);                       // 1000 HT, 1200 TTC, stock 10 → 30
        ReglementFournisseur::create(['fournisseur_id' => $f->id, 'commande_fournisseur_id' => $bc->id, 'montant' => 300, 'date' => now()->toDateString(), 'mode' => 'especes']);
        $this->assertEquals(900.0, $f->fresh()->solde());
        $this->assertEquals(30.0, (float) $p->fresh()->stock_qty);

        $c = Livewire::withQueryParams(['bc' => (string) $bc->id])->test(Form::class)
            ->assertSet('fournisseur_id', $f->id)->assertSet('commandeIds', [$bc->id])
            ->set('numero_fournisseur', 'F-2026-118')->set('due_date', now()->addDays(30)->toDateString())
            ->call('save')->assertHasNoErrors();

        $fa = FactureAchat::firstOrFail();
        $this->assertSame(['FA-00001', 'F-2026-118', 1200.0, 300.0, 'partielle', false],
            [$fa->numero, $fa->numero_fournisseur, (float) $fa->total_ttc, (float) $fa->montant_paye, $fa->status, $fa->stock_entre]);
        $this->assertSame($fa->id, $bc->fresh()->facture_achat_id);
        $this->assertSame($fa->id, ReglementFournisseur::firstOrFail()->facture_achat_id);
        $this->assertEquals(30.0, (float) $p->fresh()->stock_qty);            // no second stock entry
        $this->assertEquals(900.0, $f->fresh()->solde());                     // counted once

        // the order cannot be invoiced twice
        Livewire::withQueryParams(['bc' => (string) $bc->id])->test(Form::class)->assertSet('commandeIds', []);

        // pay the rest from the invoice
        Livewire::test(Form::class, ['factureId' => $fa->id])->call('openPayment', 'cash')
            ->assertSet('payMontant', 900.0)->call('addPayment')->assertHasNoErrors();
        $this->assertSame('payee', $fa->fresh()->status);
        $this->assertEquals(0.0, $f->fresh()->solde());

        // deleting the invoice is refused while it has its own payment
        Livewire::test(Index::class)->call('delete', $fa->id);
        $this->assertNotNull(FactureAchat::find($fa->id));
    }

    public function test_direct_invoice_enters_stock_edit_corrects_it_delete_takes_it_back(): void
    {
        $this->companyUser('MA');
        $f = Fournisseur::create(['name' => 'Maghreb Steel']);
        $p = $this->product('TUBE-40', 5, 10);

        $c = Livewire::test(Form::class)->set('fournisseur_id', $f->id)->set('tva_rate', 20)
            ->set('items.0.product_id', $p->id)->set('items.0.quantity', 3)->set('items.0.unit_price', 10)
            ->call('save')->assertHasNoErrors();
        $fa = FactureAchat::firstOrFail();
        $this->assertTrue($fa->stock_entre);
        $this->assertEquals(36.0, (float) $fa->total_ttc);
        $this->assertEquals(8.0, (float) $p->fresh()->stock_qty);
        $this->assertSame(1, StockMovement::where('reference_type', 'facture_achat')->where('reference_id', $fa->id)->count());
        $this->assertEquals(36.0, $f->fresh()->solde());

        // edit: 3 → 2, stock follows
        Livewire::test(Form::class, ['factureId' => $fa->id])->set('items.0.quantity', 2)->call('save')->assertHasNoErrors();
        $this->assertEquals(7.0, (float) $p->fresh()->stock_qty);
        $this->assertEquals(24.0, (float) $fa->fresh()->total_ttc);

        // delete: stock back to 5, balance back to 0
        Livewire::test(Index::class)->call('delete', $fa->id);
        $this->assertNull(FactureAchat::find($fa->id));
        $this->assertEquals(5.0, (float) $p->fresh()->stock_qty);
        $this->assertEquals(0.0, $f->fresh()->solde());
    }

    public function test_pdf_and_statistics_count_each_purchase_once(): void
    {
        $this->companyUser('MA');
        $f = Fournisseur::create(['name' => 'Sonasid']);
        $bc = $this->commandeRecue($f, $this->product('FER-12', 0, 10), 10, 10);       // 120 TTC
        $this->commandeRecue($f, $this->product('FER-14', 0, 10), 5, 10);               // 60 TTC, not invoiced
        Livewire::withQueryParams(['bc' => (string) $bc->id])->test(Form::class)->set('numero_fournisseur', 'F-9')->call('save');
        Livewire::test(Form::class)->set('fournisseur_id', $f->id)->set('items.0.product_id', $this->product('VIS', 0, 1)->id)
            ->set('items.0.quantity', 10)->set('items.0.unit_price', 1)->call('save');                   // direct, 12 TTC
        $fa = FactureAchat::where('numero_fournisseur', 'F-9')->firstOrFail();

        $r = $this->get(route('factures-achat.pdf', $fa->id))->assertOk();
        $this->assertSame('application/pdf', $r->headers->get('Content-Type'));

        // 60 (order not invoiced) + 120 + 12 (purchase invoices) — the invoiced order is not counted again
        $this->get(route('statistiques.index'))->assertOk()->assertViewHas('totalAchats', fn ($v) => abs($v - 192.0) < 0.001);
    }

    public function test_pages_menu_and_order_action(): void
    {
        $this->companyUser('MA');
        $f = Fournisseur::create(['name' => 'Sonasid']);
        $bc = $this->commandeRecue($f, $this->product('FER-10', 0, 40), 5, 40);
        $this->get(route('factures-achat.index'))->assertOk()->assertSee('Factures d’achat', false);
        $this->get(route('factures-achat.create'))->assertOk();
        $this->get(route('commande-fournisseurs.index'))->assertOk()->assertSee('Facturer (facture d’achat)', false);
        $this->get(route('dashboard'))->assertOk()->assertSee('Liste des factures d’achat', false);
        // picker: the received order is offered once the supplier is chosen, and ticking it takes its lines
        Livewire::test(Form::class)->set('fournisseur_id', $f->id)->assertSee($bc->numero)
            ->call('toggleCommande', $bc->id)->assertSet('commandeIds', [$bc->id])->assertCount('items', 1);
    }
}
