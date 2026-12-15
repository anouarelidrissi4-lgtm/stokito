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

    private function bl($c, string $num, string $date, float $total): BonLivraison
    {
        return BonLivraison::create(['client_id' => $c->id, 'numero' => $num, 'date' => $date, 'status' => 'delivered', 'tva_rate' => 20,
            'remise_type' => 'percent', 'remise_value' => 0, 'show_prices' => true, 'total' => $total]);
    }

    public function test_an_amount_bigger_than_the_chosen_bl_is_split_on_the_next_unpaid_ones(): void
    {
        $this->companyUser('MA');
        $c = $this->client();
        $old = $this->bl($c, 'BL-S1', '2026-01-01', 300);
        $mid = $this->bl($c, 'BL-S2', '2026-02-01', 400);
        $new = $this->bl($c, 'BL-S3', '2026-03-01', 500);

        Livewire::test(Index::class)->call('create')->set('client_id', $c->id)->set('document', 'bl:'.$mid->id)->set('montant', 1000)
            ->assertSee('répartir sur les autres', false)->call('save')->assertHasNoErrors();

        // chosen BL first (400), then oldest (300), then the next (300 of 500)
        $this->assertSame(400.0, (float) ReglementClient::where('bon_livraison_id', $mid->id)->sum('montant'));
        $this->assertSame(300.0, (float) ReglementClient::where('bon_livraison_id', $old->id)->sum('montant'));
        $this->assertSame(300.0, (float) ReglementClient::where('bon_livraison_id', $new->id)->sum('montant'));
        $this->assertSame(1000.0, (float) ReglementClient::sum('montant'));
    }

    public function test_split_can_be_switched_off_and_cheques_are_never_split(): void
    {
        $this->companyUser('MA');
        $c = $this->client();
        $a = $this->bl($c, 'BL-N1', '2026-01-01', 300);
        $this->bl($c, 'BL-N2', '2026-02-01', 400);

        Livewire::test(Index::class)->call('create')->set('client_id', $c->id)->set('document', 'bl:'.$a->id)->set('montant', 600)->set('repartir', false)->call('save');
        $this->assertSame(1, ReglementClient::count());
        $this->assertSame(600.0, (float) ReglementClient::first()->montant);

        ReglementClient::query()->delete();
        Livewire::test(Index::class)->call('create')->set('client_id', $c->id)->set('mode', 'cheque')->set('document', 'bl:'.$a->id)->set('montant', 600)
            ->assertDontSee('répartir sur les autres', false)->set('numero_cheque', '123')->call('save');
        $this->assertSame(1, ReglementClient::count());
    }

    public function test_what_is_left_after_all_the_unpaid_documents_stays_on_the_account(): void
    {
        $this->companyUser('MA');
        $c = $this->client();
        $a = $this->bl($c, 'BL-R1', '2026-01-01', 300);
        $this->bl($c, 'BL-R2', '2026-02-01', 200);

        Livewire::test(Index::class)->call('create')->set('client_id', $c->id)->set('document', 'bl:'.$a->id)->set('montant', 700)->call('save');
        $this->assertSame(3, ReglementClient::count());
        $this->assertSame(200.0, (float) ReglementClient::whereNull('bon_livraison_id')->whereNull('facture_id')->sum('montant'));
    }
}
