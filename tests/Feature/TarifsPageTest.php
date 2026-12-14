<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TarifsPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_pricing_page_is_public_accurate_listed_and_linked(): void
    {
        $url = route('seo.tarifs');
        $P = \App\Support\Plans::PRICES;

        $this->get($url)->assertOk()
            ->assertSee('<link rel="canonical" href="'.$url.'"', false)
            ->assertSee('Pro '.$P['pro']['annee']['EUR'].' €', false)
            ->assertSee('Premium '.$P['premium']['annee']['EUR'].' €', false)
            ->assertSee('15 jours')
            ->assertSee('FAQPage', false)
            ->assertDontSee('quotas mensuels');

        $this->get(route('sitemap.blog'))->assertSee($url, false);
        $this->assertStringContainsString('Allow: /tarifs', file_get_contents(public_path('robots.txt')));
        $this->get(route('llms'))->assertSee($url, false)->assertSee('mentions-obligatoires-facture-2026', false);
        $this->get(route('seo.a-propos'))->assertOk()->assertSee('href="'.$url.'"', false)->assertDontSee('quotas mensuels');
        $this->get(route('seo.cump'))->assertOk()->assertSee('href="'.$url.'"', false);   // site footer
    }
}
