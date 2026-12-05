<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FactureAcomptePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_deposit_invoice_page_is_public_listed_and_linked(): void
    {
        $url = route('seo.facture-acompte');

        $this->get($url)->assertOk()
            ->assertSee('<link rel="canonical" href="'.$url.'"', false)
            ->assertSee('/docs/exemple-facture-acompte.pdf', false);

        $this->assertFileExists(public_path('docs/exemple-facture-acompte.pdf'));
        $this->assertFileExists(public_path('images/acompte/exemple-facture-acompte.webp'));
        $this->get(route('sitemap.blog'))->assertSee($url, false);
        $this->assertStringContainsString('Allow: /facture-d-acompte', file_get_contents(public_path('robots.txt')));

        foreach (['seo.logiciel-devis-facture', 'seo.generateur-facture', 'seo.pro-forma'] as $page) {
            $this->get(route($page))->assertOk()->assertSee('href="'.$url.'"', false);
        }
    }
}
