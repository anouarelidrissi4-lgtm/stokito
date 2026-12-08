<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogicielInventairePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_inventory_software_page_is_public_listed_and_linked(): void
    {
        $url = route('seo.logiciel-inventaire');

        $this->get($url)->assertOk()
            ->assertSee('<link rel="canonical" href="'.$url.'"', false)
            ->assertSee('logiciel-inventaire-saisie.webp', false);

        foreach (['saisie', 'ecarts'] as $name) {
            $this->assertFileExists(public_path('images/inventaire/logiciel-inventaire-'.$name.'.webp'));
        }
        $this->get(route('sitemap.blog'))->assertSee($url, false);
        $this->assertStringContainsString('Allow: /logiciel-inventaire-gratuit', file_get_contents(public_path('robots.txt')));

        foreach (['seo.logiciel-gratuit', 'seo.inventaire', 'seo.stock-excel'] as $page) {
            $this->get(route($page))->assertOk()->assertSee('href="'.$url.'"', false);
        }
    }
}
