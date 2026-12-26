<?php

namespace Tests\Feature;

use App\Livewire\CommandesClients\Index as Commandes;
use App\Livewire\Equipe\Index as Equipe;
use App\Livewire\Projects\Index as Projets;
use App\Livewire\Terrain\Livreur;
use App\Livewire\Terrain\Prevendeur;
use App\Livewire\Terrain\Stock;
use App\Models\BonLivraison;
use App\Models\Client;
use App\Models\CommandeClient;
use App\Models\Depense;
use App\Models\Product;
use App\Models\ReglementClient;
use App\Models\Societe;
use App\Models\User;
use App\Support\MenuItems;
use App\Support\Prevente;
use App\Support\PreventeException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Module « Prévente & Livraison » (2026-12-26). */
class PreventeTest extends TestCase
{
    use RefreshDatabase;

    private User $patron;

    private Product $p;

    private Client $c;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-15 10:00:00');
        $this->patron = $this->societe();
        $this->p = $this->product('CAFE', 100, 30, 50);
        $this->c = $this->client('Café Atlas');
    }

    private function societe(): User
    {
        $u = $this->companyUser('MA', ['currency' => 'MAD', 'tva_rate_default' => 0]);
        $u->project->forceFill(['prevente' => true])->save();

        return $u->fresh();
    }

    private function membre(string $role, array $plus = [], ?User $patron = null): User
    {
        $u = new User;
        $u->forceFill($plus + ['name' => ucfirst($role), 'phone' => '2126'.random_int(10000000, 99999999), 'password' => bcrypt('secret-pass-123'), 'role' => 'user', 'status' => 'active',
            'project_id' => ($patron ?? $this->patron)->project_id, 'is_demo' => false, 'terrain_role' => $role, 'permissions' => [], 'commission_pct' => $role === 'prevendeur' ? 4 : null])->save();

        return $u->fresh();
    }

    private function en(User $u): static
    {
        $this->actingAs($u);

        return $this;
    }

    private function commande(User $prev, float $q = 10, array $opt = []): CommandeClient
    {
        $this->en($prev);

        return Prevente::commander($prev, $this->c, [$this->p->id => $q], ...$opt)->fresh();
    }

    private function livree(User $prev, User $liv, float $q = 10, float $recu = 0): CommandeClient
    {
        $c = $this->commande($prev, $q);
        $this->en($liv);
        Prevente::charger($liv, $c->id);
        Prevente::livrer($liv, $c->id, [], $recu);

        return $c->fresh();
    }

    public function test_the_whole_way_from_the_order_to_the_money(): void
    {
        $prev = $this->membre('prevendeur');
        $liv = $this->membre('livreur');

        $this->en($prev);
        Livewire::test(Prevendeur::class)->assertSee('Nouvelle commande')->set('client_id', $this->c->id)
            ->call('envoyer', [$this->p->id => 10], false, 'Avant midi', '2026-12-16')->assertReturned(true)->assertSee('envoyée au livreur');
        $c = CommandeClient::first();
        $this->assertSame(['attente', $prev->id, $liv->id, 4.0, 500.0], [$c->status, $c->prevendeur_id, $c->livreur_id, $c->commission_pct, (float) $c->total]);
        $this->assertEquals(100, $this->p->fresh()->stock_qty);   // only reserved

        $this->en($liv);
        Livewire::test(Livreur::class)->assertSee('Café Atlas')->assertSee('Avant midi')->call('charger', $c->id)->assertSee('chargée')
            ->call('livraison', $c->id)->assertSet('montant', 500.0)->set('montant', '300')->call('livrer')->assertSee('Livrée (')->assertSet('ouverte', null);
        $c->refresh();
        $bl = BonLivraison::first();
        $this->assertSame(['livree', $bl->id], [$c->status, $c->bon_livraison_id]);
        $this->assertTrue($bl->sans_tva);
        $this->assertEquals([90, 500, 300, 200], [$this->p->fresh()->stock_qty, $bl->total, $bl->montantRegle(), $bl->resteAPayer()]);
        $this->assertEquals(200, $this->c->solde());
        $this->assertEquals(300, Prevente::encaisse($liv->id, now(), now()));

        $this->en($prev);
        Livewire::test(Prevendeur::class)->call('ouvrir', 'commandes')->assertSeeHtml('data-sp="commission">20,00');
    }

    public function test_two_orders_cannot_sell_the_same_goods(): void
    {
        $a = $this->membre('prevendeur');
        $b = $this->membre('prevendeur');
        $this->commande($a, 95);
        try {
            $this->commande($b, 6);
            $this->fail('oversold');
        } catch (PreventeException $e) {
            $this->assertStringContainsString('5 disponible', $e->getMessage());
        }
        $this->commande($b, 5);
        $this->assertSame(2, CommandeClient::count());
        // cancelled before the loading: the goods are free again
        Livewire::test(Prevendeur::class)->call('annuler', CommandeClient::latest('id')->first()->id)->assertSee('Commande annulée');
        $this->assertEquals([$this->p->id => 95.0], Prevente::reserves());
    }

    public function test_bad_orders_are_refused(): void
    {
        $prev = $this->membre('prevendeur');
        $this->en($prev);
        Livewire::test(Prevendeur::class)->call('envoyer', [$this->p->id => 1])->assertReturned(false)->assertSee('Choisissez le client.')
            ->set('client_id', $this->c->id)->call('envoyer', [])->assertReturned(false)->assertSee('Ajoutez au moins un produit.')
            ->call('envoyer', [$this->p->id => -3])->assertReturned(false)->call('envoyer', [999 => 2])->assertReturned(false);
        $this->assertSame(0, CommandeClient::count());
    }

    public function test_wholesale_price_and_vat_company(): void
    {
        $this->p->update(['wholesale_price' => 40]);
        $prev = $this->membre('prevendeur');
        $this->assertEquals(400, $this->commande($prev, 10, [true])->total);
        // a company that charges VAT: the customer pays the listed price, VAT inside
        $fr = $this->companyUser('FR');
        $fr->project->forceFill(['prevente' => true])->save();
        $p = $this->product('X', 10, 5, 12);
        $c = $this->client();
        $u = $this->membre('prevendeur', [], $fr);
        $this->en($u);
        $o = Prevente::commander($u, $c, [$p->id => 2])->fresh();
        $this->assertEquals([20, 24], [$o->total_ht, $o->total]);
    }

    public function test_partial_delivery_refusal_and_double_click(): void
    {
        $prev = $this->membre('prevendeur');
        $liv = $this->membre('livreur');
        $c = $this->commande($prev, 10);
        $this->en($liv);
        $t = Livewire::test(Livreur::class)->call('charger', $c->id)->call('livraison', $c->id);
        $line = $c->items->first()->id;
        $t->set("quantites.$line", 11)->call('livrer')->assertSee('pas plus que la commande');
        $t->set("quantites.$line", 6)->set('montant', '900')->call('livrer')->assertSee('Le montant reçu doit être');
        $this->assertSame(0, BonLivraison::count());
        $t->set('montant', '300')->call('livrer');
        $this->assertEquals([94, 300], [$this->p->fresh()->stock_qty, BonLivraison::first()->total]);
        try {
            Prevente::livrer($liv, $c->id, [], 0);
            $this->fail('delivered twice');
        } catch (PreventeException) {
            $this->assertSame(1, BonLivraison::count());
        }

        $c2 = $this->commande($prev, 10);
        $this->en($liv);
        Livewire::test(Livreur::class)->call('charger', $c2->id)->call('livraison', $c2->id, true)->set('motif', 'Fermé')->call('refuser')->assertSee('refus enregistré');
        $this->assertSame('annulee', $c2->fresh()->status);
        $this->assertStringContainsString('Fermé', $c2->fresh()->notes);
        $this->assertEquals(94, $this->p->fresh()->stock_qty);
        $this->assertSame([], Prevente::reserves());
    }

    public function test_a_livreur_only_handles_his_orders(): void
    {
        $prev = $this->membre('prevendeur');
        $l1 = $this->membre('livreur', ['name' => 'Ali']);
        $l2 = $this->membre('livreur', ['name' => 'Omar']);
        $c = $this->commande($prev, 2);
        $this->assertNull($c->livreur_id);   // two livreurs: the boss chooses, or the first who loads it
        $this->en($this->patron);
        Livewire::test(Equipe::class)->assertSee('À attribuer')->call('attribuer', $c->id, $l1->id);
        $this->assertSame($l1->id, $c->fresh()->livreur_id);
        $this->en($l2);
        Livewire::test(Livreur::class)->assertDontSee('Café Atlas')->call('charger', $c->id)->assertSee('a changé entre-temps');
        $this->assertSame('attente', $c->fresh()->status);
    }

    public function test_field_staff_are_kept_on_their_page_without_margins(): void
    {
        $prev = $this->membre('prevendeur');
        $liv = $this->membre('livreur');
        $ven = $this->membre('vendeur');
        $this->p->update(['purchase_price' => 31.37]);
        foreach ([[$prev, 'terrain.prevente'], [$liv, 'terrain.livraisons'], [$ven, 'terrain.stock']] as [$u, $page]) {
            $this->en($u);
            $this->get(route($page))->assertOk()->assertDontSee('31.37')->assertDontSee('31,37');
            foreach (['dashboard', 'products.index', 'factures.index', 'equipe.index', 'cheques.ecrire', 'profile', 'commandes-clients.index', 'terrain.accueil'] as $r) {
                $this->get(route($r))->assertRedirect(route($page));
            }
            foreach (['telecharger', 'marges', 'produits_prix_achat', 'gestion_societe'] as $k) {
                $this->assertFalse($u->hasPermission($k));
            }
        }
        // afterwards: a page refused by Livewire leaves its own redirector in the test process
        foreach ([[$prev, 'terrain.prevente'], [$liv, 'terrain.livraisons'], [$ven, 'terrain.stock']] as [$u, $page]) {
            foreach (array_diff(['terrain.prevente', 'terrain.livraisons', 'terrain.stock'], [$page]) as $r) {
                $this->en($u)->get(route($r))->assertForbidden();
            }
        }
        // the vendeur sees quantities, no price at all, and what is reserved is not available
        $this->commande($prev, 40);
        $this->en($ven);
        $this->assertSame([['id' => $this->p->id, 'n' => 'Produit CAFE', 'r' => 'CAFE', 'u' => 'pièce', 's' => 60.0]], Livewire::test(Stock::class)->viewData('produits'));
    }

    public function test_module_off_hides_everything(): void
    {
        $prev = $this->membre('prevendeur');
        $this->en($this->patron)->get(route('equipe.index'))->assertOk();
        $this->assertStringContainsString('Équipe terrain', $this->get(route('commandes-clients.index'))->getContent());
        $this->patron->project->forceFill(['prevente' => false])->save();
        $this->en($this->patron->fresh())->get(route('equipe.index'))->assertForbidden();
        $this->assertStringNotContainsString('Équipe terrain', $this->get(route('commandes-clients.index'))->assertDontSee('Chargée')->getContent());
        $this->assertArrayNotHasKey('equipe.index', collect(MenuItems::resolve(null)['sections'])->flatMap(fn ($s) => $s['items'])->keyBy('key')->all());
        $this->en($prev->fresh())->get(route('terrain.prevente'))->assertForbidden();
    }

    public function test_only_the_superadmin_switches_the_module(): void
    {
        $this->en($this->patron);
        Livewire::test(Projets::class)->assertForbidden();
        $s = $this->companyUser('MA', [], ['is_superadmin' => true]);
        Livewire::test(Projets::class)->call('togglePrevente', $this->patron->project_id);
        $this->assertFalse((bool) $this->patron->project->fresh()->prevente);
    }

    public function test_the_boss_creates_a_member_who_signs_in_with_his_number(): void
    {
        $this->en($this->patron);
        $t = Livewire::test(Equipe::class)->call('nouveau')->set('nom', 'Said')->set('telephone', '0612345678')->set('pct', '')->call('enregistrer')->assertHasErrors('pct');
        $t->set('pct', '3,5')->set('motDePasse', 'motdepasse9')->call('enregistrer')->assertHasNoErrors()->assertSee('Accès à envoyer à')->assertSee('motdepasse9');
        $u = User::where('phone', '212612345678')->first();
        $this->assertSame([3.5, 'prevendeur', 'user', $this->patron->project_id], [$u->commission_pct, $u->terrain_role, $u->role, $u->project_id]);
        Livewire::test(Equipe::class)->call('nouveau')->set('nom', 'Autre')->set('telephone', '0612345678')->set('pct', 3)->call('enregistrer')->assertHasErrors('telephone');
        Livewire::test(Equipe::class)->call('nouveau', 'vendeur')->set('nom', 'Karim')->set('telephone', '0612345679')->call('enregistrer')->assertHasNoErrors()->assertSee('Faire un BL');
        $this->assertSame('Karim (vendeur)', Client::find(User::where('phone', '212612345679')->value('client_id'))->name);

        auth()->logout();
        \Livewire\Volt\Volt::test('pages.auth.login')->set('form.email', '0612345678')->set('form.password', 'motdepasse9')->call('login')->assertHasNoErrors();
        $this->assertAuthenticatedAs($u);
    }

    public function test_vendeur_accounts_are_not_customers_for_the_prevendeur(): void
    {
        $v = $this->client('Karim (vendeur)');
        $this->membre('vendeur', ['client_id' => $v->id]);
        $this->en($this->membre('prevendeur'));
        $t = Livewire::test(Prevendeur::class);
        $this->assertSame(['Café Atlas'], array_column($t->viewData('clients'), 'label'));
        $t->set('nouveau', true)->set('nom', 'Snack Nour')->set('telephone', '0611')->call('ajouterClient')->assertHasNoErrors();
        $this->assertSame('Snack Nour', Client::find($t->get('client_id'))->name);
        $t->set('client_id', $v->id)->call('envoyer', [$this->p->id => 1])->assertReturned(false);
    }

    public function test_commission_keeps_its_rate_and_follows_the_delivery(): void
    {
        $prev = $this->membre('prevendeur');
        $liv = $this->membre('livreur');
        $c = $this->commande($prev, 10);                       // 4 %
        $prev->forceFill(['commission_pct' => 5])->save();
        $this->livree($prev->fresh(), $liv, 2);                // 5 % of 100
        [$du, $au] = Prevente::mois('2026-12');
        $this->assertEquals(5, Prevente::livrees($du, $au)->sum('commission'));   // the first one is not delivered
        $this->travelTo('2027-01-04 10:00:00');
        $this->en($liv);
        Prevente::charger($liv, $c->id);
        $bl = Prevente::livrer($liv, $c->id, [], 0);
        $this->assertEquals(5, Prevente::livrees($du, $au)->sum('commission'));
        $this->assertEquals(20, Prevente::livrees(...Prevente::mois('2027-01'))->sum('commission'));
        $this->en($this->patron);
        $bl->delete();                                          // deleted BL: no commission, the goods come back
        $this->assertEquals(0, Prevente::livrees(...Prevente::mois('2027-01'))->sum('commission'));
        $this->assertEquals(98, $this->p->fresh()->stock_qty);
    }

    public function test_result_of_the_month(): void
    {
        $prev = $this->membre('prevendeur');
        $liv = $this->membre('livreur');
        $this->livree($prev, $liv, 10, 500);                    // sales 500, cost 300, commission 20
        $this->en($this->patron);
        Depense::create(['date' => '2026-12-03', 'categorie' => 'autre', 'libelle' => 'Gasoil', 'montant_ttc' => 80, 'montant_tva' => 0]);
        Depense::create(['date' => '2026-11-03', 'categorie' => 'autre', 'libelle' => 'Ancien', 'montant_ttc' => 999, 'montant_tva' => 0]);
        $r = Prevente::resultat(...Prevente::mois('2026-12'));
        $this->assertEquals([500, 300, 80, 20, 100, 0], [$r['ventes'], $r['cout'], $r['frais'], $r['commissions'], $r['net'], $r['sans_prix']]);
        Livewire::test(Equipe::class)->assertSee('Résultat du mois')->assertSee('Prevendeur')->assertSee('Ce qu’il vous reste');
        $this->p->update(['purchase_price' => 0]);
        Livewire::test(Equipe::class)->assertSee('Produits vendus sans prix d’achat');
        $this->assertEquals(0, Prevente::resultat(...Prevente::mois('2026-10'))['net']);
    }

    public function test_result_counts_the_till_and_takes_vat_out(): void
    {
        $fr = $this->companyUser('FR', ['caisse_enabled' => true]);
        $fr->project->forceFill(['prevente' => true])->save();
        $p = $this->product('T', 50, 5, 12);
        $bl = BonLivraison::create(['client_id' => $this->client()->id, 'numero' => 'BL-1', 'date' => '2026-12-10', 'status' => 'delivered', 'tva_rate' => 20, 'remise_type' => 'percent', 'remise_value' => 0, 'total' => 0, 'show_prices' => true]);
        $bl->items()->create(['product_id' => $p->id, 'quantity' => 4, 'unit_price' => 10, 'tva_rate' => 20, 'total' => 40]);
        $bl->recalculateTotals();
        $r = Prevente::resultat(...Prevente::mois('2026-12'));
        $this->assertEquals([40, 20, 20], [$r['ventes'], $r['cout'], $r['net']]);
    }

    public function test_statement_pdf_and_companies_stay_apart(): void
    {
        $prev = $this->membre('prevendeur');
        $liv = $this->membre('livreur');
        $c = $this->livree($prev, $liv, 10);
        $this->en($this->patron)->get(route('equipe.releve.pdf', [$prev->id, '2026-12']))->assertOk()->assertHeader('content-type', 'application/pdf');

        $autre = $this->societe();
        $this->en($autre)->get(route('equipe.releve.pdf', [$prev->id, '2026-12']))->assertNotFound();
        Livewire::test(Equipe::class)->assertDontSee('Café Atlas');
        $espion = $this->membre('livreur', [], $autre);
        $this->en($espion);
        $this->assertNull(Prevente::pour($espion)->find($c->id));
        $faux = $this->membre('prevendeur', [], $autre);
        $this->en($faux);
        try {
            Prevente::commander($faux, $this->c, [$this->p->id => 1]);
            $this->fail('sold the goods of another company');
        } catch (PreventeException) {
            $this->assertSame(0, CommandeClient::count());
        }
    }

    public function test_the_office_cannot_change_a_loaded_order(): void
    {
        $prev = $this->membre('prevendeur');
        $liv = $this->membre('livreur');
        $c = $this->commande($prev, 1);
        $this->en($liv);
        Prevente::charger($liv, $c->id);
        $this->en($this->patron);
        Livewire::test(Commandes::class)->call('changer', $c->id, 'annulee');
        $this->assertSame('chargee', $c->fresh()->status);
    }

    public function test_arabic_pages(): void
    {
        $prev = $this->membre('prevendeur');
        $this->en($prev)->withSession(['locale' => 'ar'])->get(route('terrain.prevente'))->assertOk()->assertSee('طلب جديد')->assertDontSee('Nouvelle commande')->assertDontSee('Envoyer au livreur');
        $this->en($this->membre('livreur'))->withSession(['locale' => 'ar'])->get(route('terrain.livraisons'))->assertOk()->assertDontSee('À charger')->assertDontSee('Aucune commande');
        $this->en($this->membre('vendeur'))->withSession(['locale' => 'ar'])->get(route('terrain.stock'))->assertOk()->assertDontSee('Stock du magasin');
        $this->en($this->patron)->withSession(['locale' => 'ar'])->get(route('equipe.index'))->assertOk()->assertDontSee('Équipe terrain')->assertDontSee('Résultat du mois');
    }
}
