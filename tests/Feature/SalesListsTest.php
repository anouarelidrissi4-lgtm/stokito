<?php

namespace Tests\Feature;

use App\Models\BonLivraison;
use App\Models\Devis;
use App\Models\Facture;
use App\Models\MouvementBancaire;
use App\Models\ReglementClient;
use App\Models\TresorerieCompte;
use App\Support\SalesLists;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SalesListsTest extends TestCase
{
    use RefreshDatabase;

    private function facture(float $ttc, string $date, string $num): Facture
    {
        $c = \App\Models\Client::first() ?? $this->client('Bâti Plus');

        return Facture::create(['client_id' => $c->id, 'numero' => $num, 'date' => $date, 'due_date' => now()->addDays(30), 'tva_rate' => 20,
            'status' => 'envoyee', 'remise_type' => 'percent', 'remise_value' => 0, 'total_ht' => round($ttc / 1.2, 2), 'total_ttc' => $ttc, 'montant_paye' => 0]);
    }

    public function test_devis_date_filter_and_totals(): void
    {
        $this->companyUser('FR');
        $c = $this->client('Martin');
        foreach ([['DEV-00001', '2026-10-05', 100, 'accepted'], ['DEV-00002', '2026-11-10', 200, 'sent']] as [$n, $d, $t, $st]) {
            Devis::create(['client_id' => $c->id, 'numero' => $n, 'date' => $d, 'status' => $st, 'tva_rate' => 20, 'total_ht' => $t / 1.2, 'total_ttc' => $t, 'remise_type' => 'percent', 'remise_value' => 0]);
        }
        Livewire::test(\App\Livewire\Devis\Index::class)
            ->call('showAll')->assertViewHas('totals', fn ($t) => $t['Devis'] === '2')
            ->set('dateStart', '2026-11-01')->set('dateEnd', now()->format('Y-m-d'))
            ->assertSee('DEV-00002')->assertDontSee('DEV-00001')
            ->assertViewHas('totals', fn ($t) => $t['Devis'] === '1');
        $this->get(route('devis.print', ['dateStart' => '2026-11-01']))->assertOk()->assertSee('DEV-00002')->assertDontSee('DEV-00001');
    }

    public function test_factures_totals_and_client_code_search(): void
    {
        $this->companyUser('FR');
        $f = $this->facture(120, '2026-11-02', 'FAC-00001');
        $this->facture(60, '2026-11-03', 'FAC-00002');
        ReglementClient::create(['client_id' => $f->client_id, 'facture_id' => $f->id, 'montant' => 50, 'date' => '2026-11-04', 'mode' => 'cheque'])->applyEffects();

        Livewire::test(\App\Livewire\Factures\Index::class)
            ->call('showAll')->assertViewHas('totals', fn ($t) => $t['Factures'] === '2' && str_contains($t['Reste à encaisser'], '130'))
            ->set('search', 'CL-0001')->assertSee('FAC-00001');
        foreach (['factures', 'bon-livraisons', 'reglements-clients', 'soldes-clients'] as $p) {
            $this->get(route($p.'.print'))->assertOk();
        }
    }

    public function test_plafonds_print_lists_overdrawn_clients(): void
    {
        $this->companyUser('FR');
        $c = $this->client('Durand');
        $c->update(['credit_limit' => 100]);
        $this->client('Sans Plafond');
        $this->facture(160, '2026-11-02', 'FAC-00001');

        $this->get(route('plafonds-clients.print'))->assertOk()
            ->assertSee('État des plafonds clients')->assertSee('Durand')->assertDontSee('Sans Plafond')->assertSee('Bloqué')->assertSee('- 60,00')->assertSee('TOTAL');
        Livewire::test(\App\Livewire\ClientReports\Index::class, ['mode' => 'plafonds'])
            ->assertViewHas('printUrl', fn ($u) => str_contains($u, 'plafonds-clients/imprimer'))
            ->assertSee('client-reports-phone', false);
    }

    public function test_plafonds_etat_splits_overdue_not_due_and_cheques_in_hand(): void
    {
        $this->companyUser('FR');
        $mk = function (string $nom, float $plafond, float $ttc, $echeance) {
            $c = $this->client($nom);
            $c->update(['credit_limit' => $plafond]);

            return Facture::create(['client_id' => $c->id, 'numero' => 'F-'.$nom, 'date' => '2026-11-01', 'due_date' => $echeance, 'tva_rate' => 20,
                'status' => 'envoyee', 'remise_type' => 'percent', 'remise_value' => 0, 'total_ht' => round($ttc / 1.2, 2), 'total_ttc' => $ttc, 'montant_paye' => 0]);
        };

        // A: 400 overdue with a 100 cheque in hand + 200 not due yet => 300 overdue, 200 not due, 100 cheque, exposure 600, room 400, alert (overdue)
        $f = $mk('Alpha', 1000, 400, now()->subDay());
        $a = $f->client;
        Facture::create(['client_id' => $a->id, 'numero' => 'F-Alpha2', 'date' => '2026-11-02', 'due_date' => now()->addDays(20), 'tva_rate' => 20,
            'status' => 'envoyee', 'remise_type' => 'percent', 'remise_value' => 0, 'total_ht' => 166.67, 'total_ttc' => 200, 'montant_paye' => 0]);
        ReglementClient::create(['client_id' => $a->id, 'facture_id' => $f->id, 'montant' => 100, 'date' => now()->toDateString(), 'mode' => 'cheque', 'date_echeance' => now()->addDays(10)]);
        $f->refreshStatus();
        $p = SalesLists::plafondFigures($a->fresh());
        $this->assertEquals([300, 200, 100, 600, 400, 'alerte'], [$p['echues'], $p['non_echues'], $p['cheques'], $p['encours'], $p['dispo'], $p['statut']]);

        // a cashed cheque leaves the portfolio
        ReglementClient::where('client_id', $a->id)->update(['encaisse_le' => now()->toDateString()]);
        $p = SalesLists::plafondFigures($a->fresh());
        $this->assertEquals([0, 500, 'alerte'], [$p['cheques'], $p['encours'], $p['statut']]);

        $b = $mk('Bravo', 1000, 500, now()->addDays(15))->client;
        $this->assertSame('normal', SalesLists::plafondFigures($b->fresh())['statut']);
        $c = $mk('Charlie', 100, 80, now()->addDays(15))->client;
        $this->assertSame('alerte', SalesLists::plafondFigures($c->fresh())['statut']);   // 80 % of the limit used
        $d = $mk('Delta', 100, 150, now()->addDays(15))->client;
        $p = SalesLists::plafondFigures($d->fresh());
        $this->assertSame('bloque', $p['statut']);
        $this->assertEquals(-50, $p['dispo']);

        Livewire::test(\App\Livewire\ClientReports\Index::class, ['mode' => 'plafonds'])->assertSee('Chèques / effets en portefeuille')->assertSee('TOTAL')->assertSee('plafond-statut', false);
    }

    public function test_soldes_etat_has_sales_margin_payments_credits_and_balance(): void
    {
        $this->companyUser('FR');
        $c = $this->client('Bendib Test');
        $p = $this->product('P1', 100, 6, 12);   // bought 6, sold 10 net
        $f = Facture::create(['client_id' => $c->id, 'numero' => 'F-1', 'date' => '2026-11-01', 'due_date' => now()->addDays(30), 'tva_rate' => 20, 'status' => 'envoyee',
            'remise_type' => 'percent', 'remise_value' => 0, 'total_ht' => 100, 'total_ttc' => 120, 'montant_paye' => 0]);
        \App\Models\FactureItem::create(['facture_id' => $f->id, 'product_id' => $p->id, 'quantity' => 10, 'unit_price' => 10, 'remise_type' => 'percent', 'remise_value' => 0, 'tva_rate' => 20, 'total' => 100]);
        ReglementClient::create(['client_id' => $c->id, 'facture_id' => $f->id, 'montant' => 50, 'date' => now()->toDateString(), 'mode' => 'especes']);

        $x = SalesLists::soldeFigures($c->fresh(), true);
        $this->assertEquals([120, 40, 50, 0, 70], [$x['ventes'], $x['marge'], $x['reglements'], $x['avoirs'], $x['solde']]);   // margin = 10 x (10 - 6)
        $this->assertNull(SalesLists::soldeFigures($c->fresh(), false)['marge']);
        $this->assertSame(['Nombre de clients' => '1', 'Total ventes' => '120,00', 'Marge' => '40,00', 'Total règlements' => '50,00', 'Total avoirs' => '0,00', 'Solde' => '70,00'], SalesLists::soldesTotals('', true));
        $this->assertArrayNotHasKey('Marge', SalesLists::soldesTotals('', false));

        $this->get(route('soldes-clients.print'))->assertOk()->assertSee('État des soldes clients')->assertSee('Total règlements')->assertSee('Marge')->assertSee('Bendib Test');
        Livewire::test(\App\Livewire\ClientReports\Index::class, ['mode' => 'soldes'])->assertSee('Total avoirs')->assertSee('Bendib Test');
    }

    public function test_loading_slips_open_on_today_are_filtered_by_date_and_can_be_printed(): void
    {
        $this->companyUser('FR');
        \App\Models\Societe::current()->forceFill(['bons_chargement_enabled' => true])->save();
        $today = now()->toDateString();
        $old = now()->subDays(3)->toDateString();
        \App\Models\BonDeChargement::create(['numero' => 'BC-AUJ', 'date' => $today, 'status' => 'preparation', 'chauffeur' => 'Hassan']);
        \App\Models\BonDeChargement::create(['numero' => 'BC-ANC', 'date' => $old, 'status' => 'preparation', 'chauffeur' => 'Karim']);

        Livewire::test(\App\Livewire\BonsDeChargement\Index::class)->assertSee('BC-AUJ')->assertDontSee('BC-ANC')
            ->set('dateStart', '')->set('dateEnd', '')->assertSee('BC-ANC')->assertSee('BC-AUJ')
            ->set('dateStart', $old)->set('dateEnd', $old)->assertSee('BC-ANC')->assertDontSee('BC-AUJ')
            ->call('resetFilters')->assertSee('BC-AUJ')->assertDontSee('BC-ANC')
            ->assertSee('Imprimer les bons')->assertSee('bons-de-chargement/imprimer', false);

        $this->get(route('bons-de-chargement.print', ['dateStart' => $old, 'dateEnd' => $old]))->assertOk()->assertSee('Liste des bons de chargement')->assertSee('BC-ANC')->assertSee('Karim')->assertDontSee('BC-AUJ');
        $this->get(route('bons-de-chargement.pdf-periode', ['dateStart' => $today, 'dateEnd' => $today]))->assertOk();
        $this->get(route('bons-de-chargement.pdf-periode', ['dateStart' => '2020-01-01', 'dateEnd' => '2020-01-02']))->assertNotFound();
    }

    public function test_dossier_clients_can_be_printed_with_the_search(): void
    {
        $this->companyUser('MA');
        $this->client('Durand');
        $this->client('Martin');
        $this->facture(160, '2026-11-02', 'FAC-00001');

        Livewire::test(\App\Livewire\DossierClients\Index::class)->assertSee('dossier-clients/imprimer', false)->assertSee('Imprimer');
        $this->get(route('dossier-clients.print'))->assertOk()->assertSee('Dossier clients')->assertSee('Durand')->assertSee('Martin');
        $this->get(route('dossier-clients.print', ['search' => 'Martin']))->assertOk()->assertSee('Martin')->assertDontSee('Durand');
    }

    public function test_edit_and_delete_payment_keep_treasury_and_invoice_right(): void
    {
        $this->companyUser('FR');
        $banque = TresorerieCompte::create(['name' => 'Banque', 'type' => 'banque', 'initial_balance' => 0, 'is_active' => true]);
        $f = $this->facture(120, '2026-11-02', 'FAC-00001');

        Livewire::test(\App\Livewire\ReglementsClients\Index::class)->call('create')
            ->set('client_id', $f->client_id)->set('facture_id', $f->id)->set('montant', 120)->set('mode', 'virement')->set('tresorerie_compte_id', $banque->id)
            ->call('save')->assertHasNoErrors();
        $r = ReglementClient::sole();
        $this->assertSame('payee', $f->fresh()->status);

        Livewire::test(\App\Livewire\ReglementsClients\Index::class)->call('edit', $r->id)->set('montant', 70)->call('save')->assertHasNoErrors();
        $this->assertSame(1, MouvementBancaire::where('reference_type', 'reglement_client')->count());
        $this->assertEquals(70, MouvementBancaire::where('reference_type', 'reglement_client')->value('montant'));
        $this->assertSame('partiellement_payee', $f->fresh()->status);

        Livewire::test(\App\Livewire\ReglementsClients\Index::class)->call('delete', $r->id);
        $this->assertSame(0, MouvementBancaire::where('reference_type', 'reglement_client')->count());
        $this->assertSame('envoyee', $f->fresh()->status);
        $this->assertEquals(0, $f->fresh()->montant_paye);
    }

    public function test_duplicate_bl_opens_a_prefilled_form_without_saving(): void
    {
        $this->companyUser('FR');
        $c = $this->client('Martin');
        $p = $this->product('FER-10');
        $bl = BonLivraison::create(['client_id' => $c->id, 'numero' => 'BL-00001', 'date' => now(), 'show_prices' => true, 'status' => 'delivered', 'tva_rate' => 20, 'remise_type' => 'percent', 'remise_value' => 0, 'total' => 120]);
        $bl->items()->create(['product_id' => $p->id, 'quantity' => 10, 'unit_price' => 10, 'tva_rate' => 20]);

        $res = Livewire::test(\App\Livewire\BonLivraisons\Index::class)->call('duplicate', $bl->id);
        $url = $res->effects['redirect'] ?? '';
        $this->assertStringContainsString('copilot=', $url);
        $this->assertSame(1, BonLivraison::count());                       // nothing saved yet

        parse_str((string) parse_url($url, PHP_URL_QUERY), $q);
        request()->query->set('copilot', $q['copilot']);
        Livewire::withQueryParams(['copilot' => $q['copilot']])->test(\App\Livewire\BonLivraisons\Form::class)
            ->assertSet('client_id', $c->id)->assertSet('items.0.product_id', $p->id)->assertSet('items.0.quantity', 10.0);
    }

    public function test_delivery_note_list_opens_on_today(): void
    {
        $this->companyUser('MA');
        $c = \App\Models\Client::create(['name' => 'Client BL']);
        foreach (['BL-TODAY' => now(), 'BL-OLD' => now()->subMonths(2)] as $num => $date) {
            \App\Models\BonLivraison::create(['numero' => $num, 'client_id' => $c->id, 'date' => $date->format('Y-m-d'), 'status' => 'draft', 'total' => 10]);
        }
        $today = now()->format('Y-m-d');
        $old = now()->subMonths(2)->format('Y-m-d');

        Livewire::test(\App\Livewire\BonLivraisons\Index::class)
            ->assertSet('dateStart', $today)->assertSet('dateEnd', $today)
            ->assertSee('BL-TODAY')->assertDontSee('BL-OLD')
            ->set('dateEnd', $old)->assertSet('dateStart', $today)->assertSee('BL-OLD')->assertDontSee('BL-TODAY')
            ->set('dateStart', $old)->assertSee('BL-OLD')
            ->call('showAll')->assertSee('BL-OLD')->assertSee('BL-TODAY')
            ->call('resetFilters')->assertSet('dateStart', $today)->assertDontSee('BL-OLD');
    }

    public function test_quote_and_invoice_lists_open_on_today_and_forget_hidden_selections(): void
    {
        $this->companyUser('MA');
        $today = now()->format('Y-m-d');

        Livewire::test(\App\Livewire\Devis\Index::class)
            ->assertSet('dateStart', $today)->assertSet('dateEnd', $today)->assertSee('Voir tous les devis')
            ->call('showAll')->assertSet('dateStart', '')->assertSee('Tous les devis, toutes dates.')
            ->call('resetFilters')->assertSet('dateStart', $today);

        Livewire::test(\App\Livewire\Factures\Index::class)
            ->assertSet('dateStart', $today)->assertSet('dateEnd', $today)->assertSee('Voir toutes les factures')
            ->set('selected', ['1', '2'])->call('showAll')->assertSet('selected', [])
            ->set('selected', ['1'])->set('dateStart', $today)->assertSet('selected', [])
            ->call('resetFilters')->assertSet('dateStart', $today);
    }

    public function test_picking_the_start_date_leaves_the_end_date_on_today(): void
    {
        $this->companyUser('MA');
        $c = $this->client('Martin');
        foreach (['DEV-A' => '2026-10-05', 'DEV-B' => '2026-10-06'] as $n => $d) {
            Devis::create(['client_id' => $c->id, 'numero' => $n, 'date' => $d, 'status' => 'sent', 'tva_rate' => 20, 'total_ht' => 10, 'total_ttc' => 12, 'remise_type' => 'percent', 'remise_value' => 0]);
        }
        Livewire::test(\App\Livewire\Devis\Index::class)
            ->set('dateStart', '2026-10-05')->assertSet('dateEnd', now()->format('Y-m-d'))->assertSee('DEV-A')->assertSee('DEV-B')
            ->set('dateEnd', '2026-10-05')->assertSet('dateStart', '2026-10-05')->assertSee('DEV-A')->assertDontSee('DEV-B')
            ->set('dateStart', '2026-10-01')->assertSet('dateEnd', '2026-10-05')          // a chosen « Au » is kept
            ->call('showAll')->set('dateStart', '2026-10-06')->assertSet('dateEnd', now()->format('Y-m-d'))
            ->assertSee('DEV-B')->assertDontSee('DEV-A');

        // back from saving a document dated another day: the period starts there and still ends today
        session()->flash('list_day', '2026-10-05');
        Livewire::test(\App\Livewire\Devis\Index::class)
            ->assertSet('dateStart', '2026-10-05')->assertSet('dateEnd', now()->format('Y-m-d'))->assertSee('DEV-A');
    }

    public function test_typing_the_end_date_keeps_the_start_date(): void
    {
        $this->companyUser('MA');
        $c = $this->client('Martin');
        foreach (['DEV-BEFORE' => '2026-11-01', 'DEV-IN' => '2026-11-15', 'DEV-AFTER' => '2026-11-25'] as $n => $d) {
            Devis::create(['client_id' => $c->id, 'numero' => $n, 'date' => $d, 'status' => 'sent', 'tva_rate' => 20, 'total_ht' => 10, 'total_ttc' => 12, 'remise_type' => 'percent', 'remise_value' => 0]);
        }
        // typing « 20 » in « Au » sends the 2nd first, then the 20th
        Livewire::test(\App\Livewire\Devis\Index::class)
            ->set('dateStart', '2026-11-10')
            ->set('dateEnd', '2026-11-02')->assertSet('dateStart', '2026-11-10')
            ->set('dateEnd', '2026-11-20')->assertSet('dateStart', '2026-11-10')
            ->assertSee('DEV-IN')->assertDontSee('DEV-BEFORE')->assertDontSee('DEV-AFTER');
    }

    public function test_quote_number_can_be_typed_and_saving_returns_to_the_list(): void
    {
        $this->companyUser('MA');
        $c = $this->client('Martin');
        $p = $this->product('Fer');
        $form = fn () => Livewire::test(\App\Livewire\Devis\Form::class)->set('client_id', $c->id)->set('items.0.product_id', $p->id)->set('items.0.quantity', 1);

        $form()->set('numero', '001/2026')->set('date', '2026-10-05')->call('save')->assertHasNoErrors()->assertRedirect(route('devis.index'));
        $first = Devis::where('numero', '001/2026')->sole();
        $this->assertSame('2026-10-05', session('list_day'));

        $form()->set('numero', '001/2026')->call('save')->assertHasErrors('numero');
        $form()->set('numero', '50%')->call('save')->assertHasErrors('numero');
        $form()->call('save')->assertHasNoErrors();                              // empty = automatic
        $this->assertSame(1, Devis::where('numero', 'DEV-00001')->count());

        // editing keeps the number, or changes it
        Livewire::test(\App\Livewire\Devis\Form::class, ['devisId' => $first->id])->assertSet('numero', '001/2026')
            ->set('numero', '002/2026')->call('save')->assertHasNoErrors();
        $this->assertSame('002/2026', $first->fresh()->numero);

        $this->get(route('devis.pdf', $first->id))->assertOk();                  // « / » must not break the file name
    }
}
