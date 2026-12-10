<?php

namespace Tests\Feature;

use App\Models\CaisseTicket;
use App\Models\CommandeFournisseur;
use App\Models\FactureAchat;
use App\Models\Fournisseur;
use App\Models\Societe;
use App\Support\Caisse;
use App\Support\Chargement;
use App\Support\FacturesAchat;
use App\Support\ProductSheet;
use App\Support\Units;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LineDimensionsMoreTest extends TestCase
{
    use RefreshDatabase;

    private function tube()
    {
        $p = $this->product('Tube', 500, 10, 24);
        $p->update(['unit' => 'Mètre Linéaire', 'longueur' => 6]);

        return $p;
    }

    public function test_purchase_order_and_purchase_invoice(): void
    {
        $this->companyUser('MA');
        $s = Fournisseur::create(['name' => 'Acier Nord']);
        $p = $this->tube();

        Livewire::test(\App\Livewire\CommandeFournisseurs\Form::class)->set('fournisseur_id', $s->id)
            ->set('items.0.product_id', $p->id)->assertSee('items.0.longueur', false)->assertSet('items.0.quantity', 6.0)
            ->set('items.0.nombre', 10)->assertSet('items.0.quantity', 60.0)->call('save')->assertHasNoErrors();
        $cf = CommandeFournisseur::with('items')->sole();
        $this->assertEquals([10, 60], [$cf->items[0]->nombre, $cf->items[0]->quantity]);
        Livewire::test(\App\Livewire\CommandeFournisseurs\Form::class, ['commandeId' => $cf->id])->assertSet('items.0.nombre', 10.0);
        $this->get(route('commande-fournisseurs.pdf', $cf->id))->assertOk();
        $this->assertEquals(10, FacturesAchat::lignes(collect([$cf]))[0]['nombre']);

        Livewire::test(\App\Livewire\FacturesAchat\Form::class)->set('fournisseur_id', $s->id)
            ->set('items.0.product_id', $p->id)->set('items.0.nombre', 3)->assertSet('items.0.quantity', 18.0)
            ->call('save')->assertHasNoErrors();
        $fa = FactureAchat::with('items')->sole();
        $this->assertEquals([3, 6, 18], [$fa->items[0]->nombre, $fa->items[0]->longueur, $fa->items[0]->quantity]);
        Livewire::test(\App\Livewire\FacturesAchat\Form::class, ['factureId' => $fa->id])->assertSet('items.0.nombre', 3.0);
        $this->get(route('factures-achat.pdf', $fa->id))->assertOk();
    }

    public function test_lists_show_pieces_by_length_with_the_short_unit(): void
    {
        $this->assertSame(['ml', 'm²', 'm³', 'Unité', 'kg'], array_map([Units::class, 'short'], ['Mètre Linéaire', 'Mètre Carré', 'Mètre Cube', 'Unité', 'kg']));
        $this->assertSame('10 × 6 m = 60 ml', Units::qtyText((object) ['quantity' => 60, 'nombre' => 10, 'longueur' => 6, 'largeur' => null], 'Mètre Linéaire'));
        $this->assertSame('4 × 3 m × 1,25 m = 15 m²', Units::qtyText((object) ['quantity' => 15, 'nombre' => 4, 'longueur' => 3, 'largeur' => 1.25], 'Mètre Carré'));
        $this->assertSame('12,5 ml', Units::qtyText((object) ['quantity' => 12.5, 'nombre' => null, 'longueur' => null, 'largeur' => null], 'Mètre Linéaire'));

        $this->companyUser('MA');
        $c = $this->client('Martin');
        $p = $this->tube();
        Livewire::test(\App\Livewire\BonLivraisons\Form::class)->set('client_id', $c->id)
            ->set('items.0.product_id', $p->id)->set('items.0.nombre', 10)->call('save')->assertHasNoErrors();
        Livewire::test(\App\Livewire\BonLivraisons\Index::class)->assertSee('10 × 6 m = 60 ml')->assertDontSee('Mètre Linéaire');
        $bl = \App\Models\BonLivraison::sole();
        $this->get(route('bon-livraisons.pdf', ['bonLivraisonId' => $bl->id, 'voir' => 1]))->assertOk();
    }

    public function test_loading_slip_shows_the_pieces(): void
    {
        $this->companyUser('MA');
        $c = $this->client('Martin');
        $p = $this->tube();
        Livewire::test(\App\Livewire\BonLivraisons\Form::class)->set('client_id', $c->id)
            ->set('items.0.product_id', $p->id)->set('items.0.nombre', 10)->call('save')->assertHasNoErrors();

        $bc = Chargement::syncFromBl(\App\Models\BonLivraison::sole());
        $this->assertSame('10 × 6 m', $bc->lignes()->sole()->detail);
    }

    public function test_excel_keeps_length_and_width(): void
    {
        $this->companyUser('MA');
        $p = $this->tube();
        $p->update(['largeur' => 1.25]);

        $path = ProductSheet::export(collect([$p->fresh()]), true);
        $row = ProductSheet::read($path, 'xlsx')['rows'][0];
        @unlink($path);

        $this->assertEquals([6, 1.25], [$row['longueur'], $row['largeur']]);
    }

    public function test_till_sale_records_the_pieces_and_stays_sealed(): void
    {
        $this->companyUser('MA');
        Societe::current()->forceFill(['caisse_enabled' => true])->save();
        $p = $this->tube();

        $pos = Livewire::test(\App\Livewire\Caisse\Pos::class)->call('addProduct', $p->id)->assertSet('cart.0.quantity', 6.0)
            ->set('cart.0.nombre', 4)->assertSet('cart.0.quantity', 24.0)
            ->call('inc', 0)->assertSet('cart.0.quantity', 30.0)
            ->call('addProduct', $p->id)->assertSet('cart.0.quantity', 36.0)->assertCount('cart', 1)
            ->set('cart.0.longueur', 3)->assertSet('cart.0.quantity', 18.0)
            ->call('addProduct', $p->id)->assertCount('cart', 2)
            ->call('remove', 1)
            ->set('pay.especes', '1000')->call('encaisser')->assertHasNoErrors();

        $t = CaisseTicket::with('lignes')->sole();
        $this->assertSame('Produit Tube · 6 × 3 m', $t->lignes[0]->designation);
        $this->assertEquals(18, $t->lignes[0]->quantity);
        $this->assertTrue(Caisse::verifier()['ok']);
        $this->assertEquals(['nombre' => 6.0, 'longueur' => 3.0, 'largeur' => ''], Units::parseDetail($t->lignes[0]->designation));
        $this->assertSame([], Units::parseDetail('Tube rond 6 m'));

        Livewire::withQueryParams(['ticket' => $t->id])->test(\App\Livewire\Factures\Form::class)
            ->assertSet('items.0.nombre', 6.0)->assertSet('items.0.quantity', 18.0);
    }
}
