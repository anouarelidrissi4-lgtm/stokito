<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Arabic Morocco invoice generator (2026-12-03). */
class GenerateurFactureArabeTest extends TestCase
{
    use RefreshDatabase;

    public function test_arabic_page_is_rtl_locked_for_guests_and_linked_with_the_french_one(): void
    {
        $url = route('seo.generateur-facture-maroc-ar');
        $html = html_entity_decode($this->get($url)->assertOk()->getContent(), ENT_QUOTES);
        $this->assertStringContainsString('<html lang="ar" dir="rtl">', $html);
        $this->assertStringContainsString('"country":"MA","lang":"ar","unlocked":false', $html);
        $this->assertStringContainsString('نموذج فاتورة المغرب', $html);
        $this->assertStringContainsString('/js/facture-pdf-ar.js', $html);
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertMatchesRegularExpression('/id="fp-logo"[^>]*disabled/', $html);
        $this->assertStringContainsString('hreflang="fr-MA" href="'.route('seo.generateur-facture-maroc').'"', $html);
        $this->get('/generateur-facture-maroc')->assertOk()->assertSee('hreflang="ar-MA" href="'.$url.'"', false);
        $this->get('/sitemap.xml')->assertSee($url, false);
    }

    public function test_invoice_is_french_by_default_with_an_arabic_choice(): void
    {
        $html = html_entity_decode($this->get(route('seo.generateur-facture-maroc-ar'))->assertOk()->getContent(), ENT_QUOTES);
        $this->assertStringContainsString('<option value="fr" selected>', $html);
        $this->assertStringContainsString('<option value="ar">', $html);
        $this->assertStringContainsString('value="Paiement à 30 jours."', $html);
        $this->assertStringContainsString('/js/jspdf-autotable-5.0.9.min.js', $html);
    }

    public function test_french_pages_keep_french(): void
    {
        $this->get('/generateur-facture-maroc')->assertOk()->assertDontSee('/js/facture-pdf-ar.js', false);
        $this->get('/generateur-facture-pdf')->assertOk()->assertDontSee('/js/facture-pdf-ar.js', false);
    }
}
