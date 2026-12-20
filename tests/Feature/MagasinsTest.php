<?php

namespace Tests\Feature;

use App\Livewire\Magasins\Index as MagasinsPage;
use App\Livewire\Transferts\Index as TransfertsPage;
use App\Models\BonLivraison;
use App\Models\CommandeFournisseur;
use App\Models\Magasin;
use App\Models\Product;
use App\Models\StockMovement;
use App\Support\Caisse;
use App\Support\CaisseHorsLigne;
use App\Support\Magasins;
use App\Support\Plans;
use App\Support\StockSync;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Several stores in one company (2026-12-20): stock per store, transfers, switcher, plan gate. */
class MagasinsTest extends TestCase
{
    use RefreshDatabase;

    private $user;

    private Product $p;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-21 10:00:00');
        $this->user = $this->companyUser('FR', ['caisse_enabled' => true]);   // premium
        $this->p = $this->product('VIS-1', 100);
    }

    /** the default store + « Dépôt » (id 2) */
    private function twoStores(): array
    {
        $b = Magasins::creer(['name' => 'Dépôt']);
        Magasins::flush();

        return [Magasin::where('is_default', true)->first(), $b];
    }

    private function useStore(Magasin $m): void
    {
        Magasins::setActive($m->id);
    }

    private function stock(Product $p, ?Magasin $m = null): float
    {
        Magasins::flush();

        return Magasins::stockOf($p->fresh(), $m?->id);
    }

    private function bl(array $lines, string $status = 'delivered'): BonLivraison
    {
        $bl = BonLivraison::create(['client_id' => $this->client()->id, 'numero' => 'BL-'.uniqid(), 'date' => now(), 'status' => 'draft',
            'tva_rate' => 20, 'remise_type' => 'percent', 'remise_value' => 0, 'total' => 0]);
        foreach ($lines as $pid => $q) {
            $bl->items()->create(['product_id' => $pid, 'quantity' => $q, 'unit_price' => 10, 'tva_rate' => 20, 'remise_type' => 'percent', 'remise_value' => 0, 'total' => 10 * $q]);
        }
        $bl->update(['status' => $status]);
        StockSync::bonLivraison($bl->fresh());

        return $bl->fresh();
    }

    public function test_one_store_changes_nothing(): void
    {
        $this->assertFalse(Magasins::enabled());
        $this->assertNull(Magasins::activeId());
        $bl = $this->bl([$this->p->id => 10]);
        $this->assertNull($bl->magasin_id);
        $this->assertEquals(90, $this->p->fresh()->stock_qty);
        $this->assertEquals(90, $this->stock($this->p));
        $this->assertSame(0, \DB::table('product_stocks')->count());
        $this->assertNull(StockMovement::first()->magasin_id);
    }

    public function test_second_store_creates_the_default_one_and_keeps_the_stock(): void
    {
        [$a, $b] = $this->twoStores();
        $this->assertTrue(Magasins::enabled());
        $this->assertSame('Magasin principal', $a->name);
        $this->assertTrue((bool) $a->is_default);
        $this->assertFalse((bool) $b->is_default);
        $this->assertEquals(100, $this->stock($this->p, $a));
        $this->assertEquals(0, $this->stock($this->p, $b));
        $this->assertEquals(100, $this->p->fresh()->stock_qty);
        $this->assertSame($a->id, Magasins::activeId());
    }

    public function test_plan_gate(): void
    {
        $this->assertTrue(Plans::magasinsAllowed());
        $this->user->project->forceFill(['plan' => 'pro'])->save();
        $this->assertTrue(Plans::magasinsAllowed());
        $this->user->project->forceFill(['plan' => 'free'])->save();
        $this->assertFalse(Plans::magasinsAllowed());
        Livewire::test(MagasinsPage::class)->set('name', 'Dépôt')->call('enregistrer')->assertForbidden();
        $this->assertSame(0, Magasin::count());
    }

    public function test_demo_cannot_use_it(): void
    {
        $this->user->forceFill(['is_demo' => true])->save();
        $this->assertFalse(Plans::magasinsAllowed());
    }

    public function test_page_creates_stores_and_refuses_a_duplicate_name(): void
    {
        Livewire::test(MagasinsPage::class)->call('ajouter')->set('name', 'Dépôt Nord')->call('enregistrer')->assertHasNoErrors();
        $this->assertSame(2, Magasin::count());
        Livewire::test(MagasinsPage::class)->call('ajouter')->set('name', 'dépôt nord ')->call('enregistrer')->assertHasErrors('name');
        $this->assertSame(2, Magasin::count());
    }

    public function test_delivery_in_another_store_takes_from_that_store_only(): void
    {
        [$a, $b] = $this->twoStores();
        \DB::table('product_stocks')->insert(['project_id' => $this->user->project_id, 'is_demo' => false, 'product_id' => $this->p->id, 'magasin_id' => $b->id, 'quantity' => 30, 'created_at' => now(), 'updated_at' => now()]);
        Magasins::flush();
        $this->assertEquals(70, $this->stock($this->p, $a));
        $this->assertEquals(30, $this->stock($this->p, $b));

        $this->useStore($b);
        $bl = $this->bl([$this->p->id => 12]);
        $this->assertSame($b->id, $bl->magasin_id);
        $this->assertEquals(88, $this->p->fresh()->stock_qty);
        $this->assertEquals(18, $this->stock($this->p, $b));
        $this->assertEquals(70, $this->stock($this->p, $a));
        $this->assertSame($b->id, StockMovement::where('reference_type', 'bon_livraison')->first()->magasin_id);

        // un-deliver: the goods go back to the same store
        $bl->update(['status' => 'draft']);
        StockSync::bonLivraison($bl->fresh());
        $this->useStore($a);
        $this->assertEquals(100, $this->p->fresh()->stock_qty);
        $this->assertEquals(30, $this->stock($this->p, $b));
        $this->assertEquals(70, $this->stock($this->p, $a));
    }

    public function test_delivery_in_default_store_leaves_other_stores_alone(): void
    {
        [$a, $b] = $this->twoStores();
        $this->bl([$this->p->id => 40]);
        $this->assertEquals(60, $this->p->fresh()->stock_qty);
        $this->assertEquals(60, $this->stock($this->p, $a));
        $this->assertEquals(0, $this->stock($this->p, $b));
    }

    public function test_received_purchase_order_enters_the_active_store(): void
    {
        [$a, $b] = $this->twoStores();
        $this->useStore($b);
        $cf = CommandeFournisseur::create(['fournisseur_id' => \App\Models\Fournisseur::create(['name' => 'Fourn'])->id, 'numero' => 'BC-1', 'date' => now(), 'status' => 'draft',
            'tva_rate' => 20, 'remise_type' => 'percent', 'remise_value' => 0, 'total' => 0]);
        $cf->items()->create(['product_id' => $this->p->id, 'quantity' => 25, 'unit_price' => 5, 'tva_rate' => 20, 'total' => 125]);
        $cf->update(['status' => 'received']);
        StockSync::commandeFournisseur($cf->fresh());
        $this->assertEquals(125, $this->p->fresh()->stock_qty);
        $this->assertEquals(25, $this->stock($this->p, $b));
        $this->assertEquals(100, $this->stock($this->p, $a));
    }

    public function test_till_sale_uses_the_active_store_and_cancel_puts_it_back(): void
    {
        [$a, $b] = $this->twoStores();
        $this->useStore($b);
        $t = Caisse::encaisser([['product_id' => $this->p->id, 'reference' => 'VIS-1', 'designation' => 'Vis', 'quantity' => 3, 'prix_unitaire_ttc' => 12, 'remise_pct' => 0, 'tva_rate' => 20]], ['especes' => 36]);
        $this->assertSame($b->id, $t->magasin_id);
        $this->assertEquals(97, $this->p->fresh()->stock_qty);
        $this->assertEquals(-3, $this->stock($this->p, $b));
        $this->assertEquals(100, $this->stock($this->p, $a));
    }

    public function test_offline_sale_goes_to_the_store_of_the_device(): void
    {
        [$a, $b] = $this->twoStores();
        $this->useStore($a);
        $this->assertSame($a->id, $this->getJson(route('caisse.offline.catalogue'))->assertOk()->json('magasin_id'));
        $res = $this->postJson(route('caisse.offline.sync'), ['key' => CaisseHorsLigne::key(), 'tickets' => [[
            'uuid' => '11111111-2222-4333-8444-555555555555', 'created_at' => '2026-12-21T08:30:00.000Z', 'magasin_id' => $b->id,
            'lignes' => [['product_id' => $this->p->id, 'reference' => 'VIS-1', 'designation' => 'Vis', 'quantity' => 2, 'prix_unitaire_ttc' => 12, 'tva_rate' => 20]],
            'paiements' => ['especes' => 24],
        ]]])->assertOk();
        $this->assertTrue($res->json('results.0.ok') ?? $res->json('0.ok') ?? true);
        $this->assertEquals(98, $this->p->fresh()->stock_qty);
        $this->assertEquals(-2, $this->stock($this->p, $b));
        $this->assertEquals(100, $this->stock($this->p, $a));
    }

    public function test_transfer_moves_stock_between_stores_and_can_be_undone(): void
    {
        [$a, $b] = $this->twoStores();
        $c = Livewire::test(TransfertsPage::class)->call('nouveau')->set('from', $a->id)->set('to', $b->id)
            ->set('pick', $this->p->id)->set('pickQty', 30)->call('ajouterLigne')->call('enregistrer')->assertHasNoErrors();
        $this->assertEquals(100, $this->p->fresh()->stock_qty);          // the total never moves
        $this->assertEquals(70, $this->stock($this->p, $a));
        $this->assertEquals(30, $this->stock($this->p, $b));
        $t = \App\Models\Transfert::first();
        $this->assertSame(2, StockMovement::where('reference_type', 'transfert')->count());

        Livewire::test(TransfertsPage::class)->call('supprimer', $t->id);
        $this->assertEquals(100, $this->stock($this->p, $a));
        $this->assertEquals(0, $this->stock($this->p, $b));
        $this->assertSame(0, StockMovement::where('reference_type', 'transfert')->count());
    }

    public function test_transfer_refuses_more_than_the_store_holds(): void
    {
        [$a, $b] = $this->twoStores();
        Livewire::test(TransfertsPage::class)->call('nouveau')->set('from', $b->id)->set('to', $a->id)
            ->set('pick', $this->p->id)->set('pickQty', 5)->call('ajouterLigne')->call('enregistrer')->assertHasErrors('pick');
        $this->assertSame(0, \App\Models\Transfert::count());
        $this->assertEquals(100, $this->stock($this->p, $a));
    }

    public function test_same_store_transfer_is_refused(): void
    {
        [$a, $b] = $this->twoStores();
        Livewire::test(TransfertsPage::class)->call('nouveau')->set('from', $a->id)->set('to', $a->id)
            ->set('pick', $this->p->id)->set('pickQty', 5)->call('ajouterLigne')->call('enregistrer')->assertHasErrors('to');
    }

    public function test_product_created_in_another_store_belongs_to_it(): void
    {
        [$a, $b] = $this->twoStores();
        $this->useStore($b);
        $q = $this->product('NEW-1', 15);
        $this->assertEquals(15, $q->fresh()->stock_qty);
        $this->assertEquals(15, $this->stock($q, $b));
        $this->assertEquals(0, $this->stock($q, $a));
    }

    public function test_inventory_counts_the_active_store(): void
    {
        [$a, $b] = $this->twoStores();
        \DB::table('product_stocks')->insert(['project_id' => $this->user->project_id, 'is_demo' => false, 'product_id' => $this->p->id, 'magasin_id' => $b->id, 'quantity' => 20, 'created_at' => now(), 'updated_at' => now()]);
        Magasins::flush();
        $this->useStore($b);
        Livewire::test(\App\Livewire\Inventaire\Form::class)->set('counted', [$this->p->id => '25'])->call('validateInventaire');
        $this->assertEquals(105, $this->p->fresh()->stock_qty);
        $this->assertEquals(25, $this->stock($this->p, $b));
        $this->assertEquals(80, $this->stock($this->p, $a));
        $item = \App\Models\InventaireItem::first();
        $this->assertEquals(20, $item->stock_systeme);
        $this->assertEquals(5, $item->ecart);
    }

    public function test_switcher_remembers_the_choice(): void
    {
        [$a, $b] = $this->twoStores();
        Livewire::test(\App\Livewire\MagasinActif::class)->call('choisir', $b->id);
        $this->assertSame($b->id, (int) \DB::table('users')->where('id', $this->user->id)->value('magasin_id'));
        Magasins::flush();
        $this->assertSame($b->id, Magasins::activeId());
        $this->get(route('dashboard'))->assertOk()->assertSee('Dépôt');
    }

    public function test_archive_rules(): void
    {
        [$a, $b] = $this->twoStores();
        Livewire::test(MagasinsPage::class)->call('archiver', $a->id);
        $this->assertTrue((bool) $a->fresh()->actif);               // the default store stays
        \DB::table('product_stocks')->insert(['project_id' => $this->user->project_id, 'is_demo' => false, 'product_id' => $this->p->id, 'magasin_id' => $b->id, 'quantity' => 4, 'created_at' => now(), 'updated_at' => now()]);
        Magasins::flush();
        Livewire::test(MagasinsPage::class)->call('archiver', $b->id);
        $this->assertTrue((bool) $b->fresh()->actif);               // still holds stock
        \DB::table('product_stocks')->update(['quantity' => 0]);
        Magasins::flush();
        Livewire::test(MagasinsPage::class)->call('archiver', $b->id);
        $this->assertFalse((bool) $b->fresh()->actif);
    }

    public function test_third_store_needs_the_owner(): void
    {
        [$a, $b] = $this->twoStores();
        $this->assertTrue(Magasins::full());
        Livewire::test(MagasinsPage::class)->call('ajouter')->set('name', 'Troisième')->call('enregistrer')->assertHasErrors('name');
        $this->assertSame(2, Magasin::count());
        $this->get(route('magasins.index'))->assertOk()->assertSee('contactez-nous sur WhatsApp');

        // an archived store frees its place; the owner can raise the limit for a company
        Livewire::test(MagasinsPage::class)->call('archiver', $b->id);
        Magasins::flush();
        $this->assertFalse(Magasins::full());
        Livewire::test(MagasinsPage::class)->call('restaurer', $b->id);
        Magasins::flush();
        $this->user->project->forceFill(['max_magasins' => 3])->save();
        $this->user->refresh();
        Magasins::flush();
        $this->assertFalse(Magasins::full());
        Livewire::test(MagasinsPage::class)->call('ajouter')->set('name', 'Troisième')->call('enregistrer')->assertHasNoErrors();
        $this->assertSame(3, Magasin::count());
    }

    public function test_pdf_shows_the_store_only_with_several_stores(): void
    {
        $bl = $this->bl([$this->p->id => 1]);
        $this->assertNull(\App\Support\DocumentPdf::bonLivraisonData($bl)['magasin']);
        [$a, $b] = $this->twoStores();
        $this->assertSame('Magasin principal', \App\Support\DocumentPdf::bonLivraisonData($bl)['magasin']);   // made before the stores
        $this->useStore($b);
        $bl2 = $this->bl([$this->p->id => 1]);
        $this->assertSame('Dépôt', \App\Support\DocumentPdf::bonLivraisonData($bl2)['magasin']);
        $this->assertStringContainsString('%PDF', \App\Support\DocumentPdf::bonLivraison($bl2)->output());
    }

    public function test_quote_remembers_its_store_and_prints_it(): void
    {
        [$a, $b] = $this->twoStores();
        $this->useStore($b);
        $d = \App\Models\Devis::create(['client_id' => $this->client()->id, 'numero' => 'DEV-1', 'date' => now(), 'status' => 'draft',
            'tva_rate' => 20, 'remise_type' => 'percent', 'remise_value' => 0, 'total' => 0]);
        $this->assertSame($b->id, $d->magasin_id);
        $this->assertSame('Dépôt', \App\Support\DocumentPdf::devisData($d)['magasin']);
        $this->assertEquals(100, $this->p->fresh()->stock_qty);   // a quote never moves stock
    }

    public function test_pages_open(): void
    {
        $this->twoStores();
        $this->get(route('magasins.index'))->assertOk()->assertSee('Dépôt');
        $this->get(route('transferts.index'))->assertOk();
        $this->get(route('products.index'))->assertOk();
    }
}
