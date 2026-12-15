<?php

namespace Tests\Feature;

use App\Livewire\Factures\Form as FactureForm;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class VingtSeulTest extends TestCase
{
    use RefreshDatabase;

    public function test_moroccan_invoice_offers_only_twenty_percent(): void
    {
        $this->companyUser('MA');
        $p = Product::create(['name' => 'Ciment', 'reference' => 'C1', 'purchase_price' => 50, 'sale_price' => 110, 'stock_qty' => 100, 'unit' => 'sac', 'tva_rate' => 10]);

        $c = Livewire::test(FactureForm::class);
        $this->assertSame([20], $c->instance()->vatRateOptions());
        $c->set('items.0.product_id', $p->id);
        $this->assertEquals(20, $c->get('items.0.tva_rate'));
        $c->assertDontSeeHtml('<option value="10">');
        $c->assertDontSeeHtml('<option value="14">');
    }

    public function test_no_tva_box_on_invoice_devis_and_bl_forms(): void
    {
        $this->companyUser('MA');
        $this->assertStringNotContainsString('wire:model.live="avecTva"', Livewire::test(FactureForm::class)->html());
        $this->assertStringNotContainsString('wire:model.live="avecTva"', Livewire::test(\App\Livewire\Devis\Form::class)->html());
        $this->assertStringNotContainsString('wire:model.live="avecTva"', Livewire::test(\App\Livewire\BonLivraisons\Form::class)->html());
    }
}
