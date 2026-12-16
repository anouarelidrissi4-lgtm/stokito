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

    public function test_a_moroccan_company_keeps_the_three_guides(): void
    {
        $this->companyUser('MA');

        $this->get('/dashboard')->assertOk()
            ->assertSee('/docs/guide-stokito-fr.pdf', false)
            ->assertSee('/docs/guide-stokito-ar.pdf', false)
            ->assertSee('/docs/guide-stokito-en.pdf', false)
            ->assertDontSee('guide-stokito-fr-france.pdf', false);
    }
}
