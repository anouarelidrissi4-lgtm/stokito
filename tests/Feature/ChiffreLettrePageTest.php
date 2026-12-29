<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChiffreLettrePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_number_to_words_page_is_public_listed_and_linked(): void
    {
        $url = route('seo.chiffre-lettre');

        $this->get($url)->assertOk()
            ->assertSee('<link rel="canonical" href="'.$url.'"', false)
            ->assertSee('window.stkChiffreApp', false)
            ->assertDontSee('CHIFFRES_JS', false)
            ->assertSee('Chiffres en lettres de 1 à 100')
            // the server-side tables
            ->assertSee('vingt et un')
            ->assertSee('quatre-vingt-dix-neuf')
            ->assertSee('deux cent quatre-vingts')
            ->assertSee('mille-neuf-cent-quatre-vingt-dix-neuf')
            ->assertSee('deux millions cinq-cent-mille');

        $this->get(route('sitemap.blog'))->assertSee($url, false);
        $this->assertStringContainsString('Allow: /chiffre-en-lettre', file_get_contents(public_path('robots.txt')));
        $this->get('/llms.txt')->assertSee($url, false);

        foreach (['seo.remplir-cheque', 'seo.generateur-facture', 'seo.generateur-facture-maroc', 'seo.calcul-ht-ttc'] as $page) {
            $this->get(route($page))->assertOk()->assertSee('href="'.$url.'"', false);
        }
    }
}
