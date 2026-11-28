<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Tarif « Normal / En Gros » of the quote form and the hint of the other tariff under « Prix U. HT » (2026-11-28). */
class DevisTarifTest extends TestCase
{
    use RefreshDatabase;

    public function test_tarif_toggle_reprices_the_line_and_the_hint_shows_the_other_tariff(): void
    {
        $this->companyUser('FR');
        $p = $this->product('Cornière 40x40');
        $p->update(['sale_price' => 13.20, 'wholesale_price' => 12.50]);   // catalogue prices are TTC

        Livewire::test(\App\Livewire\Devis\Form::class)
            ->set('items.0.product_id', $p->id)
            ->assertSet('items.0.unit_price', 11.0)                         // 13,20 TTC / 1,20
            ->assertSee('Prix gros')->assertDontSee('Prix détail')
            ->set('tarif_gros', true)
            ->assertSet('items.0.unit_price', 10.42)                        // 12,50 TTC / 1,20
            ->assertSee('Prix détail')->assertDontSee('Prix gros')
            ->set('tarif_gros', false)
            ->assertSet('items.0.unit_price', 11.0);
    }
}
