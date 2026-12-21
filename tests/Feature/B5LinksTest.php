<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class B5LinksTest extends TestCase
{
    use RefreshDatabase;

    public function test_tool_pages_link_to_the_three_new_articles_in_their_body(): void
    {
        $tva = 'tva-travaux-renovation-taux-10-5-5-20-devis-facture';
        $dso = 'delai-moyen-paiement-clients-dso-formule';
        $bfr = 'bfr-besoin-en-fonds-de-roulement-commerce-calcul';
        $map = [
            'seo.facturation-btp' => [$tva], 'seo.modele-devis' => [$tva], 'seo.relance' => [$dso],
            'seo.logiciel-gratuit' => [$dso, $bfr], 'seo.cump' => [$bfr], 'seo.seuil' => [$bfr],
        ];
        foreach ($map as $route => $slugs) {
            $html = $this->get(route($route))->assertOk()->getContent();
            $body = explode('id="faq"', $html)[0];   // the footer lists the latest articles, so only the part before the FAQ counts
            foreach ($slugs as $slug) {
                $this->assertStringContainsString('href="'.route('blog.show', $slug).'"', $body, $route.' -> '.$slug);
            }
        }
        $this->get(route('llms'))->assertSee($tva, false)->assertSee($dso, false)->assertSee($bfr, false);
    }
}
