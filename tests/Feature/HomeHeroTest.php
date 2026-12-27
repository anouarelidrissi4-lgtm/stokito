<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeHeroTest extends TestCase
{
    use RefreshDatabase;

    public function test_hero_shows_the_shelf_the_sheet_and_the_currency_of_the_country(): void
    {
        $fr = $this->get('/?pays=fr')->assertOk()->assertSee('Logiciel de gestion de stock en ligne')->assertSee('<span>Votre stock, vos devis et vos factures.</span> <span>Au même endroit.</span>', false)
            ->assertSee('data-price="32.5"', false)->assertSee('32,50 €')->assertSee('La caisse marche même sans internet')->getContent();
        $this->assertSame(1, substr_count($fr, '<h1'));
        $this->assertSame(6, substr_count($fr, 'class="hy-it"'));
        $this->get('/?pays=ma')->assertOk()->assertSee('data-price="185"', false)->assertSee('185,00 DH')->assertDontSee('32,50 €');
        foreach (['peinture', 'vis', 'disque', 'vanne', 'diluant', 'cable'] as $f) {
            $this->assertStringContainsString("/images/hero/$f.webp", $fr);
            $this->assertFileExists(public_path("images/hero/$f.webp"));
        }
    }

    public function test_hero_is_translated(): void
    {
        $this->withSession(['locale' => 'ar'])->get('/?pays=ma')->assertOk()->assertSee('أضف إلى عرض السعر')->assertSee('اسم محلك');
        $this->withSession(['locale' => 'en'])->get('/?pays=ma')->assertOk()->assertSee('Your shop name')->assertSee('Take payment', false);
    }
}
