<?php

namespace Tests\Feature;

use App\Livewire\Traites\Index;
use App\Models\ChequeEffetFournisseur;
use App\Models\Fournisseur;
use App\Models\ReglementClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Traites (effets): one list for the customers' and the suppliers' side, and a form that prints one (2026-12-16). */
class TraitesTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_list_shows_both_sides_and_marks_them_paid(): void
    {
        $this->companyUser('MA');
        $c = $this->client('Boudali');
        $f = Fournisseur::create(['name' => 'Longometal']);
        $r = ReglementClient::create(['client_id' => $c->id, 'montant' => 5000, 'date' => now(), 'mode' => 'effet', 'numero_cheque' => 'EF-77', 'date_echeance' => now()->addDays(10)]);
        ReglementClient::create(['client_id' => $c->id, 'montant' => 900, 'date' => now(), 'mode' => 'cheque', 'numero_cheque' => 'CH-1', 'date_echeance' => now()->addDays(5)]);
        $e = ChequeEffetFournisseur::create(['fournisseur_id' => $f->id, 'type' => 'effet', 'numero_cheque' => 'EF-88', 'montant' => 12000, 'date_emission' => now(), 'date_echeance' => now()->subDays(2), 'status' => 'en_attente']);
        ChequeEffetFournisseur::create(['fournisseur_id' => $f->id, 'type' => 'cheque', 'numero_cheque' => 'CH-9', 'montant' => 300, 'date_emission' => now(), 'date_echeance' => now(), 'status' => 'en_attente']);

        $t = Livewire::test(Index::class)->assertSee('EF-77')->assertSee('EF-88')->assertDontSee('CH-1')->assertDontSee('CH-9')->assertSee('En retard');
        $t->set('sens', 'clients')->assertSee('EF-77')->assertDontSee('EF-88');
        $t->set('sens', 'tous')->call('regler', 'clients', $r->id)->call('regler', 'fournisseurs', $e->id);
        $this->assertNotNull($r->fresh()->encaisse_le);
        $this->assertSame('encaisse', $e->fresh()->status);
        $t->assertDontSee('EF-77')->set('statut', 'regles')->assertSee('EF-77')->assertSee('EF-88');
        $t->call('annuler', 'clients', $r->id);
        $this->assertNull($r->fresh()->encaisse_le);
    }

    public function test_a_traite_can_be_added_by_hand_on_both_sides(): void
    {
        $this->companyUser('MA');
        $c = $this->client('Boudali');
        $f = Fournisseur::create(['name' => 'Longometal']);

        $t = Livewire::test(Index::class)->call('ajouter')->assertSee('Nouvelle traite');
        $t->set('tiers_id', $c->id)->set('numero', 'T-100')->set('montant', 2500)->set('banque', 'Attijari')->set('date_echeance', '2027-03-01')->call('enregistrer')->assertHasNoErrors();
        $r = ReglementClient::sole();
        $this->assertSame('effet', $r->mode);
        $this->assertEquals(2500, $r->montant);
        $this->assertSame('T-100', $r->numero_cheque);
        $this->assertSame('2027-03-01', $r->date_echeance->format('Y-m-d'));
        $this->assertNull($r->encaisse_le);

        $t->call('ajouter')->set('nouvSens', 'fournisseurs')->set('tiers_id', $f->id)->set('numero', 'T-200')->set('montant', 800)->call('enregistrer')->assertHasNoErrors();
        $e = ChequeEffetFournisseur::sole();
        $this->assertSame('effet', $e->type);
        $this->assertSame('en_attente', $e->status);
        $this->assertSame('T-200', $e->numero_cheque);
        $t->assertSee('T-100')->assertSee('T-200');

        $t->call('ajouter')->call('enregistrer')->assertHasErrors(['tiers_id', 'numero', 'montant']);
    }

    public function test_the_traite_prints_with_the_amount_in_words(): void
    {
        $this->companyUser('MA');
        $this->get(route('traites.ecrire', ['montant' => 5000, 'echeance' => '2027-01-15']))->assertOk()->assertSee('Écrire une traite')->assertSee('data-sp="traite-form"', false);
        $this->get(route('traites.imprimer', ['tire' => 'Boudali', 'montant' => '5000', 'echeance' => '2027-01-15', 'numero' => 'T-1']))->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->get(route('traites.imprimer', ['tire' => 'Boudali', 'montant' => '0']))->assertStatus(422);

        $html = view('pdf.traite', [
            'societe' => \App\Models\Societe::current(), 'numero' => 'T-1', 'echeance' => '2027-01-15', 'date' => '2026-12-16', 'lieu' => 'Casablanca', 'montant' => 5000.0,
            'enLettres' => \App\Support\MontantEnLettres::format(5000, 'MAD'), 'tire' => 'Boudali', 'adresse' => '', 'ice' => '', 'banque' => '', 'motif' => '',
        ])->render();
        $this->assertStringContainsString('Cinq mille dirhams', $html);
        $this->assertStringContainsString('15/01/2027', $html);
    }

    public function test_lcn_prints_on_the_official_200_by_105_paper(): void
    {
        $this->companyUser('MA');
        $r = $this->get(route('traites.imprimer', ['tire' => 'Boudali', 'montant' => '65000', 'echeance' => '2027-02-15', 'lieu' => 'Casablanca', 'motif' => 'Facture 25558', 'dx' => '1,5', 'dy' => '-2', 'modele' => 1]));
        $r->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get(route('traites.imprimer', ['tire' => 'Boudali', 'montant' => '65000', 'papier' => 'a4']))->assertOk();

        $html = view('pdf.traite-lcn', [
            'societe' => \App\Models\Societe::current(), 'numero' => '', 'echeance' => '2027-02-15', 'date' => '2026-12-16', 'lieu' => 'Casablanca', 'montant' => 65000.0,
            'enLettres' => \App\Support\MontantEnLettres::format(65000, 'MAD'), 'tire' => 'Boudali', 'adresse' => 'Rue 4', 'ice' => '', 'banque' => '', 'motif' => 'Facture 25558',
            'beneficiaire' => 'STE BELLA', 'dx' => 0, 'dy' => 0, 'modele' => true,
        ])->render();
        $this->assertStringContainsString('size: 200mm 105mm', $html);
        $this->assertStringContainsString('Soixante-cinq mille dirhams', $html);
        $this->assertStringContainsString('Casablanca, le 16/12/2026', $html);
        $this->assertStringContainsString('15/02/2027', $html);
        $this->assertStringContainsString('Facture 25558', $html);
        $this->assertStringContainsString('16 Ligne magnétique', $html);   // the drawn zones of the model
    }

    public function test_the_bank_field_offers_the_banks_of_the_country(): void
    {
        $this->companyUser('MA');
        $this->get(route('traites.ecrire'))->assertOk()->assertSee('id="tr-banques"', false)->assertSee('Attijariwafa bank')->assertSee('CIH Bank');
        Livewire::test(Index::class)->call('ajouter')->assertSee('id="tr-banques"', false)->assertSee('Bank of Africa (BMCE)', false);
    }

    public function test_the_copilot_prepares_a_traite_with_the_amount_in_words(): void
    {
        $this->companyUser('MA');
        $c = $this->client('Boudali');
        [$res, $action] = \App\Support\CopilotTools::run('preparer_traite', ['client_id' => $c->id, 'montant' => 5000, 'echeance' => '2027-02-15', 'lieu' => 'Tanger']);
        $this->assertTrue($res['ok']);
        $this->assertSame('Cinq mille dirhams', $res['en_lettres']);
        $this->assertStringContainsString('Boudali', $action['label']);
        $this->get($action['url'])->assertOk()->assertSee('Boudali')->assertSee('5000', false)->assertSee('2027-02-15');
        // without a catalogue customer the name is enough; bad input is refused, nothing is saved
        [$r2, $a2] = \App\Support\CopilotTools::run('preparer_traite', ['tire' => 'Atlas Transport', 'montant' => 800, 'echeance' => '2027-03-01']);
        $this->assertStringContainsString('tire=Atlas', $a2['url']);
        $this->assertArrayHasKey('erreur', \App\Support\CopilotTools::run('preparer_traite', ['tire' => 'X', 'montant' => 0, 'echeance' => '2027-03-01'])[0]);
        $this->assertArrayHasKey('erreur', \App\Support\CopilotTools::run('preparer_traite', ['tire' => 'X', 'montant' => 10, 'echeance' => 'demain'])[0]);
        $this->assertArrayHasKey('erreur', \App\Support\CopilotTools::run('preparer_traite', ['montant' => 10, 'echeance' => '2027-03-01'])[0]);
        $this->assertArrayHasKey('erreur', \App\Support\CopilotTools::run('preparer_traite', ['client_id' => 99999, 'montant' => 10, 'echeance' => '2027-03-01'])[0]);
        $this->assertContains('preparer_traite', array_column(\App\Support\CopilotTools::definitions(), 'name'));
    }

    public function test_free_plan_sees_the_list_but_cannot_write_traites(): void
    {
        $u = $this->companyUser('MA');
        $u->project->forceFill(['plan' => 'free', 'plan_ends_at' => null])->save();
        $this->get(route('traites.index'))->assertOk();
        $this->get(route('traites.ecrire'))->assertOk()->assertSee('réservé au plan Premium');
        $this->get(route('traites.imprimer', ['montant' => 10]))->assertForbidden();
    }
}
