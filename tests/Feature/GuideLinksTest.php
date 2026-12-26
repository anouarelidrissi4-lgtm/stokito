<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Guide PDFs per country (2026-12-16): France gets only the French guide, Morocco keeps fr / ar / en. */
class GuideLinksTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_french_company_sees_only_the_french_guide(): void
    {
        $this->companyUser('FR');

        $this->get('/dashboard')->assertOk()
            ->assertSee('guide-stokito-fr-france.pdf', false)
            ->assertDontSee('guide-stokito-ar.pdf', false)
            ->assertDontSee('guide-stokito-en.pdf', false);
    }

    /** since 2026-12-26 the dashboard has no guide card: the menu link opens the guide of the interface language */
    public function test_a_moroccan_company_gets_the_guide_of_its_language_in_the_menu(): void
    {
        $this->companyUser('MA');

        $this->get('/dashboard')->assertOk()
            ->assertSee('/docs/guide-stokito-fr.pdf', false)
            ->assertDontSee('guide-stokito-fr-france.pdf', false);

        foreach (['ar', 'en'] as $langue) {
            $this->get(route('locale.switch', $langue));
            $this->get('/dashboard')->assertOk()->assertSee('/docs/guide-stokito-'.$langue.'.pdf', false);
        }
    }
}
