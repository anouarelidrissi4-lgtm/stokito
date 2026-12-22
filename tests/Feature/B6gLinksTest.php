<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class B6gLinksTest extends TestCase
{
    use RefreshDatabase;

    public function test_tool_pages_link_to_the_new_blog_articles(): void
    {
        $map = [
            'seo.modele-devis' => ['conditions-generales-de-vente-cgv-obligatoires-contenu', 'remise-rabais-ristourne-escompte-difference-facture'],
            'seo.logiciel-devis-facture' => ['conditions-generales-de-vente-cgv-obligatoires-contenu', 'remise-rabais-ristourne-escompte-difference-facture'],
            'seo.generateur-facture' => ['conditions-generales-de-vente-cgv-obligatoires-contenu', 'remise-rabais-ristourne-escompte-difference-facture'],
            'seo.facturation-btp' => ['conditions-generales-de-vente-cgv-obligatoires-contenu'],
            'seo.facturation-auto-entrepreneur' => ['conditions-generales-de-vente-cgv-obligatoires-contenu'],
            'seo.calcul-marge' => ['remise-rabais-ristourne-escompte-difference-facture'],
            'seo.calcul-ht-ttc' => ['remise-rabais-ristourne-escompte-difference-facture'],
            'seo.prix-revient' => ['remise-rabais-ristourne-escompte-difference-facture'],
        ];
        foreach ($map as $route => $slugs) {
            $r = $this->get(route($route))->assertOk();
            foreach ($slugs as $slug) {
                $r->assertSee('href="'.route('blog.show', $slug).'"', false);
            }
        }
    }
}
