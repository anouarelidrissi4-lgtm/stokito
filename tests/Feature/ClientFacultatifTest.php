<?php

namespace Tests\Feature;

use App\Models\BonLivraison;
use App\Models\Client;
use App\Models\Devis;
use App\Models\Facture;
use App\Models\Societe;
use App\Support\DocumentPdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** The client stays compulsory on facture, BL and devis, unless « Sans client » is ticked. */
class ClientFacultatifTest extends TestCase
{
    use RefreshDatabase;

    private const FORMS = [\App\Livewire\Factures\Form::class, \App\Livewire\BonLivraisons\Form::class, \App\Livewire\Devis\Form::class];

    private function filled(string $form, int $productId)
    {
        return Livewire::test($form)
            ->set('items.0.product_id', $productId)->set('items.0.quantity', 2)->set('items.0.unit_price', 10);
    }

    private function printed(array $data): string
    {
        return view('pdf.document', ['societe' => Societe::current()] + $data)->render();
    }

    public function test_the_client_stays_compulsory_when_the_box_is_not_ticked(): void
    {
        $this->companyUser('MA');
        $p = $this->product('A1');

        foreach (self::FORMS as $form) {
            $this->filled($form, $p->id)->assertSee('Sans client')->call('save')->assertHasErrors('client_id');
        }
        $this->assertSame(0, Client::count() + Facture::count() + BonLivraison::count() + Devis::count());
    }

    public function test_ticked_documents_are_saved_and_printed_without_a_client(): void
    {
        $this->companyUser('MA');
        $p = $this->product('A1');

        $this->filled(\App\Livewire\Factures\Form::class, $p->id)->set('sans_client', true)
            ->assertSee('Cette facture sortira sans client.')->call('save')->assertHasNoErrors();
        $this->filled(\App\Livewire\BonLivraisons\Form::class, $p->id)->set('sans_client', true)
            ->assertSee('Ce bon sortira sans client.')->call('save')->assertHasNoErrors();
        $this->filled(\App\Livewire\Devis\Form::class, $p->id)->set('sans_client', true)
            ->assertSee('Ce devis sortira sans client.')->call('save')->assertHasNoErrors();

        $comptoir = Client::sole();
        $this->assertSame($comptoir->id, Facture::sole()->client_id);
        $this->assertSame($comptoir->id, BonLivraison::sole()->client_id);
        $this->assertSame($comptoir->id, Devis::sole()->client_id);

        foreach ([DocumentPdf::factureData(Facture::sole()), DocumentPdf::devisData(Devis::sole())] as $data) {
            $this->assertNull($data['party']);
            $this->assertStringNotContainsString(Client::COMPTOIR, $this->printed($data));
        }

        // reopened: still ticked; unticking asks for a client again
        Livewire::test(\App\Livewire\Factures\Form::class, ['factureId' => Facture::sole()->id])
            ->assertSet('sans_client', true)
            ->set('sans_client', false)->assertSet('client_id', '')
            ->call('save')->assertHasErrors('client_id');
    }

    public function test_a_chosen_client_is_kept_and_printed(): void
    {
        $this->companyUser('MA');
        $p = $this->product('A1');
        $c = $this->client('Anoir');

        $this->filled(\App\Livewire\Factures\Form::class, $p->id)->assertSet('sans_client', false)
            ->set('client_id', $c->id)->call('save')->assertHasNoErrors();

        $this->assertSame($c->id, Facture::sole()->client_id);
        $this->assertSame(1, Client::count());
        $this->assertStringContainsString('Anoir', $this->printed(DocumentPdf::factureData(Facture::sole())));
    }
}
