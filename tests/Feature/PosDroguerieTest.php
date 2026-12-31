<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Page « POS droguerie et quincaillerie » (2026-12-31). */
class PosDroguerieTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_has_its_seo_tags_and_valid_schema(): void
    {
        $html = $this->get('/pos-droguerie-quincaillerie')->assertOk()->getContent();
        $this->assertStringContainsString('<title>POS droguerie au Maroc', $html);
        $this->assertStringContainsString('<link rel="canonical" href="'.route('seo.pos-droguerie').'">', $html);
        $this->assertSame(1, substr_count($html, '<h1'));
        preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
        $graph = json_decode($m[1], true)['@graph'];
        $this->assertSame('FAQPage', $graph[2]['@type']);
        $this->assertCount(6, $graph[2]['mainEntity']);
        $this->assertStringContainsString('999 DH', $html);
        $this->assertStringContainsString('1 499 DH', str_replace("\u{202F}", ' ', $html));
    }

    public function test_page_is_listed_and_linked(): void
    {
        $url = route('seo.pos-droguerie');
        $this->assertStringContainsString($url, $this->get(route('sitemap'))->getContent());
        $this->assertStringContainsString($url, $this->get('/llms.txt')->getContent());
        $this->get(route('seo.caisse'))->assertOk()->assertSee($url, false);
        $this->assertStringContainsString("Allow: /pos-droguerie-quincaillerie\n", file_get_contents(public_path('robots.txt')));
    }

    public function test_every_image_of_the_page_exists(): void
    {
        $html = $this->get('/pos-droguerie-quincaillerie')->getContent();
        preg_match_all('#<img[^>]+src="/(images/[^"?]+)#', $html, $m);
        $this->assertNotEmpty($m[1]);
        foreach ($m[1] as $path) {
            $this->assertFileExists(public_path($path));
        }
    }
}
