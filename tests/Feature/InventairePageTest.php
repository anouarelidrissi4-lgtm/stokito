<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventairePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_stock_count_page_is_public_listed_and_linked(): void
    {
        $url = route('seo.inventaire');

        $this->get($url)->assertOk()
            ->assertSee('<link rel="canonical" href="'.$url.'"', false)
            ->assertSee('/docs/feuille-inventaire-vierge.pdf', false)
            ->assertSee('/docs/fiche-inventaire-stock.xlsx', false);

        foreach (['docs/feuille-inventaire-vierge.pdf', 'docs/fiche-inventaire-stock.xlsx', 'images/inventaire/exemple-fiche-inventaire.webp'] as $file) {
            $this->assertFileExists(public_path($file));
        }
        $this->get(route('sitemap.blog'))->assertSee($url, false);
        $this->assertStringContainsString('Allow: /inventaire-de-stock', file_get_contents(public_path('robots.txt')));

        foreach (['seo.logiciel-gratuit', 'seo.stock-excel', 'seo.stock-securite'] as $page) {
            $this->get(route($page))->assertOk()->assertSee('href="'.$url.'"', false);
        }
        $this->get(route('seo.bon-de-commande'))->assertOk()->assertSee('href="'.route('seo.logiciel-gratuit').'"', false);
    }
}
