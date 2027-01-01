<?php

namespace Tests\Feature;

use App\Console\Commands\DemoReset;
use App\Livewire\Caisse\Pos;
use App\Livewire\Societe\Edit;
use App\Livewire\Utilisateurs\Index;
use App\Models\Project;
use App\Models\Societe;
use App\Models\User;
use App\Support\CodeCaisse;
use App\Support\VerrouCaisse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** « Changer de caissier » and the locked till in the public demo (2027-01-01). */
class DemoCaisseTest extends TestCase
{
    use RefreshDatabase;

    private User $demo;

    private Project $projet;

    private function demo(bool $ma = false): void
    {
        $this->projet = Project::create(['name' => $ma ? 'Demo Maroc' : 'Demo', 'is_active' => true]);
        $u = new User();
        $u->forceFill(['name' => 'Compte Démo', 'login' => $ma ? 'demo-ma' : 'demo', 'email' => $ma ? 'demo-ma@stockpilot.cloud' : 'demo@stockpilot.cloud',
            'password' => bcrypt('inconnu-123456'), 'role' => 'admin', 'status' => 'active', 'project_id' => $this->projet->id, 'is_demo' => true,
            'email_verified_at' => now()])->save();
        $this->seedCaissiers($u, $ma);
        $this->actingAs($u->fresh());
        Societe::flushCurrent();
        Societe::current()->update(['name' => 'Démo', 'caisse_enabled' => true]);
        $this->demo = $u->fresh();
    }

    private function seedCaissiers(User $u, bool $ma): void
    {
        (new \ReflectionMethod(DemoReset::class, 'caissiers'))->invoke(new DemoReset(), $this->projet, $u, $ma);
    }

    private function collegue(string $n = '1'): User
    {
        return User::where('email', 'demo-caisse'.$n.'@stockpilot.cloud')->firstOrFail();
    }

    private function reel(): User
    {
        $u = new User();
        $u->forceFill(['name' => 'Vrai', 'email' => uniqid('r').'@example.test', 'password' => bcrypt('vrai-pass-123'), 'role' => 'user',
            'status' => 'active', 'project_id' => $this->projet->id, 'is_demo' => false, 'permissions' => ['caisse']])->save();
        CodeCaisse::definir($u, '5555');

        return $u;
    }

    public function test_the_demo_has_three_users_with_the_codes_on_screen_and_never_a_real_one(): void
    {
        $this->demo();
        $this->seedCaissiers($this->demo, false);   // running the reset again adds nobody
        $this->assertSame(3, User::where('project_id', $this->projet->id)->count());
        $reel = $this->reel();
        $this->assertEqualsCanonicalizing(['Compte Démo', 'Julie', 'Thomas'], CodeCaisse::equipe()->pluck('name')->all());
        $this->assertNull(CodeCaisse::codeDemo($reel));
        Livewire::test(Pos::class)->assertSee('Changer de caissier')->call('ouvrirCaissiers')->assertSee('code 2222')->assertSee('code 3333')
            ->assertDontSee('Vrai')->assertDontSee('Mon code à 4 chiffres')
            ->call('changerCaissier', $reel->id, '5555')->assertStatus(404);
    }

    public function test_a_visitor_switches_with_the_code_and_wrong_codes_lock_nobody(): void
    {
        $this->demo();
        $julie = $this->collegue();
        $till = Livewire::test(Pos::class)->call('ouvrirCaissiers');
        for ($i = 0; $i < 8; $i++) {
            $till->call('changerCaissier', $julie->id, '0000')->assertSee('Code incorrect.');
        }
        $till->call('changerCaissier', $julie->id, '2222')->assertRedirect(route('caisse.pos'));
        $this->assertSame($julie->id, auth()->id());
    }

    public function test_the_demo_codes_cannot_be_changed(): void
    {
        $this->demo();
        $this->assertNotNull(CodeCaisse::creer($this->demo, 'inconnu-123456', '9999'));
        Livewire::test(Pos::class)->set('monCode', '9999')->set('monMotDePasse', 'inconnu-123456')->call('enregistrerMonCode')->assertHasErrors('monCode');
        $this->assertNull(CodeCaisse::verifier($this->demo->fresh(), '1234'));
    }

    public function test_the_demo_till_locks_and_opens_with_the_code_without_a_password_box(): void
    {
        $this->demo();
        $this->post(route('caisse.verrou.poser'))->assertRedirect(route('caisse.verrou'));
        $this->get(route('dashboard'))->assertRedirect(route('caisse.verrou'));
        $this->get(route('caisse.verrou'))->assertOk()->assertSee('code 1234')->assertSee('code 2222')
            ->assertSee('class="border-t border-zinc-200 pt-3"  hidden', false);
        $this->post(route('caisse.verrou.ouvrir'), ['id' => $this->demo->id, 'code' => '1234'])->assertRedirect(route('caisse.pos'));
        $this->assertNull(session('caisse_verrou'));
    }

    public function test_the_lock_choice_of_one_visitor_does_not_touch_the_shared_demo(): void
    {
        $this->demo();
        Livewire::test(Edit::class)->set('caisse_verrou', 1)->call('save')->assertHasNoErrors();
        $this->assertSame(1, VerrouCaisse::reglage());
        $this->assertSame(0, (int) Societe::current()->fresh()->caisse_verrou);
        session()->forget('demo_verrou');   // the next visitor
        $this->assertSame(0, VerrouCaisse::reglage());
    }

    public function test_a_visitor_cannot_delete_the_demo_colleagues(): void
    {
        $this->demo();
        Livewire::test(Index::class)->call('delete', $this->collegue()->id);
        Livewire::test(Index::class)->call('deleteSelection', [$this->collegue('2')->id]);
        $this->assertSame(3, User::where('project_id', $this->projet->id)->count());
    }

    public function test_entering_the_demo_clears_an_old_lock_cookie(): void
    {
        $this->demo();
        auth()->logout();
        $this->withCookie(VerrouCaisse::COOKIE, (string) $this->demo->id)->get('/demo?pays=fr')
            ->assertRedirect(route('dashboard'))->assertCookieExpired(VerrouCaisse::COOKIE);
    }

    public function test_the_moroccan_demo_has_its_own_colleagues(): void
    {
        $this->demo(true);
        $this->assertEqualsCanonicalizing(['Compte Démo', 'Hamza', 'Salma'], CodeCaisse::equipe()->pluck('name')->all());
        Livewire::test(Pos::class)->call('ouvrirCaissiers')->assertSee('code 2222');
    }

    public function test_a_real_company_sees_no_demo_wording(): void
    {
        $this->companyUser('MA', ['caisse_enabled' => true]);
        $u = new User();
        $u->forceFill(['name' => 'Khouya', 'email' => 'k@example.test', 'password' => bcrypt('worker-pass-1'), 'role' => 'user', 'status' => 'active',
            'project_id' => auth()->user()->project_id, 'is_demo' => false, 'permissions' => ['caisse']])->save();
        CodeCaisse::definir($u, '4321');
        Livewire::test(Pos::class)->call('ouvrirCaissiers')->assertSee('Khouya')->assertSee('Mon code à 4 chiffres')
            ->assertDontSee('Démo : le code')->assertDontSee('code 4321');
    }
}
