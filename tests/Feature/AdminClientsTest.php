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
            ->assertSet('gererId', $project->id)->assertSee('Enregistrer l’abonnement')
            ->set('tab', 'users')->assertSee('email non confirmé')->set('tab', 'abo');

        $until = now()->addDays(45)->toDateString();
        $c->set('mPlan', 'premium')->set('mNoEnd', false)->set('mUntil', $until)->set('mTrial', false)->call('enregistrerPlan')->assertHasNoErrors();
        $project->refresh();
        $this->assertSame(['premium', $until, false], [$project->plan, $project->plan_ends_at->toDateString(), (bool) $project->plan_trial]);

        // +3 months from the current end date
        $c->call('duree', 3)->assertSet('mUntil', Carbon::parse($until)->addMonths(3)->toDateString());

        // a past date is refused (the client would fall back to Free by mistake); « Expirer » is the button for that
        $c->set('mUntil', now()->subDay()->toDateString())->call('enregistrerPlan')->assertHasErrors('mUntil');
        $this->assertSame('premium', \App\Support\Plans::effective($project->fresh()));
        $c->call('expirer');
        $this->assertSame('free', \App\Support\Plans::effective($project->fresh()));
        $c->set('mUntil', $until)->set('mPlan', 'free');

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

    public function test_superadmin_moves_the_date_freely_stops_the_plan_or_removes_the_end(): void
    {
        $project = $this->companyUser('MA')->project;
        $this->actingAs($this->superadmin());
        $c = Livewire::test(Index::class)->call('gerer', $project->id)->set('mPlan', 'pro')->assertSet('mNoEnd', true);

        // the quick buttons stack on the date in the field
        $c->set('mUntil', today()->toDateString())->call('duree', 1)->call('jours', 7)
            ->assertSet('mNoEnd', false)->assertSet('mUntil', today()->addMonthNoOverflow()->addDays(7)->toDateString())
            ->call('jours', -7)->assertSet('mUntil', today()->addMonthNoOverflow()->toDateString())
            ->call('enregistrerPlan')->assertHasNoErrors();
        $this->assertSame('pro', \App\Support\Plans::effective($project->fresh()));

        $c->call('expirer');
        $this->assertSame(['free', 'pro'], [\App\Support\Plans::effective($project->fresh()), $project->fresh()->plan]);

        $c->set('mNoEnd', true)->set('mPlan', 'premium')->call('enregistrerPlan')->assertHasNoErrors();
        $this->assertNull($project->fresh()->plan_ends_at);
        $this->assertSame('premium', \App\Support\Plans::effective($project->fresh()));
        $c->assertSee('sans fin');
    }

    public function test_superadmin_edits_the_company_and_its_users(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        $admin = $this->companyUser('MA');
        $project = $admin->project;
        $seller = new User();
        $seller->forceFill(['name' => 'Vendeur', 'email' => 'vendeur@example.test', 'password' => bcrypt('old-pass-123'), 'role' => 'user',
            'status' => 'active', 'project_id' => $project->id, 'is_demo' => false, 'email_verified_at' => now()])->save();

        $sa = $this->superadmin();
        $this->actingAs($sa);
        $c = Livewire::test(Index::class)->call('gerer', $project->id)
            ->set('tab', 'societe')->set('sName', 'Nouveau nom')->set('sSociete', 'Nouvelle SARL')->set('sPhone', '0600000000')
            ->call('enregistrerSociete')->assertHasNoErrors();
        $this->assertSame(['Nouveau nom', '0600000000'], [$project->fresh()->name, $project->fresh()->contact_phone]);
        $this->assertSame('Nouvelle SARL', \Illuminate\Support\Facades\DB::table('societe')->where('project_id', $project->id)->value('name'));

        $c->set('tab', 'users')->call('editerUser', $seller->id)->set('uName', 'Ali Ben')->set('uEmail', 'ali@example.test')
            ->set('uPassword', 'nouveau-pass-1')->call('enregistrerUser')->assertHasNoErrors();
        $seller->refresh();
        $this->assertSame(['Ali Ben', 'Ali', 'ali@example.test'], [$seller->name, $seller->first_name, $seller->email]);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('nouveau-pass-1', $seller->password));

        $c->call('envoyerLien', $seller->id);
        \Illuminate\Support\Facades\Notification::assertSentTo($seller, \Illuminate\Auth\Notifications\ResetPassword::class);

        // the only administrator can be neither demoted nor switched off
        $c->call('editerUser', $admin->id)->set('uRole', 'user')->call('enregistrerUser')->assertHasErrors('uRole');
        $c->call('annulerUser')->call('basculerUser', $admin->id);
        $this->assertSame(['admin', 'active'], [$admin->fresh()->role, $admin->fresh()->status]);

        // a switched-off user is signed out and cannot sign in again
        $c->call('basculerUser', $seller->id);
        $this->assertSame('inactive', $seller->fresh()->status);
        $this->actingAs($seller->fresh());
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
        \Livewire\Volt\Volt::test('pages.auth.login')->set('form.email', 'ali@example.test')->set('form.password', 'nouveau-pass-1')
            ->call('login')->assertHasErrors('form.email');
        $this->assertGuest();

        // the superadmin account itself is out of reach from here
        $this->actingAs($sa);
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        $sa->forceFill(['project_id' => $project->id])->save();
        Livewire::test(Index::class)->call('gerer', $project->id)->call('editerUser', $sa->id);
    }

    public function test_only_the_superadmin_sees_the_page_and_its_header_badge(): void
    {
        $client = $this->companyUser('MA');
        $this->get(route('inscriptions.index'))->assertForbidden();
        $this->get(route('dashboard'))->assertOk()->assertDontSee('data-sp="superadmin-badge"', false);

        $client->forceFill(['is_superadmin' => true])->save();
        $this->actingAs($client->fresh());
        $html = $this->get(route('dashboard'))->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, 'data-sp="superadmin-badge"'));
        $this->assertSame(1, substr_count($html, 'href="'.route('inscriptions.index').'"'));
        $this->assertStringNotContainsString('sp-superadmin', $html);
    }
}
