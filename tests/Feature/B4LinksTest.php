<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class B4LinksTest extends TestCase
{
    use RefreshDatabase;

    public function test_tool_pages_link_to_the_kpi_article_in_their_body(): void
    {
        $kpi = 'indicateurs-gestion-de-stock-kpi-formules';
        $map = [
            'seo.inventaire' => [$kpi], 'seo.logiciel-inventaire' => [$kpi], 'seo.stock-excel' => [$kpi], 'seo.logiciel-gratuit' => [$kpi],
            'seo.stock-securite' => [$kpi], 'seo.cump' => [$kpi],
        ];
        foreach ($map as $route => $slugs) {
            $html = $this->get(route($route))->assertOk()->getContent();
            $body = explode('id="faq"', $html)[0];   // the footer lists the latest articles, so only the part before the FAQ counts
            foreach ($slugs as $slug) {
                $this->assertStringContainsString('href="'.route('blog.show', $slug).'"', $body, $route.' -> '.$slug);
            }
        }
        $this->get(route('llms'))->assertSee($kpi, false);
    }
}
