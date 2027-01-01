<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** On-page SEO of the trade pages: snippet lengths, pictures, sources, internal links, image sitemap (2027-01-01). */
class SeoMetiersTest extends TestCase
{
    use RefreshDatabase;

    private const PAGES = [
        'seo.superette' => 'caisse supérette', 'seo.parapharmacie' => 'parapharmacie', 'seo.marchand-bois' => 'marchand de bois',
        'seo.marchand-fer' => 'marchand de fer', 'seo.pos-droguerie' => 'droguerie',
    ];

    public function test_snippets_pictures_sources_and_links(): void
    {
        foreach (self::PAGES as $route => $keyword) {
            $html = $this->get(route($route))->assertOk()->getContent();
            preg_match('#<title>(.*?)</title>#s', $html, $t);
            preg_match('#<meta name="description" content="(.*?)">#s', $html, $d);
            $title = html_entity_decode($t[1]);
            $desc = html_entity_decode($d[1]);
            $this->assertLessThanOrEqual(60, mb_strlen($title), $title);
            $this->assertStringContainsStringIgnoringCase($keyword, $title);
            $this->assertStringContainsStringIgnoringCase($keyword, $desc);
            $this->assertTrue(mb_strlen($desc) >= 120 && mb_strlen($desc) <= 160, mb_strlen($desc).' '.$desc);
            preg_match('#<article.*?</article>#s', $html, $a);
            $this->assertGreaterThanOrEqual(2, preg_match_all('#href="https://(?!stokito)[^"]+" target="_blank" rel="noopener"#', $a[0]), $route);
            foreach (array_keys(self::PAGES) as $other) {
                if ($other !== $route) {
                    $this->assertStringContainsString('href="'.route($other).'"', $a[0], $route.' -> '.$other);
                }
            }
            preg_match_all('#<img src="/(images/[^"]+)"[^>]*? alt="([^"]+)"#', $a[0].$html, $i);
            foreach ($i[1] as $img) {
                $this->assertFileExists(public_path($img));
            }
            preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
            $graph = json_decode($m[1], true)['@graph'];
            $this->assertSame('WebPage', end($graph)['@type']);
            $this->assertStringContainsString('og:image:alt', $html);
            $this->assertStringContainsString('twitter:card', $html);
        }
    }

    public function test_the_sitemap_lists_the_pictures_and_other_pages_link_to_the_trades(): void
    {
        $xml = $this->get(route('sitemap'))->getContent();
        $this->assertNotFalse(simplexml_load_string($xml));
        $this->assertSame(23, substr_count($xml, '<image:image>'));
        preg_match_all('#<image:loc>https://stokito.com/([^<]+)</image:loc>#', $xml, $m);
        foreach ($m[1] as $img) {
            $this->assertFileExists(public_path($img));
        }
        foreach (['/?pays=ma', '/logiciel-de-caisse-gratuit', '/calcul-de-marge', '/logiciel-facturation-btp', '/inventaire-de-stock'] as $path) {
            $html = $this->get($path)->assertOk()->getContent();
            foreach (array_keys(self::PAGES) as $route) {
                $this->assertStringContainsString('href="'.route($route).'"', $html, $path);
            }
        }
    }
}
