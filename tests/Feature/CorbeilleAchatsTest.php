<?php

namespace Tests\Feature;

use App\Livewire\Corbeille\Index;
use App\Models\Client;
use App\Models\CommandeFournisseur;
use App\Models\FactureAchat;
use App\Models\Fournisseur;
use App\Models\Product;
use App\Models\ReglementFournisseur;
use App\Support\FacturesAchat;
use App\Support\StockSync;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Trash, phase 2: customers, suppliers, products and purchase documents (2026-12-15). */
class CorbeilleAchatsTest extends TestCase
{
    use RefreshDatabase;

    private function commande(Fournisseur $f, Product $p, string $numero = 'CF-T1'): CommandeFournisseur
    {
        $cf = CommandeFournisseur::create(['fournisseur_id' => $f->id, 'numero' => $numero, 'date' => now(), 'status' => 'received', 'tva_rate' => 20, 'total' => 120]);
        $cf->items()->create(['product_id' => $p->id, 'quantity' => 10, 'unit_price' => 10, 'total' => 100]);
        StockSync::commandeFournisseur($cf->fresh());

        return $cf->fresh();
    }

    public function test_a_customer_goes_to_the_trash_and_comes_back(): void
    {
        $this->companyUser('MA');
        $c = $this->client('Amal');

        $this->assertTrue(Tenant::tryDelete($c));
        $this->assertNull(Client::find($c->id));
        $this->assertNotNull(Client::onlyTrashed()->find($c->id));

        Livewire::test(Index::class)->assertSee('Amal')->call('restaurer', 'client', $c->id);
        $this->assertNotNull(Client::find($c->id));
    }

    public function test_a_deleted_product_keeps_its_reference_and_comes_back(): void
    {
        $this->companyUser('MA');
        $p = $this->product('FER', 100);
        $ref = $p->reference;

        $this->assertTrue(Tenant::tryDelete($p));
        $this->assertNull(Product::find($p->id));
        $this->assertNotSame($ref, Product::nextReference());           // never hands out the reference of a trashed product

        Livewire::test(Index::class)->call('restaurer', 'produit', $p->id);
        $this->assertSame($ref, Product::find($p->id)->reference);
    }

    public function test_a_product_still_on_a_purchase_order_cannot_be_deleted(): void
    {
        $this->companyUser('MA');
        $p = $this->product('FER', 100);
        $this->commande(Fournisseur::create(['name' => 'Fer SARL']), $p);

        $this->assertFalse(Tenant::tryDelete($p));
        $this->assertNotNull(Product::find($p->id));
    }

    public function test_a_received_purchase_order_takes_its_goods_out_and_back_in(): void
    {
        $this->companyUser('MA');
        $p = $this->product('FER', 100);
        $f = Fournisseur::create(['name' => 'Fer SARL']);
        $cf = $this->commande($f, $p);
        $this->assertEquals(110, (float) $p->fresh()->stock_qty);

        $this->assertTrue(Tenant::tryDelete($cf));
        $this->assertEquals(100, (float) $p->fresh()->stock_qty);
        $this->assertSame(1, CommandeFournisseur::onlyTrashed()->count());

        Livewire::test(Index::class)->call('restaurer', 'achat', $cf->id);
        $this->assertEquals(110, (float) $p->fresh()->stock_qty);
        $this->assertSame(1, CommandeFournisseur::count());
    }

    public function test_a_purchase_invoice_gets_its_order_and_payment_back(): void
    {
        $this->companyUser('MA');
        $p = $this->product('FER', 100);
        $f = Fournisseur::create(['name' => 'Fer SARL']);
        $cf = $this->commande($f, $p);
        $fa = FactureAchat::create(['numero' => 'FA-T1', 'fournisseur_id' => $f->id, 'date' => now(), 'tva_rate' => 20, 'total_ht' => 100, 'total_ttc' => 120, 'montant_paye' => 0, 'status' => 'non_payee']);
        FacturesAchat::lierCommandes($fa, [$cf->id]);
        $this->assertSame($fa->id, (int) $cf->fresh()->facture_achat_id);

        $this->assertNull(FacturesAchat::supprimer($fa->fresh()));
        $this->assertNull($cf->fresh()->facture_achat_id);               // the order is free again
        $this->assertSame(1, FactureAchat::onlyTrashed()->count());

        Livewire::test(Index::class)->call('restaurer', 'facture_achat', $fa->id);
        $this->assertSame($fa->id, (int) $cf->fresh()->facture_achat_id);   // linked back
    }

    public function test_a_supplier_payment_comes_back(): void
    {
        $this->companyUser('MA');
        $f = Fournisseur::create(['name' => 'Fer SARL']);
        $r = ReglementFournisseur::create(['fournisseur_id' => $f->id, 'montant' => 50, 'date' => now(), 'mode' => 'especes']);

        $this->assertTrue(Tenant::tryDelete($r));
        $this->assertSame(0, ReglementFournisseur::count());
        Livewire::test(Index::class)->call('restaurer', 'reglement_f', $r->id);
        $this->assertSame(1, ReglementFournisseur::count());
    }
}
