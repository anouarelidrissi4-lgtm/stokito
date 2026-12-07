<?php

namespace Tests\Feature;

use App\Livewire\ChangerCompte;
use App\Models\User;
use App\Support\Impersonation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** « Changer de compte » in the top bar (2026-12-07). */
class ChangerCompteTest extends TestCase
{
    use RefreshDatabase;

    private function superadmin(): User
    {
        $sa = new User();
        $sa->forceFill(['name' => 'SA', 'email' => uniqid('sa').'@example.test', 'password' => bcrypt('x-secret-123'), 'role' => 'admin', 'status' => 'active',
            'is_superadmin' => true, 'project_id' => null, 'is_demo' => false, 'email_verified_at' => now()])->save();

        return $sa;
    }

    public function test_superadmin_switches_between_accounts_and_comes_back(): void
    {
        $a = $this->companyUser('MA');
        $b = $this->companyUser('MA');
        $sa = $this->superadmin();
        $this->actingAs($sa);
        session(['copilot.thread' => ['mine']]);

        Livewire::test(ChangerCompte::class)->call('charger')->assertSee($a->project->name)->assertSee($b->project->name)
            ->call('entrer', $a->project_id)->assertRedirect(route('dashboard'));
        $this->assertSame($a->id, auth()->id());
        $this->assertNull(session('copilot.thread'));

        // straight from one client to another
        Livewire::test(ChangerCompte::class)->call('entrer', $b->project_id);
        $this->assertSame($b->id, auth()->id());
        $this->assertSame($sa->id, session(Impersonation::KEY));

        Livewire::test(ChangerCompte::class)->call('revenir')->assertRedirect(route('dashboard'));
        $this->assertSame($sa->id, auth()->id());
        $this->assertNull(session(Impersonation::KEY));
    }

    public function test_nobody_else_gets_the_switcher(): void
    {
        $other = $this->companyUser('MA');
        $u = $this->companyUser('MA');
        $this->actingAs($u);

        Livewire::test(ChangerCompte::class)->assertForbidden();
        $this->get(route('dashboard'))->assertOk()->assertDontSee('Changer de compte');
        $this->assertSame($u->id, auth()->id());
        $this->assertNotSame($other->id, auth()->id());
    }

    public function test_the_button_is_in_the_top_bar_for_the_superadmin_and_inside_a_client(): void
    {
        $a = $this->companyUser('MA');
        // like in production: the superadmin has a company of their own
        $sa = $this->companyUser('MA');
        $sa->forceFill(['is_superadmin' => true])->save();
        $this->actingAs($sa);
        $this->get(route('dashboard'))->assertOk()->assertSee('Changer de compte');

        Livewire::test(ChangerCompte::class)->call('entrer', $a->project_id);
        $this->get(route('dashboard'))->assertOk()->assertSee('Changer de compte')->assertSee('Mon compte');
    }
}
