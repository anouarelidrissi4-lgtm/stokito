<?php

namespace Tests\Feature;

use App\Models\BonLivraison;
use App\Models\Facture;
use App\Models\Product;
use App\Models\Societe;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BlVersFactureTauxZeroTest extends TestCase
{
    use RefreshDatabase;

    /** STE BELLA METAL has tva_rate_default = 0: its invoice from a BL without VAT stayed « TOTAL 95,00 » (2026-12-15). */
    public function test_invoice_from_a_bl_keeps_the_price_even_when_the_company_default_rate_is_zero(): void
    {
        $this->companyUser('MA');
        Societe::current()->update(['tva_rate_default' => 0]);
        Societe::flushCurrent();
        $c = $this->client('Anoir');
        $p = Product::create(['name' => 'NERVISCOU', 'reference' => 'N1', 'purchase_price' => 50, 'sale_price' => 95, 'stock_qty' => 100, 'unit' => 'piece']);
        $bl = BonLivraison::create(['client_id' => $c->id, 'numero' => 'BL-1', 'date' => now(), 'tva_rate' => 0, 'sans_tva' => true, 'status' => 'draft', 'remise_type' => 'percent', 'remise_value' => 0, 'total_ht' => 95, 'total' => 95]);
        $bl->items()->create(['product_id' => $p->id, 'quantity' => 1, 'unit_price' => 95, 'tva_rate' => 0, 'total' => 95]);

        Livewire::test(\App\Livewire\Factures\Form::class, ['blId' => $bl->id])
            ->assertSet('avecTva', true)->assertSet('items.0.unit_price', 79.17)->assertSet('items.0.tva_rate', 20.0)
            ->call('save')->assertHasNoErrors();
        $f = Facture::sole();
        $this->assertFalse((bool) $f->sans_tva);
        $this->assertEquals(95, $f->total_ttc);
        $this->assertEquals(79.17, $f->total_ht);
    }
}
