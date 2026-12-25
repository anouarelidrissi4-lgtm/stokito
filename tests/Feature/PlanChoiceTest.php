<?php

namespace Tests\Feature;

use App\Livewire\Inscriptions\Index;
use App\Models\Project;
use App\Support\Plans;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Giving a client a paid plan: the date proposed is in the future and a past date is refused (2026-12-09). */
class PlanChoiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_pro_chosen_from_free_gets_a_future_date_and_stays_pro(): void
    {
        $admin = $this->companyUser('MA');
        $admin->forceFill(['is_superadmin' => true])->save();
        $this->actingAs($admin->fresh());
        $client = Project::create(['name' => 'Client', 'is_active' => true, 'country_code' => 'MA']);
        $client->forceFill(['plan' => 'free', 'plan_ends_at' => null])->save();

        $page = Livewire::test(Index::class)->call('gerer', $client->id)->assertSet('mUntil', now()->format('Y-m-d'))
            ->set('mPlan', 'pro')->assertSet('mUntil', today()->addMonthsNoOverflow(12)->format('Y-m-d'))
            ->call('enregistrerPlan')->assertHasNoErrors();
        $this->assertSame('pro', Plans::effective($client->fresh()));

        // a date that has already passed is refused, not saved as a plan that is Free at once
        $page->set('mUntil', now()->subDay()->format('Y-m-d'))->call('enregistrerPlan')->assertHasErrors('mUntil');
        $this->assertSame('pro', Plans::effective($client->fresh()));
        // +1 month still works from a past date
        $page->set('mUntil', now()->subDays(5)->format('Y-m-d'))->call('duree', 1)->call('enregistrerPlan')->assertHasNoErrors();
        $this->assertTrue($client->fresh()->plan_ends_at->isFuture());
    }

    public function test_unticking_the_trial_proposes_one_year(): void
    {
        $admin = $this->companyUser('MA');
        $admin->forceFill(['is_superadmin' => true])->save();
        $this->actingAs($admin->fresh());
        $client = Project::create(['name' => 'Essai', 'is_active' => true, 'country_code' => 'MA']);
        $client->forceFill(['plan' => 'premium', 'plan_trial' => true, 'plan_ends_at' => now()->addDays(10)])->save();

        Livewire::test(Index::class)->call('gerer', $client->id)->set('mTrial', false)
            ->assertSet('mUntil', today()->addMonthsNoOverflow(12)->format('Y-m-d'))
            ->call('enregistrerPlan')->assertHasNoErrors();
        $this->assertSame('annee', $client->fresh()->plan_period);
        $this->assertFalse((bool) $client->fresh()->plan_trial);
    }
}
