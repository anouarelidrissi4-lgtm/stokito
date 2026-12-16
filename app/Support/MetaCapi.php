<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Meta Conversions API (2026-12-16): the server tells Meta that a sign-up happened, so ads are still counted when the
 * browser blocks the pixel. Same event name + event_id as the pixel, so Meta counts it once.
 *
 * Sent ONLY when: production, a token is configured, and the visitor clicked « Accepter » in the cookie banner
 * (the banner script keeps a first-party cookie stk_consent=granted for the server to read).
 * Email and phone are hashed (SHA-256) before leaving the server, as Meta requires.
 */
class MetaCapi
{
    public static function enabled(): bool
    {
        return app()->environment('production')
            && filled(config('services.meta.capi_token'))
            && filled(config('services.meta.pixel_id'));
    }

    public static function hasConsent(Request $request): bool
    {
        return $request->cookie('stk_consent') === 'granted';
    }

    /** Queue the CompleteRegistration event after the response is sent. Never throws, never blocks the sign-up. */
    public static function registration(User $user, Request $request, string $eventId): void
    {
        if (! self::enabled() || ! self::hasConsent($request)) {
            return;
        }

        $payload = self::payload($user, $request, $eventId);

        defer(fn () => self::send($payload));
    }

    /** @return array<string,mixed> */
    public static function payload(User $user, Request $request, string $eventId): array
    {
        $email = mb_strtolower(trim((string) $user->email));
        $phone = preg_replace('/\D+/', '', (string) $user->phone);

        $userData = array_filter([
            'em' => $email !== '' ? [hash('sha256', $email)] : null,
            'ph' => $phone !== '' ? [hash('sha256', $phone)] : null,
            'external_id' => [hash('sha256', (string) $user->id)],
            'client_ip_address' => $request->ip(),
            'client_user_agent' => $request->userAgent(),
            'fbp' => self::clean($request->cookie('_fbp')),
            'fbc' => self::clean($request->cookie('_fbc')),
        ]);

        return [
            'data' => [[
                'event_name' => 'CompleteRegistration',
                'event_time' => time(),
                'event_id' => $eventId,
                'action_source' => 'website',
                'event_source_url' => url('/register'),
                'user_data' => $userData,
            ]],
        ];
    }

    /** @param array<string,mixed> $payload */
    public static function send(array $payload): bool
    {
        try {
            $body = $payload + ['access_token' => config('services.meta.capi_token')];
            if (filled(config('services.meta.test_event_code'))) {
                $body['test_event_code'] = config('services.meta.test_event_code');
            }

            $response = Http::timeout(5)->asJson()->post(
                'https://graph.facebook.com/'.config('services.meta.version', 'v23.0').'/'.config('services.meta.pixel_id').'/events',
                $body
            );

            if (! $response->successful()) {
                Log::warning('Meta CAPI refused the event', ['status' => $response->status(), 'body' => mb_substr($response->body(), 0, 300)]);

                return false;
            }

            return true;
        } catch (\Throwable $e) {
            Log::warning('Meta CAPI failed', ['error' => $e->getMessage()]);

            return false;
        }
    }

    private static function clean(mixed $v): ?string
    {
        $v = is_string($v) ? trim($v) : '';

        return $v !== '' && preg_match('/^[A-Za-z0-9._\-]{1,200}$/', $v) ? $v : null;
    }
}
