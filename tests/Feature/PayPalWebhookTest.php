<?php

namespace Tests\Feature;

use App\Models\SubscriptionPayment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** PayPal webhook (2026-11-29): only verified events are read; completion is applied once; refunds never remove a plan. */
class PayPalWebhookTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Cache::flush();
        config(['services.paypal.client_id' => 'id', 'services.paypal.secret' => 'secret', 'services.paypal.mode' => 'live', 'services.paypal.webhook_id' => 'WH-1']);
    }

    private function paypalSays(string $verification): void
    {
        Http::fake(fn ($r) => str_contains($r->url(), 'oauth2/token')
            ? Http::response(['access_token' => 't'])
            : Http::response(['verification_status' => $verification]));
    }

    private function payment(string $status = 'created'): array
    {
        $u = $this->companyUser('FR');
        $u->project->forceFill(['plan' => 'free', 'plan_ends_at' => null, 'plan_trial' => false])->save();
        $p = SubscriptionPayment::create(['project_id' => $u->project_id, 'user_id' => $u->id, 'plan' => 'pro', 'period' => 'trimestre', 'amount' => 25,
            'currency' => 'EUR', 'mode' => 'live', 'status' => $status, 'paypal_order_id' => 'ORDER-'.uniqid()]);
        auth()->logout();

        return [$u->project, $p];
    }

    private function send(string $type, array $resource)
    {
        return $this->call('POST', '/webhooks/paypal', [], [], [], ['HTTP_PAYPAL-TRANSMISSION-SIG' => 'sig', 'HTTP_PAYPAL-TRANSMISSION-ID' => 'tid', 'CONTENT_TYPE' => 'application/json'],
            json_encode(['id' => 'EVT-'.uniqid(), 'event_type' => $type, 'resource' => $resource]));
    }

    private function capture(SubscriptionPayment $p, string $value = '25.00'): array
    {
        return ['id' => 'CAP-'.$p->id, 'status' => 'COMPLETED', 'custom_id' => (string) $p->id, 'amount' => ['value' => $value, 'currency_code' => 'EUR']];
    }

    public function test_a_payment_the_browser_never_confirmed_is_activated_once(): void
    {
        $this->paypalSays('SUCCESS');
        [$project, $p] = $this->payment();

        $this->send('PAYMENT.CAPTURE.COMPLETED', $this->capture($p))->assertNoContent();
        $project->refresh();
        $this->assertSame(['pro', 'completed'], [$project->plan, $p->fresh()->status]);
        $end = $project->plan_ends_at->format('Y-m-d H:i');

        $this->send('PAYMENT.CAPTURE.COMPLETED', $this->capture($p))->assertNoContent();   // PayPal repeats
        $this->assertSame($end, $project->fresh()->plan_ends_at->format('Y-m-d H:i'));
    }

    public function test_an_unverified_or_mismatched_event_changes_nothing(): void
    {
        $this->paypalSays('FAILURE');
        [$project, $p] = $this->payment();
        $this->send('PAYMENT.CAPTURE.COMPLETED', $this->capture($p))->assertStatus(400);
        $this->assertSame(['free', 'created'], [$project->fresh()->plan, $p->fresh()->status]);
        $this->post('/webhooks/paypal', [])->assertStatus(400);                              // no PayPal headers at all

        Http::swap(new \Illuminate\Http\Client\Factory());
        $this->paypalSays('SUCCESS');
        $this->send('PAYMENT.CAPTURE.COMPLETED', $this->capture($p, '1.00'))->assertNoContent();
        $this->assertSame('free', $project->fresh()->plan);
    }

    public function test_refund_is_recorded_but_the_plan_is_left_to_the_owner(): void
    {
        $this->paypalSays('SUCCESS');
        [$project, $p] = $this->payment();
        $this->send('PAYMENT.CAPTURE.COMPLETED', $this->capture($p));

        $this->send('PAYMENT.CAPTURE.REFUNDED', ['id' => 'REF-1', 'amount' => ['value' => '25.00', 'currency_code' => 'EUR'],
            'links' => [['rel' => 'up', 'href' => 'https://api-m.paypal.com/v2/payments/captures/CAP-'.$p->id]]])->assertNoContent();

        $this->assertSame('refunded', $p->fresh()->status);
        $this->assertSame('pro', $project->fresh()->plan);                                   // not removed automatically
        $this->send('PAYMENT.CAPTURE.COMPLETED', $this->capture($p));                        // a late repeat must not revive it
        $this->assertSame('refunded', $p->fresh()->status);
    }

    public function test_without_a_webhook_id_the_address_does_not_exist(): void
    {
        config(['services.paypal.webhook_id' => null]);
        $this->post('/webhooks/paypal', [])->assertNotFound();
    }
}
