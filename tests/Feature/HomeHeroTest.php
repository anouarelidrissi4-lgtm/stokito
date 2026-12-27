<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeHeroTest extends TestCase
{
    use RefreshDatabase;

    public function test_hero_shows_the_shelf_the_sheet_and_the_currency_of_the_country(): void
    {
        $fr = $this->get('/?pays=fr&metier=droguerie')->assertOk()->assertSee('Logiciel de gestion de stock en ligne')->assertSee('<span>Votre stock, vos devis et vos factures.</span> <span>Au même endroit.</span>', false)
            ->assertSee('data-price="32.5"', false)->assertSee('32,50 €')->assertSee('La caisse marche même sans internet')->getContent();
        $this->assertSame(1, substr_count($fr, '<h1'));
        $this->assertSame(6, substr_count($fr, 'class="hy-it"'));
        $this->get('/?pays=ma&metier=droguerie')->assertOk()->assertSee('data-price="185"', false)->assertSee('185,00 DH')->assertDontSee('32,50 €');
    }

    public function test_every_trade_has_its_shelf_and_its_pictures(): void
    {
        $first = ['droguerie' => 'peinture', 'parapharmacie' => 'solaire', 'btp' => 'ciment', 'auto' => 'filtre', 'alimentation' => 'cafe'];
        foreach ($first as $trade => $img) {
            $html = $this->get("/?pays=fr&metier=$trade")->assertOk()->assertSee('data-k="'.$trade.'" aria-pressed="true"', false)->assertSee("<img src=\"/images/hero/$img.webp\"", false)->getContent();
        }
        preg_match('/var S = (\[.*?\]), add_ =/s', $html, $m);
        $shelves = json_decode($m[1], true);
        $this->assertCount(5, $shelves);
        foreach ($shelves as $s) {
            $this->assertCount(6, $s['i']);
            foreach ($s['i'] as $p) {
                $this->assertFileExists(public_path("images/hero/{$p['s']}.webp"));
                $this->assertLessThan($p['st'], $p['q']);
            }
        }
        $this->get('/?metier=inconnu')->assertOk();
        $this->get('/?metier[]=btp')->assertOk();
    }

    public function test_hero_is_translated(): void
    {
        $this->withSession(['locale' => 'ar'])->get('/?pays=ma&metier=btp')->assertOk()->assertSee('أضف إلى عرض السعر')->assertSee('اسم محلك')->assertSee('خوذة الورش');
        $this->withSession(['locale' => 'en'])->get('/?pays=ma&metier=btp')->assertOk()->assertSee('Your shop name')->assertSee('Hard hat');
    }
}
