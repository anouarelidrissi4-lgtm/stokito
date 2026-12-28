<?php

namespace Tests\Feature;

use App\Livewire\Cheques\Ecrire;
use App\Models\ChequeEffetFournisseur;
use App\Models\ChequeModele;
use App\Models\Fournisseur;
use App\Support\ChequeLayout;
use App\Support\MontantEnLettres;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Écrire un chèque: the amount in words is computed, the print follows the bank's positions (2026-12-08). */
class ChequeEcrireTest extends TestCase
{
    use RefreshDatabase;

    public function test_amounts_in_words(): void
    {
        foreach ([
            [1, 'MAD', 'Un dirham'],
            [21405.60, 'MAD', 'Vingt-et-un mille quatre cent cinq dirhams et soixante centimes'],
            [80, 'MAD', 'Quatre-vingts dirhams'],
            [80000, 'MAD', 'Quatre-vingt mille dirhams'],
            [200.01, 'EUR', 'Deux cents euros et un centime'],
            [1000000, 'EUR', 'Un million d’euros'],
            [200000000, 'MAD', 'Deux cents millions de dirhams'],
            [1.005 + 0.29, 'EUR', 'Un euro et trente centimes'],
            [12.5, 'TND', 'Douze dinars et cinq cents millimes'],
            [1500, 'XOF', 'Mille cinq cents francs CFA'],
        ] as [$n, $cur, $words]) {
            $this->assertSame($words, MontantEnLettres::format($n, $cur), "$n $cur");
        }
    }

    public function test_long_amounts_fit_and_nothing_can_be_added(): void
    {
        $champs = ChequeLayout::champs(null);
        foreach ([5, 999999.99, 977977.97, 4979979.79] as $n) {
            $b = ChequeLayout::build($champs, $n, 'Atlas Fer', '2026-12-08', 'Ouezzane', 'MAD');
            $this->assertSame([], $b['errors'], (string) $n);
            foreach (['lettres1', 'lettres2'] as $k) {
                $t = $b['texts'][$k];
                $this->assertLessThanOrEqual(ChequeLayout::capacity($t['w'], $t['pt']), mb_strlen($t['text']));
            }
            $this->assertStringStartsWith('** ', $b['texts']['lettres1']['text']);
            $this->assertStringEndsWith('*', $b['texts']['lettres2']['text']);
            // every word is there, in order
            $joined = str_replace([' ', '*'], '', $b['texts']['lettres1']['text'].$b['texts']['lettres2']['text']);
            $this->assertSame(str_replace(' ', '', $b['words']), $joined);
        }
        // too long for the two lines: refused, never cut
        $narrow = ChequeLayout::champs(['lettres1' => ['w' => 40], 'lettres2' => ['w' => 50]] + $champs);
        $huge = ChequeLayout::build($narrow, 479479479.79, 'Atlas Fer', '2026-12-08', 'Ouezzane', 'MAD');
        $this->assertNotEmpty($huge['errors']);
        $this->assertArrayNotHasKey('lettres1', $huge['texts']);
        $this->assertNotEmpty(ChequeLayout::build($champs, 10, 'شركة', '2026-12-08', 'Fès', 'MAD')['errors']);
        $this->assertNotEmpty(ChequeLayout::build($champs, 0, '', null, '', 'MAD')['errors']);
    }

    public function test_write_save_the_bank_layout_and_print(): void
    {
        $this->companyUser('MA', ['city' => 'Ouezzane']);
        $f = Fournisseur::create(['name' => 'Sonasid']);
        $c = ChequeEffetFournisseur::create(['fournisseur_id' => $f->id, 'type' => 'cheque', 'numero_cheque' => '111', 'banque' => 'CIH Bank',
            'montant' => 1500, 'date_emission' => '2026-12-08', 'date_echeance' => '2027-01-08', 'status' => 'en_attente']);

        Livewire::withQueryParams(['cheque' => $c->id])->test(Ecrire::class)
            ->assertSet('beneficiaire', 'Sonasid')->assertSet('banque', 'CIH Bank')->assertSee('Mille cinq cents dirhams')
            ->assertDontSee('Imprimer sur le chèque</a>', false)
            ->call('deplacer', 'beneficiaire', 40.0, 50.0)->set('decalage_x', 2)->call('enregistrerModele')->assertHasNoErrors()
            ->assertSee('Imprimer sur le chèque</a>', false);

        $m = ChequeModele::first();
        $this->assertEquals(40, $m->champs['beneficiaire']['x']);
        $this->assertEquals(2, $m->decalage_x);

        $q = ['banque' => 'CIH Bank', 'montant' => 1500, 'beneficiaire' => 'Sonasid', 'date' => '2026-12-08', 'lieu' => 'Ouezzane'];
        $this->get(route('cheques.imprimer', $q))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get(route('cheques.imprimer', ['montant' => 0] + $q))->assertStatus(422);
        $this->get(route('cheques-fournisseurs.index'))->assertOk()->assertSee('Écrire un chèque');

        // another company does not see the layout
        $this->companyUser('MA');
        $this->assertSame(0, ChequeModele::count());
    }

    public function test_one_typed_line(): void
    {
        $banks = \App\Support\Banks::LIST['MA'];
        $names = ['ATLAS TRANSPORT', 'Sonasid'];
        $today = \Illuminate\Support\Carbon::parse('2026-12-08');
        $p = fn (string $s) => \App\Support\ChequeSaisie::parse($s, $banks, $names, $today);

        $r = $p('attijari 15k atlas transport fin du mois');
        $this->assertSame(['Attijariwafa bank', 15000.0, 'ATLAS TRANSPORT', '2026-12-31', []], [$r['banque'], $r['montant'], $r['beneficiaire'], $r['date'], $r['problemes']]);

        $r = $p('chèque CIH à l’ordre de Sonasid 15 000,50 dh le 20/12 échéance 15/01 n° 0045121 motif Facture 2026-118');
        $this->assertSame(['CIH Bank', 15000.5, 'Sonasid', '2026-12-20', '2027-01-15', '0045121', 'Facture 2026-118'],
            [$r['banque'], $r['montant'], $r['beneficiaire'], $r['date'], $r['echeance'], $r['numero'], $r['motif']]);

        $this->assertSame(15000.0, $p('15.000 dirhams Brahim')['montant']);
        $this->assertSame(1500.0, $p('bp 1,5k Brahim')['montant']);
        // two numbers and nothing says which one is the amount: no guess
        $r = $p('Sonasid 1200 3500');
        $this->assertArrayNotHasKey('montant', $r);
        $this->assertNotEmpty($r['problemes']);
        $this->assertSame(3500.0, $p('Garage 2000 3500 dh')['montant']);
        $this->assertNotEmpty($p('Sonasid 100 dh 31/02')['problemes']);
    }

    public function test_the_assistant_asks_one_question_at_a_time(): void
    {
        $this->companyUser('MA', ['city' => 'Ouezzane']);
        Fournisseur::create(['name' => 'ATLAS TRANSPORT']);
        $end = now()->endOfMonth()->toDateString();

        $c = Livewire::test(Ecrire::class)->assertSet('etape', 'banque')->assertSee('Quelle banque ?')
            ->call('repondre', 'attijari cheque')->assertSet('banque', 'Attijariwafa bank')->assertSet('etape', 'beneficiaire')
            ->set('reponse', 'atlas transport')->call('repondre')->assertSet('beneficiaire', 'ATLAS TRANSPORT')->assertSet('etape', 'montant')
            ->call('repondre', 'bzaf')->assertSet('etape', 'montant')->assertSee('Je n’ai pas compris')
            ->call('repondre', '15k')->assertSet('montant', 15000.0)->assertSet('etape', 'date')->assertSee('Fin du mois')
            ->call('repondre', 'fin du mois')->assertSet('date', $end)->assertSet('etape', 'echeance')
            ->call('repondre', '=')->assertSet('echeance', $end)->assertSet('etape', 'lieu')
            ->call('repondre', 'Casablanca')->assertSet('etape', 'motif')
            ->call('repondre', 'Facture 2026-118')->assertSet('etape', 'numero')
            ->call('repondre', '1')->assertSet('etape', 'recap')->assertSee('Voici le chèque')->assertSee('Quinze mille dirhams')
            ->call('imprime')->assertSet('etape', 'fini')->assertSee('Prochain n° : 2');
        $this->assertSame(1, ChequeEffetFournisseur::count());

        // the same payee again: the bank and the name are kept, the number follows, the last amount is offered
        $c->call('nouveau', true)->assertSet('beneficiaire', 'ATLAS TRANSPORT')->assertSet('numero', '2')->assertSet('etape', 'montant')
            ->assertSee('Même montant que la dernière fois');
        $c->call('corriger')->assertSet('etape', 'modifier')->call('corriger', 'beneficiaire')->assertSet('etape', 'beneficiaire');
    }

    public function test_suppliers_and_clients_are_listed_to_choose_from(): void
    {
        $this->companyUser('MA', ['city' => 'Ouezzane']);
        Fournisseur::create(['name' => 'Sonasid', 'phone' => '0522000000']);
        $this->client('Naturajungle');

        $c = Livewire::test(Ecrire::class)->assertDontSee('data-sp="cheque-liste"', false)
            ->call('repondre', 'cih')->assertSet('etape', 'beneficiaire')->assertSee('data-sp="cheque-liste"', false)
            ->assertViewHas('tiers', fn ($t) => $t->pluck('type', 'label')->all() === ['Sonasid' => 'Fournisseur', 'Naturajungle' => 'Client'])
            ->call('choisirBeneficiaire', 'Naturajungle')->assertSet('beneficiaire', 'Naturajungle')->assertSet('etape', 'montant')
            ->assertDontSee('data-sp="cheque-liste"', false)
            ->call('repondre', '1500')->assertSee('est un client')->assertDontSee('L’ajouter aux fournisseurs');
        // nothing to choose outside the question
        $c->call('choisirBeneficiaire', 'Sonasid')->assertSet('beneficiaire', 'Naturajungle');
        // the field of « Remplir à la main » has the same list
        $c->set('manuel', true)->assertSee('Choisir dans la liste, ou écrire le nom')->assertViewHas('tiers', fn ($t) => $t->count() === 2);
        // a typed name takes the client's spelling
        Livewire::test(Ecrire::class)->call('repondre', 'cih')->call('repondre', 'naturajungle')->assertSet('beneficiaire', 'Naturajungle');
    }

    public function test_one_line_fills_several_answers_and_the_model_pdf(): void
    {
        $this->companyUser('MA', ['city' => 'Ouezzane']);
        Fournisseur::create(['name' => 'Atlas Transport']);

        Livewire::test(Ecrire::class)->call('repondre', 'attijari 15000 dh atlas transport ghda')
            ->assertSet('banque', 'Attijariwafa bank')->assertSet('montant', 15000.0)->assertSet('beneficiaire', 'Atlas Transport')
            ->assertSet('date', now()->addDay()->toDateString())->assertSet('etape', 'echeance');
        // a name with a number stays a name
        Livewire::test(Ecrire::class)->call('repondre', 'cih')->call('repondre', 'Garage 2000')->assertSet('beneficiaire', 'Garage 2000')->assertSet('montant', '');

        // an unknown payee is printed but not recorded
        Livewire::test(Ecrire::class)->set('beneficiaire', 'Inconnu')->set('montant', 10)->set('numero', '7')->call('enregistrer');
        $this->assertSame(0, ChequeEffetFournisseur::count());

        $q = ['banque' => 'CIH Bank', 'montant' => 80000, 'beneficiaire' => 'Atlas Transport', 'date' => '2026-12-08', 'lieu' => 'Ouezzane', 'apercu' => 1];
        $this->get(route('cheques.imprimer', $q))->assertOk()->assertHeader('content-type', 'application/pdf');

        [$res, $action] = \App\Support\CopilotTools::run('preparer_cheque', ['beneficiaire' => 'Atlas Transport', 'montant' => 80000, 'date' => '2026-12-31']);
        $this->assertSame('Quatre-vingt mille dirhams', $res['en_lettres']);
        $this->get($action['url'])->assertOk()->assertSee('Quatre-vingt mille dirhams');
    }

    public function test_banque_populaire_has_its_own_starting_positions(): void
    {
        $bp = ChequeLayout::champs(null, 175, 80, 'Banque Populaire (BCP)');
        $autre = ChequeLayout::champs(null, 175, 80, 'Umnia Bank');

        $this->assertSame(2.0, $bp['chiffres']['y']);   // figures top right, like the Chaabi model
        $this->assertSame(25.0, $autre['chiffres']['y']);
        $this->assertSame(37.0, $bp['date']['y']);
        // what the owner saved for the bank always wins
        $this->assertSame(50.0, ChequeLayout::champs(['chiffres' => ['x' => 50]], 175, 80, 'Banque Populaire (BCP)')['chiffres']['x']);
    }

    public function test_french_companies_get_the_french_standard_not_the_moroccan_models(): void
    {
        $this->companyUser('FR');
        // « Banque Populaire » and « Société Générale » exist in both countries: France must not get the Moroccan figures
        $this->assertSame('norme', ChequeLayout::statutFormat('Banque Populaire'));
        $this->assertSame('norme', ChequeLayout::statutFormat('BNP Paribas'));
        $this->assertSame([175.0, 80.0], ChequeLayout::taille('Banque Populaire'));
        $this->assertSame(25.0, ChequeLayout::champs(null, 175, 80, 'Banque Populaire')['chiffres']['y']);

        // a layout validated for one French bank is the start of the other French banks, but never marked « vérifié » for them
        \App\Models\ChequeFormat::create(['banque' => 'LCL', 'largeur' => 175, 'hauteur' => 80, 'statut' => 'valide', 'valide_at' => now(),
            'champs' => ChequeLayout::champs(['beneficiaire' => ['x' => 40]], 175, 80, 'LCL')]);
        $this->assertSame('verifie', ChequeLayout::statutFormat('LCL'));
        $this->assertSame('norme', ChequeLayout::statutFormat('CIC'));
        $this->assertEquals(40, ChequeLayout::champs(null, 175, 80, 'CIC')['beneficiaire']['x']);
        // a Moroccan company still gets its own model for the same name
        $this->companyUser('MA');
        $this->assertSame('approximatif', ChequeLayout::statutFormat('Banque Populaire (BCP)'));
        $this->assertSame('generique', ChequeLayout::statutFormat('CIC'));
    }

    public function test_each_moroccan_bank_has_its_own_size_and_positions(): void
    {
        $this->assertSame([173.0, 79.0], ChequeLayout::taille('Banque Populaire (BCP)'));
        $this->assertSame([172.0, 77.0], ChequeLayout::taille('Bank of Africa (BMCE)'));
        $this->assertSame([176.0, 80.0], ChequeLayout::taille('BMCI'));
        $this->assertSame([ChequeLayout::LARGEUR, ChequeLayout::HAUTEUR], ChequeLayout::taille('Umnia Bank'));
        $this->assertNotSame(ChequeLayout::champs(null, 176, 80, 'BMCI'), ChequeLayout::champs(null, 172, 77, 'Bank of Africa (BMCE)'));
        $this->assertSame(ChequeLayout::champs(null, 175, 80, 'Umnia Bank'), ChequeLayout::champs(null, 175, 80));
        foreach (['Attijariwafa bank', 'CIH Bank', 'Crédit Agricole du Maroc', 'Saham Bank (ex-Société Générale Maroc)', 'Crédit du Maroc', 'Al Barid Bank', 'Bank Assafa'] as $b) {
            $this->assertNotNull(ChequeLayout::modele($b), $b);
        }
    }
}
