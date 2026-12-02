<?php

namespace Tests\Feature;

use App\Support\Plans;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Comparison page « devis, bon de livraison et stock » (2026-12-02): honest about our limit and who publishes it. */
class ComparatifPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_comparison_states_limit_publisher_and_sources(): void
    {
        $html = html_entity_decode($this->get('/logiciel-devis-bon-de-livraison-stock-gratuit')->assertOk()->getContent(), ENT_QUOTES);
        foreach ([Plans::FREE_INVOICES_PER_MONTH.' factures par mois', 'Stokito est notre logiciel', 'Vérifié le 2 décembre 2026', 'pas une plateforme agréée', 'https://www.henrri.com/nos-formules/', 'https://site.pmetool.com/nego-facturation'] as $fact) {
            $this->assertStringContainsString($fact, $html);
        }
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('"@type":"FAQPage"', $html);
        $this->get('/sitemap.xml')->assertSee('/logiciel-devis-bon-de-livraison-stock-gratuit', false);
        $this->get('/llms.txt')->assertSee('/logiciel-devis-bon-de-livraison-stock-gratuit', false);
        $this->get('/')->assertSee('/logiciel-devis-bon-de-livraison-stock-gratuit', false);
    }
}
