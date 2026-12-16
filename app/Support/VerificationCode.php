<?php

namespace App\Support;

use App\Models\User;
use App\Notifications\CodeStokito;
use App\Notifications\WelcomeStokito;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Six-digit code asked after a free sign-up, by email or WhatsApp. An account waits for a code only while
 * users.verify_channel is set, and it is set only once a code really left: a mail or API failure locks nobody out.
 */
class VerificationCode
{
    public const MINUTES = 15;

    public const TRIES = 5;

    /** protects the WhatsApp bill: codes sent that way per day, all accounts together */
    public const WHATSAPP_PER_DAY = 200;

    /** @return list<string> 'email' and / or 'whatsapp' */
    public static function channels(User $u): array
    {
        return array_values(array_filter([
            $u->email ? 'email' : null,
            $u->phone && WhatsAppCode::enabled() ? 'whatsapp' : null,
        ]));
    }

    /** null when the code left, else the message to show */
    public static function send(User $u, string $channel): ?string
    {
        if (! in_array($channel, self::channels($u), true)) {
            return __('Impossible d’envoyer le code. Réessayez ou écrivez-nous sur WhatsApp.');
        }
        if (RateLimiter::tooManyAttempts('vcode-wait:'.$u->id, 1)) {
            return __('Patientez :s secondes avant de demander un nouveau code.', ['s' => RateLimiter::availableIn('vcode-wait:'.$u->id)]);
        }
        if (RateLimiter::tooManyAttempts('vcode:'.$u->id, 5) || ($channel === 'whatsapp' && RateLimiter::tooManyAttempts('vcode-whatsapp', self::WHATSAPP_PER_DAY))) {
            return __('Trop de tentatives. Réessayez dans une heure.');
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        try {
            if ($channel === 'whatsapp') {
                RateLimiter::hit('vcode-whatsapp', 86400);
                WhatsAppCode::send($u->phone, $code);
            } else {
                MailRetry::run(fn () => $u->notify(new CodeStokito($code)));   // 535 errors from the mailbox: retried
            }
        } catch (\Throwable $e) {
            report($e);

            return __('Impossible d’envoyer le code. Réessayez ou écrivez-nous sur WhatsApp.');
        }
        RateLimiter::hit('vcode-wait:'.$u->id, 60);
        RateLimiter::hit('vcode:'.$u->id, 3600);
        $u->forceFill(['verify_channel' => $channel, 'verify_code' => Hash::make($code),
            'verify_expires_at' => now()->addMinutes(self::MINUTES), 'verify_attempts' => 0])->save();

        return null;
    }

    /** null when the code is right (the account is confirmed), else the message to show */
    public static function check(User $u, string $typed): ?string
    {
        if (! $u->verify_channel) {
            return null;
        }
        if (! $u->verify_expires_at || $u->verify_expires_at->isPast() || $u->verify_attempts >= self::TRIES) {
            return __('Ce code n’est plus valable. Demandez-en un nouveau.');
        }
        if (! Hash::check(preg_replace('/\D/', '', $typed), (string) $u->verify_code)) {
            $u->forceFill(['verify_attempts' => $u->verify_attempts + 1])->save();

            return __('Code incorrect.');
        }
        self::confirm($u, $u->verify_channel);

        return null;
    }

    /** marks the channel confirmed (by the code, or by hand from « Inscriptions ») */
    public static function confirm(User $u, string $channel): void
    {
        $waiting = (bool) $u->verify_channel;
        $u->forceFill([($channel === 'whatsapp' ? 'phone_verified_at' : 'email_verified_at') => now(),
            'verify_channel' => null, 'verify_code' => null, 'verify_expires_at' => null, 'verify_attempts' => 0])->save();
        if ($waiting) {
            self::welcome($u);
        }
    }

    /** the welcome email, when there is an address; never blocks anything */
    public static function welcome(User $u): void
    {
        if (! $u->email) {
            return;
        }
        try {
            $ma = strtoupper((string) \App\Models\Societe::withoutGlobalScopes()->where('project_id', $u->project_id)->value('currency')) === 'MAD';
            MailRetry::run(fn () => $u->notify(new WelcomeStokito((string) ($u->project?->name ?? 'Stokito'), $ma)));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
