<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The home page is written for the visitor's country (2026-12-16): France without anything about Morocco, Morocco as before. */
class HomeCountryTest extends TestCase
{
    use RefreshDatabase;

    public function test_french_version_has_nothing_about_morocco(): void
    {
        $this->get('/?pays=fr')->assertOk()
            ->assertSee('guide-stokito-fr-france.pdf', false)
            ->assertDontSee('guide-stokito-ar.pdf', false)
            ->assertDontSee('212676', false)
            ->assertDontSee('darija', false)
            ->assertDontSee('999 DH', false)
            ->assertDontSee('Maroc', false);
    }

    public function test_moroccan_version_keeps_its_content(): void
    {
        $this->get('/?pays=ma')->assertOk()
            ->assertSee('guide-stokito-ar.pdf', false)
            ->assertSee('212676', false)
            ->assertSee('999 DH', false);
    }

    public function test_pays_choice_sticks_in_the_session(): void
    {
        $this->get('/ma')->assertOk()->assertSee('212676', false);
        $this->get('/')->assertSee('212676', false);

        $this->get('/fr')->assertOk()->assertSee('guide-stokito-fr-france.pdf', false)->assertDontSee('212676', false);
        $this->get('/')->assertDontSee('212676', false)->assertSee('guide-stokito-fr-france.pdf', false);
    }

    public function test_moroccan_seo_page_keeps_whatsapp_in_footer(): void
    {
        $this->get('/?pays=fr');
        $this->get(route('seo.generateur-facture-maroc'))->assertOk()->assertSee('212676035777', false);
    }

    public function test_fr_page_ignores_the_country_of_a_signed_in_moroccan_company(): void
    {
        $this->companyUser('MA');

        $this->get('/fr')->assertOk()->assertDontSee('212676', false)->assertDontSee('Maroc', false);
        $this->get('/ma')->assertOk()->assertSee('212676', false);
    }

    public function test_moroccan_articles_are_hidden_from_french_lists_but_stay_reachable(): void
    {
        \App\Models\BlogPost::create([
            'title' => 'DGI Maroc : guide test', 'slug' => 'dgi-maroc-test', 'description' => 'x', 'content' => 'Texte',
            'author' => 'Stokito', 'status' => 'published', 'published_at' => now()->subDay(),
        ]);

        $this->get('/blog?pays=fr')->assertOk()->assertDontSee('dgi-maroc-test', false);
        $this->get('/blog?pays=ma')->assertOk()->assertSee('dgi-maroc-test', false);
        $this->get('/blog/dgi-maroc-test')->assertOk();
    }
}
