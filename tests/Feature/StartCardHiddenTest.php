<?php

namespace Tests\Feature;

use App\Support\ExampleData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** « Démarrage · 3 étapes » card can be switched off for an account we set up ourselves (2026-12-24, Yordis). */
class StartCardHiddenTest extends TestCase
{
    use RefreshDatabase;

    public function test_card_shows_for_a_new_empty_account(): void
    {
        $this->companyUser('MA');
        $this->assertTrue(ExampleData::showCard());
        $this->get(route('dashboard'))->assertOk()->assertSee('Démarrage');
    }

    public function test_card_is_hidden_when_the_account_is_set_up_for_the_client(): void
    {
        $u = $this->companyUser('MA');
        $u->project->forceFill(['hide_start_card' => true])->save();
        $this->assertFalse(ExampleData::showCard());
        $this->get(route('dashboard'))->assertOk()->assertDontSee('Démarrage');
    }
}
