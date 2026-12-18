<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class B3LinksTest extends TestCase
{
    use RefreshDatabase;

    public function test_tool_pages_link_to_the_three_new_articles_in_their_body(): void
    {
        $abc = 'methode-abc-pareto-gestion-de-stock';
        $pdc = 'point-de-commande-seuil-de-reapprovisionnement-formule';
        $num = 'numerotation-des-factures-regles-exemples';
        $map = [
            'seo.inventaire' => [$abc], 'seo.logiciel-inventaire' => [$abc, $pdc], 'seo.stock-excel' => [$abc, $pdc], 'seo.logiciel-gratuit' => [$abc, $pdc],
            'seo.calcul-marge' => [$abc], 'seo.stock-securite' => [$pdc], 'seo.bon-de-commande' => [$pdc], 'seo.facture-avoir' => [$num],
            'seo.facture-acompte' => [$num], 'seo.generateur-facture' => [$num], 'seo.logiciel-devis-facture' => [$num],
            'seo.facturation-auto-entrepreneur' => [$num], 'seo.facturation-btp' => [$num],
        ];
        foreach ($map as $route => $slugs) {
            $html = $this->get(route($route))->assertOk()->getContent();
            $body = explode('id="faq"', $html)[0];   // the footer lists the latest articles, so only the part before the FAQ counts
            foreach ($slugs as $slug) {
                $this->assertStringContainsString('href="'.route('blog.show', $slug).'"', $body, $route.' -> '.$slug);
            }
        }
        $this->get(route('llms'))->assertSee($pdc, false)->assertSee($abc, false)->assertSee($num, false);
    }
}
