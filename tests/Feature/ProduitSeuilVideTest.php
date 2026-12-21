<?php

namespace Tests\Feature;

use App\Livewire\Products\Index as Products;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Emptying « Seuil d'alerte » in the product form used to send '' to an integer column (SQL error 1366, 2026-12-21). */
class ProduitSeuilVideTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_product_can_be_saved_with_an_empty_alert_threshold(): void
    {
        $this->companyUser();

        Livewire::test(Products::class)->call('create')
            ->set('name', 'Peinture blanche')->set('sale_price', 50)->set('stock_alert_threshold', '')
            ->call('save')->assertHasNoErrors();

        $this->assertNull(Product::where('name', 'Peinture blanche')->firstOrFail()->stock_alert_threshold);
    }

    public function test_a_threshold_that_was_set_can_be_cleared_and_a_number_is_kept(): void
    {
        $this->companyUser();
        $p = Product::create(['reference' => 'S-1', 'name' => 'Vis', 'unit' => 'Unité', 'purchase_price' => 1, 'sale_price' => 2, 'stock_qty' => 5, 'stock_alert_threshold' => 4]);

        Livewire::test(Products::class)->call('edit', $p->id)->set('stock_alert_threshold', '')->call('save')->assertHasNoErrors();
        $this->assertNull($p->fresh()->stock_alert_threshold);

        Livewire::test(Products::class)->call('edit', $p->id)->set('stock_alert_threshold', '7')->call('save')->assertHasNoErrors();
        $this->assertSame(7, (int) $p->fresh()->stock_alert_threshold);
    }
}
