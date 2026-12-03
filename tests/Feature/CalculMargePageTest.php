<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalculMargePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_margin_page_is_public_listed_and_linked(): void
    {
        $url = route('seo.calcul-marge');

        $this->get($url)->assertOk()
            ->assertSee('<link rel="canonical" href="'.$url.'"', false)
            ->assertSee('stkMarge', false);

        $this->get(route('sitemap.blog'))->assertSee($url, false);
        $this->assertStringContainsString('Allow: /calcul-de-marge', file_get_contents(public_path('robots.txt')));

        foreach (['seo.logiciel-gratuit', 'seo.logiciel-devis-facture', 'seo.stock-securite'] as $page) {
            $this->get(route($page))->assertOk()->assertSee('href="'.$url.'"', false);
        }
    }
}
