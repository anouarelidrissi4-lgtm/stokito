<?php

namespace Tests\Feature;

use App\Livewire\Caisse\Pos;
use App\Livewire\Products\Index;
use App\Models\Brand;
use App\Models\Product;
use App\Models\Societe;
use App\Models\User;
use App\Support\ProductColumns;
use App\Support\ProductSheet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProductSerieCouleurTest extends TestCase
{
    use RefreshDatabase;

    private function company(array $hidden = []): User
    {
        $user = $this->companyUser('FR');
        Societe::current()->update(['produit_form_hidden' => $hidden, 'caisse_enabled' => true]);
        Societe::flushCurrent();

        return $user;
    }

    private function produit(string $name, ?Brand $brand, ?string $serie, ?string $couleur): Product
    {
        return Product::create(['name' => $name, 'reference' => 'R-'.md5($name), 'brand_id' => $brand?->id, 'serie' => $serie, 'couleur' => $couleur,
            'unit' => 'Unité', 'purchase_price' => 1, 'sale_price' => 2, 'stock_qty' => 5]);
    }

    public function test_marque_serie_couleur_narrow_the_list_and_words_match_in_any_order(): void
    {
        $this->company();
        $lap = Brand::create(['name' => 'LAP']);
        $autre = Brand::create(['name' => 'OTHER']);
        $this->produit('Interrupteur simple', $lap, 'Galaxy', 'Blanc');
        $this->produit('Va et vient', $lap, 'Galaxy', 'Marron');
        $this->produit('Prise TV', $lap, 'Omega', 'Noir');
        $this->produit('Disjoncteur', $autre, 'Zed', 'Noir');

        $noms = fn ($c) => $c->viewData('products')->pluck('name')->sort()->values()->all();
        $c = Livewire::test(Index::class)->set('brandFilter', (string) $lap->id);
        $this->assertSame(['Galaxy', 'Omega'], $c->viewData('series')->all());
        $c->set('serieFilter', 'Galaxy');
        $this->assertSame(['Blanc', 'Marron'], $c->viewData('couleurs')->all());
        $c->set('couleurFilter', 'Marron');
        $this->assertSame(['Va et vient'], $noms($c));
        $c->set('brandFilter', (string) $autre->id);
        $this->assertSame('', $c->get('serieFilter'));
        $this->assertSame('', $c->get('couleurFilter'));

        $this->assertSame(['Interrupteur simple'], Product::matching('blanc galaxy lap')->pluck('name')->all());
        $this->assertSame(['Interrupteur simple'], Product::matching('inter blanc')->pluck('name')->all());
        $this->assertSame([], Product::matching('omega blanc')->pluck('name')->all());
        Livewire::test(Pos::class)->set('search', 'omega noir')->assertSee('Prise TV')->assertDontSee('Disjoncteur')->assertSee('Omega · Noir');
        $this->assertStringContainsString('galaxy blanc', Product::matching('inter')->first()->searchText());
    }

    public function test_the_form_saves_them_and_suggests_the_series_of_the_brand(): void
    {
        $this->company();
        $lap = Brand::create(['name' => 'LAP']);
        $this->produit('Ancien', $lap, 'Galaxy', 'Gris');

        $c = Livewire::test(Index::class)->call('create')->set('brand_id', $lap->id);
        $this->assertSame(['Galaxy'], $c->viewData('seriesForm')->all());
        $c->set('name', 'Nouveau')->set('serie', ' Omega ')->set('couleur', 'Noir')->call('save')->assertHasNoErrors();
        $p = Product::where('name', 'Nouveau')->first();
        $this->assertSame(['Omega', 'Noir', 'Omega · Noir'], [$p->serie, $p->couleur, $p->variante()]);

        $keys = array_column(ProductColumns::for(auth()->user()), 'key');
        $this->assertSame(array_search('marque', $keys) + 1, array_search('serie', $keys));
        $this->assertSame(array_search('serie', $keys) + 1, array_search('couleur', $keys));
    }

    public function test_excel_export_and_import_carry_them(): void
    {
        $this->company();
        $this->produit('Prise', null, 'Galaxy', 'Blanc');
        $path = ProductSheet::export(Product::all(), true);
        $row = ProductSheet::read($path, 'xlsx')['rows'][0];
        $this->assertSame(['Galaxy', 'Blanc'], [(string) $row['serie'], (string) $row['couleur']]);
        @unlink($path);
    }

    public function test_companies_that_did_not_tick_them_see_nothing_new(): void
    {
        $this->company(['serie', 'couleur']);
        $this->produit('Vis', null, null, null);

        Livewire::test(Index::class)->assertDontSee('Toutes les séries')->assertDontSee('Filtrer par couleur')
            ->call('create')->assertDontSee('liste-series');
        $this->assertNotContains('serie', array_column(ProductColumns::for(auth()->user()), 'key'));

        $this->assertSame(['serie', 'couleur'], (new Societe)->hiddenProductFields());
    }
}
