<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BonLivraisonPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_delivery_note_page_is_public_and_complete(): void
    {
        $url = route('seo.bon-de-livraison');

        $this->get($url)->assertOk()
            ->assertSee('Bon de livraison : modèle gratuit', false)
            ->assertSee('<link rel="canonical" href="'.$url.'"', false)
            ->assertSee('/docs/modele-bon-de-livraison-vierge.pdf', false);

        foreach (['docs/modele-bon-de-livraison-vierge.pdf', 'docs/exemple-bon-de-livraison.pdf',
            'images/bon-de-livraison/modele-bon-de-livraison-vierge.webp', 'images/bon-de-livraison/exemple-bon-de-livraison.webp'] as $file) {
            $this->assertFileExists(public_path($file));
        }

        $this->get(route('sitemap.blog'))->assertSee($url, false);
        $this->assertStringContainsString('Allow: /modele-bon-de-livraison', file_get_contents(public_path('robots.txt')));
    }

    public function test_sibling_pages_link_to_it(): void
    {
        foreach (['seo.bon-de-commande', 'seo.logiciel-gratuit', 'seo.logiciel-devis-facture', 'seo.devis-bl-stock'] as $page) {
            $this->get(route($page))->assertOk()->assertSee('href="'.route('seo.bon-de-livraison').'"', false);
        }
    }
}
