<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeuilPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_break_even_page_is_public_listed_and_linked(): void
    {
        $url = route('seo.seuil');

        $this->get($url)->assertOk()
            ->assertSee('<link rel="canonical" href="'.$url.'"', false)
            ->assertSee('window.stkSeuilApp', false)
            ->assertDontSee('SEUIL_JS', false)
            ->assertSee('Calcul du seuil de rentabilité');

        $this->get(route('sitemap'))->assertSee($url, false);
        $this->assertStringContainsString('Allow: /calcul-seuil-de-rentabilite', file_get_contents(public_path('robots.txt')));
        $this->get(route('seo.calcul-marge'))->assertOk()->assertSee('href="'.$url.'"', false);
        $this->get(route('seo.cump'))->assertOk()->assertSee('href="'.$url.'"', false);   // site footer
    }
}
