<?php

namespace Tests\Feature;

use App\Console\Commands\IndexNowPing;
use App\Support\Plans;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** « À propos » facts page, /llms.txt and the IndexNow key (2026-11-29). */
class GeoPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_facts_page_states_price_and_limits(): void
    {
        $html = html_entity_decode($this->get('/a-propos')->assertOk()->getContent(), ENT_QUOTES);
        foreach ([Plans::FREE_INVOICES_PER_MONTH.' factures par mois', Plans::PRICES['pro']['annee']['EUR'].' €', 'pas une plateforme agréée', 'NF525', 'Ouezzane'] as $fact) {
            $this->assertStringContainsString($fact, $html);
        }
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('"@type":"FAQPage"', $html);
        $this->get('/sitemap.xml')->assertSee('/a-propos', false);
        $this->get('/')->assertSee('/a-propos', false);
    }

    public function test_public_profiles_are_linked_and_declared(): void
    {
        foreach (['/', '/a-propos'] as $page) {
            $html = $this->get($page)->assertOk()->getContent();
            $this->assertStringContainsString('href="https://www.youtube.com/@sto-kito"', $html);
            $this->assertStringContainsString('href="https://www.g2.com/products/stokito/reviews"', $html);
            $this->assertStringContainsString('href="https://www.facebook.com/profile.php?id=61596971340489"', $html);
            $this->assertStringContainsString('href="https://www.instagram.com/sto.kito/"', $html);
            $this->assertStringContainsString('"sameAs":["https://www.facebook.com/profile.php?id=61596971340489","https://www.instagram.com/sto.kito/","https://www.youtube.com/@sto-kito","https://www.g2.com/products/stokito/reviews"]', str_replace('\/', '/', $html));
        }
    }

    public function test_llms_txt_and_indexnow_key_are_public_and_allowed(): void
    {
        $this->get('/llms.txt')->assertOk()->assertSee('# Stokito', false)->assertSee(Plans::FREE_INVOICES_PER_MONTH.' factures par mois', false);
        $robots = file_get_contents(public_path('robots.txt'));
        foreach (['/a-propos', '/llms.txt', '/'.IndexNowPing::KEY.'.txt'] as $path) {
            $this->assertStringContainsString('Allow: '.$path, $robots);
        }
        $this->assertSame(IndexNowPing::KEY, trim(file_get_contents(public_path(IndexNowPing::KEY.'.txt'))));
    }
}
