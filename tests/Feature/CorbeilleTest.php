<?php

namespace Tests\Feature;

use App\Livewire\Corbeille\Index;
use App\Models\BonLivraison;
use App\Models\Devis;
use App\Models\ReglementClient;
use App\Models\User;
use App\Support\StockSync;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CorbeilleTest extends TestCase
{
    use RefreshDatabase;

    private function bl($client, $p, string $numero = 'BL-T1'): BonLivraison
    {
        $bl = BonLivraison::create(['client_id' => $client->id, 'numero' => $numero, 'date' => now(), 'status' => 'delivered', 'tva_rate' => 20,
            'remise_type' => 'percent', 'remise_value' => 0, 'show_prices' => true, 'total' => 120, 'total_ht' => 100]);
        $bl->items()->create(['product_id' => $p->id, 'quantity' => 10, 'unit_price' => 10, 'tva_rate' => 20]);
        StockSync::bonLivraison($bl->fresh());

        return $bl->fresh();
    }

    public function test_a_deleted_delivery_note_goes_to_the_trash_and_an_admin_brings_it_back_with_its_stock(): void
    {
        $admin = $this->companyUser('MA');
        $c = $this->client();
        $p = $this->product('FER', 100);
        $bl = $this->bl($c, $p);
        $this->assertEquals(90, (float) $p->fresh()->stock_qty);

        $this->assertTrue(Tenant::tryDelete($bl));
        $this->assertSame(0, BonLivraison::count());                  // gone from the lists
        $this->assertSame(1, BonLivraison::onlyTrashed()->count());   // but kept
        $this->assertEquals(100, (float) $p->fresh()->stock_qty);     // goods back in stock
        $this->assertSame($admin->id, (int) BonLivraison::onlyTrashed()->first()->deleted_by);

        Livewire::test(Index::class)->assertSee('BL-T1')->call('restaurer', 'bl', $bl->id);
        $this->assertSame(1, BonLivraison::count());
        $this->assertEquals(90, (float) $p->fresh()->stock_qty);      // sold again
        $this->assertNull(BonLivraison::first()->deleted_by);
    }

    public function test_only_an_admin_opens_the_trash(): void
    {
        $admin = $this->companyUser('MA');
        $employe = new User();
        $employe->forceFill(['name' => 'Karim', 'email' => uniqid('e').'@example.test', 'password' => bcrypt('secret-pass-123'), 'role' => 'employe',
            'status' => 'active', 'project_id' => $admin->project_id, 'is_demo' => false, 'email_verified_at' => now(), 'permissions' => ['devis_consulter']])->save();
        $this->actingAs($employe);
        $this->get(route('corbeille.index'))->assertForbidden();

        $this->actingAs($admin);
        $this->get(route('corbeille.index'))->assertOk();
    }

    public function test_a_deleted_payment_comes_back_with_the_invoice_balance_and_numbers_are_not_reused(): void
    {
        $this->companyUser('MA');
        $c = $this->client();
        $p = $this->product('FER', 100);
        $bl = $this->bl($c, $p);
        $r = ReglementClient::create(['client_id' => $c->id, 'bon_livraison_id' => $bl->id, 'montant' => 50, 'date' => now(), 'mode' => 'especes']);
        $this->assertEquals(70, $bl->fresh()->resteAPayer());

        Tenant::tryDelete($r);
        $this->assertEquals(120, $bl->fresh()->resteAPayer());
        Livewire::test(Index::class)->call('restaurer', 'reglement', $r->id);
        $this->assertEquals(70, $bl->fresh()->resteAPayer());

        $d = Devis::create(['client_id' => $c->id, 'numero' => 'DEV-00001', 'date' => now(), 'status' => 'draft', 'total_ht' => 1, 'total_ttc' => 1, 'tva_rate' => 20]);
        Tenant::tryDelete($d);
        $this->assertSame('DEV-00002', Tenant::nextNumero(Devis::class, 'DEV-'));   // the trashed number stays taken
    }
}
