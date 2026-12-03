<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockSecuritePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_safety_stock_page_is_public_listed_and_linked(): void
    {
        $url = route('seo.stock-securite');

        $this->get($url)->assertOk()
            ->assertSee('<link rel="canonical" href="'.$url.'"', false)
            ->assertSee('stkSecurite', false);

        $this->get(route('sitemap.blog'))->assertSee($url, false);
        $this->assertStringContainsString('Allow: /calcul-stock-de-securite', file_get_contents(public_path('robots.txt')));

        foreach (['seo.stock-excel', 'seo.logiciel-gratuit'] as $page) {
            $this->get(route($page))->assertOk()->assertSee('href="'.$url.'"', false);
        }
    }
}
