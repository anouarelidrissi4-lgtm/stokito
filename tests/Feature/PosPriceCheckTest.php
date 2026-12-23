<?php

namespace Tests\Feature;

use App\Livewire\Caisse\Pos;
use App\Support\ArabicUi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** « Vérifier un prix » on the till: scan shows the price, nothing goes on the ticket (2026-12-23). */
class PosPriceCheckTest extends TestCase
{
    use RefreshDatabase;

    private function shop()
    {
        $this->companyUser('MA', ['caisse_enabled' => true]);
        $p = $this->product('GEL-1', 12, 5, 35);
        $p->forceFill(['barcode' => '6111222333444', 'name' => 'Gel douche test'])->save();

        return $p;
    }

    public function test_a_scan_shows_the_price_and_stock_and_adds_nothing(): void
    {
        $this->shop();
        $c = Livewire::test(Pos::class)->call('togglePriceMode')->assertSet('priceMode', true)
            ->call('addByCode', '6111222333444')
            ->assertSet('cart', [])
            ->assertSee('Gel douche test')->assertSee('Prix TTC');
        $this->assertSame('Gel douche test', $c->get('priced')['name']);
        $this->assertSame('12', $c->get('priced')['stock']);
    }

    public function test_tapping_a_product_tile_also_only_shows_the_price(): void
    {
        $p = $this->shop();
        Livewire::test(Pos::class)->call('togglePriceMode')->call('addProduct', $p->id)->assertSet('cart', [])->assertSet('priced.name', 'Gel douche test');
    }

    public function test_an_unknown_code_says_so(): void
    {
        $this->shop();
        Livewire::test(Pos::class)->call('togglePriceMode')->call('addByCode', '999')
            ->assertSet('priced.name', null)->assertSet('priced.code', '999')->assertSee('Aucun produit avec ce code.');
    }

    public function test_outside_the_mode_a_scan_still_fills_the_ticket(): void
    {
        $this->shop();
        $c = Livewire::test(Pos::class)->call('addByCode', '6111222333444');
        $this->assertCount(1, $c->get('cart'));
        $c->assertSet('priced', null)->assertDontSee('Mode vérification');
    }

    public function test_leaving_the_mode_clears_the_result(): void
    {
        $this->shop();
        Livewire::test(Pos::class)->call('togglePriceMode')->call('addByCode', '6111222333444')->call('togglePriceMode')
            ->assertSet('priceMode', false)->assertSet('priced', null);
    }

    public function test_the_texts_have_an_arabic_translation(): void
    {
        foreach (['Vérifier un prix', 'Mode vérification : rien n’est ajouté au ticket.', 'Quitter', 'Scannez un produit pour voir son prix.', 'Aucun produit avec ce code.'] as $fr) {
            $this->assertNotNull(ArabicUi::lookup($fr), $fr);
        }
    }
}
