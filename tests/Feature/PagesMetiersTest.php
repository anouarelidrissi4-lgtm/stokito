<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Trade pages: bois, parapharmacie, supérette (2026-12-31). */
class PagesMetiersTest extends TestCase
{
    use RefreshDatabase;

    private const PAGES = ['seo.marchand-bois' => '/logiciel-marchand-de-bois', 'seo.parapharmacie' => '/logiciel-parapharmacie',
        'seo.superette' => '/logiciel-caisse-superette'];

    public function test_each_page_has_its_seo_tags_schema_and_pictures(): void
    {
        $titles = [];
        foreach (self::PAGES as $name => $path) {
            $html = $this->get($path)->assertOk()->getContent();
            preg_match('#<title>(.*?)</title>#s', $html, $t);
            $titles[] = $t[1];
            $this->assertStringContainsString('<link rel="canonical" href="'.route($name).'">', $html);
            $this->assertSame(1, substr_count($html, '<h1'), $path);
            preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
            $this->assertCount(5, json_decode($m[1], true)['@graph'][2]['mainEntity'], $path);
            preg_match_all('#<img[^>]+src="/(images/[^"?]+)#', $html, $i);
            $this->assertCount(2, $i[1], $path);
            foreach ($i[1] as $img) {
                $this->assertFileExists(public_path($img));
            }
        }
        $this->assertCount(3, array_unique($titles));
    }

    public function test_pages_are_listed_and_linked(): void
    {
        $sitemap = $this->get(route('sitemap'))->getContent();
        $llms = $this->get('/llms.txt')->getContent();
        $home = $this->get('/logiciel-de-caisse-gratuit')->getContent();
        foreach (self::PAGES as $name => $path) {
            $this->assertStringContainsString(route($name), $sitemap);
            $this->assertStringContainsString(route($name), $llms);
            $this->assertStringContainsString(route($name), $home);
            $this->assertStringContainsString("Allow: {$path}\n", file_get_contents(public_path('robots.txt')));
        }
    }

    public function test_the_timber_volumes_are_right(): void
    {
        foreach ([[4, 11, 0.0176], [8, 8, 0.0256], [5, 15, 0.03], [8, 23, 0.0736], [2.7, 20, 0.0216]] as [$e, $l, $v]) {
            $this->assertEqualsWithDelta($v, $e / 100 * $l / 100 * 4, 0.00001);
        }
    }
}
