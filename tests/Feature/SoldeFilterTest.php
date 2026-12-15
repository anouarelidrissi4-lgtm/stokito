<?php

namespace Tests\Feature;

use App\Livewire\ClientReports\Index as ClientReports;
use App\Livewire\FournisseurReports\Index as FournisseurReports;
use App\Models\Client;
use App\Models\CommandeFournisseur;
use App\Models\Fournisseur;
use App\Models\ReglementClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** « Tout / Débiteurs / Créditeurs » on the balance lists (2026-12-15). */
class SoldeFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_clients_balances_filter_debtors_and_creditors(): void
    {
        $this->companyUser('MA');
        $doit = $this->client('Doit Argent');
        $avance = $this->client('Avance Payee');
        $this->client('Zero Solde');
        \App\Models\Facture::create(['client_id' => $doit->id, 'numero' => 'F-1', 'date' => now(), 'tva_rate' => 20, 'status' => 'envoyee', 'remise_type' => 'percent', 'remise_value' => 0, 'total_ht' => 100, 'total_ttc' => 120, 'montant_paye' => 0]);
        ReglementClient::create(['client_id' => $avance->id, 'montant' => 500, 'date' => now(), 'mode' => 'especes']);

        Livewire::test(ClientReports::class, ['mode' => 'soldes'])
            ->assertSee('Doit Argent')->assertSee('Avance Payee')->assertSee('Zero Solde')
            ->set('solde', 'debiteur')->assertSee('Doit Argent')->assertDontSee('Avance Payee')->assertDontSee('Zero Solde')
            ->set('solde', 'crediteur')->assertSee('Avance Payee')->assertDontSee('Doit Argent')->assertDontSee('Zero Solde');
    }

    public function test_suppliers_balances_filter(): void
    {
        $this->companyUser('MA');
        $nous = Fournisseur::create(['name' => 'Nous Lui Devons']);
        Fournisseur::create(['name' => 'Fournisseur Zero']);
        CommandeFournisseur::create(['fournisseur_id' => $nous->id, 'numero' => 'CF-1', 'date' => now(), 'status' => 'received', 'tva_rate' => 20, 'total' => 300]);

        Livewire::test(FournisseurReports::class)
            ->set('solde', 'crediteur')->assertSee('Nous Lui Devons')->assertDontSee('Fournisseur Zero')
            ->set('solde', 'debiteur')->assertDontSee('Nous Lui Devons')
            ->set('solde', 'tous')->assertSee('Fournisseur Zero');
    }
}
