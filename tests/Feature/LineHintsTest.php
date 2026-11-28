<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Same line layout on BL, invoice and purchase order as on the quote form (2026-11-28). */
class LineHintsTest extends TestCase
{
    use RefreshDatabase;

    private const SALES_FORMS = [\App\Livewire\BonLivraisons\Form::class, \App\Livewire\Factures\Form::class];

    public function test_sales_lines_show_stock_purchase_price_and_the_other_tariff(): void
    {
        $this->companyUser('FR');
        $p = $this->product('Cornière 40x40');
        $p->update(['sale_price' => 13.20, 'wholesale_price' => 12.50, 'purchase_price' => 8.5]);

        foreach (self::SALES_FORMS as $form) {
            Livewire::test($form)
                ->set('items.0.product_id', $p->id)
                ->assertSee('Stock actuel')->assertSee('Prix d’achat')
                ->assertSee('Prix gros')->assertDontSee('Prix détail')
                ->set('tarif_gros', true)
                ->assertSet('items.0.unit_price', 10.42)
                ->assertSee('Prix détail')->assertDontSee('Prix gros');
        }
    }

    public function test_sales_lines_hide_the_purchase_price_without_the_permission(): void
    {
        $this->companyUser('FR', [], ['role' => 'user', 'permissions' => ['bl_consulter', 'bl_creer', 'factures_consulter', 'factures_creer']]);
        $p = $this->product('Autre produit');
        $p->update(['purchase_price' => 7.25]);

        foreach (self::SALES_FORMS as $form) {
            Livewire::test($form)->set('items.0.product_id', $p->id)->assertDontSee('Prix d’achat')->assertDontSee('7,25');
        }
    }

    public function test_purchase_order_line_shows_stock_and_offers_the_catalogue_purchase_price(): void
    {
        $this->companyUser('FR');
        $p = $this->product('Cornière 40x40');
        $p->update(['purchase_price' => 8.5, 'stock_qty' => 138]);

        Livewire::test(\App\Livewire\CommandeFournisseurs\Form::class)
            ->set('items.0.product_id', $p->id)
            ->assertSet('items.0.unit_price', 8.5)
            ->assertSee('Stock actuel')->assertSee('138')
            ->assertDontSee('Prix d’achat catalogue')                       // same as the line: nothing to offer
            ->set('items.0.unit_price', 9.9)
            ->assertSee('Prix d’achat catalogue')
            ->call('applyCataloguePrice', 0)
            ->assertSet('items.0.unit_price', 8.5);
    }
}
