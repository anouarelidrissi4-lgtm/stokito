<?php

namespace Tests\Feature;

use App\Livewire\Chantiers\Index;
use App\Livewire\Chantiers\Show;
use App\Livewire\Depenses\Index as DepensesIndex;
use App\Livewire\Personnel\Pointage;
use App\Models\Chantier;
use App\Models\Depense;
use App\Models\Employe;
use App\Models\EmployePresence;
use App\Models\Facture;
use App\Models\FactureAchat;
use App\Models\Fournisseur;
use App\Support\ArabicUi;
use App\Support\ChantierStats;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Chantiers: what a site brings in and costs (2026-12-23). */
class ChantiersTest extends TestCase
{
    use RefreshDatabase;

    private function chantier(array $x = []): Chantier
    {
        return Chantier::create($x + ['nom' => 'Villa Test', 'statut' => 'en_cours']);
    }

    private function facture(Chantier $c, string $status, float $ht, string $type = 'standard'): Facture
    {
        return Facture::forceCreate(['client_id' => $this->client()->id, 'numero' => 'F-'.uniqid(), 'type' => $type, 'date' => now()->toDateString(),
            'total_ht' => $ht, 'tva_rate' => 20, 'total_ttc' => round($ht * 1.2, 2), 'montant_paye' => 0, 'status' => $status, 'chantier_id' => $c->id]);
    }

    public function test_the_list_page_and_creating_a_chantier(): void
    {
        $this->companyUser('MA');
        $this->get(route('chantiers.index'))->assertOk()->assertSee('Chantiers');
        Livewire::test(Index::class)->call('create')->set('nom', 'Immeuble Atlas')->set('budget', '50000')->call('save')->assertHasNoErrors()->assertSee('Immeuble Atlas');
        $c = Chantier::first();
        $this->assertSame('Immeuble Atlas', $c->nom);
        $this->assertEquals(50000, (float) $c->budget);
        $this->assertSame('en_cours', $c->statut);
        Livewire::test(Index::class)->call('create')->set('nom', '')->call('save')->assertHasErrors('nom');
        $this->assertSame(1, Chantier::count());
    }

    public function test_sales_purchases_expenses_and_labour_make_the_margin(): void
    {
        $this->companyUser('MA');
        $c = $this->chantier();
        $this->facture($c, 'envoyee', 10000);
        $this->facture($c, 'envoyee', 2000, 'acompte');
        $this->facture($c, 'brouillon', 99999);   // drafts do not count
        $f = \App\Models\Fournisseur::forceCreate(['name' => 'Four Test']);
        FactureAchat::forceCreate(['numero' => 'FA-1', 'fournisseur_id' => $f->id, 'date' => now()->toDateString(), 'tva_rate' => 20, 'total_ht' => 3000, 'total_ttc' => 3600, 'montant_paye' => 0, 'status' => 'non_payee', 'chantier_id' => $c->id]);
        Depense::forceCreate(['date' => now()->toDateString(), 'categorie' => 'repas', 'libelle' => 'Café', 'montant_ttc' => 120, 'montant_tva' => 20, 'mode_paiement' => 'especes', 'chantier_id' => $c->id]);
        $jour = Employe::forceCreate(['nom' => 'Ali', 'type_paie' => 'jour', 'taux' => 200, 'actif' => true]);
        $mois = Employe::forceCreate(['nom' => 'Omar', 'type_paie' => 'mois', 'taux' => 2600, 'actif' => true]);
        foreach ([['2026-12-01', 'P'], ['2026-12-02', 'P'], ['2026-12-03', 'D'], ['2026-12-04', 'A']] as [$d, $s]) {
            EmployePresence::forceCreate(['employe_id' => $jour->id, 'date' => $d, 'statut' => $s, 'chantier_id' => $c->id]);
        }
        EmployePresence::forceCreate(['employe_id' => $mois->id, 'date' => '2026-12-01', 'statut' => 'P', 'chantier_id' => $c->id]);
        EmployePresence::forceCreate(['employe_id' => $jour->id, 'date' => '2026-12-05', 'statut' => 'P']);   // no chantier: not counted

        $s = ChantierStats::totals($c);
        $this->assertSame(12000.0, $s['revenus_ht']);
        $this->assertSame(3000.0, $s['achats']);
        $this->assertSame(100.0, $s['depenses']);
        $this->assertSame(600.0, $s['main_oeuvre']);       // 2.5 days x 200 + 1 day x 100
        $this->assertSame(3700.0, $s['couts']);
        $this->assertSame(8300.0, $s['marge']);
        $this->assertNull($s['alerte']);
    }

    public function test_budget_alert_levels(): void
    {
        $this->companyUser('MA');
        $c = $this->chantier(['budget' => 1000]);
        $d = fn (float $ttc) => Depense::forceCreate(['date' => now()->toDateString(), 'categorie' => 'autre', 'libelle' => 'x', 'montant_ttc' => $ttc, 'montant_tva' => 0, 'mode_paiement' => 'especes', 'chantier_id' => $c->id]);
        $d(500);
        $this->assertNull(ChantierStats::totals($c)['alerte']);
        $d(420);
        $this->assertSame('proche', ChantierStats::totals($c)['alerte']);
        $d(200);
        $this->assertSame('depasse', ChantierStats::totals($c)['alerte']);
        Livewire::test(Index::class)->assertSee('Budget dépassé');
        $this->assertNull(ChantierStats::totals($this->chantier(['nom' => 'Sans budget']))['alerte']);
    }

    public function test_an_expense_is_tagged_with_a_chantier_and_a_foreign_one_is_ignored(): void
    {
        $this->companyUser('MA');
        $other = $this->chantier(['nom' => 'Chez les autres']);
        $this->companyUser('MA');
        $mine = $this->chantier(['nom' => 'Mon chantier']);
        $set = fn ($id) => Livewire::test(DepensesIndex::class)->call('create')->set('categorie', 'repas')->set('libelle', 'Repas équipe')->set('montant_ttc', 80)->set('chantier_id', $id)->call('save')->assertHasNoErrors();
        $set($mine->id);
        $this->assertSame($mine->id, Depense::first()->chantier_id);
        Depense::query()->delete();
        $set($other->id);
        $this->assertNull(Depense::first()->chantier_id);
        $this->assertSame(0, Chantier::where('nom', 'Chez les autres')->count());   // not even visible
    }

    public function test_the_attendance_is_recorded_on_the_chantier_of_the_day(): void
    {
        $this->companyUser('MA');
        $c = $this->chantier();
        $e = Employe::forceCreate(['nom' => 'Ali', 'type_paie' => 'jour', 'taux' => 200, 'actif' => true]);
        Livewire::test(Pointage::class)->set('chantier', (string) $c->id)->call('marquer', $e->id, 'P');
        $this->assertSame($c->id, EmployePresence::first()->chantier_id);
        // without a chantier selected, a new day is untagged and an existing tag is kept
        Livewire::test(Pointage::class)->set('jour', '2026-12-10')->call('marquer', $e->id, 'P');
        $this->assertNull(EmployePresence::whereDate('date', '2026-12-10')->first()->chantier_id);
        Livewire::test(Pointage::class)->call('marquer', $e->id, 'D');
        $this->assertSame($c->id, EmployePresence::whereDate('date', now()->toDateString())->first()->chantier_id);
    }

    public function test_deleting_a_chantier_keeps_what_was_tagged(): void
    {
        $this->companyUser('MA');
        $c = $this->chantier();
        $d = Depense::forceCreate(['date' => now()->toDateString(), 'categorie' => 'autre', 'libelle' => 'Gasoil', 'montant_ttc' => 50, 'montant_tva' => 0, 'mode_paiement' => 'especes', 'chantier_id' => $c->id]);
        $f = $this->facture($c, 'envoyee', 100);
        Livewire::test(Index::class)->call('delete', $c->id);
        $this->assertSame(0, Chantier::count());
        $this->assertNull($d->fresh()->chantier_id);
        $this->assertNull($f->fresh()->chantier_id);
    }

    public function test_the_chantier_page_shows_the_lines_and_hides_other_companies(): void
    {
        $this->companyUser('MA');
        $other = $this->chantier(['nom' => 'Autre société']);
        $this->companyUser('MA');
        $c = $this->chantier(['nom' => 'Résidence Jasmin']);
        $this->facture($c, 'envoyee', 4000);
        Depense::forceCreate(['date' => now()->toDateString(), 'categorie' => 'repas', 'libelle' => 'Café du chantier', 'montant_ttc' => 60, 'montant_tva' => 0, 'mode_paiement' => 'especes', 'chantier_id' => $c->id]);
        $this->get(route('chantiers.show', $c->id))->assertOk()->assertSee('Résidence Jasmin')->assertSee('Café du chantier')->assertSee('Main d’œuvre');
        $this->get(route('chantiers.show', $other->id))->assertNotFound();
    }

    public function test_the_texts_have_an_arabic_translation(): void
    {
        foreach (['Chantiers', 'Ajouter un chantier', 'Facturé HT', 'Coûts HT', 'Budget dépassé', 'Budget presque atteint', 'Aucun chantier pour le moment.',
            'Chantier du jour', 'Chantier (facultatif)', '— Aucun chantier —', 'Main d’œuvre', 'Reste à encaisser', 'Factures de vente', 'Achats fournisseurs',
            'Aucun pointage lié à ce chantier.', 'Nom du chantier', 'Tarif / jour', '← Tous les chantiers'] as $fr) {
            $this->assertNotNull(ArabicUi::lookup($fr), $fr);
        }
    }
}
