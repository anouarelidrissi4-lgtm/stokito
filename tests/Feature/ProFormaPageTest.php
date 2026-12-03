<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProFormaPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_pro_forma_page_is_public_listed_and_linked(): void
    {
        $url = route('seo.pro-forma');

        $this->get($url)->assertOk()
            ->assertSee('<link rel="canonical" href="'.$url.'"', false)
            ->assertSee(route('seo.generateur-facture'), false);

        $this->get(route('sitemap.blog'))->assertSee($url, false);
        $this->assertStringContainsString('Allow: /facture-pro-forma', file_get_contents(public_path('robots.txt')));

        foreach (['seo.logiciel-devis-facture', 'seo.generateur-facture', 'seo.bon-de-livraison'] as $page) {
            $this->get(route($page))->assertOk()->assertSee('href="'.$url.'"', false);
        }
    }
}
