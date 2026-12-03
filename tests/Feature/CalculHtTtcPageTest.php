<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalculHtTtcPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_vat_page_is_public_listed_and_linked(): void
    {
        $url = route('seo.calcul-ht-ttc');

        $this->get($url)->assertOk()
            ->assertSee('<link rel="canonical" href="'.$url.'"', false)
            ->assertSee('stkTva', false);

        $this->get(route('sitemap.blog'))->assertSee($url, false);
        $this->assertStringContainsString('Allow: /calcul-ht-ttc', file_get_contents(public_path('robots.txt')));

        foreach (['seo.logiciel-devis-facture', 'seo.calcul-marge', 'seo.generateur-facture'] as $page) {
            $this->get(route($page))->assertOk()->assertSee('href="'.$url.'"', false);
        }
    }
}
