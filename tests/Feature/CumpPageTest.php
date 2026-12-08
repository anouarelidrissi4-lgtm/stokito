<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CumpPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_average_cost_page_is_public_listed_and_linked(): void
    {
        $url = route('seo.cump');

        $this->get($url)->assertOk()
            ->assertSee('<link rel="canonical" href="'.$url.'"', false)
            ->assertSee('window.stkCumpApp', false)
            ->assertDontSee('CUMP_JS', false)
            ->assertSee('/docs/fiche-de-stock-cump.xlsx', false);

        $this->assertFileExists(public_path('docs/fiche-de-stock-cump.xlsx'));
        $this->get(route('sitemap.blog'))->assertSee($url, false);
        $this->assertStringContainsString('Allow: /calcul-cump', file_get_contents(public_path('robots.txt')));

        foreach (['seo.logiciel-gratuit', 'seo.inventaire', 'seo.calcul-marge', 'seo.stock-securite'] as $page) {
            $this->get(route($page))->assertOk()->assertSee('href="'.$url.'"', false);
        }
    }
}
