<?php

namespace Tests\Feature;

use App\Livewire\Caisse\Pos;
use App\Livewire\Utilisateurs\Form;
use App\Models\CaisseTicket;
use App\Models\User;
use App\Support\CodeCaisse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class CodeCaisseTest extends TestCase
{
    use RefreshDatabase;

    private User $patron;

    private function shop(): void
    {
        $this->patron = $this->companyUser('MA', ['caisse_enabled' => true], ['name' => 'Patron']);
    }

    private function worker(array $attrs = [], ?string $code = '4321'): User
    {
        $u = new User();
        $u->forceFill(array_merge(['name' => 'Khouya', 'email' => uniqid('w').'@example.test', 'password' => bcrypt('worker-pass-1'),
            'role' => 'user', 'status' => 'active', 'project_id' => $this->patron->project_id, 'is_demo' => false,
            'permissions' => ['caisse']], $attrs))->save();
        CodeCaisse::definir($u, $code);

        return $u;
    }

    public function test_the_right_code_changes_the_cashier_and_keeps_the_ticket(): void
    {
        $this->shop();
        $w = $this->worker();
        $p = $this->product('VIS', 10, 1, 5);

        Livewire::test(Pos::class)->assertSee('Changer de caissier')
            ->call('addProduct', $p->id)->call('ouvrirCaissiers')->assertSee('Khouya')
            ->call('changerCaissier', $w->id, '4321')->assertRedirect(route('caisse.pos'));

        $this->assertSame($w->id, auth()->id());
        Livewire::test(Pos::class)->assertSet('cart', fn ($c) => count($c) === 1 && (int) $c[0]['product_id'] === $p->id)
            ->call('openPay')->call('exact', 'especes')->call('encaisser')->assertHasNoErrors();
        $this->assertSame('Khouya', CaisseTicket::first()->user_name);
        $this->assertSame($w->id, (int) CaisseTicket::first()->user_id);
    }

    public function test_a_wrong_code_is_refused_and_five_of_them_lock(): void
    {
        $this->shop();
        $w = $this->worker();
        $till = Livewire::test(Pos::class)->call('ouvrirCaissiers');
        for ($i = 0; $i < 5; $i++) {
            $till->call('changerCaissier', $w->id, '0000')->assertHasErrors('caissier')->assertNoRedirect();
        }
        $till->call('changerCaissier', $w->id, '4321')->assertHasErrors('caissier')->assertSee('Trop d’essais');
        $this->assertSame($this->patron->id, auth()->id());
    }

    public function test_only_a_colleague_with_a_code_and_the_till_right_can_be_chosen(): void
    {
        $this->shop();
        $this->worker();   // makes the switch available
        $refused = [
            $this->worker(['name' => 'Sans droit', 'permissions' => ['devis_consulter']]),
            $this->worker(['name' => 'Parti', 'status' => 'inactive']),
            $this->worker(['name' => 'Sans code'], null),
            $this->worker(['name' => 'Autre société', 'project_id' => \App\Models\Project::create(['name' => 'Voisin', 'is_active' => true, 'country_code' => 'MA'])->id]),
        ];
        $root = $this->worker(['name' => 'Root']);
        $root->forceFill(['is_superadmin' => true])->save();
        $refused[] = $root;

        foreach ($refused as $u) {
            Livewire::test(Pos::class)->call('changerCaissier', $u->id, '4321')->assertStatus(404);
            $this->assertSame($this->patron->id, auth()->id(), $u->name);
        }
    }

    public function test_a_single_user_sees_no_button_and_the_demo_never_reaches_real_users(): void
    {
        $this->shop();
        Livewire::test(Pos::class)->assertDontSee('Changer de caissier');

        $w = $this->worker();
        $this->patron->forceFill(['is_demo' => true])->save();
        \App\Models\Societe::flushCurrent();
        \App\Models\Societe::current()->update(['caisse_enabled' => true]);   // the demo has its own company sheet
        Livewire::test(Pos::class)->assertDontSee('Changer de caissier')->call('changerCaissier', $w->id, '4321')->assertStatus(403);
    }

    public function test_my_own_code_needs_my_password(): void
    {
        $this->shop();
        $this->worker();
        $till = Livewire::test(Pos::class)->call('ouvrirCaissiers')->assertSee('pas encore de code');
        $till->set('monCode', '1357')->set('monMotDePasse', 'faux')->call('enregistrerMonCode')->assertHasErrors('monCode');
        $this->assertNull($this->patron->fresh()->pin_code);
        $till->set('monCode', '12')->set('monMotDePasse', 'secret-pass-123')->call('enregistrerMonCode')->assertHasErrors('monCode');
        $till->set('monCode', '1357')->set('monMotDePasse', 'secret-pass-123')->call('enregistrerMonCode')->assertHasNoErrors()->assertSee('Code enregistré');
        $this->assertTrue(Hash::check('1357', $this->patron->fresh()->pin_code));
        $this->assertArrayNotHasKey('pin_code', $this->patron->fresh()->toArray());
    }

    public function test_the_code_is_set_and_removed_on_the_user_form(): void
    {
        $this->shop();
        Livewire::test(Form::class)->set('first_name', 'Ali')->set('last_name', 'B')->set('login', 'ali')->set('email', 'ali@example.test')
            ->set('password', 'motdepasse1')->set('permissions', ['caisse'])->set('pin_code', '12345')->call('save')->assertHasErrors('pin_code')
            ->set('pin_code', '2468')->call('save')->assertHasNoErrors();
        $ali = User::where('login', 'ali')->firstOrFail();
        $this->assertTrue(Hash::check('2468', $ali->pin_code));

        Livewire::test(Form::class, ['userId' => $ali->id])->assertSet('a_un_code', true)->assertSet('pin_code', '')->call('save')->assertHasNoErrors();
        $this->assertTrue(Hash::check('2468', $ali->fresh()->pin_code));
        Livewire::test(Form::class, ['userId' => $ali->id])->set('retirer_code', true)->call('save');
        $this->assertNull($ali->fresh()->pin_code);
    }

    public function test_a_manager_who_is_not_admin_cannot_set_the_admin_code(): void
    {
        $this->shop();
        $this->patron->forceFill(['first_name' => 'P', 'last_name' => 'A', 'login' => 'patron'])->save();
        $gerant = $this->worker(['name' => 'Gérant', 'permissions' => ['caisse', 'gestion_utilisateurs']]);
        $this->actingAs($gerant);

        Livewire::test(Form::class, ['userId' => $this->patron->id])->set('pin_code', '9999')->call('save');
        $this->assertNull($this->patron->fresh()->pin_code);
    }
}
