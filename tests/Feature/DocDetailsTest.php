<?php

namespace Tests\Feature;

use App\Models\BonLivraison;
use App\Models\Devis;
use App\Models\Facture;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Eye button of the sales lists: details of the document open under its row (2026-11-28). */
class DocDetailsTest extends TestCase
{
    use RefreshDatabase;

    public function test_eye_opens_and_closes_the_bl_details_in_place(): void
    {
        $this->companyUser('FR');
        $client = $this->client('Martin Dupont');
        $p = $this->product('Cornière 25');
        $bl = BonLivraison::create(['client_id' => $client->id, 'numero' => 'BL-00001', 'date' => now(), 'show_prices' => true, 'status' => 'delivered',
            'tva_rate' => 20, 'remise_type' => 'percent', 'remise_value' => 0, 'total' => 120, 'total_ht' => 100]);
        $bl->items()->create(['product_id' => $p->id, 'quantity' => 2, 'unit_price' => 50, 'tva_rate' => 20, 'total' => 100]);

        Livewire::test(\App\Livewire\BonLivraisons\Index::class)
            ->assertDontSee('data-sp="doc-details"', false)   // closed by default: no lines shown (the product filter holds the names)
            ->call('toggleDetails', $bl->id)
            ->assertSee('Cornière 25')->assertSee('Total TTC')   // opened under the row, no page change
            ->call('toggleDetails', $bl->id)
            ->assertDontSee('data-sp="doc-details"', false);
    }

    public function test_details_of_another_company_are_never_loaded(): void
    {
        $this->companyUser('FR');
        $mine = $this->client('Martin');
        $other = BonLivraison::create(['client_id' => $mine->id, 'numero' => 'BL-00009', 'date' => now(), 'show_prices' => true, 'status' => 'draft',
            'tva_rate' => 20, 'remise_type' => 'percent', 'remise_value' => 0, 'total' => 12, 'total_ht' => 10]);
        $other->items()->create(['product_id' => $this->product('Secret produit')->id, 'quantity' => 1, 'unit_price' => 10, 'tva_rate' => 20, 'total' => 10]);

        $this->companyUser('MA');                                 // second company logs in
        Livewire::test(\App\Livewire\BonLivraisons\Index::class)
            ->call('toggleDetails', $other->id)
            ->assertDontSee('Secret produit');
    }

    public function test_devis_and_factures_lists_have_the_eye_too(): void
    {
        $this->companyUser('FR');
        $c = $this->client('Martin');
        $d = Devis::create(['client_id' => $c->id, 'numero' => 'DEV-00001', 'date' => now(), 'status' => 'sent', 'tva_rate' => 20, 'total_ht' => 100, 'total_ttc' => 120, 'remise_type' => 'percent', 'remise_value' => 0]);
        $d->items()->create(['product_id' => $this->product('Pièce devis')->id, 'quantity' => 1, 'unit_price' => 100, 'tva_rate' => 20, 'total' => 100]);
        $f = Facture::create(['client_id' => $c->id, 'numero' => 'FAC-00001', 'date' => now(), 'due_date' => now()->addDays(30), 'tva_rate' => 20, 'status' => 'envoyee',
            'remise_type' => 'percent', 'remise_value' => 0, 'total_ht' => 100, 'total_ttc' => 120, 'montant_paye' => 0]);
        $f->items()->create(['product_id' => $this->product('Pièce facture')->id, 'quantity' => 1, 'unit_price' => 100, 'tva_rate' => 20, 'total' => 100]);

        Livewire::test(\App\Livewire\Devis\Index::class)->call('toggleDetails', $d->id)->assertSee('Pièce devis');
        Livewire::test(\App\Livewire\Factures\Index::class)->call('toggleDetails', $f->id)->assertSee('Pièce facture')->assertSee('Déjà payé');
    }
}
