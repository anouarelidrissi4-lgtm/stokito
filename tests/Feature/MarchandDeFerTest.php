<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Page « Logiciel marchand de fer » (2026-12-31). */
class MarchandDeFerTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_has_its_seo_tags_schema_and_pictures(): void
    {
        $html = $this->get('/logiciel-marchand-de-fer')->assertOk()->getContent();
        $this->assertStringContainsString('<title>Logiciel marchand de fer au Maroc', $html);
        $this->assertStringContainsString('<link rel="canonical" href="'.route('seo.marchand-fer').'">', $html);
        $this->assertSame(1, substr_count($html, '<h1'));
        preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
        $this->assertCount(7, json_decode($m[1], true)['@graph'][2]['mainEntity']);
        preg_match_all('#<img[^>]+src="/(images/[^"?]+)#', $html, $i);
        $this->assertCount(3, $i[1]);
        foreach ($i[1] as $path) {
            $this->assertFileExists(public_path($path));
        }
    }

    public function test_bar_weights_match_the_formula(): void
    {
        foreach ([[8, 4.74], [10, 7.40], [12, 10.66], [16, 18.96]] as [$d, $kg]) {
            $this->assertEqualsWithDelta($d * $d / 162 * 12, $kg, 0.1);
        }
    }

    public function test_page_is_listed_and_linked(): void
    {
        $url = route('seo.marchand-fer');
        $this->assertStringContainsString($url, $this->get(route('sitemap'))->getContent());
        $this->assertStringContainsString($url, $this->get('/llms.txt')->getContent());
        $this->get(route('seo.pos-droguerie'))->assertOk()->assertSee($url, false);
        $this->assertStringContainsString("Allow: /logiciel-marchand-de-fer\n", file_get_contents(public_path('robots.txt')));
    }
}
