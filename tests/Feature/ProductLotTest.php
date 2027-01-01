<?php

namespace Tests\Feature;

use App\Livewire\Products\Index;
use App\Models\Brand;
use App\Models\Product;
use App\Models\Societe;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProductLotTest extends TestCase
{
    use RefreshDatabase;

    private function produit(string $name, array $plus = []): Product
    {
        return Product::create($plus + ['name' => $name, 'reference' => $name, 'unit' => 'Unité', 'purchase_price' => 1, 'sale_price' => 2, 'stock_qty' => 5]);
    }

    private function company(array $hidden = []): void
    {
        $this->companyUser('FR');
        Societe::current()->update(['produit_form_hidden' => $hidden]);
        Societe::flushCurrent();
    }

    public function test_only_the_ticked_products_and_only_the_filled_fields_change(): void
    {
        $this->company();
        $lap = Brand::create(['name' => 'LAP']);
        $a = $this->produit('A', ['couleur' => 'Blanc']);
        $b = $this->produit('B', ['couleur' => 'Noir']);
        $c = $this->produit('C');

        $t = Livewire::test(Index::class)->assertSee('data-lot', false)->call('ouvrirLot', [(string) $a->id, $b->id])->assertSee('2 produit(s) sélectionné(s)');
        $t->call('appliquerLot')->assertHasErrors('lotBrand');
        $t->set('lotBrand', (string) $lap->id)->set('lotSerie', ' Galaxy ')->call('appliquerLot')->assertHasNoErrors()
            ->assertSet('showLot', false)->assertDispatched('lot-applique');

        $this->assertSame([[$lap->id, 'Galaxy', 'Blanc'], [$lap->id, 'Galaxy', 'Noir'], [null, null, null]],
            collect([$a, $b, $c])->map(fn ($p) => [$p->fresh()->brand_id, $p->fresh()->serie, $p->fresh()->couleur])->all());
    }

    public function test_products_of_another_company_are_out_of_reach(): void
    {
        $this->company();
        $autre = $this->produit('Autre');
        $this->company();
        $mien = $this->produit('Mien');

        Livewire::test(Index::class)->call('ouvrirLot', [$autre->id, $mien->id])->assertSet('lotIds', [$mien->id])
            ->set('lotIds', [$autre->id, $mien->id])->set('lotSerie', 'Galaxy')->call('appliquerLot');

        $this->assertSame('Galaxy', $mien->fresh()->serie);
        $this->assertNull(\Illuminate\Support\Facades\DB::table('products')->where('id', $autre->id)->value('serie'));
    }

    public function test_companies_without_serie_and_couleur_have_no_button(): void
    {
        $this->company(['serie', 'couleur']);
        $this->produit('A');

        Livewire::test(Index::class)->assertDontSee('data-lot', false);
    }
}
