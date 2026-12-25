<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\TwoFactor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecondFactorTest extends TestCase
{
    use RefreshDatabase;

    private function boss(): User
    {
        $u = User::factory()->create(['role' => 'admin']);
        $u->forceFill(['is_superadmin' => true])->save();

        return $u->fresh();
    }

    private function now(string $secret): string
    {
        return TwoFactor::code($secret, intdiv(now()->getTimestamp(), 30));
    }

    private function enrolled(): array
    {
        $u = $this->boss();
        $secret = TwoFactor::newSecret();
        $codes = TwoFactor::enable($u, $secret, intdiv(now()->getTimestamp(), 30) - 2);

        return [$u->fresh(), $secret, $codes];
    }

    public function test_the_codes_are_the_standard_ones(): void
    {
        // RFC 6238 test key « 12345678901234567890 », last six digits
        $key = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';
        $this->assertSame('287082', TwoFactor::code($key, 1));
        $this->assertSame('081804', TwoFactor::code($key, intdiv(1111111109, 30)));
    }

    public function test_nothing_changes_until_it_is_turned_on(): void
    {
        $this->actingAs($this->boss())->get('/profile')->assertOk()->assertSee(route('securite.2fa'));
    }

    public function test_turning_it_on_needs_a_code_from_the_phone(): void
    {
        $u = $this->boss();
        $this->actingAs($u)->get('/securite/2fa')->assertOk();
        $secret = session('2fa_secret');

        $this->post('/securite/2fa/activer', ['code' => '000000x'])->assertSessionHasErrors('code');
        $this->assertFalse(TwoFactor::enabled($u->fresh()));

        $this->post('/securite/2fa/activer', ['code' => $this->now($secret)])->assertRedirect('/securite/2fa');
        $u->refresh();
        $this->assertTrue(TwoFactor::enabled($u));
        $this->assertCount(8, (array) $u->two_factor_recovery);
        $this->assertNotSame($secret, $u->getRawOriginal('two_factor_secret'));
        $this->assertArrayNotHasKey('two_factor_secret', $u->toArray());
        $this->get('/profile')->assertOk();
    }

    public function test_after_the_password_only_the_code_page_opens(): void
    {
        [$u, $secret] = $this->enrolled();
        $this->actingAs($u);

        $this->get('/profile')->assertRedirect('/securite/code');
        $this->get('/inscriptions')->assertRedirect('/securite/code');
        $this->get('/securite/2fa')->assertRedirect('/securite/code');
        $this->withHeader('X-Livewire', '1')->get('/profile')->assertForbidden();
        $this->flushHeaders();
        $this->post('/securite/2fa/couper', ['code' => $this->now($secret)])->assertForbidden();

        $this->get('/securite/code')->assertOk();
        $this->post('/securite/code', ['code' => '000000x'])->assertSessionHasErrors('code');
        $this->post('/securite/code', ['code' => $this->now($secret)])->assertRedirect();
        $this->get('/profile')->assertOk();

        // the same code cannot be used a second time
        $this->assertFalse(TwoFactor::accept($u->fresh(), $this->now($secret)));
    }

    public function test_five_wrong_codes_then_wait(): void
    {
        [$u, $secret] = $this->enrolled();
        $this->actingAs($u);
        for ($i = 0; $i < 5; $i++) {
            $this->post('/securite/code', ['code' => '000000x']);
        }
        $this->post('/securite/code', ['code' => $this->now($secret)])->assertSessionHasErrors('code');
        $this->get('/profile')->assertRedirect('/securite/code');
    }

    public function test_a_recovery_code_works_once_and_a_trusted_device_is_not_asked(): void
    {
        [$u, , $codes] = $this->enrolled();
        $this->actingAs($u)->post('/securite/code', ['code' => $codes[0], 'appareil' => '1'])
            ->assertRedirect()->assertCookie(TwoFactor::COOKIE);
        $this->assertFalse(TwoFactor::accept($u->fresh(), $codes[0]));

        $token = TwoFactor::deviceToken($u->fresh());
        $this->flushSession();
        $this->actingAs($u->fresh())->withCookie(TwoFactor::COOKIE, $token)->get('/profile')->assertOk();

        // a new password forgets every trusted device
        $u->forceFill(['password' => 'un-autre-mot-de-passe'])->save();
        $this->assertFalse(TwoFactor::trustedDevice($u->fresh(), $token));
    }

    public function test_logout_stays_possible_and_clients_are_not_concerned(): void
    {
        [$u] = $this->enrolled();
        $this->actingAs($u)->post('/logout')->assertRedirect('/');
        $this->assertGuest();

        $client = User::factory()->create(['role' => 'admin']);
        $this->actingAs($client)->get('/profile')->assertOk()->assertDontSee(route('securite.2fa'));
        $this->get('/securite/2fa')->assertForbidden();
    }

    public function test_entering_a_client_account_and_coming_back_asks_nothing_more(): void
    {
        [$u, $secret] = $this->enrolled();
        $this->actingAs($u)->post('/securite/code', ['code' => $this->now($secret)])->assertRedirect();

        $project = \App\Models\Project::create(['name' => 'Client test']);
        $client = User::factory()->create(['role' => 'admin', 'project_id' => $project->id]);
        \App\Support\Impersonation::start($client);
        $this->get('/categories')->assertOk();   // the profile page is closed inside a client account
        $this->post('/superadmin/quitter-client')->assertRedirect();
        $this->assertAuthenticatedAs($u->fresh());
        $this->get('/profile')->assertOk();
    }

    public function test_the_server_command_turns_it_off(): void
    {
        [$u] = $this->enrolled();
        $this->artisan('securite:2fa-off', ['email' => $u->email])->assertSuccessful();
        $this->assertFalse(TwoFactor::enabled($u->fresh()));
    }
}
