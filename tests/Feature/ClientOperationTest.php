<?php

namespace Tests\Feature;

use App\Models\BonLivraison;
use App\Models\ClientOperation;
use App\Support\GrandLivre;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ClientOperationTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_notebook_of_a_customer_line_by_line(): void
    {
        $this->companyUser('MA');
        $c = $this->client('SAADIA');
        $page = Livewire::test(\App\Livewire\DossierClients\Show::class, ['clientId' => $c->id])->call('toggleOperation');
        foreach ([['2024-07-11', 'Marchandise', 57574, 'debit'], ['2024-07-31', 'Espèces', 3000, 'credit'], ['2024-09-05', 'Versement', 10000, 'credit'], ['2024-11-04', 'Avance', 5000, 'credit']] as [$d, $l, $m, $s]) {
            $page->set('opDate', $d)->set('opLibelle', $l)->set('opMontant', $m)->set('opSens', $s)->call('addOperation')->assertHasNoErrors();
        }
        $page->assertSee('Marchandise')->assertSee('Supprimer');

        $ledger = GrandLivre::client($c);
        $this->assertSame([57574.0, 54574.0, 44574.0, 39574.0], array_column($ledger['rows'], 'balance'));
        $this->assertEquals(39574, $c->solde());
        $this->assertEquals(39574, $ledger['soldeComptable']);
        $this->get(route('dossier-clients.pdf', ['clientId' => $c->id]))->assertOk();

        $page->call('deleteOperation', ClientOperation::where('libelle', 'Avance')->value('id'));
        $this->assertEquals(44574, $c->solde());
    }

    public function test_a_line_without_detail_or_amount_is_refused(): void
    {
        $this->companyUser('MA');
        $c = $this->client('X');
        Livewire::test(\App\Livewire\DossierClients\Show::class, ['clientId' => $c->id])->call('toggleOperation')
            ->call('addOperation')->assertHasErrors(['opLibelle', 'opMontant']);
        $this->assertSame(0, ClientOperation::count());
    }

    public function test_another_company_never_sees_nor_deletes_them(): void
    {
        $this->companyUser('MA');
        $c = $this->client('A');
        $op = $c->operations()->create(['date' => '2026-01-01', 'libelle' => 'secret', 'montant' => 100, 'sens' => 'debit']);

        $this->companyUser('MA');
        $this->assertSame(0, ClientOperation::count());
        $mine = $this->client('B');
        try {
            Livewire::test(\App\Livewire\DossierClients\Show::class, ['clientId' => $mine->id])->call('deleteOperation', $op->id);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
        }
        $this->assertNull(ClientOperation::withoutGlobalScopes()->find($op->id)->deleted_at);
    }

    public function test_the_credit_printed_on_a_delivery_note_counts_the_old_lines(): void
    {
        $this->companyUser('MA');
        $c = $this->client('C');
        $bl = BonLivraison::create(['client_id' => $c->id, 'numero' => 'BL-1', 'date' => '2026-12-01', 'status' => 'delivered', 'show_prices' => true,
            'tva_rate' => 20, 'remise_type' => 'percent', 'remise_value' => 0, 'total' => 1000]);
        $c->operations()->create(['date' => '2024-01-01', 'libelle' => 'vieux', 'montant' => 500, 'sens' => 'debit']);

        $this->assertEquals(['ancien' => 500.0, 'bon' => 1000.0, 'verse' => 0.0, 'nouveau' => 1500.0], $c->creditSurBl($bl));
    }
}
