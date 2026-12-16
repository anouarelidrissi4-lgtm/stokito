<?php

namespace Tests\Feature;

use App\Livewire\Abonnement\Checkout;
use App\Models\SubscriptionPayment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\TestCase;

/** PayPal checkout of a plan (2026-11-29). PayPal is faked: no network call in tests. */
class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Cache::flush();
    }

    private function keys(string $mode = 'live'): void
    {
        config(['services.paypal.client_id' => 'test-id', 'services.paypal.secret' => 'test-secret', 'services.paypal.mode' => $mode]);
    }

    /** PayPal as it would answer: token, order creation, then a capture built from what we sent */
    private function fakePayPal(string $captureStatus = 'COMPLETED', ?string $value = null, string $currency = 'EUR'): void
    {
        Http::fake(function ($request) use ($captureStatus, $value, $currency) {
            $url = $request->url();
            if (str_contains($url, '/v1/oauth2/token')) {
                return Http::response(['access_token' => 'tok']);
            }
            if (str_ends_with($url, '/capture')) {
                $p = SubscriptionPayment::latest('id')->first();

                return Http::response(['status' => 'COMPLETED', 'payer' => ['email_address' => 'buyer@example.test'], 'purchase_units' => [['payments' => ['captures' => [[
                    'id' => 'CAP-'.$p->id, 'status' => $captureStatus, 'custom_id' => (string) $p->id,
                    'amount' => ['value' => $value ?? number_format($p->amount, 2, '.', ''), 'currency_code' => $currency],
                ]]]]]], 201);
            }

            return Http::response(['id' => 'ORDER-'.SubscriptionPayment::latest('id')->value('id'), 'status' => 'CREATED'], 201);
        });
    }

    public function test_without_keys_there_is_no_checkout_and_the_page_keeps_the_manual_way(): void
    {
        $this->companyUser('FR');
        config(['services.paypal.client_id' => null, 'services.paypal.secret' => null]);

        $this->get('/abonnement/payer')->assertNotFound();
        $this->get('/abonnement')->assertOk()->assertSee('paypal.me', false)->assertDontSee('payer?plan', false);
    }

    public function test_card_option_follows_the_chosen_plan_and_period(): void
    {
        $this->keys();
        $u = $this->companyUser('FR');

        Livewire::test(Checkout::class)
            ->call('choose', 'pro', 'annee')->assertSee('https://pay.stokito.com/payer/pro-1an?ref=P'.$u->project_id, false)
            ->call('choose', 'premium', 'annee')->assertSee('https://pay.stokito.com/payer/premium-1an?ref=P'.$u->project_id, false)
            ->assertDontSee('Whop');
    }

    public function test_moroccan_companies_pay_by_transfer_only(): void
    {
        $this->keys();
        $this->companyUser('MA');
        config(['services.bank' => ['name' => 'Banque Test', 'holder' => 'Titulaire Test', 'rib' => '000 000 0000000000000000 00']]);

        $this->get('/abonnement')->assertOk()->assertDontSee('paypal.me', false)->assertDontSee('payer?plan', false)
            ->assertDontSee('PayPal')->assertSee('000 000 0000000000000000 00')->assertSee('Titulaire Test');
        $this->get('/abonnement/payer')->assertRedirect(route('abonnement'));

        config(['services.bank.rib' => null]);
        $this->get('/abonnement')->assertDontSee('Titulaire Test')->assertSee('Nous vous envoyons les coordonnées');
    }

    public function test_the_superadmin_sees_the_checkout_from_a_moroccan_company(): void
    {
        $this->keys();
        $u = $this->companyUser('MA');
        $u->forceFill(['is_superadmin' => true])->save();

        $this->get('/abonnement')->assertOk()->assertSee('payer?plan', false);
        $this->get('/abonnement/payer')->assertOk()->assertSee('Aperçu superadmin')->assertSee('99,00');
    }

    public function test_test_mode_is_hidden_from_customers(): void
    {
        $this->keys('sandbox');
        $this->companyUser('FR');

        $this->get('/abonnement/payer')->assertNotFound();
        $this->get('/abonnement')->assertDontSee('payer?plan', false);
    }

    public function test_paying_activates_the_plan_once_for_the_right_price(): void
    {
        $this->keys();
        $this->fakePayPal();
        $u = $this->companyUser('FR');
        $u->project->forceFill(['plan' => 'free', 'plan_ends_at' => null, 'plan_trial' => false])->save();

        $this->get('/abonnement')->assertSee('payer?plan', false)->assertDontSee('ou payer par virement', false)->assertDontSee('souhaite%20passer%20au%20plan', false)
            ->assertDontSee('Par virement ?', false);   // URL is JSON-escaped inside x-bind; outside Morocco only the online payment button is shown (2026-12-16)
        $page = Livewire::test(Checkout::class)->call('choose', 'premium', 'annee')->assertSee('149,00');
        $page->call('createOrder');
        $payment = SubscriptionPayment::first();
        $this->assertSame([149.0, 'EUR', 'premium', 'created'], [$payment->amount, $payment->currency, $payment->plan, $payment->status]);

        $page->call('capture', $payment->paypal_order_id)->assertSee('Paiement reçu');
        $project = $u->project->fresh();
        $this->assertSame(['premium', 'annee', false], [$project->plan, $project->plan_period, $project->plan_trial]);
        $this->assertSame(now()->addYear()->format('Y-m-d'), $project->plan_ends_at->format('Y-m-d'));
        $this->assertSame('completed', $payment->fresh()->status);

        // the same order again: nothing is added twice
        $page->call('capture', $payment->paypal_order_id);
        $this->assertSame($project->plan_ends_at->format('Y-m-d H:i'), $u->project->fresh()->plan_ends_at->format('Y-m-d H:i'));
    }

    public function test_renewing_the_same_plan_adds_after_the_current_end(): void
    {
        $this->keys();
        $this->fakePayPal();
        $u = $this->companyUser('FR');
        $end = now()->addDays(40);
        $u->project->forceFill(['plan' => 'pro', 'plan_ends_at' => $end, 'plan_trial' => false])->save();

        $page = Livewire::test(Checkout::class)->call('choose', 'pro', 'annee')->call('createOrder');
        $page->call('capture', SubscriptionPayment::first()->paypal_order_id);

        $this->assertSame($end->copy()->addMonthsNoOverflow(12)->format('Y-m-d'), $u->project->fresh()->plan_ends_at->format('Y-m-d'));
    }

    public function test_a_wrong_amount_or_a_pending_payment_never_activates(): void
    {
        foreach ([['COMPLETED', '1.00'], ['PENDING', null]] as [$status, $value]) {
            $this->keys();
            Cache::flush();
            Http::swap(new \Illuminate\Http\Client\Factory());
            $this->fakePayPal($status, $value);
            $u = $this->companyUser('FR');
            $u->project->forceFill(['plan' => 'free', 'plan_ends_at' => null, 'plan_trial' => false])->save();

            $page = Livewire::test(Checkout::class)->call('createOrder');
            $payment = SubscriptionPayment::latest('id')->first();
            $page->call('capture', $payment->paypal_order_id);

            $this->assertSame('free', $u->project->fresh()->plan, $status);
            $this->assertNotSame('completed', $payment->fresh()->status);
        }
    }

    public function test_another_company_cannot_use_an_order(): void
    {
        $this->keys();
        $this->fakePayPal();
        $this->companyUser('FR');
        Livewire::test(Checkout::class)->call('createOrder');
        $order = SubscriptionPayment::first()->paypal_order_id;

        $thief = $this->companyUser('FR');
        $thief->project->forceFill(['plan' => 'free', 'plan_ends_at' => null, 'plan_trial' => false])->save();
        Livewire::test(Checkout::class)->call('capture', $order)->assertStatus(404);
        $this->assertSame('free', $thief->project->fresh()->plan);
    }

    public function test_a_sandbox_payment_by_the_superadmin_changes_no_plan(): void
    {
        $this->keys('sandbox');
        $this->fakePayPal();
        $u = $this->companyUser('FR');
        $u->forceFill(['is_superadmin' => true])->save();
        $u->project->forceFill(['plan' => 'free', 'plan_ends_at' => null, 'plan_trial' => false])->save();

        $page = Livewire::test(Checkout::class)->assertSee('Mode test')->call('createOrder');
        $page->call('capture', SubscriptionPayment::first()->paypal_order_id)->assertSee('Test réussi');

        $this->assertSame('free', $u->project->fresh()->plan);
        Http::assertSent(fn ($r) => str_starts_with($r->url(), 'https://api-m.sandbox.paypal.com'));
    }

    public function test_the_payment_page_stands_alone(): void
    {
        $this->keys();
        $u = $this->companyUser('FR');

        $this->get('/abonnement/payer?plan=premium&period=annee')->assertOk()
            ->assertSee($u->email)->assertSee('149,00')->assertSee('Conditions de vente')
            ->assertSee('noindex', false)
            ->assertDontSee('sp-topbar', false);                          // no app menu around the payment
    }

    public function test_homepage_pay_button_is_public_only_when_live(): void
    {
        $this->keys('sandbox');
        $this->get('/')->assertDontSee('Payer maintenant');
        $this->get('/payer/pro/annee')->assertNotFound();

        $this->keys('live');
        $this->get('/')->assertSee('Payer maintenant');
        $this->get('/payer/pro/annee')->assertRedirect(route('register'));
        $this->assertSame('/abonnement/payer?plan=pro&period=annee', session('checkout_intent'));
        $this->get('/payer/free/annee')->assertNotFound();

        $this->companyUser('FR');
        $this->get('/payer/premium/annee')->assertRedirect('/abonnement/payer?plan=premium&period=annee');
        $this->get('/payer/premium/trimestre')->assertNotFound();
    }
}
