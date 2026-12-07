<?php

namespace Tests\Feature;

use App\Livewire\Inscriptions\Index;
use App\Models\User;
use App\Notifications\CodeStokito;
use App\Notifications\WelcomeStokito;
use App\Support\VerificationCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Livewire\Volt\Volt;
use Tests\TestCase;

/** Sign-up with a number only, sign-in with it, and the confirmation code (2026-12-07). */
class PhoneSignupTest extends TestCase
{
    use RefreshDatabase;

    private function signUp(array $set = [])
    {
        $c = Volt::test('pages.auth.register');
        foreach (array_merge(['company' => 'Quincaillerie Test', 'country' => 'MA', 'name' => 'Karim', 'email' => '', 'phone' => '06 12 34 56 78',
            'password' => 'Password-123!', 'password_confirmation' => 'Password-123!', 'terms' => true], $set) as $k => $v) {
            $c->set($k, $v);
        }

        return $c->call('register');
    }

    private function whatsappOn(): void
    {
        config(['services.whatsapp.token' => 'test-token', 'services.whatsapp.phone_id' => '999']);
    }

    private function sentWhatsAppCode(): string
    {
        return Http::recorded()->last()[0]['template']['components'][0]['parameters'][0]['text'];
    }

    public function test_a_number_alone_is_enough_while_whatsapp_codes_are_off(): void
    {
        Notification::fake();
        Http::fake();
        $this->signUp()->assertHasNoErrors()->assertRedirect(route('dashboard', absolute: false));

        $u = auth()->user();
        $this->assertNull($u->email);
        $this->assertSame('212612345678', $u->phone);
        $this->assertNull($u->verify_channel);
        Notification::assertNothingSent();
        Http::assertNothingSent();
        $this->get('/profile')->assertOk();
        $this->get('/dashboard')->assertOk();
        $this->get('/abonnement')->assertOk();
    }

    public function test_sign_in_with_the_number_in_any_writing(): void
    {
        $this->signUp();
        foreach (['0612345678', '+212 6 12 34 56 78', '212612345678', '00212612345678'] as $typed) {
            auth()->logout();
            Volt::test('pages.auth.login')->set('form.email', $typed)->set('form.password', 'Password-123!')->call('login')->assertHasNoErrors();
            $this->assertSame('212612345678', auth()->user()?->phone, $typed);
        }
        auth()->logout();
        Volt::test('pages.auth.login')->set('form.email', '0612345678')->set('form.password', 'wrong-password')->call('login')->assertHasErrors('form.email');
        $this->assertGuest();
    }

    public function test_neither_email_nor_number_or_a_number_already_used(): void
    {
        $this->signUp(['phone' => ''])->assertHasErrors('email');
        $this->signUp(['phone' => '123'])->assertHasErrors('phone');
        $this->signUp()->assertHasNoErrors();
        auth()->logout();
        $this->signUp(['company' => 'Autre'])->assertHasErrors('phone');
        $this->assertSame(1, User::count());
    }

    public function test_whatsapp_code_blocks_the_app_until_typed(): void
    {
        $this->whatsappOn();
        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'x']]])]);
        $this->signUp()->assertRedirect(route('verification.code', absolute: false));

        $u = auth()->user();
        $this->assertSame('whatsapp', $u->verify_channel);
        $code = $this->sentWhatsAppCode();
        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
        $this->assertSame('212612345678', Http::recorded()->last()[0]['to']);
        $this->get('/dashboard')->assertRedirect(route('verification.code'));
        $this->get('/profile')->assertRedirect(route('verification.code'));
        $this->get('/verification-code')->assertOk()->assertSee('+212612345678');
        Volt::test('pages.auth.verify-code')->call('logout')->assertRedirect(route('login', absolute: false));
        $this->assertGuest();
        $this->actingAs($u->fresh());

        $wrong = $code === '000000' ? '111111' : '000000';
        Volt::test('pages.auth.verify-code')->set('code', $wrong)->call('verify')->assertHasErrors('code');
        Volt::test('pages.auth.verify-code')->set('code', $code)->call('verify')->assertHasNoErrors()->assertRedirect(route('dashboard', absolute: false));
        $this->assertNotNull($u->fresh()->phone_verified_at);
        $this->get('/dashboard')->assertOk();
    }

    public function test_email_code_then_welcome_email(): void
    {
        Notification::fake();
        $this->signUp(['email' => 'k@example.com', 'phone' => ''])->assertRedirect(route('verification.code', absolute: false));
        $u = auth()->user();
        $code = null;
        Notification::assertSentTo($u, CodeStokito::class, function ($n) use (&$code) {
            $code = $n->code;

            return true;
        });
        Volt::test('pages.auth.verify-code')->set('code', $code)->call('verify')->assertHasNoErrors();
        $this->assertNotNull($u->fresh()->email_verified_at);
        Notification::assertSentTo($u, WelcomeStokito::class);
    }

    public function test_with_both_the_code_can_be_moved_to_whatsapp_but_not_spammed(): void
    {
        $this->whatsappOn();
        Notification::fake();
        Http::fake(['graph.facebook.com/*' => Http::response([])]);
        $this->signUp(['email' => 'k@example.com']);

        $page = Volt::test('pages.auth.verify-code')->call('resend', 'whatsapp')->assertHasErrors('code');   // one a minute
        Http::assertNothingSent();
        $this->travel(61)->seconds();
        $page->call('resend', 'whatsapp')->assertHasNoErrors();
        $this->assertSame('whatsapp', auth()->user()->fresh()->verify_channel);
        Http::assertSentCount(1);
    }

    public function test_code_expires_and_five_wrong_tries_close_it(): void
    {
        $this->whatsappOn();
        Http::fake(['graph.facebook.com/*' => Http::response([])]);
        $this->signUp();
        $u = auth()->user();
        $code = $this->sentWhatsAppCode();
        $wrong = $code === '000000' ? '111111' : '000000';
        foreach (range(1, VerificationCode::TRIES) as $i) {
            VerificationCode::check($u, $wrong);
        }
        $this->assertNotNull(VerificationCode::check($u, $code));

        $u->forceFill(['verify_attempts' => 0, 'verify_expires_at' => now()->subMinute()])->save();
        $this->assertNotNull(VerificationCode::check($u, $code));
        $this->assertNotNull($u->fresh()->verify_channel);
    }

    public function test_a_failing_whatsapp_api_locks_nobody_out(): void
    {
        $this->whatsappOn();
        Http::fake(['graph.facebook.com/*' => Http::response(['error' => 'x'], 400)]);
        $this->signUp()->assertRedirect(route('dashboard', absolute: false));
        $this->assertNull(auth()->user()->verify_channel);
    }

    public function test_superadmin_adds_an_account_without_email_and_can_confirm_it(): void
    {
        Notification::fake();
        $sa = new User();
        $sa->forceFill(['name' => 'SA', 'email' => 'sa@example.test', 'password' => Hash::make('x-secret-123'), 'role' => 'admin', 'status' => 'active',
            'is_superadmin' => true, 'is_demo' => false, 'email_verified_at' => now()])->save();
        $this->actingAs($sa);

        $c = Livewire::test(Index::class)->call('nouveauCompte')->set('cName', 'Sans Email')->set('cPhone', '0611223344')
            ->set('cPassword', 'abcd2345')->call('creerCompte')->assertHasNoErrors();
        $this->assertStringContainsString('Numéro : 0611223344', $c->get('cree')['message']);
        Notification::assertNothingSent();
        $u = User::where('phone', '212611223344')->firstOrFail();
        $this->assertNull($u->email);
        $this->assertNull($u->verify_channel);

        Livewire::test(Index::class)->call('nouveauCompte')->set('cName', 'Double')->set('cPhone', '+212 611 22 33 44')->call('creerCompte')->assertHasErrors('cPhone');

        Livewire::test(Index::class)->call('gerer', $u->project_id)->set('tab', 'users')->assertSee('+212611223344')
            ->call('editerUser', $u->id)->set('uName', 'Nouveau Nom')->call('enregistrerUser')->assertHasNoErrors()
            ->call('confirmerEmail', $u->id);
        $this->assertSame('212611223344', $u->fresh()->phone);
        $this->assertNotNull($u->fresh()->phone_verified_at);

        auth()->logout();
        $this->assertTrue(auth()->attempt(['phone' => '212611223344', 'password' => 'abcd2345']));
    }
}
