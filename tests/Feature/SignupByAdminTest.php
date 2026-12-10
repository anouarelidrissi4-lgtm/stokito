<?php

namespace Tests\Feature;

use App\Livewire\Inscriptions\Index;
use App\Models\Project;
use App\Models\User;
use App\Notifications\WelcomeStokito;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

/** « Ajouter un compte » on /inscriptions (2026-12-07). */
class SignupByAdminTest extends TestCase
{
    use RefreshDatabase;

    private function superadmin(): User
    {
        $sa = new User();
        $sa->forceFill(['name' => 'SA', 'email' => uniqid('sa').'@example.test', 'password' => bcrypt('x-secret-123'), 'role' => 'admin', 'status' => 'active',
            'is_superadmin' => true, 'project_id' => null, 'is_demo' => false, 'email_verified_at' => now()])->save();

        return $sa;
    }

    public function test_superadmin_creates_a_company_from_name_email_and_whatsapp(): void
    {
        Notification::fake();
        $sa = $this->superadmin();
        $this->actingAs($sa);

        $c = Livewire::test(Index::class)->call('nouveauCompte');
        $password = $c->get('cPassword');
        $this->assertSame(8, strlen($password));

        $c->set('cName', 'Karim Alami')->set('cEmail', ' Karim@Example.test ')->set('cPhone', '06 12 34 56 78')
            ->call('creerCompte')->assertHasNoErrors()->assertSee('Compte créé')->assertSee('https://wa.me/212612345678', false);

        $u = User::where('email', 'karim@example.test')->firstOrFail();
        $this->assertTrue(Hash::check($password, $u->password));
        $this->assertSame('admin', $u->role);
        $p = Project::find($u->project_id);
        $this->assertSame(['Karim Alami', 'MA', '06 12 34 56 78', 'admin', 'premium'], [$p->name, $p->country_code, $p->contact_phone, $p->signup_source, $p->plan]);
        $this->assertTrue((bool) $p->plan_trial);
        $this->assertSame('MAD', DB::table('societe')->where('project_id', $p->id)->value('currency'));
        $this->assertStringContainsString($password, $c->get('cree')['message']);
        $this->assertSame($sa->id, auth()->id());           // the superadmin stays logged in as themselves
        Notification::assertSentTo($u, WelcomeStokito::class);

        $c->call('fermerCompte')->assertSet('cree', null)->assertSet('cPassword', '');
    }

    public function test_the_new_client_can_log_in_with_the_password_sent(): void
    {
        Notification::fake();
        $this->actingAs($this->superadmin());
        Livewire::test(Index::class)->call('nouveauCompte')->set('cName', 'Sara')->set('cEmail', 'sara@example.test')
            ->set('cPhone', '0611223344')->set('cPassword', 'abcd2345')->set('cMail', false)->call('creerCompte')->assertHasNoErrors();
        Notification::assertNothingSent();

        auth()->logout();
        $this->assertTrue(auth()->attempt(['email' => 'sara@example.test', 'password' => 'abcd2345']));
    }

    public function test_used_email_or_short_number_creates_nothing(): void
    {
        $existing = $this->companyUser('MA');
        $this->actingAs($this->superadmin());
        $before = Project::count();

        Livewire::test(Index::class)->call('nouveauCompte')->set('cName', 'X')->set('cEmail', $existing->email)->set('cPhone', '123')
            ->call('creerCompte')->assertHasErrors(['cEmail', 'cPhone']);

        $this->assertSame($before, Project::count());
    }

    public function test_a_company_admin_cannot_reach_it(): void
    {
        $this->actingAs($this->companyUser('MA'));
        Livewire::test(Index::class)->assertForbidden();
    }
}
