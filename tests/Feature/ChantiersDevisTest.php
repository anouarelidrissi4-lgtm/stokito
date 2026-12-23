<?php

namespace Tests\Feature;

use App\Livewire\Devis\Form as DevisForm;
use App\Livewire\Factures\Form as FactureForm;
use App\Models\Chantier;
use App\Models\Devis;
use App\Models\Facture;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** A quote can be tagged with a chantier, and the invoice made from it keeps the tag (2026-12-23). */
class ChantiersDevisTest extends TestCase
{
    use RefreshDatabase;

    private function saveDevis($chantierId)
    {
        $client = $this->client('Client Chantier');
        $p = $this->product('TUB-20', 10, 10, 24);

        return Livewire::test(DevisForm::class)->set('avecTva', true)->set('client_id', $client->id)->set('items.0.product_id', $p->id)->set('items.0.quantity', 2)
            ->set('chantier_id', $chantierId)->call('save')->assertHasNoErrors();
    }

    public function test_a_quote_is_tagged_with_a_chantier_and_reloads_it(): void
    {
        $this->companyUser('MA');
        $c = Chantier::create(['nom' => 'Villa Test', 'statut' => 'en_cours']);
        $this->saveDevis($c->id);
        $d = Devis::first();
        $this->assertSame($c->id, $d->chantier_id);
        Livewire::test(DevisForm::class, ['devisId' => $d->id])->assertSet('chantier_id', $c->id)->assertSee('Villa Test');
    }

    public function test_a_chantier_of_another_company_is_ignored(): void
    {
        $this->companyUser('MA');
        $other = Chantier::create(['nom' => 'Chez les autres', 'statut' => 'en_cours']);
        $this->companyUser('MA');
        $this->saveDevis($other->id);
        $this->assertNull(Devis::first()->chantier_id);
    }

    public function test_the_invoice_made_from_the_quote_keeps_the_chantier(): void
    {
        $this->companyUser('MA');
        $c = Chantier::create(['nom' => 'Villa Test', 'statut' => 'en_cours']);
        $this->saveDevis($c->id);
        $d = Devis::first();
        Livewire::withQueryParams(['devis' => $d->id])->test(FactureForm::class)->assertSet('chantier_id', $c->id)->call('save')->assertHasNoErrors();
        $this->assertSame($c->id, Facture::latest('id')->first()->chantier_id);
    }

    public function test_the_select_is_hidden_when_the_company_has_no_chantier(): void
    {
        $this->companyUser('MA');
        Livewire::test(DevisForm::class)->assertDontSee('— Aucun chantier —');
        Chantier::create(['nom' => 'Villa Test', 'statut' => 'en_cours']);
        Livewire::test(DevisForm::class)->assertSee('— Aucun chantier —');
    }
}
