<?php

namespace Tests\Feature;

use App\Livewire\Products\Index;
use App\Livewire\Societe\Edit as SocieteEdit;
use App\Models\Product;
use App\Models\Societe;
use App\Support\ProductColumns;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** « Dépôts (emplacements) » (2026-12-22): one stock, each product says which depot it sits in. */
class DepotsTest extends TestCase
{
    use RefreshDatabase;

    public function test_without_depots_nothing_changes(): void
    {
        $u = $this->companyUser();
        Livewire::test(Index::class)->call('create')->assertDontSee('Dépôt')
            ->set('reference', 'A-1')->set('name', 'Alpha')->set('sale_price', 5)->call('save')->assertHasNoErrors();
        $this->assertNull(Product::where('reference', 'A-1')->first()->depot);
        $this->assertNotContains('depot', array_column(ProductColumns::for($u), 'key'));
    }

    public function test_company_lists_its_depots_one_per_line_without_doubles(): void
    {
        $this->companyUser();
        Livewire::test(SocieteEdit::class)->assertSet('depots_text', '')
            ->set('depots_text', "Dépôt 1\n  dépôt 1 \nDépôt 2\n\n  Magasin Hay Salam  ")->call('save')->assertHasNoErrors();
        $this->assertSame(['Dépôt 1', 'Dépôt 2', 'Magasin Hay Salam'], Societe::current()->fresh()->depotsList());

        Livewire::test(SocieteEdit::class)->assertSet('depots_text', "Dépôt 1\nDépôt 2\nMagasin Hay Salam")
            ->set('depots_text', '')->call('save')->assertHasNoErrors();
        $this->assertSame([], Societe::current()->fresh()->depotsList());
    }

    public function test_product_gets_a_depot_and_the_list_shows_and_filters_it(): void
    {
        $u = $this->companyUser();
        Societe::current()->update(['depots' => ['Dépôt 1', 'Dépôt 2']]);
        Societe::flushCurrent();

        $c = Livewire::test(Index::class)->call('create')->assertSee('Dépôt 1')->assertSee('Dépôt 2')
            ->set('reference', 'F-1')->set('name', 'Filtre à huile')->set('sale_price', 40)->set('stock_qty', 7)->set('depot', 'Dépôt 2')
            ->call('save')->assertHasNoErrors();
        $c->call('create')->set('reference', 'F-2')->set('name', 'Plaquettes')->set('sale_price', 90)->set('depot', 'Dépôt 1')->call('save')->assertHasNoErrors();
        $c->call('create')->set('reference', 'F-3')->set('name', 'Article libre')->set('sale_price', 10)->call('save')->assertHasNoErrors();

        $p = Product::where('reference', 'F-1')->first();
        $this->assertSame('Dépôt 2', $p->depot);
        $this->assertSame(7, (int) $p->stock_qty);   // one single stock
        $this->assertContains('depot', array_column(ProductColumns::for($u), 'key'));

        Livewire::test(Index::class)->assertSee('Filtre à huile')->assertSee('Plaquettes')
            ->set('depotFilter', 'Dépôt 2')->assertSee('Filtre à huile')->assertDontSee('Plaquettes')->assertDontSee('Article libre')
            ->set('depotFilter', '__none')->assertSee('Article libre')->assertDontSee('Filtre à huile');

        // editing keeps it, and it can be changed
        Livewire::test(Index::class)->call('edit', $p->id)->assertSet('depot', 'Dépôt 2')->set('depot', 'Dépôt 1')->call('save')->assertHasNoErrors();
        $this->assertSame('Dépôt 1', $p->fresh()->depot);
    }

    public function test_removing_all_depots_keeps_the_product_value_untouched(): void
    {
        $this->companyUser();
        Societe::current()->update(['depots' => ['Dépôt 1']]);
        Societe::flushCurrent();
        $p = Product::create(['reference' => 'K-1', 'name' => 'Kit', 'unit' => 'Unité', 'purchase_price' => 0, 'sale_price' => 5, 'stock_qty' => 1, 'depot' => 'Dépôt 1']);
        Societe::current()->update(['depots' => null]);
        Societe::flushCurrent();
        Livewire::test(Index::class)->call('edit', $p->id)->set('name', 'Kit 2')->call('save')->assertHasNoErrors();
        $this->assertSame('Dépôt 1', $p->fresh()->depot);
    }

    public function test_print_page_filters_by_depot(): void
    {
        $this->companyUser();
        Societe::current()->update(['depots' => ['Dépôt 1', 'Dépôt 2']]);
        Societe::flushCurrent();
        Product::create(['reference' => 'P-1', 'name' => 'Pièce un', 'unit' => 'Unité', 'purchase_price' => 0, 'sale_price' => 5, 'stock_qty' => 1, 'depot' => 'Dépôt 1']);
        Product::create(['reference' => 'P-2', 'name' => 'Pièce deux', 'unit' => 'Unité', 'purchase_price' => 0, 'sale_price' => 5, 'stock_qty' => 1, 'depot' => 'Dépôt 2']);
        $this->get(route('products.print', ['depot' => 'Dépôt 2']))->assertOk()->assertSee('Pièce deux')->assertDontSee('Pièce un');
    }
}
