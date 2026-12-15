<?php

namespace Tests\Feature;

use App\Livewire\FacturesAchat\Form;
use App\Models\CommandeFournisseur;
use App\Models\FactureAchat;
use App\Models\Fournisseur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** An invoice made from a purchase order without VAT keeps the price paid, the VAT inside it (2026-12-15). */
class AchatPrixFinalTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_purchase_order_without_vat_gives_an_invoice_with_the_same_total_and_the_vat_inside(): void
    {
        $this->companyUser('MA');
        $p = $this->product('FER', 0);
        $f = Fournisseur::create(['name' => 'Longo']);
        $cf = CommandeFournisseur::create(['fournisseur_id' => $f->id, 'numero' => 'CF-PF1', 'date' => now(), 'status' => 'received', 'tva_rate' => 0, 'sans_tva' => true, 'total_ht' => 10, 'total' => 10]);
        $cf->items()->create(['product_id' => $p->id, 'quantity' => 1, 'unit_price' => 10, 'total' => 10]);

        Livewire::withQueryParams(['bc' => $cf->id])->test(Form::class)
            ->assertSet('items.0.unit_price', 8.33)->assertSet('tva_rate', 20.0)->call('save')->assertHasNoErrors();

        $fa = FactureAchat::sole();
        $this->assertEquals(8.33, (float) $fa->total_ht);
        $this->assertEquals(10.0, (float) $fa->total_ttc);
    }

    public function test_a_purchase_order_with_vat_is_unchanged(): void
    {
        $this->companyUser('MA');
        $p = $this->product('FER2', 0);
        $f = Fournisseur::create(['name' => 'Longo']);
        $cf = CommandeFournisseur::create(['fournisseur_id' => $f->id, 'numero' => 'CF-PF2', 'date' => now(), 'status' => 'received', 'tva_rate' => 20, 'sans_tva' => false, 'total_ht' => 10, 'total' => 12]);
        $cf->items()->create(['product_id' => $p->id, 'quantity' => 1, 'unit_price' => 10, 'total' => 10]);

        Livewire::withQueryParams(['bc' => $cf->id])->test(Form::class)->assertSet('items.0.unit_price', 10.0)->call('save');
        $this->assertEquals(12.0, (float) FactureAchat::sole()->total_ttc);
    }
}
