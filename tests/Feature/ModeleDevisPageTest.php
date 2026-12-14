<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModeleDevisPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_quote_template_page_is_public_listed_linked_and_presets_the_form(): void
    {
        $url = route('seo.modele-devis');

        $this->get($url)->assertOk()
            ->assertSee('<link rel="canonical" href="'.$url.'"', false)
            ->assertSee('"type":"devis"', false)
            ->assertSee('"key":"stk_devis_pdf_v1"', false)
            ->assertSee('/docs/modele-devis-stokito.xlsx', false)
            ->assertSee('/docs/modele-devis-stokito.docx', false)
            ->assertSee('Modèle de devis gratuit');

        $this->assertFileExists(public_path('docs/modele-devis-stokito.xlsx'));
        $this->assertFileExists(public_path('docs/modele-devis-stokito.docx'));
        $this->assertStringContainsString('Allow: /modele-de-devis', file_get_contents(public_path('robots.txt')));
        $this->get(route('sitemap'))->assertSee($url, false);

        // the invoice generator keeps its own defaults
        $this->get(route('seo.generateur-facture'))->assertOk()
            ->assertSee('"type":null', false)->assertSee('"key":null', false)
            ->assertSee('href="'.$url.'"', false);
        $this->get(route('seo.cump'))->assertOk()->assertSee('href="'.$url.'"', false);   // site footer
    }
}
