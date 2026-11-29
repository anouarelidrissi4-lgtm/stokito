<?php

namespace App\Support;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Small client of the PayPal Orders v2 API (2026-11-29). Keys: PAYPAL_CLIENT_ID / PAYPAL_CLIENT_SECRET / PAYPAL_MODE (sandbox|live) in .env. */
class PayPal
{
    public static function configured(): bool
    {
        return filled(config('services.paypal.client_id')) && filled(config('services.paypal.secret'));
    }

    public static function live(): bool
    {
        return config('services.paypal.mode') === 'live';
    }

    public static function mode(): string
    {
        return self::live() ? 'live' : 'sandbox';
    }

    private static function base(): string
    {
        return self::live() ? 'https://api-m.paypal.com' : 'https://api-m.sandbox.paypal.com';
    }

    private static function token(): string
    {
        $key = 'paypal-token-'.self::mode().'-'.substr(sha1((string) config('services.paypal.client_id')), 0, 10);

        return Cache::remember($key, now()->addMinutes(25), function () {
            $r = Http::asForm()->timeout(20)
                ->withBasicAuth((string) config('services.paypal.client_id'), (string) config('services.paypal.secret'))
                ->post(self::base().'/v1/oauth2/token', ['grant_type' => 'client_credentials']);
            if (! $r->successful() || ! $r->json('access_token')) {
                throw new RuntimeException('PayPal token refused: HTTP '.$r->status().' '.($r->json('error') ?? ''));
            }

            return $r->json('access_token');
        });
    }

    private static function api(): PendingRequest
    {
        return Http::withToken(self::token())->acceptJson()->timeout(30)->baseUrl(self::base());
    }

    /** returns the PayPal order id */
    public static function createOrder(int|float $amount, string $currency, string $customId, string $description): string
    {
        $r = self::api()->withHeaders(['PayPal-Request-Id' => 'create-'.$customId])->post('/v2/checkout/orders', [
            'intent' => 'CAPTURE',
            'purchase_units' => [[
                'custom_id' => $customId,
                'description' => mb_substr($description, 0, 127),
                'amount' => ['currency_code' => $currency, 'value' => number_format((float) $amount, 2, '.', '')],
            ]],
            'application_context' => ['brand_name' => 'Stokito', 'user_action' => 'PAY_NOW', 'shipping_preference' => 'NO_SHIPPING'],
        ]);
        if (! $r->successful() || ! $r->json('id')) {
            throw new RuntimeException('PayPal order refused: HTTP '.$r->status().' '.mb_substr((string) $r->body(), 0, 300));
        }

        return $r->json('id');
    }

    /**
     * Captures an approved order. When the call fails (timeout, already captured) the order is read back,
     * so a payment PayPal really took is never lost.
     *
     * @return array the order as PayPal describes it
     */
    public static function capture(string $orderId): array
    {
        $r = self::api()->withHeaders(['PayPal-Request-Id' => 'capture-'.$orderId, 'Prefer' => 'return=representation'])
            ->withBody('{}', 'application/json')->post('/v2/checkout/orders/'.rawurlencode($orderId).'/capture');
        if ($r->successful()) {
            return (array) $r->json();
        }

        $order = self::api()->get('/v2/checkout/orders/'.rawurlencode($orderId));
        if ($order->successful() && $order->json('status') === 'COMPLETED') {
            return (array) $order->json();
        }

        throw new RuntimeException('PayPal capture failed: HTTP '.$r->status().' '.($r->json('details.0.issue') ?? $r->json('name') ?? ''));
    }

    /**
     * Asks PayPal whether this notification really comes from it. The event is passed through byte for byte:
     * re-encoding the JSON would break the signature check.
     */
    public static function verifyWebhook(array $headers, string $rawBody): bool
    {
        $webhookId = (string) config('services.paypal.webhook_id');
        if ($webhookId === '' || json_decode($rawBody) === null) {
            return false;
        }
        $meta = json_encode([
            'auth_algo' => $headers['auth_algo'] ?? '',
            'cert_url' => $headers['cert_url'] ?? '',
            'transmission_id' => $headers['transmission_id'] ?? '',
            'transmission_sig' => $headers['transmission_sig'] ?? '',
            'transmission_time' => $headers['transmission_time'] ?? '',
            'webhook_id' => $webhookId,
        ], JSON_UNESCAPED_SLASHES);
        $body = substr($meta, 0, -1).',"webhook_event":'.$rawBody.'}';

        $r = self::api()->withBody($body, 'application/json')->post('/v1/notifications/verify-webhook-signature');
        if ($r->serverError()) {
            throw new RuntimeException('PayPal webhook verification failed: HTTP '.$r->status());   // PayPal side: let it retry
        }
        if (! $r->successful()) {
            return false;                                           // PayPal refuses to verify it: forged or malformed, not our error
        }

        return $r->json('verification_status') === 'SUCCESS';
    }

    /** returns the id of the webhook pointing at $url, creating it if needed */
    public static function ensureWebhook(string $url, array $events): string
    {
        $list = self::api()->get('/v1/notifications/webhooks');
        if ($list->successful()) {
            foreach ((array) $list->json('webhooks') as $w) {
                if (($w['url'] ?? '') === $url) {
                    return $w['id'];
                }
            }
        }
        $r = self::api()->post('/v1/notifications/webhooks', [
            'url' => $url,
            'event_types' => array_map(fn ($e) => ['name' => $e], $events),
        ]);
        if (! $r->successful() || ! $r->json('id')) {
            throw new RuntimeException('PayPal webhook registration refused: HTTP '.$r->status().' '.mb_substr((string) $r->body(), 0, 300));
        }

        return $r->json('id');
    }
}
