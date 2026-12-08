<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnnuaireEfacturePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_directory_guide_is_public_listed_and_linked(): void
    {
        $url = route('seo.annuaire-efacture');

        $this->get($url)->assertOk()
            ->assertSee('<link rel="canonical" href="'.$url.'"', false)
            ->assertSee('https://facturation.chorus-pro.gouv.fr/annuaire/', false)
            ->assertSee('Stokito n’est ni l’annuaire ni une plateforme agréée');

        $this->get(route('sitemap.blog'))->assertSee($url, false);
        $this->assertStringContainsString('Allow: /annuaire-facturation-electronique', file_get_contents(public_path('robots.txt')));

        foreach (['seo.factur-x', 'seo.facturation-auto-entrepreneur'] as $page) {
            $this->get(route($page))->assertOk()->assertSee('href="'.$url.'"', false);
        }
    }
}
