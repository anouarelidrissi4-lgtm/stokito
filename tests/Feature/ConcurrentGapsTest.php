<?php

namespace Tests\Feature;

use App\Livewire\BonLivraisons\Form as BlForm;
use App\Livewire\Caisse\Pos;
use App\Livewire\ChequesClients\Index as Cheques;
use App\Livewire\Clients\Index as Clients;
use App\Livewire\CommandesClients\Form as CommandeForm;
use App\Livewire\Factures\Form as FactureForm;
use App\Livewire\Retours\Index as RetoursPage;
use App\Models\BonLivraison;
use App\Models\BonRetour;
use App\Models\CaisseAttente;
use App\Models\CaisseTicket;
use App\Models\Client;
use App\Models\CommandeClient;
use App\Models\ReglementClient;
use App\Support\DocumentPdf;
use App\Support\GrandLivre;
use App\Support\OrderPdf;
use App\Support\PeriodStats;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** The features added on 2026-12-04: opening balance, credit sale, hold, returns, orders, cheques, periods. */
class ConcurrentGapsTest extends TestCase
{
    use RefreshDatabase;

    private function creditSale(Client $client, int $qty = 5, string $acompte = ''): BonLivraison
    {
        $p = $this->product('CR'.uniqid(), 100, 5, 12);
        $c = Livewire::test(Pos::class)->call('addProduct', $p->id)->set('cart.0.quantity', $qty)->set('client_id', $client->id)
            ->call('openCredit')->set('acompte', $acompte)->call('vendreACredit')->assertHasNoErrors();

        return BonLivraison::findOrFail($c->get('lastBlId'));
    }

    public function test_opening_balance_counts_in_balance_and_ledger(): void
    {
        $this->companyUser('MA');
        Livewire::test(Clients::class)->call('create')->set('name', 'Ancien Client')->set('solde_ouverture', 1500)->call('save')->assertHasNoErrors();
        $client = Client::where('name', 'Ancien Client')->firstOrFail();
        $this->assertSame(1500.0, $client->solde());
        $ledger = GrandLivre::client($client);
        $this->assertSame('ouverture', $ledger['rows'][0]['kind']);
        $this->assertSame(1500.0, $ledger['soldePeriode']);
    }

    public function test_credit_sale_from_the_till_makes_a_delivery_note_not_a_ticket(): void
    {
        $this->companyUser('MA', ['caisse_enabled' => true, 'tva_rate_default' => 20]);
        $client = $this->client('Crédit');
        $bl = $this->creditSale($client, 5, '20');
        $this->assertSame('delivered', $bl->status);
        $this->assertEqualsWithDelta(60.0, (float) $bl->total, 0.02);
        $this->assertSame(95.0, (float) $bl->items->first()->product->fresh()->stock_qty);
        $this->assertEqualsWithDelta(40.0, $bl->resteAPayer(), 0.02);
        $this->assertEqualsWithDelta(40.0, $client->solde(), 0.02);
        $this->assertSame(0, CaisseTicket::count());
        $totals = DocumentPdf::bonLivraisonData($bl->fresh())['totals'];
        $this->assertSame(20.0, $totals['paye']);
        $this->get(route('bon-livraisons.ticket', $bl->id))->assertOk()->assertSee($bl->numero)->assertSee('Reste à payer');
        $this->get(route('bon-livraisons.index'))->assertOk()->assertSee('Régler');
        $this->assertStringStartsWith('%PDF', DocumentPdf::bonLivraison($bl->fresh())->output());
    }

    public function test_credit_sale_needs_a_customer(): void
    {
        $this->companyUser('MA', ['caisse_enabled' => true]);
        $p = $this->product('NC');
        Livewire::test(Pos::class)->call('addProduct', $p->id)->call('openCredit')->call('vendreACredit')->assertHasErrors('credit');
        $this->assertSame(0, BonLivraison::count());
    }

    public function test_a_sale_can_be_put_on_hold_and_taken_back(): void
    {
        $this->companyUser('MA', ['caisse_enabled' => true]);
        $p = $this->product('HO');
        $pos = Livewire::test(Pos::class)->call('addProduct', $p->id)->call('suspendre')->assertSet('cart', []);
        $held = CaisseAttente::firstOrFail();
        $pos->call('reprendre', $held->id)->assertCount('cart', 1);
        $this->assertSame(0, CaisseAttente::count());
        $this->assertSame(100.0, (float) $p->fresh()->stock_qty);
    }

    public function test_return_puts_stock_back_lowers_the_balance_and_is_not_invoiced(): void
    {
        $this->companyUser('MA', ['caisse_enabled' => true, 'tva_rate_default' => 20]);
        $client = $this->client('Retour');
        $bl = $this->creditSale($client, 5);
        $item = $bl->items->first();
        Livewire::test(RetoursPage::class)->call('choisir', $bl->id)->set("quantites.{$item->id}", 2)->call('enregistrer')->assertHasNoErrors();
        $this->assertSame(97.0, (float) $item->product->fresh()->stock_qty);
        $this->assertEqualsWithDelta(36.0, $client->solde(), 0.02);
        $this->assertEqualsWithDelta(36.0, $bl->fresh()->resteAPayer(), 0.02);
        $this->assertStringStartsWith('%PDF', OrderPdf::pdf(BonRetour::firstOrFail())->output());

        Livewire::test(RetoursPage::class)->call('choisir', $bl->id)->set("quantites.{$item->id}", 4)->call('enregistrer')->assertHasErrors('retour');
        Livewire::test(BlForm::class, ['bonLivraisonId' => $bl->id])->call('save')->assertHasErrors('items');
        Livewire::test(FactureForm::class, ['blId' => $bl->id])->assertSet('items.0.quantity', 3.0);

        Livewire::test(RetoursPage::class)->call('supprimer', BonRetour::firstOrFail()->id);
        $this->assertSame(95.0, (float) $item->product->fresh()->stock_qty);
        $this->assertEqualsWithDelta(60.0, $client->solde(), 0.02);
    }

    public function test_full_return_leaves_nothing_owed(): void
    {
        $this->companyUser('MA', ['caisse_enabled' => true, 'tva_rate_default' => 20]);
        $client = $this->client('Tout');
        $bl = $this->creditSale($client, 7);
        $item = $bl->items->first();
        Livewire::test(RetoursPage::class)->call('choisir', $bl->id)->set("quantites.{$item->id}", 7)->call('enregistrer')->assertHasNoErrors();
        $this->assertSame(0.0, round($client->solde(), 2));
    }

    public function test_customer_order_changes_nothing_until_it_is_delivered(): void
    {
        $this->companyUser('MA', ['tva_rate_default' => 20]);
        $client = $this->client('Commande');
        $p = $this->product('CM', 50, 5, 12);
        Livewire::test(CommandeForm::class)->set('client_id', $client->id)->set('items.0.product_id', $p->id)->set('items.0.quantity', 3)->call('save')->assertHasNoErrors();
        $cmd = CommandeClient::firstOrFail();
        $this->assertSame('attente', $cmd->status);
        $this->assertEqualsWithDelta(36.0, (float) $cmd->total, 0.02);
        $this->assertSame(50.0, (float) $p->fresh()->stock_qty);
        $this->assertSame(0.0, $client->solde());
        $this->get(route('commandes-clients.index'))->assertOk()->assertSee($cmd->numero);
        $this->assertStringStartsWith('%PDF', OrderPdf::pdf($cmd)->output());

        Livewire::withQueryParams(['commande' => $cmd->id])->test(BlForm::class)
            ->assertSet('client_id', $client->id)->set('status', 'delivered')->call('save')->assertHasNoErrors();
        $this->assertSame('livree', $cmd->fresh()->status);
        $this->assertSame(47.0, (float) $p->fresh()->stock_qty);
    }

    public function test_customer_cheques_are_listed_alerted_and_marked_cashed(): void
    {
        $this->companyUser('MA');
        $client = $this->client('Chèque');
        $r = ReglementClient::create(['client_id' => $client->id, 'montant' => 900, 'date' => now(), 'mode' => 'cheque', 'numero_cheque' => '778899', 'date_echeance' => now()->addDays(3)]);
        ReglementClient::create(['client_id' => $client->id, 'montant' => 100, 'date' => now(), 'mode' => 'especes']);
        $this->assertSame(1, ReglementClient::aEncaisser(7)->count());
        $this->get(route('dashboard'))->assertOk()->assertSee('à encaisser');
        $this->get(route('cheques-clients.index'))->assertOk()->assertSee('778899');
        Livewire::test(Cheques::class)->call('encaisser', $r->id);
        $this->assertSame(0, ReglementClient::aEncaisser(7)->count());
    }

    public function test_dashboard_period_and_client_shortcuts(): void
    {
        $this->companyUser('MA', ['caisse_enabled' => true, 'tva_rate_default' => 20]);
        $client = $this->client('Période');
        $this->creditSale($client, 5, '10');
        [, $from, $to] = PeriodStats::range('jour');
        $stats = PeriodStats::compute($from, $to);
        $this->assertEqualsWithDelta(60.0, $stats['ventes'], 0.02);
        $this->assertSame(10.0, $stats['encaisse']);
        [, $from, $to] = PeriodStats::range('hier');
        $this->assertSame(0.0, PeriodStats::compute($from, $to)['ventes']);
        $this->get(route('dashboard', ['periode' => 'perso', 'du' => now()->toDateString(), 'au' => now()->toDateString()]))->assertOk()->assertSee('Période');
        $this->get(route('dossier-clients.show', $client->id))->assertOk()->assertSee('client='.$client->id, false);
        $this->get(route('bon-livraisons.create', ['client' => $client->id]))->assertOk();
        $this->get(route('devis.create', ['client' => $client->id]))->assertOk();
        $this->get(route('factures.create', ['client' => $client->id]))->assertOk();
        $this->get(route('reglements-clients.create', ['client' => $client->id]))->assertOk();
        $this->get(route('clients.index'))->assertOk()->assertSee('Dossier');
        $this->get(route('retours-clients.index'))->assertOk();
        // the page stays reachable but is no longer in the sidebar
        $this->get(route('dashboard'))->assertOk()->assertDontSee(route('retours-clients.index'), false);
        $this->get(route('commandes-clients.create'))->assertOk();
    }

    public function test_another_company_cannot_open_these_documents(): void
    {
        $this->companyUser('MA', ['caisse_enabled' => true]);
        $bl = $this->creditSale($this->client('A'), 2);
        $this->companyUser('MA');
        $this->get(route('bon-livraisons.ticket', $bl->id))->assertNotFound();
        $this->assertSame(0, ReglementClient::count() + CommandeClient::count() + BonRetour::count());
    }
}
