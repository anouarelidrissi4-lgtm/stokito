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

    private function fakeScanner(array $data): void
    {
        $this->app->instance(\App\Support\ChequeScanner::class, new class($data) extends \App\Support\ChequeScanner
        {
            public function __construct(private array $data) {}

            public function isConfigured(): bool
            {
                return true;
            }

            public function scan(string $path, string $mime): array
            {
                return ['data' => $this->data, 'input_tokens' => 1000, 'output_tokens' => 100];
            }
        });
    }

    public function test_a_traite_can_be_scanned_and_nothing_is_saved_before_the_user(): void
    {
        $this->companyUser('MA', ['name' => 'Societe Exemple']);
        $c = $this->client('Amal Construction');
        $this->fakeScanner(['type' => 'effet', 'banque' => 'ATTIJARIWAFA BANK', 'numero' => 'LCN-4410', 'montant_chiffres' => 8200, 'montant_lettres_texte' => 'Huit mille deux cents dirhams',
            'montant_lettres_valeur' => 8200, 'beneficiaire' => 'Societe Exemple', 'tireur' => 'AMAL CONSTRUCTION SARL', 'date' => '2026-12-10', 'echeance' => '2027-02-10', 'signature' => true]);

        $page = Livewire::test(Index::class)->call('ajouter')->set('traitePhoto', \Illuminate\Http\UploadedFile::fake()->image('t.jpg'))
            ->assertHasNoErrors()->assertSet('montant', 8200.0)->assertSet('numero', 'LCN-4410')->assertSet('banque', 'Attijariwafa bank')
            ->assertSet('tiers_id', $c->id)->assertSet('date_echeance', '2027-02-10')->assertSet('date_creation', '2026-12-10')->assertSet('scanAlertes', []);
        $this->assertSame(0, ReglementClient::where('mode', 'effet')->count());
        $this->assertSame(1, \App\Models\AiScan::usedThisMonth());
        $page->call('enregistrer')->assertHasNoErrors();
        $this->assertSame(1, ReglementClient::where('mode', 'effet')->count());
    }

    public function test_scanning_a_cheque_or_a_blank_page_is_said(): void
    {
        $this->companyUser('MA', ['name' => 'Societe Exemple']);
        $this->fakeScanner(['type' => 'cheque', 'banque' => '', 'numero' => '77', 'montant_chiffres' => 100, 'montant_lettres_texte' => '', 'montant_lettres_valeur' => null,
            'beneficiaire' => 'Societe Exemple', 'tireur' => '', 'date' => '', 'echeance' => '', 'signature' => true]);
        $p = Livewire::test(Index::class)->call('ajouter')->set('traitePhoto', \Illuminate\Http\UploadedFile::fake()->image('t.jpg'));
        $this->assertSame('rouge', $p->get('scanAlertes')[0][0]);
        $this->assertStringContainsString('chèque, pas une traite', $p->get('scanAlertes')[0][1]);

        $this->fakeScanner(['type' => 'autre', 'banque' => '', 'numero' => '', 'montant_chiffres' => null, 'montant_lettres_texte' => '', 'montant_lettres_valeur' => null,
            'beneficiaire' => '', 'tireur' => '', 'date' => '', 'echeance' => '', 'signature' => false]);
        Livewire::test(Index::class)->call('ajouter')->set('traitePhoto', \Illuminate\Http\UploadedFile::fake()->image('t.jpg'))->assertHasErrors('traitePhoto');
        $this->assertSame(2, \App\Models\AiScan::count());   // both reads were paid, both logged
    }

    public function test_scanning_a_traite_is_premium_only(): void
    {
        $u = $this->companyUser('MA');
        $u->project->forceFill(['plan' => 'free', 'plan_ends_at' => null])->save();
        $this->fakeScanner(['type' => 'effet', 'numero' => '1', 'montant_chiffres' => 5]);
        Livewire::test(Index::class)->call('ajouter')->assertSee('Réservé au plan Premium')
            ->set('traitePhoto', \Illuminate\Http\UploadedFile::fake()->image('t.jpg'))->assertHasErrors('traitePhoto');
        $this->assertSame(0, \App\Models\AiScan::count());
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
