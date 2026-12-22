<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class B7LinksTest extends TestCase
{
    use RefreshDatabase;

    public function test_tool_pages_link_to_the_new_blog_articles(): void
    {
        $map = [
            'seo.modele-devis' => ['devis-obligatoire-mentions-validite-valeur-juridique'],
            'seo.logiciel-devis-facture' => ['devis-obligatoire-mentions-validite-valeur-juridique'],
            'seo.generateur-facture' => ['devis-obligatoire-mentions-validite-valeur-juridique'],
            'seo.inventaire' => ['ecart-d-inventaire-calcul-causes-reduire'],
            'seo.logiciel-inventaire' => ['ecart-d-inventaire-calcul-causes-reduire'],
            'seo.stock-excel' => ['ecart-d-inventaire-calcul-causes-reduire'],
        ];
        foreach ($map as $route => $slugs) {
            $r = $this->get(route($route))->assertOk();
            foreach ($slugs as $slug) {
                $r->assertSee('href="'.route('blog.show', $slug).'"', false);
            }
        }
    }
}
