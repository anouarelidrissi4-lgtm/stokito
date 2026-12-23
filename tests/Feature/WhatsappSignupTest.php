<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\ArabicUi;
use App\Support\PhoneLogin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Livewire\Volt\Volt;
use Tests\TestCase;

/** /whatsapp: sign-up with the WhatsApp number only, no email, no code (2026-12-23). */
class WhatsappSignupTest extends TestCase
{
    use RefreshDatabase;

    private function signUp(array $set = [])
    {
        $c = Volt::test('pages.auth.register-whatsapp');
        foreach (array_merge(['company' => 'Cosmétique Test', 'country' => 'MA', 'phone' => '06 12 34 56 78',
            'password' => 'Password-123!', 'terms' => true], $set) as $k => $v) {
            $c->set($k, $v);
        }

        return $c->call('register');
    }

    public function test_the_page_is_public(): void
    {
        $this->get('/whatsapp')->assertOk()->assertSee('Numéro WhatsApp')->assertSee('Créer mon compte avec WhatsApp');
    }

    public function test_number_password_and_company_open_a_trial_account_without_any_code(): void
    {
        Notification::fake();
        Http::fake();
        $this->signUp()->assertHasNoErrors()->assertRedirect(route('dashboard', absolute: false));

        $u = auth()->user();
        $this->assertNull($u->email);
        $this->assertSame('212612345678', $u->phone);
        $p = $u->project;
        $this->assertSame('premium', $p->plan);
        $this->assertTrue((bool) $p->plan_trial);
        $this->assertSame('self', $p->signup_source);
        $this->assertTrue($p->plan_ends_at->between(now()->addDays(14), now()->addDays(16)));
        Notification::assertNothingSent();
        Http::assertNothingSent();
        $this->get('/dashboard')->assertOk();
        $this->get('/profile')->assertOk();
    }

    public function test_the_number_signs_in_afterwards(): void
    {
        $this->signUp()->assertHasNoErrors();
        $this->assertSame('212612345678', PhoneLogin::match('0612345678', 'Password-123!'));
        $this->assertNull(PhoneLogin::match('0612345678', 'wrong-Password-1'));
    }

    public function test_an_incomplete_or_used_number_is_refused(): void
    {
        $this->signUp(['phone' => '12'])->assertHasErrors('phone');
        $this->assertGuest();

        $this->signUp()->assertHasNoErrors();
        auth()->logout();
        $this->signUp(['company' => 'Autre'])->assertHasErrors('phone');
        $this->assertSame(1, User::count());
    }

    public function test_terms_company_and_password_are_required(): void
    {
        $this->signUp(['terms' => false])->assertHasErrors('terms');
        $this->signUp(['company' => ''])->assertHasErrors('company');
        $this->signUp(['password' => '123'])->assertHasErrors('password');
        $this->assertSame(0, User::count());
    }

    public function test_the_trade_chosen_hides_the_other_product_fields(): void
    {
        $this->signUp(['activite' => 'parapharmacie'])->assertHasNoErrors();
        $hidden = \App\Models\Societe::current()->hiddenProductFields();
        $this->assertContains('longueur', $hidden);
        $this->assertNotContains('barcode', $hidden);
    }

    public function test_every_text_of_the_page_has_an_arabic_translation(): void
    {
        foreach (['Créer mon compte avec WhatsApp', 'Numéro WhatsApp', 'Mot de passe', 'Créer mon compte', 'Utiliser plutôt mon email',
            'Essai Premium de 15 jours, puis plan gratuit. Pas de carte bancaire.',
            'Ce numéro vous sert à vous connecter. Vous pourrez ajouter un email plus tard dans Profil.',
            'Notez-le bien : sans email, il n’y a pas de code pour le retrouver.'] as $fr) {
            $this->assertNotNull(ArabicUi::lookup($fr), $fr);
        }
    }
}
