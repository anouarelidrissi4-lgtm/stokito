<?php

namespace Tests\Feature;

use App\Models\CommandeFournisseur;
use App\Models\FactureAchat;
use App\Models\Fournisseur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Eye button of the purchase order and purchase invoice lists: details open under the row (2026-11-29). */
class AchatDetailsTest extends TestCase
{
    use RefreshDatabase;

    public function test_purchase_order_eye_opens_and_closes_its_details(): void
    {
        $this->companyUser('FR');
        $f = Fournisseur::create(['name' => 'Aciers du Rhône', 'phone' => '0199002010']);
        $cf = CommandeFournisseur::create(['fournisseur_id' => $f->id, 'numero' => 'CF-00001', 'date' => now(), 'status' => 'received', 'total' => 120, 'total_ht' => 100, 'tva_rate' => 20, 'remise_type' => 'percent', 'remise_value' => 0]);
        $cf->items()->create(['product_id' => $this->product('Cornière 40x40')->id, 'quantity' => 10, 'unit_price' => 10, 'total' => 100]);

        Livewire::test(\App\Livewire\CommandeFournisseurs\Index::class)
            ->assertDontSee('data-sp="doc-details"', false)
            ->call('toggleDetails', $cf->id)
            ->assertSee('Cornière 40x40')->assertSee('0199002010')->assertSee('Total TTC')
            ->call('toggleDetails', $cf->id)
            ->assertDontSee('data-sp="doc-details"', false);
    }

    public function test_purchase_invoice_eye_shows_paid_and_remaining(): void
    {
        $this->companyUser('FR');
        $f = Fournisseur::create(['name' => 'Tubes & Profilés']);
        $fa = FactureAchat::create(['fournisseur_id' => $f->id, 'numero' => 'FA-00001', 'numero_fournisseur' => '2026-1187', 'date' => now(), 'due_date' => now()->addDays(30),
            'tva_rate' => 20, 'remise_type' => 'percent', 'remise_value' => 0, 'total_ht' => 100, 'total_ttc' => 120, 'montant_paye' => 20, 'status' => 'partielle']);
        $fa->items()->create(['product_id' => $this->product('Tube carré')->id, 'quantity' => 5, 'unit_price' => 20, 'total' => 100]);

        Livewire::test(\App\Livewire\FacturesAchat\Index::class)
            ->call('toggleDetails', $fa->id)
            ->assertSee('Tube carré')->assertSee('2026-1187')->assertSee('Déjà payé')->assertSee('Reste à payer');
    }

    public function test_details_of_another_company_are_never_loaded(): void
    {
        $this->companyUser('FR');
        $f = Fournisseur::create(['name' => 'Fournisseur secret']);
        $cf = CommandeFournisseur::create(['fournisseur_id' => $f->id, 'numero' => 'CF-00009', 'date' => now(), 'status' => 'draft', 'total' => 12, 'total_ht' => 10, 'tva_rate' => 20, 'remise_type' => 'percent', 'remise_value' => 0]);
        $cf->items()->create(['product_id' => $this->product('Produit secret')->id, 'quantity' => 1, 'unit_price' => 10, 'total' => 10]);

        $this->companyUser('MA');
        Livewire::test(\App\Livewire\CommandeFournisseurs\Index::class)
            ->call('toggleDetails', $cf->id)
            ->assertDontSee('Produit secret')->assertDontSee('Fournisseur secret');
    }
}
