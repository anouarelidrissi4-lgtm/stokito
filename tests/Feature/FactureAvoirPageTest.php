<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FactureAvoirPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_credit_note_page_is_public_listed_and_linked(): void
    {
        $url = route('seo.facture-avoir');

        $this->get($url)->assertOk()
            ->assertSee('<link rel="canonical" href="'.$url.'"', false)
            ->assertSee('/docs/exemple-facture-avoir.pdf', false);

        $this->assertFileExists(public_path('docs/exemple-facture-avoir.pdf'));
        $this->assertFileExists(public_path('images/avoir/exemple-facture-avoir.webp'));
        $this->get(route('sitemap.blog'))->assertSee($url, false);
        $this->assertStringContainsString('Allow: /facture-d-avoir', file_get_contents(public_path('robots.txt')));

        foreach (['seo.logiciel-devis-facture', 'seo.generateur-facture', 'seo.pro-forma'] as $page) {
            $this->get(route($page))->assertOk()->assertSee('href="'.$url.'"', false);
        }
    }
}
