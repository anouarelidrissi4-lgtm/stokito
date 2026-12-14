<?php

namespace Tests\Feature;

use App\Livewire\ReglementsClients\Index;
use App\Models\BonLivraison;
use App\Models\ReglementClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ReglementDocumentTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_form_lists_documents_with_total_paid_and_left_and_links_the_choice(): void
    {
        $this->companyUser('MA');
        $c = $this->client();
        $bl = BonLivraison::create(['client_id' => $c->id, 'numero' => 'BL-REG1', 'date' => now(), 'status' => 'delivered', 'tva_rate' => 20,
            'remise_type' => 'percent', 'remise_value' => 0, 'show_prices' => true, 'total' => 500]);
        ReglementClient::create(['client_id' => $c->id, 'bon_livraison_id' => $bl->id, 'montant' => 200, 'date' => now(), 'mode' => 'especes']);
        $paye = BonLivraison::create(['client_id' => $c->id, 'numero' => 'BL-REG2', 'date' => now(), 'status' => 'delivered', 'tva_rate' => 20,
            'remise_type' => 'percent', 'remise_value' => 0, 'show_prices' => true, 'total' => 100]);
        ReglementClient::create(['client_id' => $c->id, 'bon_livraison_id' => $paye->id, 'montant' => 100, 'date' => now(), 'mode' => 'especes']);

        $t = Livewire::test(Index::class)->call('create')->set('client_id', $c->id)
            ->assertSee('BL-REG1')->assertSee('Reste 300,00', false)->assertSee('Total 500,00', false)->assertDontSee('BL-REG2 · ', false);
        $t->set('document', 'bl:'.$bl->id)->assertSet('montant', 300.0)->assertSet('bon_livraison_id', $bl->id)->call('save')->assertHasNoErrors();

        $this->assertSame(2, ReglementClient::where('bon_livraison_id', $bl->id)->count());
        $this->assertSame(0.0, $bl->fresh()->resteAPayer());
    }
}
