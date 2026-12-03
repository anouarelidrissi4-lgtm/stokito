<?php

namespace Tests\Feature;

use App\Livewire\AvoirsClients\Index;
use App\Models\AvoirClient;
use App\Models\Client;
use App\Models\Facture;
use App\Support\AvoirDocument;
use App\Support\DocumentPdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AvoirPdfTest extends TestCase
{
    use RefreshDatabase;

    /** An invoice of 100 HT at 20 % (+ 200 HT at 10 % when $two): 120 or 340 TTC. */
    private function facture(Client $client, bool $two = false, string $numero = 'FAC-00001'): Facture
    {
        $f = Facture::create(['client_id' => $client->id, 'numero' => $numero, 'date' => now(), 'status' => 'envoyee',
            'tva_rate' => 20, 'remise_type' => 'percent', 'remise_value' => 0]);
        $p = $this->product('AV'.uniqid());
        $f->items()->create(['product_id' => $p->id, 'quantity' => 1, 'unit_price' => 100, 'tva_rate' => 20, 'remise_type' => 'percent', 'remise_value' => 0, 'total' => 100]);
        if ($two) {
            $f->items()->create(['product_id' => $p->id, 'quantity' => 1, 'unit_price' => 200, 'tva_rate' => 10, 'remise_type' => 'percent', 'remise_value' => 0, 'total' => 200]);
        }
        $f->recalculateTotals();

        return $f->fresh();
    }

    private function form(Client $client, ?Facture $f, $montant)
    {
        return Livewire::test(Index::class)->call('create')->set('client_id', $client->id)
            ->set('facture_id', $f?->id)->set('montant', $montant)->set('motif', 'Retour marchandise');
    }

    public function test_full_credit_note_keeps_the_invoice_vat_breakdown_and_prints(): void
    {
        $this->companyUser();
        $client = $this->client();
        $f = $this->facture($client, true);
        $this->assertEquals(340, (float) $f->total_ttc);

        $this->form($client, $f, 0)->call('reprendreFacture')->assertSet('montant', 340.0)->call('save')->assertHasNoErrors();

        $a = AvoirClient::firstOrFail();
        $lines = AvoirDocument::lines($a);
        $this->assertCount(2, $lines);
        $this->assertEquals(300, array_sum(array_column($lines, 'base')));
        $this->assertEquals(40, array_sum(array_column($lines, 'tva')));
        $this->assertEquals('payee', $f->fresh()->status);

        $data = DocumentPdf::avoirData($a, $lines);
        $this->assertSame('Avoir', $data['title']);
        $this->assertStringContainsString('FAC-00001', $data['objet']);
        $html = view('pdf.document', ['societe' => \App\Models\Societe::current()] + $data)->render();
        $this->assertStringContainsString('Arrêté le présent avoir', $html);

        $this->get(route('avoirs-clients.pdf', $a->id))->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_partial_credit_note_splits_the_amount_with_the_single_rate(): void
    {
        $this->companyUser();
        $client = $this->client();
        $f = $this->facture($client);

        $this->form($client, $f, 60)->call('save')->assertHasNoErrors();

        $lines = AvoirDocument::lines(AvoirClient::firstOrFail());
        $this->assertEquals([['rate' => 20.0, 'base' => 50.0, 'tva' => 10.0]], $lines);
    }

    public function test_a_partial_credit_on_two_rates_needs_the_rate(): void
    {
        $this->companyUser();
        $client = $this->client();
        $f = $this->facture($client, true);

        $this->form($client, $f, 110)->call('save')->assertHasErrors('tva_rate');
        $this->assertSame(0, AvoirClient::count());

        $this->form($client, $f, 110)->set('tva_rate', '10')->call('save')->assertHasNoErrors();
        $this->assertEquals([['rate' => 10.0, 'base' => 100.0, 'tva' => 10.0]], AvoirDocument::lines(AvoirClient::firstOrFail()));
    }

    public function test_cannot_credit_more_than_the_invoice_nor_another_clients_invoice(): void
    {
        $this->companyUser();
        $client = $this->client();
        $other = $this->client('Autre');
        $f = $this->facture($client);

        $this->form($client, $f, 100)->call('save')->assertHasNoErrors();
        $this->form($client, $f, 30)->call('save')->assertHasErrors('montant');   // only 20 left
        $this->form($other, $f, 10)->call('save')->assertHasErrors('facture_id');
        $this->assertSame(1, AvoirClient::count());
    }

    public function test_deleting_the_credit_note_reopens_the_invoice(): void
    {
        $this->companyUser();
        $client = $this->client();
        $f = $this->facture($client);
        $this->form($client, $f, 120)->call('save');
        $this->assertEquals('payee', $f->fresh()->status);

        Livewire::test(Index::class)->call('delete', AvoirClient::firstOrFail()->id);

        $this->assertEquals('envoyee', $f->fresh()->status);
    }

    public function test_no_pdf_without_invoice_or_for_another_company(): void
    {
        $this->companyUser();
        $client = $this->client();
        $this->form($client, null, 10)->call('save')->assertHasNoErrors();
        $a = AvoirClient::firstOrFail();
        $this->get(route('avoirs-clients.pdf', $a->id))->assertNotFound();

        $f = $this->facture($client);
        $this->form($client, $f, 10)->call('save');
        $linked = AvoirClient::whereNotNull('facture_id')->firstOrFail();

        \App\Models\Societe::flushCurrent();
        $this->companyUser();
        $this->get(route('avoirs-clients.pdf', $linked->id))->assertNotFound();
    }
}
