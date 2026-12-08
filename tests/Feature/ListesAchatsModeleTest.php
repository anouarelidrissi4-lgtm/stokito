<?php

namespace Tests\Feature;

use App\Livewire\CommandeFournisseurs\Index as Bons;
use App\Livewire\CommandesClients\Index as Commandes;
use App\Livewire\FacturesAchat\Index as Achats;
use App\Models\CommandeClient;
use App\Models\CommandeFournisseur;
use App\Models\FactureAchat;
use App\Models\Fournisseur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Purchase orders, purchase invoices and customer orders in the model layout (2026-12-08). */
class ListesAchatsModeleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_three_lists_filter_and_open_their_lines(): void
    {
        $this->companyUser('MA');
        $p = $this->product('TUB90', 100, 200, 426);
        $a = Fournisseur::create(['name' => 'Sonasid']);
        $b = Fournisseur::create(['name' => 'Maghreb Steel']);
        $make = fn (string $n, Fournisseur $f) => tap(CommandeFournisseur::create(['numero' => $n, 'fournisseur_id' => $f->id, 'date' => now()->toDateString(), 'status' => 'received', 'total' => 400, 'total_ht' => 400, 'tva_rate' => 0]),
            fn ($c) => $c->items()->create(['product_id' => $p->id, 'quantity' => 2, 'unit_price' => 200, 'total' => 400]));
        $one = $make('CF-A1', $a);
        $make('CF-B2', $b);

        $page = Livewire::test(Bons::class)->assertSee('CF-A1')->assertSee('CF-B2')->assertSee('Reste à payer')->assertSee('Non facturé')->assertSee('Générer facture');
        $page->set('clientId', $a->id)->assertSee('CF-A1')->assertDontSee('CF-B2')->call('resetFilters')->assertSee('CF-B2');
        $page->set('statut', 'draft')->assertDontSee('CF-A1')->set('statut', '');
        $page->set('numero', 'B2')->assertSee('CF-B2')->assertDontSee('CF-A1')->set('numero', '');
        $page->call('toggleDetails', $one->id)->assertSee('data-sp="doc-details"', false);

        FactureAchat::create(['numero' => 'FA-9', 'fournisseur_id' => $a->id, 'date' => now()->toDateString(), 'total_ht' => 400, 'total_ttc' => 400, 'montant_paye' => 100, 'status' => 'partielle', 'tva_rate' => 0]);
        Livewire::test(Achats::class)->assertSee('FA-9')->assertSee('Partielle')->assertSee('Nombre de factures')->set('clientId', $b->id)->assertDontSee('FA-9');

        $c = CommandeClient::create(['numero' => 'CMD-7', 'client_id' => $this->client('Amal')->id, 'date' => now()->toDateString(), 'status' => 'attente', 'total_ht' => 400, 'total' => 400]);
        $c->items()->create(['product_id' => $p->id, 'quantity' => 1, 'unit_price' => 400, 'tva_rate' => 0, 'total' => 400]);
        Livewire::test(Commandes::class)->assertSee('CMD-7')->assertSee('Non livrée')->assertSee('Livrer')
            ->call('toggleDetails', $c->id)->assertSee('data-sp="doc-details"', false)
            ->set('statut', 'livree')->assertDontSee('CMD-7');
    }
}
