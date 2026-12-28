<?php

namespace Tests\Feature;

use App\Models\CaisseJournal;
use App\Models\Societe;
use App\Support\CompanySignup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Tests\TestCase;

/** A new account has the till switched on (2026-12-28). */
class SignupCaisseTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_new_sign_up_finds_the_till_and_the_price_check(): void
    {
        Volt::test('pages.auth.register')
            ->set('company', 'Fer Atlas')->set('country', 'MA')->set('email', 'atlas@example.test')
            ->set('password', 'Str0ng-Passw0rd!')->set('terms', true)
            ->call('register')->assertHasNoErrors();

        $this->assertTrue((bool) Societe::current()->caisse_enabled);
        auth()->user()->forceFill(['verify_channel' => null])->save();   // the sign-up code has been typed
        $this->get(route('dashboard'))->assertOk()->assertSee(route('caisse.pos'), false);

        $this->get(route('caisse.pos'))->assertOk()->assertSee('Vérifier un prix');
        $this->get(route('caisse.pos'))->assertOk();

        // two visits, one activation line, and the chain is valid
        $this->assertSame('ACTIVATION', CaisseJournal::sole()->code);
        $this->assertTrue(\App\Support\Caisse::verifier()['ok']);
    }

    public function test_an_account_created_by_the_superadmin_has_the_till_on(): void
    {
        $user = CompanySignup::create(['company' => 'Droguerie Sud', 'country' => 'MA', 'name' => 'Sud',
            'email' => 'sud@example.test', 'phone' => null, 'password' => 'Str0ng-Passw0rd!'], 'admin');

        $this->assertTrue((bool) Societe::withoutGlobalScopes()->where('project_id', $user->project_id)->firstOrFail()->caisse_enabled);
    }
}
