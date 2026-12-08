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
        $huge = ChequeLayout::build($champs, 479479479.79, 'Atlas Fer', '2026-12-08', 'Ouezzane', 'MAD');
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

    public function test_printed_cheque_is_kept_once_and_the_number_follows(): void
    {
        $this->companyUser('MA', ['city' => 'Ouezzane']);
        Fournisseur::create(['name' => 'Atlas Transport']);

        $c = Livewire::test(Ecrire::class)->set('saisie', 'attijari 15k atlas transport demain n° 0099')->call('remplir')
            ->assertSet('banque', 'Attijariwafa bank')->assertSet('beneficiaire', 'Atlas Transport')->assertSet('numero', '0099')
            ->call('enregistrer')->call('enregistrer');
        $this->assertSame(1, ChequeEffetFournisseur::count());
        $this->assertEquals(15000, ChequeEffetFournisseur::first()->montant);
        $c->call('nouveau')->assertSet('numero', '0100')->assertSet('beneficiaire', '');
        // unknown supplier: printed, not recorded
        $c->set('beneficiaire', 'Inconnu')->set('montant', 10)->call('enregistrer');
        $this->assertSame(1, ChequeEffetFournisseur::count());

        [$res, $action] = \App\Support\CopilotTools::run('preparer_cheque', ['beneficiaire' => 'Atlas Transport', 'montant' => 80000, 'date' => '2026-12-31']);
        $this->assertSame('Quatre-vingt mille dirhams', $res['en_lettres']);
        $this->get($action['url'])->assertOk()->assertSee('Quatre-vingt mille dirhams');
    }
}
