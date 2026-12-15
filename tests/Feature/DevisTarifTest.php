<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Quote form lines: Tarif « Normal / En Gros », hint of the other tariff, purchase price under the product (2026-11-28). */
class DevisTarifTest extends TestCase
{
    use RefreshDatabase;

    public function test_tarif_toggle_reprices_the_line_and_the_hint_shows_the_other_tariff(): void
    {
        $this->companyUser('FR');
        $p = $this->product('Cornière 40x40');
        $p->update(['sale_price' => 13.20, 'wholesale_price' => 12.50]);   // catalogue prices are TTC

        Livewire::test(\App\Livewire\Devis\Form::class)->set('avecTva', true)
            ->set('items.0.product_id', $p->id)
            ->assertSet('items.0.unit_price', 11.0)                         // 13,20 TTC / 1,20
            ->assertSee('Prix gros')->assertDontSee('Prix détail')
            ->set('tarif_gros', true)
            ->assertSet('items.0.unit_price', 10.42)                        // 12,50 TTC / 1,20
            ->assertSee('Prix détail')->assertDontSee('Prix gros')
            ->set('tarif_gros', false)
            ->assertSet('items.0.unit_price', 11.0);
    }

    public function test_purchase_price_is_shown_under_the_product_only_with_the_permission(): void
    {
        $this->companyUser('FR');
        $p = $this->product('Cornière 40x40');
        $p->update(['purchase_price' => 8.5]);
        Livewire::test(\App\Livewire\Devis\Form::class)->set('avecTva', true)
            ->set('items.0.product_id', $p->id)
            ->assertSee('Prix d’achat');

        $this->companyUser('FR', [], ['role' => 'user', 'permissions' => ['devis_consulter', 'devis_creer']]);   // no produits_prix_achat
        $q = $this->product('Autre produit');
        $q->update(['purchase_price' => 7.25]);
        Livewire::test(\App\Livewire\Devis\Form::class)->set('avecTva', true)
            ->set('items.0.product_id', $q->id)
            ->assertDontSee('Prix d’achat')->assertDontSee('7,25');
    }

    public function test_companies_in_dirham_have_no_ht_unit_price_column(): void
    {
        $this->companyUser('MA');
        $p = $this->product('Cornière 40x40');
        $p->update(['sale_price' => 12.00, 'wholesale_price' => 11.00]);
        Livewire::test(\App\Livewire\Devis\Form::class)->set('avecTva', true)
            ->set('items.0.product_id', $p->id)
            ->assertDontSee('Prix U. HT')->assertDontSee('data-label="TVA %"', false)->assertSee('Prix TTC de la ligne', false)->assertSee('Prix gros')
            ->call('setLinePriceTtc', 0, '18')->assertSet('items.0.unit_price', 15.0);

        $this->companyUser('FR');
        Livewire::test(\App\Livewire\Devis\Form::class)->assertSee('Prix U. HT')->assertSee('data-label="TVA %"', false);
    }

    public function test_global_discount_of_a_new_quote_starts_on_the_currency(): void
    {
        $this->companyUser('MA');
        Livewire::test(\App\Livewire\Devis\Form::class)->assertSet('remise_type', 'fixed');

        $this->companyUser('FR');
        Livewire::test(\App\Livewire\Devis\Form::class)->assertSet('remise_type', 'fixed');
    }
}
