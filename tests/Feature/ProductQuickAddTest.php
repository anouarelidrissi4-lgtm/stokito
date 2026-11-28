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

    public function test_unit_options_keep_the_company_spelling_without_duplicates(): void
    {
        $this->companyUser('MA');
        $this->product('A');                                                  // unit « pièce » (test helper)
        Product::create(['reference' => 'B', 'name' => 'B', 'unit' => 'M3', 'purchase_price' => 1, 'sale_price' => 2, 'stock_qty' => 1]);
        Product::create(['reference' => 'C', 'name' => 'C', 'unit' => 'botte', 'purchase_price' => 1, 'sale_price' => 2, 'stock_qty' => 1]);
        $o = Units::options('piece');
        $this->assertSame('pièce', $o[0]);                                    // « piece » is not added next to « pièce »
        $this->assertContains('M3', $o);
        $this->assertNotContains('m³', $o);
        $this->assertContains('botte', $o);
        $this->assertSame(count($o), count(array_unique(array_map([Units::class, 'key'], $o))));

        $this->assertSame('pièce', Units::normalize('piece'));
        $this->assertSame('M3', Units::normalize('m³'));
        Livewire::test(Index::class)->call('create')->assertSet('unit', 'pièce');
        $this->get(route('products.index'))->assertOk();
    }
}
