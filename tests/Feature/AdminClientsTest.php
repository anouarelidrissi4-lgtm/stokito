<?php

namespace Tests\Feature;

use App\Livewire\Inscriptions\Index;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

/** Superadmin « Gérer » panel (2026-11-28): plan until any date, trial, email confirmed by hand, account off really blocks, last visit. */
class AdminClientsTest extends TestCase
{
    use RefreshDatabase;

    private function superadmin(): User
    {
        $sa = new User();
        $sa->forceFill(['name' => 'SA', 'email' => uniqid('sa').'@example.test', 'password' => bcrypt('x-secret-123'), 'role' => 'admin', 'status' => 'active',
            'is_superadmin' => true, 'project_id' => null, 'is_demo' => false, 'email_verified_at' => now()])->save();

        return $sa;
    }

    public function test_superadmin_sets_any_plan_until_a_date_and_confirms_the_email(): void
    {
        $client = $this->companyUser('MA', [], ['email_verified_at' => null]);
        $project = $client->project;
        $this->get(route('dashboard'))->assertOk();
        $this->assertNotNull($client->fresh()->last_seen_at);                   // the visit is noted

        $this->actingAs($this->superadmin());
        $c = Livewire::test(Index::class)->call('gerer', $project->id)
            ->assertSet('gererId', $project->id)->assertSee('email non confirmé')->assertSee('Appliquer le plan');

        $until = now()->addDays(45)->toDateString();
        $c->set('mPlan', 'premium')->set('mUntil', $until)->set('mTrial', false)->call('enregistrerPlan')->assertHasNoErrors();
        $project->refresh();
        $this->assertSame(['premium', $until, false], [$project->plan, $project->plan_ends_at->toDateString(), (bool) $project->plan_trial]);

        // +3 months from the current end date
        $c->call('duree', 3)->assertSet('mUntil', Carbon::parse($until)->addMonths(3)->toDateString());

        // a past date is refused
        $c->set('mUntil', now()->subDay()->toDateString())->call('enregistrerPlan')->assertHasErrors('mUntil');

        // back to Free
        $c->set('mPlan', 'free')->call('enregistrerPlan')->assertHasNoErrors();
        $this->assertSame('free', $project->fresh()->plan);

        $c->call('confirmerEmail', $client->id);
        $this->assertNotNull($client->fresh()->email_verified_at);

        // ?gerer=ID (link from the Projets page) opens the panel
        Livewire::withQueryParams(['gerer' => $project->id])->test(Index::class)->assertSet('gererId', $project->id);
    }

    public function test_deactivated_company_is_signed_out_and_cannot_sign_in(): void
    {
        $client = $this->companyUser('MA');
        $project = $client->project;

        $this->actingAs($this->superadmin());
        Livewire::test(Index::class)->call('gerer', $project->id)->call('basculerCompte');
        $this->assertFalse((bool) $project->fresh()->is_active);

        // already signed in: signed out on the next page
        $this->actingAs($client->fresh());
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();

        // the login form refuses
        \Livewire\Volt\Volt::test('pages.auth.login')->set('form.email', $client->email)->set('form.password', 'secret-pass-123')
            ->call('login')->assertHasErrors('form.email');
        $this->assertGuest();

        // reactivated: works again
        $this->actingAs($this->superadmin());
        Livewire::test(Index::class)->call('gerer', $project->id)->call('basculerCompte');
        $this->actingAs($client->fresh());
        $this->get(route('dashboard'))->assertOk();
    }
}
