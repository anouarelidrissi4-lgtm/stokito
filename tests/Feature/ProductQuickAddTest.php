<?php

namespace Tests\Feature;

use App\Livewire\Products\Index;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Support\Units;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Product form (2026-11-28): « + Nouvelle » category / brand from the modal, units picked from a list. */
class ProductQuickAddTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_category_and_brand_are_created_and_selected(): void
    {
        $this->companyUser('MA');
        $c = Livewire::test(Index::class)->call('create')
            ->set('newCategory', '  Tubes  ')->call('addCategory')->assertHasNoErrors()
            ->set('newBrand', 'Sonasid')->call('addBrand')->assertHasNoErrors()
            ->assertSet('newCategory', '')->assertDispatched('quick-added');
        $cat = Category::where('name', 'Tubes')->firstOrFail();
        $brand = Brand::where('name', 'Sonasid')->firstOrFail();
        $c->assertSet('category_id', $cat->id)->assertSet('brand_id', $brand->id);

        // the same name again (other case) reuses it instead of a duplicate
        $c->set('newCategory', 'tubes')->call('addCategory')->assertSet('category_id', $cat->id);
        $this->assertSame(1, Category::count());

        // empty name: error, nothing created
        $c->set('newBrand', '  ')->call('addBrand')->assertHasErrors('newBrand');
        $this->assertSame(1, Brand::count());

        // the product is saved with both
        $c->set('reference', 'TB-1')->set('name', 'Tube 40x40')->set('unit', 'barre')->set('sale_price', 10)->call('save')->assertHasNoErrors();
        $p = Product::where('reference', 'TB-1')->firstOrFail();
        $this->assertSame([$cat->id, $brand->id, 'barre'], [$p->category_id, $p->brand_id, $p->unit]);
    }

    public function test_user_without_product_rights_cannot_quick_add(): void
    {
        $this->companyUser('MA', [], ['role' => 'user', 'permissions' => ['produits_consulter']]);
        Livewire::test(Index::class)->set('newCategory', 'X')->call('addCategory')->assertForbidden();
        $this->assertSame(0, Category::count());
    }

    public function test_unit_list_is_the_seven_names_plus_the_company_own_units(): void
    {
        $this->companyUser('MA');
        $this->product('A');                                                  // unit « pièce » (test helper)
        Product::create(['reference' => 'B', 'name' => 'B', 'unit' => 'M3', 'purchase_price' => 1, 'sale_price' => 2, 'stock_qty' => 1]);
        Product::create(['reference' => 'C', 'name' => 'C', 'unit' => 'botte', 'purchase_price' => 1, 'sale_price' => 2, 'stock_qty' => 1]);

        // new product: the seven names, « pièce » and « M3 » are not listed twice, own units come after
        $this->assertSame([...Units::STANDARD, 'botte'], Units::options('Unité'));
        // editing a product keeps its spelling, in place of the standard name
        $o = Units::options('M3');
        $this->assertSame('M3', $o[4]);
        $this->assertNotContains('Mètre Cube', $o);

        Livewire::test(Index::class)->call('create')->assertSet('unit', 'Unité')->assertSee('Mètre Linéaire');
        $this->assertSame('MTK', \App\Support\FacturX::unitCode('Mètre Carré'));
        $this->assertSame('MTR', \App\Support\FacturX::unitCode('Mètre Linéaire'));
        $this->assertSame('KGM', \App\Support\FacturX::unitCode('Kilogramme'));
        $this->get(route('products.index'))->assertOk();
    }

    public function test_category_is_picked_by_typing(): void
    {
        $this->companyUser('MA');
        \App\Models\Category::create(['name' => 'Visserie']);
        Livewire::test(Index::class)->call('create')
            ->assertSee('Aucune (écrire pour chercher)', false)->assertSee('Chercher une catégorie…', false)
            ->assertSee('Visserie')
            ->assertDontSee('wire:model="category_id"', false)->assertDontSee('wire:model.live="categoryFilter"', false);
    }
}
