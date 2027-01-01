<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PagesBtpTest extends TestCase
{
    use RefreshDatabase;

    private const PAGES = [
        'seo.gestion-commerciale' => ['logiciel-gestion-commerciale', 'Logiciel gestion commerciale', ['seo.logiciel-devis-facture', 'seo.logiciel-gratuit']],
        'seo.debourse-sec' => ['debourse-sec', 'Déboursé sec', ['seo.facturation-btp', 'seo.prix-revient', 'seo.calcul-beton']],
        'seo.calcul-beton' => ['calcul-beton', 'Calcul béton', ['seo.facturation-btp', 'seo.debourse-sec']],
    ];

    public function test_pages_are_public_listed_and_linked(): void
    {
        $robots = file_get_contents(public_path('robots.txt'));
        $sitemap = $this->get(route('sitemap'))->assertOk()->getContent();
        $llms = $this->get(route('llms'))->assertOk()->getContent();

        foreach (self::PAGES as $name => [$slug, $keyword, $from]) {
            $url = route($name);
            $html = $this->get($url)->assertOk()
                ->assertSee('<link rel="canonical" href="'.$url.'"', false)
                ->assertDontSee('CALC_JS', false)
                ->getContent();

            preg_match('/<title>(.*?)<\/title>/s', $html, $title);
            preg_match('/<meta name="description" content="(.*?)">/s', $html, $desc);
            $this->assertLessThanOrEqual(60, mb_strlen(html_entity_decode($title[1], ENT_QUOTES)), $slug.' title');
            $length = mb_strlen(html_entity_decode($desc[1], ENT_QUOTES));
            $this->assertTrue($length >= 120 && $length <= 160, $slug.' description: '.$length);
            $this->assertSame(1, substr_count($html, '<h1'), $slug);
            $this->assertStringContainsString($keyword, strip_tags($html));
            preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $ld);
            $this->assertIsArray(json_decode($ld[1], true), $slug.' JSON-LD');

            $this->assertStringContainsString($url, $sitemap);
            $this->assertStringContainsString($url, $llms);
            $this->assertStringContainsString('Allow: /'.$slug, $robots);
            foreach ($from as $other) {
                $this->get(route($other))->assertOk()->assertSee('href="'.$url.'"', false);
            }
        }
    }

    public function test_free_plan_is_stated(): void
    {
        foreach (self::PAGES as $name => $page) {
            $this->get(route($name))->assertSee(\App\Support\Plans::FREE_INVOICES_PER_MONTH.' factures par mois', false);
        }
    }

    public function test_every_picture_of_the_pages_exists(): void
    {
        foreach (array_keys(self::PAGES) as $name) {
            preg_match_all('/<img[^>]+src="(\/images\/(?:btp|gestion-commerciale)\/[^"?]+)/', $this->get(route($name))->getContent(), $m);
            $this->assertNotEmpty($m[1]);
            foreach ($m[1] as $src) {
                $this->assertFileExists(public_path($src));
            }
        }
    }
}
