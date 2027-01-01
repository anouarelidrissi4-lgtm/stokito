<?php

namespace Tests\Feature;

use App\Models\CommandeFournisseur;
use App\Models\Fournisseur;
use App\Models\FournisseurOperation;
use App\Models\ReglementFournisseur;
use App\Support\GrandLivre;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FournisseurOperationTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_ledger_of_a_supplier_with_lines_typed_by_hand(): void
    {
        $this->companyUser('MA');
        $f = Fournisseur::create(['name' => 'BATIFER', 'solde_ouverture' => 1000, 'solde_ouverture_date' => '2024-01-01']);
        CommandeFournisseur::create(['fournisseur_id' => $f->id, 'numero' => 'CF-1', 'date' => '2026-05-01', 'status' => 'received', 'tva_rate' => 20, 'total' => 300]);
        ReglementFournisseur::create(['fournisseur_id' => $f->id, 'montant' => 200, 'date' => '2026-05-02', 'mode' => 'especes']);

        $page = Livewire::test(\App\Livewire\DossierFournisseurs\Show::class, ['fournisseurId' => $f->id])->call('toggleOperation');
        foreach ([['2024-07-11', 'Ancienne facture', 500, 'debit'], ['2024-07-31', 'Avance', 400, 'credit']] as [$d, $l, $m, $s]) {
            $page->set('opDate', $d)->set('opLibelle', $l)->set('opMontant', $m)->set('opSens', $s)->call('addOperation')->assertHasNoErrors();
        }
        $page->assertSee('Grand livre')->assertSee('Ancienne facture')->assertSee('CF-1')->assertSee('Supprimer');

        $ledger = GrandLivre::fournisseur($f);
        $this->assertSame([1000.0, 1500.0, 1100.0, 1400.0, 1200.0], array_column($ledger['rows'], 'balance'));
        $this->assertEquals(1200, $f->solde());
        $this->assertEquals(1200, $ledger['soldeComptable']);
        $this->get(route('dossier-fournisseurs.pdf', $f->id))->assertOk();

        $page->call('deleteOperation', FournisseurOperation::where('libelle', 'Avance')->value('id'));
        $this->assertEquals(1600, $f->solde());
    }

    public function test_another_company_never_sees_nor_deletes_them(): void
    {
        $this->companyUser('MA');
        $f = Fournisseur::create(['name' => 'A']);
        $op = $f->operations()->create(['date' => '2026-01-01', 'libelle' => 'secret', 'montant' => 100, 'sens' => 'debit']);

        $this->companyUser('MA');
        $this->assertSame(0, FournisseurOperation::count());
        $mine = Fournisseur::create(['name' => 'B']);
        try {
            Livewire::test(\App\Livewire\DossierFournisseurs\Show::class, ['fournisseurId' => $mine->id])->call('deleteOperation', $op->id);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
        }
        $this->assertNull(FournisseurOperation::withoutGlobalScopes()->find($op->id)->deleted_at);
    }
}
