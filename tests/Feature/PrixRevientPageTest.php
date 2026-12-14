<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrixRevientPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_cost_price_page_is_public_listed_and_linked(): void
    {
        $url = route('seo.prix-revient');

        $this->get($url)->assertOk()
            ->assertSee('<link rel="canonical" href="'.$url.'"', false)
            ->assertSee('window.stkPrixRevientApp', false)
            ->assertDontSee('PRIX_JS', false)
            ->assertSee('Calcul du prix de revient');

        $this->get(route('sitemap'))->assertSee($url, false);
        $this->assertStringContainsString('Allow: /calcul-prix-de-revient', file_get_contents(public_path('robots.txt')));
        $this->get(route('seo.calcul-marge'))->assertOk()->assertSee('href="'.$url.'"', false);
        $this->get(route('seo.cump'))->assertOk()->assertSee('href="'.$url.'"', false);   // site footer
    }
}
