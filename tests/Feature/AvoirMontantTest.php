<?php

namespace Tests\Feature;

use App\Livewire\AvoirsClients\Index;
use App\Models\AvoirClient;
use App\Models\Facture;
use App\Support\StockSync;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AvoirMontantTest extends TestCase
{
    use RefreshDatabase;

    private $client;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-05 10:00:00');
        $this->companyUser();
        $this->client = $this->client();
    }

    /** @param array $lignes [quantity, unit price HT, VAT rate, line discount %] */
    private function facture(array $lignes, float $remise = 0): array
    {
        $f = Facture::create(['client_id' => $this->client->id, 'numero' => 'FAC-'.uniqid(), 'date' => now(), 'status' => 'envoyee',
            'tva_rate' => 20, 'remise_type' => 'percent', 'remise_value' => $remise]);
        $ids = [];
        foreach ($lignes as [$q, $pu, $tva, $rl]) {
            $p = $this->product('MT'.uniqid(), 100);
            $f->items()->create(['product_id' => $p->id, 'quantity' => $q, 'unit_price' => $pu, 'tva_rate' => $tva,
                'remise_type' => 'percent', 'remise_value' => $rl, 'total' => round($q * $pu * (1 - $rl / 100), 2)]);
            $ids[] = $p->id;
        }
        $f->recalculateTotals();
        StockSync::facture($f->fresh());

        return [$f->fresh(), $ids];
    }

    private function form(Facture $f, array $retour)
    {
        $c = Livewire::test(Index::class)->call('create')->set('client_id', $this->client->id)->set('facture_id', $f->id)->set('retour_stock', true);
        foreach ($retour as $id => $q) {
            $c->set('retour.'.$id, $q);
        }

        return $c->call('calculerMontant');
    }

    public function test_amount_follows_line_and_document_discounts(): void
    {
        [$f, [$a]] = $this->facture([[10, 10, 20, 10]], 10);   // 90 HT, 81 after the document discount, 97.20 TTC
        $this->assertEquals(97.2, (float) $f->total_ttc);

        $this->form($f, [$a => 5])->assertHasNoErrors()->assertSet('montant', 48.6)->assertSee('Montant TTC calculé')
            ->call('save')->assertHasNoErrors();
        $this->assertEquals(48.6, (float) AvoirClient::firstOrFail()->montant);

        $this->form($f, [$a => 5])->assertSet('montant', 48.6);   // the rest
    }

    public function test_two_rates_set_the_rate_or_ask_for_one_credit_note_per_rate(): void
    {
        [$f, [$a, $b]] = $this->facture([[2, 100, 20, 0], [4, 50, 10, 0]]);   // 240 + 220

        $this->form($f, [$a => 1])->assertHasNoErrors()->assertSet('montant', 120.0)->assertSet('tva_rate', '20')
            ->call('save')->assertHasNoErrors();
        AvoirClient::firstOrFail()->delete();

        $this->form($f, [$a => 1, $b => 1])->assertHasErrors('retour')->assertSet('montant', 0);

        $this->form($f, [$a => 2, $b => 4])->assertHasNoErrors()->assertSet('montant', 460.0)->assertSet('tva_rate', '');
    }

    public function test_amount_never_goes_over_what_is_left_to_credit(): void
    {
        [$f, [$a]] = $this->facture([[10, 10, 20, 0]]);   // 120
        Livewire::test(Index::class)->call('create')->set('client_id', $this->client->id)->set('facture_id', $f->id)
            ->set('montant', 100)->call('save')->assertHasNoErrors();

        $this->form($f, [$a => 5])->assertHasNoErrors()->assertSet('montant', 20.0)->assertSee('limité');
    }

    public function test_needs_a_quantity(): void
    {
        [$f] = $this->facture([[10, 10, 20, 0]]);
        $this->form($f, [])->assertHasErrors('retour')->assertSet('montant', 0);
    }
}
