<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Meta Pixel + domain verification (2026-11-29): loaded by the site after cookie consent, not by GTM. */
class MetaPixelTest extends TestCase
{
    use RefreshDatabase;

    public function test_domain_verification_tag_is_on_the_public_pages(): void
    {
        foreach (['/', '/facture-electronique-factur-x', '/login'] as $url) {
            $this->get($url)->assertOk()->assertSee('name="facebook-domain-verification" content="v5ax3k8fw47h9xkc65535tappixwbv"', false);
        }
    }

    public function test_pixel_is_loaded_only_by_the_consent_function_in_production(): void
    {
        $this->get('/')->assertDontSee('fbevents.js', false);                  // not in testing / local: no tracking at all

        $this->app['env'] = 'production';
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString("fbq('init', '1151442737472030')", $html);
        $this->assertStringContainsString('window.stkLoadMeta = function', $html);
        $this->assertStringContainsString('window.stkLoadMeta();', $html);   // called from stkLoadGtm = after « Accepter »
        $this->assertStringNotContainsString('<noscript><img', $html);       // no tracking pixel without JS / consent
        // the pixel code must not run at page load: it sits inside the function, which only the consent path calls
        $this->assertGreaterThan(strpos($html, 'window.stkLoadMeta = function'), strpos($html, "fbq('init'"));
        $this->assertMatchesRegularExpression("/stk_consent_v2'\\) === 'granted'\\) window\\.stkLoadGtm\\(\\)/", $html);
    }
}
