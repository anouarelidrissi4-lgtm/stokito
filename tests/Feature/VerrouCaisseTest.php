<?php

namespace Tests\Feature;

use App\Livewire\Caisse\Pos;
use App\Livewire\Societe\Edit;
use App\Models\CaisseTicket;
use App\Models\Societe;
use App\Models\User;
use App\Support\CodeCaisse;
use App\Support\VerrouCaisse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class VerrouCaisseTest extends TestCase
{
    use RefreshDatabase;

    private User $patron;

    private function shop(int $verrou = 2): void
    {
        $this->patron = $this->companyUser('MA', ['caisse_enabled' => true, 'caisse_verrou' => $verrou], ['name' => 'Patron']);
    }

    private function worker(): User
    {
        $u = new User();
        $u->forceFill(['name' => 'Khouya', 'email' => uniqid('w').'@example.test', 'password' => bcrypt('worker-pass-1'),
            'role' => 'user', 'status' => 'active', 'project_id' => $this->patron->project_id, 'is_demo' => false,
            'permissions' => ['caisse']])->save();
        CodeCaisse::definir($u, '4321');

        return $u;
    }

    public function test_a_locked_till_serves_only_the_lock_screen(): void
    {
        $this->shop();
        $this->post(route('caisse.verrou.poser'))->assertRedirect(route('caisse.verrou'))->assertCookie(VerrouCaisse::COOKIE);

        $this->get(route('dashboard'))->assertRedirect(route('caisse.verrou'));
        $this->get(route('caisse.pos'))->assertRedirect(route('caisse.verrou'));
        $this->getJson(route('caisse.offline.catalogue'))->assertStatus(423);
        $this->withHeaders(['X-Livewire' => '1'])->post('/livewire/update', [])->assertStatus(423);
        $this->flushHeaders()->get(route('caisse.verrou'))->assertOk()->assertSee('Choisissez votre compte')->assertSee('Patron');
    }

    public function test_it_opens_with_my_password_or_my_code_and_not_with_a_wrong_one(): void
    {
        $this->shop();
        $this->post(route('caisse.verrou.poser'));
        $this->post(route('caisse.verrou.ouvrir'), ['id' => $this->patron->id, 'password' => 'faux'])->assertRedirect(route('caisse.verrou'));
        $this->post(route('caisse.verrou.ouvrir'), ['id' => $this->patron->id, 'code' => '1111'])->assertRedirect(route('caisse.verrou'));
        $this->get(route('dashboard'))->assertRedirect(route('caisse.verrou'));

        $this->post(route('caisse.verrou.ouvrir'), ['id' => $this->patron->id, 'password' => 'secret-pass-123'])->assertRedirect(route('caisse.pos'));
        $this->get(route('caisse.pos'))->assertOk();

        CodeCaisse::definir($this->patron, '1357');
        $this->post(route('caisse.verrou.poser'));
        $this->post(route('caisse.verrou.ouvrir'), ['id' => $this->patron->id, 'code' => '1357'])->assertRedirect(route('caisse.pos'));
        $this->get(route('caisse.pos'))->assertOk();
    }

    public function test_a_colleague_opens_it_with_their_code_and_becomes_the_cashier(): void
    {
        $this->shop();
        $w = $this->worker();
        $this->post(route('caisse.verrou.poser'));
        $this->post(route('caisse.verrou.ouvrir'), ['id' => $w->id, 'code' => '4321'])->assertRedirect(route('caisse.pos'));
        $this->assertSame($w->id, auth()->id());
        $this->get(route('caisse.pos'))->assertOk();
    }

    private function sansCode(string $nom = 'Nouveau', string $role = 'user'): User
    {
        $u = new User();
        $u->forceFill(['name' => $nom, 'email' => uniqid('n').'@example.test', 'password' => bcrypt('mdp-'.$nom),
            'role' => $role, 'status' => 'active', 'project_id' => $this->patron->project_id, 'is_demo' => false,
            'permissions' => $role === 'user' ? ['caisse'] : []])->save();

        return $u;
    }

    public function test_a_colleague_without_a_code_creates_one_only_with_a_password(): void
    {
        $this->shop();
        $n = $this->sansCode();
        $autre = $this->sansCode('Autre');
        $this->post(route('caisse.verrou.poser'));
        $this->get(route('caisse.verrou'))->assertSee('Créer le code et entrer')->assertDontSee('disabled', false);

        // no password, a wrong one, or another worker's: refused
        foreach (['', 'faux', 'mdp-Autre'] as $mdp) {
            $this->post(route('caisse.verrou.ouvrir'), ['id' => $n->id, 'password' => $mdp, 'nouveau' => '2468'])->assertRedirect(route('caisse.verrou'));
        }
        $this->assertNull($n->fresh()->pin_code);
        $this->assertSame($this->patron->id, auth()->id());

        $this->post(route('caisse.verrou.ouvrir'), ['id' => $n->id, 'password' => 'mdp-Nouveau', 'nouveau' => '2468'])->assertRedirect(route('caisse.pos'));
        $this->assertSame($n->id, auth()->id());
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('2468', $n->fresh()->pin_code));

        // the administrator's password works for a colleague too
        $this->post(route('caisse.verrou.poser'));
        $this->post(route('caisse.verrou.ouvrir'), ['id' => $autre->id, 'password' => 'secret-pass-123', 'nouveau' => '1357'])->assertRedirect(route('caisse.pos'));
        $this->assertSame($autre->id, auth()->id());
    }

    public function test_a_worker_cannot_give_the_boss_a_code(): void
    {
        $this->shop();
        $n = $this->sansCode();
        $this->actingAs($n);
        Livewire::test(Pos::class)->call('ouvrirCaissiers')
            ->call('creerCodeEtEntrer', $this->patron->id, 'mdp-Nouveau', '0000')->assertHasErrors('caissier')->assertNoRedirect()
            ->call('creerCodeEtEntrer', $this->patron->id, '', '0000')->assertHasErrors('caissier');
        $this->assertNull($this->patron->fresh()->pin_code);
        $this->assertSame($n->id, auth()->id());

        Livewire::test(Pos::class)->call('creerCodeEtEntrer', $this->patron->id, 'secret-pass-123', '9090')->assertRedirect(route('caisse.pos'));
        $this->assertSame($this->patron->id, auth()->id());
    }

    public function test_an_existing_code_cannot_be_replaced_from_the_till_screen(): void
    {
        $this->shop();
        $w = $this->worker();
        Livewire::test(Pos::class)->call('creerCodeEtEntrer', $w->id, 'secret-pass-123', '1111')->assertStatus(404);
        $this->assertSame($this->patron->id, auth()->id());
    }

    public function test_the_cookie_keeps_it_locked_after_the_session_is_gone(): void
    {
        $this->shop();
        $this->withCookie(VerrouCaisse::COOKIE, (string) $this->patron->id)->get(route('dashboard'))->assertRedirect(route('caisse.verrou'));
    }

    public function test_the_demo_is_never_locked(): void
    {
        $this->shop();
        $this->patron->forceFill(['is_demo' => true])->save();
        $this->post(route('caisse.verrou.poser'));
        $this->assertNull(session('caisse_verrou'));
    }

    public function test_the_ticket_being_typed_is_still_there_after_the_lock(): void
    {
        $this->shop();
        $p = $this->product('VIS', 10, 1, 5);
        Livewire::test(Pos::class)->assertSee('Verrouiller')->call('addProduct', $p->id);
        $this->post(route('caisse.verrou.poser'));
        $this->post(route('caisse.verrou.ouvrir'), ['id' => $this->patron->id, 'password' => 'secret-pass-123']);
        Livewire::test(Pos::class)->assertSet('cart', fn ($c) => count($c) === 1 && (int) $c[0]['product_id'] === $p->id);
    }

    public function test_after_each_ticket_the_next_sale_asks_for_the_code(): void
    {
        $this->shop(VerrouCaisse::APRES_TICKET);
        $w = $this->worker();
        $p = $this->product('VIS', 10, 1, 5);
        Livewire::test(Pos::class)->call('addProduct', $p->id)->assertNoRedirect()
            ->call('openPay')->call('exact', 'especes')->call('encaisser')->assertHasNoErrors()->assertNoRedirect()
            ->call('addProduct', $p->id)->assertRedirect(route('caisse.verrou'))->assertSet('cart', []);
        $this->get(route('caisse.pos'))->assertRedirect(route('caisse.verrou'));

        $this->post(route('caisse.verrou.ouvrir'), ['id' => $w->id, 'code' => '4321'])->assertRedirect(route('caisse.pos'));
        Livewire::test(Pos::class)->assertSet('cart', fn ($c) => count($c) === 1)->call('openPay')->call('exact', 'especes')->call('encaisser');
        $this->assertSame(['Patron', 'Khouya'], CaisseTicket::orderBy('id')->pluck('user_name')->all());
    }

    public function test_the_idle_clock_runs_only_on_a_till_device_when_the_company_asked(): void
    {
        $this->shop();
        $this->get(route('dashboard'))->assertOk()->assertDontSee('stkVerrouCfg', false);
        $this->get(route('caisse.pos'))->assertOk()->assertSee('stkVerrouCfg', false);
        $this->get(route('dashboard'))->assertSee('stkVerrouCfg', false);

        Societe::current()->update(['caisse_verrou' => 0]);
        Societe::flushCurrent();
        $this->get(route('caisse.pos'))->assertOk()->assertDontSee('stkVerrouCfg', false);
    }

    public function test_the_side_menu_opens_the_choice_of_account(): void
    {
        $this->shop(0);
        $this->get(route('dashboard'))->assertOk()->assertDontSee('changer-utilisateur');   // alone: nothing to change to
        $w = $this->worker();
        $this->get(route('dashboard'))->assertSee('changer-utilisateur');
        $this->post(route('caisse.verrou.poser'))->assertRedirect(route('caisse.verrou'));
        $this->post(route('caisse.verrou.ouvrir'), ['id' => $w->id, 'code' => '4321'])->assertRedirect(route('caisse.pos'));
        $this->assertSame($w->id, auth()->id());
    }

    public function test_the_choice_is_saved_on_the_company_page(): void
    {
        $this->shop(0);
        Livewire::test(Edit::class)->set('caisse_verrou', 5)->call('save')->assertHasNoErrors();
        $this->assertSame(5, (int) Societe::current()->fresh()->caisse_verrou);
    }
}
