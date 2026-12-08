<?php

namespace Tests\Feature;

use App\Livewire\BonLivraisons\Form as BlForm;
use App\Livewire\BonLivraisons\Index as Bls;
use App\Livewire\Devis\Index as DevisList;
use App\Livewire\Factures\Index as Factures;
use App\Models\BonLivraison;
use App\Models\Devis;
use App\Models\Facture;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Quote, delivery note and invoice lists: filters by client, product, number and price list; columns and lines (2026-12-08). */
class ListesVentesFiltresTest extends TestCase
{
    use RefreshDatabase;

    public function test_delivery_notes_are_filtered_and_show_their_lines(): void
    {
        $this->companyUser('MA', ['bons_chargement_enabled' => true]);
        $tube = $this->product('TUB90', 100, 200, 426);
        $fer = $this->product('FER10', 100, 40, 60);
        $a = $this->client('Client Comptoir');
        $b = $this->client('Amal Construction');
        $make = function (string $numero, int $client, $product, bool $gros) {
            $bl = BonLivraison::create(['numero' => $numero, 'client_id' => $client, 'date' => now()->toDateString(), 'status' => 'draft', 'total' => 9585, 'total_ht' => 9585, 'tva_rate' => 0, 'sans_tva' => true, 'show_prices' => true, 'tarif_gros' => $gros]);
            $bl->items()->create(['product_id' => $product->id, 'quantity' => 27, 'unit_price' => 355, 'total' => 9585]);
            \App\Support\Chargement::syncFromBl($bl);

            return $bl;
        };
        $one = $make('BL-A001', $a->id, $tube, false);
        $make('BL-B002', $b->id, $fer, true);

        $page = Livewire::test(Bls::class)->assertSee('BL-A001')->assertSee('BL-B002')
            ->assertSee('Non facturé')->assertSee('Non chargé')->assertSee('Réduction')->assertSee('Générer facture')->assertSee('Bons chargement');
        $page->set('clientId', $a->id)->assertSee('BL-A001')->assertDontSee('BL-B002')->call('resetFilters')->assertSee('BL-B002');
        $page->set('productId', $fer->id)->assertSee('BL-B002')->assertDontSee('BL-A001')->set('productId', '');
        $page->set('tarif', 'gros')->assertSee('BL-B002')->assertDontSee('BL-A001')->set('tarif', '');
        $page->set('numero', 'A001')->assertSee('BL-A001')->assertDontSee('BL-B002')->set('numero', '');
        $page->call('toggleDetails', $one->id)->assertSee('data-sp="doc-details"', false)->assertSee('Chargement');

        // the printed list takes the same filters
        $this->get(route('bon-livraisons.print', ['tarif' => 'gros']))->assertOk()->assertSee('BL-B002')->assertDontSee('BL-A001');
    }

    public function test_the_price_list_is_kept_from_the_form_to_the_invoice(): void
    {
        $this->companyUser('MA');
        $p = $this->product('FER10', 100, 40, 60);
        $c = $this->client('Amal');

        Livewire::test(BlForm::class)->set('tarif_gros', true)->set('client_id', $c->id)->set('items.0.product_id', $p->id)->set('items.0.quantity', 2)->call('save')->assertHasNoErrors();
        $bl = BonLivraison::first();
        $this->assertTrue($bl->tarif_gros);
        Livewire::test(\App\Livewire\Factures\Form::class, ['blId' => $bl->id])->assertSet('tarif_gros', true);
        Livewire::test(BlForm::class, ['bonLivraisonId' => $bl->id])->assertSet('tarif_gros', true);
    }

    public function test_quotes_and_invoices_open_with_the_new_columns(): void
    {
        $this->companyUser('MA');
        $c = $this->client('Amal');
        Devis::create(['numero' => 'DEV-9001', 'client_id' => $c->id, 'date' => now()->toDateString(), 'status' => 'draft', 'total_ht' => 10, 'total_ttc' => 12, 'tva_rate' => 20]);
        Facture::create(['numero' => 'FAC-9001', 'client_id' => $c->id, 'date' => now()->toDateString(), 'status' => 'brouillon', 'total_ht' => 10, 'total_ttc' => 12, 'tva_rate' => 20, 'montant_paye' => 0]);

        Livewire::test(DevisList::class)->assertSee('DEV-9001')->assertSee('Tarif')->assertSee('Pas de BL')->assertSee('Non facturé')->set('clientId', $c->id)->assertSee('DEV-9001');
        Livewire::test(Factures::class)->assertSee('FAC-9001')->assertSee('Reste à payer')->set('numero', 'zzz')->assertDontSee('FAC-9001');
    }
}
