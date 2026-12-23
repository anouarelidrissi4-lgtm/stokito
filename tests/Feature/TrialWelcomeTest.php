<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** One-time « 15 jours Premium offerts » pop-up on the dashboard (2026-12-22). */
class TrialWelcomeTest extends TestCase
{
    use RefreshDatabase;

    private function trialUser(array $project = [], array $user = []): User
    {
        $u = $this->companyUser('MA', [], $user);
        $u->project->forceFill(array_merge(['plan' => 'premium', 'plan_trial' => true, 'plan_ends_at' => now()->addDays(15)], $project))->save();

        return $u;
    }

    public function test_the_owner_sees_it_once_with_the_end_date(): void
    {
        $u = $this->trialUser();
        $end = $u->project->plan_ends_at->copy()->locale('fr')->isoFormat('D MMMM YYYY');
        $this->get(route('dashboard'))->assertOk()->assertSee('15 jours Premium offerts')->assertSee($end)->assertSee('data-sp="trial-welcome"', false);
        $this->get(route('dashboard'))->assertOk()->assertDontSee('15 jours Premium offerts');
        $this->assertNotEmpty($u->fresh()->ui_prefs['trial_welcome_seen']);
    }

    public function test_not_shown_when_the_company_is_not_in_a_trial(): void
    {
        $this->trialUser(['plan_trial' => false]);
        $this->get(route('dashboard'))->assertOk()->assertDontSee('15 jours Premium offerts');
    }

    public function test_not_shown_when_the_trial_is_over_or_the_plan_is_free(): void
    {
        $this->trialUser(['plan_ends_at' => now()->subDay()]);
        $this->get(route('dashboard'))->assertOk()->assertDontSee('15 jours Premium offerts');
    }

    public function test_not_shown_to_old_accounts_nor_to_a_second_user_of_the_company(): void
    {
        $u = $this->trialUser();
        $u->forceFill(['created_at' => '2026-12-01 10:00:00'])->save();
        $this->get(route('dashboard'))->assertOk()->assertDontSee('15 jours Premium offerts');

        $u->forceFill(['created_at' => now()])->save();
        $second = new User();
        $second->forceFill(['name' => 'Employé', 'email' => uniqid('e').'@example.test', 'password' => bcrypt('secret-pass-123'), 'role' => 'admin',
            'status' => 'active', 'project_id' => $u->project_id, 'is_demo' => false, 'email_verified_at' => now()])->save();
        $this->actingAs($second->fresh())->get(route('dashboard'))->assertOk()->assertDontSee('15 jours Premium offerts');
    }

    public function test_the_popup_is_in_arabic_in_the_arabic_interface(): void
    {
        $this->trialUser();
        $html = \App\Support\ArabicUi::html(view('components.trial-welcome')->render());
        $this->assertStringContainsString('15 يوماً من Premium مجاناً', $html);
        $this->assertStringContainsString('ابدأ', $html);
        $this->assertStringNotContainsString('Commencer', $html);
        $this->assertStringNotContainsString('Ensuite votre compte', $html);
    }
}
