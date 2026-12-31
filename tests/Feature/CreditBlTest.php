<?php

namespace Tests\Feature;

use App\Models\BonLivraison;
use App\Models\Client;
use App\Models\Facture;
use App\Models\ReglementClient;
use App\Models\Societe;
use App\Support\DocumentPdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** The customer's credit printed on each delivery note (option in Ma Société). */
class CreditBlTest extends TestCase
{
    use RefreshDatabase;

    private function bl(Client $c, float $total, string $numero): BonLivraison
    {
        $this->travel(1)->hours();

        return BonLivraison::create(['client_id' => $c->id, 'numero' => $numero, 'date' => now()->toDateString(), 'show_prices' => true,
            'status' => 'delivered', 'total_ht' => $total, 'total' => $total, 'tva_rate' => 0, 'sans_tva' => true]);
    }

    private function paie(Client $c, float $montant, ?BonLivraison $bl = null): void
    {
        $this->travel(1)->hours();
        ReglementClient::create(['client_id' => $c->id, 'bon_livraison_id' => $bl?->id, 'montant' => $montant, 'date' => now()->toDateString(), 'mode' => 'especes']);
    }

    private function activer(): void
    {
        Societe::current()->update(['show_credit_bl' => true]);
    }

    private function printed(BonLivraison $bl, bool $sansPrix = false): string
    {
        return view('pdf.document', ['societe' => Societe::current()] + DocumentPdf::bonLivraisonData($bl->fresh(), $sansPrix))->render();
    }

    public function test_each_note_carries_the_credit_of_its_time_and_the_notes_chain(): void
    {
        $this->companyUser('MA');
        $this->activer();
        $c = $this->client('Vendeur Hamza');
        $c->update(['solde_ouverture' => 500]);

        $a = $this->bl($c, 1000, 'BL-1');
        $this->paie($c, 300, $a);
        $b = $this->bl($c, 2000, 'BL-2');
        $this->paie($c, 700);          // a payment on the account, not on one note
        $d = $this->bl($c, 500, 'BL-3');

        $this->assertEquals(['ancien' => 500, 'bon' => 1000, 'verse' => 300, 'nouveau' => 1200], $c->creditSurBl($a->fresh()));
        $this->assertEquals(['ancien' => 1200, 'bon' => 2000, 'verse' => 700, 'nouveau' => 2500], $c->creditSurBl($b->fresh()));
        $this->assertEquals(['ancien' => 2500, 'bon' => 500, 'verse' => 0, 'nouveau' => 3000], $c->creditSurBl($d->fresh()));
        $this->assertEquals(3000, $c->solde());

        // invoicing an older note does not move any figure
        $this->travel(1)->hours();
        Facture::create(['client_id' => $c->id, 'bon_livraison_id' => $b->id, 'numero' => 'F-1', 'date' => now()->toDateString(),
            'total_ht' => 2000, 'total_ttc' => 2000, 'tva_rate' => 0, 'montant_paye' => 0, 'status' => 'unpaid']);
        $this->assertEquals(['ancien' => 500, 'bon' => 1000, 'verse' => 300, 'nouveau' => 1200], $c->creditSurBl($a->fresh()));
        $this->assertEquals(['ancien' => 2500, 'bon' => 500, 'verse' => 0, 'nouveau' => 3000], $c->creditSurBl($d->fresh()));

        $html = $this->printed($d);
        $this->assertStringContainsString('Ancien crédit', $html);
        $this->assertStringContainsString('Nouveau crédit', $html);
        $this->assertStringContainsString(\App\Support\Fmt::money(3000), $html);
    }

    public function test_nothing_is_printed_when_off_without_prices_or_without_client(): void
    {
        $this->companyUser('MA');
        $c = $this->client('Vendeur Samir');
        $a = $this->bl($c, 1000, 'BL-1');
        $this->assertStringNotContainsString('Ancien crédit', $this->printed($a));

        $this->activer();
        $this->assertStringContainsString('Ancien crédit', $this->printed($a));
        $this->assertStringNotContainsString('Ancien crédit', $this->printed($a, true));

        $anonyme = $this->bl(Client::find(Client::comptoirId()), 80, 'BL-2');
        $this->assertStringNotContainsString('Ancien crédit', $this->printed($anonyme));
    }

    public function test_the_form_shows_the_credit_of_the_chosen_client(): void
    {
        $this->companyUser('MA');
        $c = $this->client('Vendeur Hamza');
        $c->update(['solde_ouverture' => 1234]);
        $form = \App\Livewire\BonLivraisons\Form::class;

        Livewire::test($form)->set('client_id', $c->id)->assertDontSee('Crédit du client');
        $this->activer();
        Livewire::test($form)->assertDontSee('Crédit du client')->set('client_id', $c->id)
            ->assertSee('Crédit du client')->assertSee(\App\Support\Fmt::money(1234));
    }

    public function test_ma_societe_switches_it_on(): void
    {
        $this->companyUser('MA');

        Livewire::test(\App\Livewire\Societe\Edit::class)->assertSee('Afficher le crédit du client')
            ->set('name', 'Distribution Test')->set('show_credit_bl', true)->call('save')->assertHasNoErrors();
        $this->assertTrue(Societe::current()->fresh()->show_credit_bl);
    }
}
