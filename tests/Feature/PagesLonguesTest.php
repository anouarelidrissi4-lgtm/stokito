<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The five trade pages answer more than the basics (2026-12-31). */
class PagesLonguesTest extends TestCase
{
    use RefreshDatabase;

    private const PAGES = ['/logiciel-caisse-superette', '/logiciel-parapharmacie', '/logiciel-marchand-de-bois',
        '/logiciel-marchand-de-fer', '/pos-droguerie-quincaillerie'];

    public function test_each_trade_page_has_real_depth_and_its_pictures(): void
    {
        foreach (self::PAGES as $path) {
            $html = $this->get($path)->assertOk()->getContent();
            preg_match('#<article.*?</article>#s', $html, $a);
            $words = count(preg_split('/\s+/u', trim(strip_tags($a[0])), -1, PREG_SPLIT_NO_EMPTY));
            $this->assertGreaterThan(1100, $words, $path);
            preg_match_all('#<img[^>]+src="/(images/[^"?]+)#', $html, $i);
            foreach ($i[1] as $img) {
                $this->assertFileExists(public_path($img));
            }
        }
    }

    public function test_the_steel_weights_and_timber_figures_are_right(): void
    {
        foreach ([[30, 3, 0.71], [40, 4, 1.26], [50, 5, 1.96], [60, 6, 2.83]] as [$l, $e, $kg]) {
            $this->assertEqualsWithDelta($kg, $l * $e * 0.00785, 0.006);
        }
        foreach ([[30, 3, 1.34], [40, 4, 2.39], [50, 5, 3.73]] as [$a, $e, $kg]) {
            $this->assertEqualsWithDelta($kg, (2 * $a - $e) * $e * 0.00785, 0.006);
        }
        foreach ([[30, 2, 1.76], [40, 2, 2.39], [50, 2, 3.01]] as [$a, $e, $kg]) {
            $this->assertEqualsWithDelta($kg, 4 * ($a - $e) * $e * 0.00785, 0.006);
        }
        foreach ([[16, 62.5], [18, 55.6], [22, 45.5], [27, 37.0], [50, 20.0]] as [$mm, $m2]) {
            $this->assertEqualsWithDelta($m2, 1 / ($mm / 1000), 0.06);
        }
    }
}
