<?php

namespace Tests\Feature;

use App\Models\BonLivraison;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Stock only moves for a delivered BL: a new BL starts « Livré » and invoicing a Brouillon BL delivers it (2026-12-17). */
class BlLivreParDefautTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_new_delivery_note_starts_delivered_and_takes_the_stock_out(): void
    {
        $this->companyUser('MA');
        $c = $this->client('Tarik');
        $p = Product::create(['name' => 'Filtre', 'reference' => 'F1', 'purchase_price' => 50, 'sale_price' => 100, 'stock_qty' => 10, 'unit' => 'piece']);

        Livewire::test(\App\Livewire\BonLivraisons\Form::class)
            ->assertSet('status', 'delivered')
            ->set('client_id', $c->id)
            ->set('items.0.product_id', $p->id)->set('items.0.quantity', 3)->set('items.0.unit_price', 100)
            ->call('save')->assertHasNoErrors();

        $this->assertSame('delivered', BonLivraison::sole()->status);
        $this->assertEquals(7, $p->fresh()->stock_qty);
    }

    public function test_invoicing_a_draft_delivery_note_delivers_it_and_moves_the_stock_once(): void
    {
        $this->companyUser('MA');
        $c = $this->client('Tarik');
        $p = Product::create(['name' => 'Filtre', 'reference' => 'F1', 'purchase_price' => 50, 'sale_price' => 100, 'stock_qty' => 10, 'unit' => 'piece']);
        $bl = BonLivraison::create(['client_id' => $c->id, 'numero' => 'BL-1', 'date' => now(), 'tva_rate' => 20, 'sans_tva' => false, 'status' => 'draft', 'remise_type' => 'percent', 'remise_value' => 0, 'total_ht' => 200, 'total' => 240]);
        $bl->items()->create(['product_id' => $p->id, 'quantity' => 2, 'unit_price' => 100, 'tva_rate' => 20, 'total' => 200]);
        $this->assertEquals(10, $p->fresh()->stock_qty);

        Livewire::test(\App\Livewire\Factures\Form::class, ['blId' => $bl->id])->call('save')->assertHasNoErrors();

        $this->assertSame('delivered', $bl->fresh()->status);
        $this->assertEquals(8, $p->fresh()->stock_qty);
    }

    public function test_the_status_choice_is_gone_for_a_new_bl_but_kept_for_an_old_draft(): void
    {
        $this->companyUser('MA');
        $c = $this->client('Tarik');

        Livewire::test(\App\Livewire\BonLivraisons\Form::class)->assertDontSee('Brouillon');

        $old = BonLivraison::create(['client_id' => $c->id, 'numero' => 'BL-9', 'date' => now(), 'tva_rate' => 20, 'status' => 'draft', 'remise_type' => 'percent', 'remise_value' => 0, 'total' => 0]);
        Livewire::test(\App\Livewire\BonLivraisons\Form::class, ['bonLivraisonId' => $old->id])->assertSee('Brouillon');
    }

    public function test_a_quote_made_into_a_bl_takes_the_stock_out(): void
    {
        $this->companyUser('MA');
        $c = $this->client('Tarik');
        $p = Product::create(['name' => 'Filtre', 'reference' => 'F1', 'purchase_price' => 50, 'sale_price' => 100, 'stock_qty' => 10, 'unit' => 'piece']);
        $d = \App\Models\Devis::create(['client_id' => $c->id, 'numero' => 'DEV-1', 'date' => now()->toDateString(), 'status' => 'draft', 'tva_rate' => 20, 'remise_type' => 'percent', 'remise_value' => 0]);
        $d->items()->create(['product_id' => $p->id, 'quantity' => 3, 'unit_price' => 100, 'tva_rate' => 20, 'total' => 300]);

        $bl = $d->fresh()->toBonLivraison();

        $this->assertSame('delivered', $bl->status);
        $this->assertEquals(7, $p->fresh()->stock_qty);
    }
}
