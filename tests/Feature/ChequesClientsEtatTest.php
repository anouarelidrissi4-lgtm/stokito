<?php

namespace Tests\Feature;

use App\Livewire\ChequesClients\Index;
use App\Models\ReglementClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** État des chèques clients for a chosen due date (2026-12-08). */
class ChequesClientsEtatTest extends TestCase
{
    use RefreshDatabase;

    private function cheque(int $client, string $numero, string $echeance, float $montant, ?string $encaisse = null): void
    {
        ReglementClient::create(['client_id' => $client, 'mode' => 'cheque', 'numero_cheque' => $numero, 'montant' => $montant,
            'date' => '2026-11-01', 'date_echeance' => $echeance, 'encaisse_le' => $encaisse]);
    }

    public function test_a_chosen_date_shows_every_state_of_that_period(): void
    {
        $this->companyUser('MA');
        $c = $this->client('Amal');
        $this->cheque($c->id, 'AAA111', '2027-01-10', 100);
        $this->cheque($c->id, 'BBB222', '2027-01-10', 200, '2026-12-01');
        $this->cheque($c->id, 'CCC333', '2027-02-20', 400);

        Livewire::test(Index::class)->set('from', '2027-01-10')->set('to', '2027-01-10')
            ->assertSet('statut', 'tous')
            ->assertViewHas('stats', fn ($s) => $s['tous'] === [2, 300.0] && $s['attente'] === [1, 100.0] && $s['encaisses'] === [1, 200.0])
            ->assertSee('AAA111')->assertSee('BBB222')->assertDontSee('CCC333')
            ->call('resetDates')->assertSee('CCC333');

        $data = Index::pdfData('', '2027-01-10', '2027-01-10', 'tous');
        $this->assertSame(['AAA111', 'BBB222'], $data['cheques']->pluck('numero_cheque')->all());
        $this->get(route('cheques-clients.pdf', ['du' => '2027-01-10', 'au' => '2027-01-10', 'voir' => 'tous']))
            ->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_the_pdf_shows_the_days_left_before_the_due_date(): void
    {
        $this->companyUser('MA');
        $c = $this->client('Amal');
        $this->cheque($c->id, 'DAY555', now()->addDays(5)->format('Y-m-d'), 100);
        $this->cheque($c->id, 'LATE666', now()->subDays(3)->format('Y-m-d'), 100);

        $data = Index::pdfData('', '', '', 'attente');
        $html = view('pdf.cheques-clients', $data + ['societe' => \App\Models\Societe::current()])->render();
        $this->assertStringContainsString('Jours restants', $html);
        $this->assertStringContainsString('5 j', $html);
        $this->assertStringContainsString('Retard 3 j', $html);
    }
}
