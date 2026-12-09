<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** SEO page « logiciel facturation auto-entrepreneur » (2026-11-29). */
class AutoEntrepreneurPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_is_public_complete_and_structured(): void
    {
        $html = $this->get('/logiciel-facturation-auto-entrepreneur')->assertOk()
            ->assertSee('Logiciel de facturation', false)
            ->assertSee('TVA non applicable, article L. 223-3 du Code des impositions sur les biens et services (CIBS)', false)
            ->assertSee('85 000', false)->assertSee('37 500', false)
            ->assertSee('1er septembre 2027', false)
            ->getContent();
        $this->assertStringContainsString('"@type":"FAQPage"', $html);
        $this->assertStringContainsString('"@type":"SoftwareApplication"', $html);
        $this->assertStringContainsString('rel="canonical" href="'.url('/logiciel-facturation-auto-entrepreneur').'"', str_replace("'", '"', $html));
        $this->assertSame(1, substr_count($html, '<h1'));
    }

    public function test_page_is_in_the_sitemap_and_linked_from_related_pages_and_the_footer(): void
    {
        $this->get('/sitemap.xml')->assertOk()->assertSee('/logiciel-facturation-auto-entrepreneur', false);
        foreach (['/logiciel-devis-facture-gratuit', '/facture-electronique-factur-x', '/'] as $url) {
            $this->get($url)->assertOk()->assertSee('/logiciel-facturation-auto-entrepreneur', false);
        }
        $this->assertStringContainsString('Allow: /logiciel-facturation-auto-entrepreneur', file_get_contents(public_path('robots.txt')));
    }

    public function test_btp_page_is_public_wired_and_honest(): void
    {
        $html = $this->get('/logiciel-facturation-btp')->assertOk()
            ->assertSee('Assurance décennale', false)
            ->assertSee('5,5 %', false)
            ->assertSee('Ce que Stokito ne fait pas encore', false)
            ->assertSee('devis-btp-assurance-decennale.webp', false)
            ->getContent();
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('"@type":"FAQPage"', $html);
        $this->get('/sitemap.xml')->assertSee('/logiciel-facturation-btp', false);
        foreach (['/logiciel-devis-facture-gratuit', '/logiciel-facturation-auto-entrepreneur', '/'] as $url) {
            $this->get($url)->assertOk()->assertSee('/logiciel-facturation-btp', false);
        }
        $this->assertStringContainsString('Allow: /logiciel-facturation-btp', file_get_contents(public_path('robots.txt')));
        $this->assertFileExists(public_path('images/screens/devis-btp-assurance-decennale.webp'));
    }

    public function test_new_pages_state_the_free_limit(): void
    {
        $limit = \App\Support\Plans::FREE_INVOICES_PER_MONTH.' factures par mois';
        foreach (['/logiciel-facturation-auto-entrepreneur', '/logiciel-facturation-btp'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertGreaterThanOrEqual(3, substr_count($html, $limit), $url);   // hero note, FAQ, FAQ JSON-LD
        }
    }
}
