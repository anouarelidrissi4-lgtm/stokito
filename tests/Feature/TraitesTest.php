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

    public function test_free_plan_sees_the_list_but_cannot_write_traites(): void
    {
        $u = $this->companyUser('MA');
        $u->project->forceFill(['plan' => 'free', 'plan_ends_at' => null])->save();
        $this->get(route('traites.index'))->assertOk();
        $this->get(route('traites.ecrire'))->assertOk()->assertSee('réservé au plan Premium');
        $this->get(route('traites.imprimer', ['montant' => 10]))->assertForbidden();
    }
}
