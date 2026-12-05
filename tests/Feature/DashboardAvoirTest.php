<?php

namespace Tests\Feature;

use App\Livewire\AvoirsClients\Index as Avoirs;
use App\Models\AvoirClient;
use App\Models\Client;
use App\Models\Facture;
use App\Models\Product;
use App\Support\CopilotTools;
use App\Support\Fmt;
use App\Support\StockSync;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardAvoirTest extends TestCase
{
    use RefreshDatabase;

    private Client $c;

    private Product $p;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-15 10:00:00');
        $this->companyUser();
        $this->c = $this->client();
        $this->p = $this->product('DA1', 100, 5);
    }

    /** 10 x 100 HT at 20 % = 1 200 TTC, purchase cost 50 */
    private function facture(array $extra = []): Facture
    {
        $f = Facture::create(array_merge(['client_id' => $this->c->id, 'numero' => 'FAC-'.uniqid(), 'date' => now(), 'status' => 'envoyee',
            'tva_rate' => 20, 'remise_type' => 'percent', 'remise_value' => 0], $extra));
        $f->items()->create(['product_id' => $this->p->id, 'quantity' => 10, 'unit_price' => 100, 'tva_rate' => 20, 'remise_type' => 'percent', 'remise_value' => 0, 'total' => 1000]);
        $f->recalculateTotals();
        StockSync::facture($f->fresh());

        return $f->fresh();
    }

    private function dash(): array
    {
        $r = $this->get(route('dashboard'))->assertOk();

        return [
            'ca' => (float) $r->viewData('caMois'), 'marge' => (float) $r->viewData('margeMois'), 'tva' => (float) $r->viewData('tvaMois'),
            'impayes' => (float) $r->viewData('totalImpayes'), 'client' => (float) ($r->viewData('topClients')[0]['ca'] ?? 0),
            'mois' => (float) collect($r->viewData('months'))->last()['total'],
        ];
    }

    public function test_a_credit_note_lowers_every_sales_figure(): void
    {
        $f = $this->facture();
        $this->assertEquals(['ca' => 1200, 'marge' => 950, 'tva' => 200, 'impayes' => 1200, 'client' => 1200, 'mois' => 1200], $this->dash());

        Livewire::test(Avoirs::class)->call('create')->set('client_id', $this->c->id)->set('facture_id', $f->id)
            ->set('montant', 360)->set('retour_stock', true)->set('retour.'.$this->p->id, 3)->call('save')->assertHasNoErrors();

        // sales 1000 - 300 HT, cost 50 - 15
        $this->assertEquals(['ca' => 840, 'marge' => 665, 'tva' => 140, 'impayes' => 840, 'client' => 840, 'mois' => 840], $this->dash());

        $stats = CopilotTools::stats('mois');
        $this->assertSame(Fmt::money(840), $stats['chiffre_affaires_ttc']);
        $this->assertSame(Fmt::money(700), $stats['chiffre_affaires_ht']);
        $this->assertSame(Fmt::money(840), $stats['meilleurs_clients_ttc'][0]['ca_ttc']);
        $this->assertSame(Fmt::money(840), CopilotTools::impayes()['total_reste']);
    }

    public function test_a_credit_note_counts_in_its_own_month(): void
    {
        $f = $this->facture(['date' => now()->subMonthNoOverflow()]);
        AvoirClient::create(['client_id' => $this->c->id, 'facture_id' => $f->id, 'numero' => 'AVC-1', 'date' => now(), 'montant' => 120]);

        $r = $this->get(route('dashboard'))->assertOk();
        $months = collect($r->viewData('months'))->pluck('total')->map(fn ($v) => (float) $v)->all();

        $this->assertEquals(-120, (float) $r->viewData('caMois'));
        $this->assertEquals(1200, $months[4]);
        $this->assertEquals(-120, $months[5]);
    }
}
