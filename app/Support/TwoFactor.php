<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Str;

/**
 * Second code at sign-in for the superadmin (2026-12-25): the standard 6 digits of Google Authenticator (RFC 6238).
 * Nothing changes until the superadmin turns it on in « Sécurité ». If the phone is lost: a recovery code, or on
 * the server `php artisan securite:2fa-off email@...`.
 */
class TwoFactor
{
    public const SESSION = '2fa_ok';
    public const COOKIE = 'stk_appareil';
    public const COOKIE_DAYS = 30;

    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function enabled(?User $user): bool
    {
        return $user !== null && $user->isSuperAdmin() && $user->two_factor_confirmed_at !== null;
    }

    public static function newSecret(): string
    {
        $secret = '';
        for ($i = 0; $i < 32; $i++) {
            $secret .= self::ALPHABET[random_int(0, 31)];
        }

        return $secret;
    }

    public static function code(string $secret, int $step): string
    {
        $bits = '';
        foreach (str_split(strtoupper($secret)) as $char) {
            $bits .= str_pad(decbin((int) strpos(self::ALPHABET, $char)), 5, '0', STR_PAD_LEFT);
        }
        $key = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $key .= chr(bindec($byte));
            }
        }
        $hash = hash_hmac('sha1', pack('N2', 0, $step), $key, true);
        $offset = ord($hash[19]) & 0x0F;
        $number = (unpack('N', substr($hash, $offset, 4))[1] & 0x7FFFFFFF) % 1000000;

        return str_pad((string) $number, 6, '0', STR_PAD_LEFT);
    }

    /** the 30-second step this code belongs to (one step of clock drift either way), null when wrong or already used */
    public static function match(string $secret, string $code, ?int $lastStep = null): ?int
    {
        $code = preg_replace('/\s+/', '', $code);
        $now = intdiv(now()->getTimestamp(), 30);
        foreach ([$now, $now - 1, $now + 1] as $step) {
            if (($lastStep === null || $step > $lastStep) && hash_equals(self::code($secret, $step), (string) $code)) {
                return $step;
            }
        }

        return null;
    }

    /** a code from the phone, or one recovery code (used once) */
    public static function accept(User $user, string $input): bool
    {
        $step = self::match((string) $user->two_factor_secret, $input, $user->two_factor_last_step);
        if ($step !== null) {
            $user->forceFill(['two_factor_last_step' => $step])->save();

            return true;
        }

        $hash = self::recoveryHash($input);
        $left = (array) $user->two_factor_recovery;
        if (! in_array($hash, $left, true)) {
            return false;
        }
        $user->forceFill(['two_factor_recovery' => array_values(array_diff($left, [$hash]))])->save();

        return true;
    }

    /** turns it on; returns the recovery codes, shown once and stored only as hashes */
    public static function enable(User $user, string $secret, int $step): array
    {
        $codes = [];
        for ($i = 0; $i < 8; $i++) {
            $codes[] = strtolower(Str::random(5)).'-'.strtolower(Str::random(5));
        }
        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery' => array_map(self::recoveryHash(...), $codes),
            'two_factor_confirmed_at' => now(),
            'two_factor_last_step' => $step,
        ])->save();

        return $codes;
    }

    public static function disable(User $user): void
    {
        $user->forceFill([
            'two_factor_secret' => null, 'two_factor_recovery' => null,
            'two_factor_confirmed_at' => null, 'two_factor_last_step' => null,
        ])->save();
    }

    /** value of the « this device » cookie: stops working when the password or the phone key changes */
    public static function deviceToken(User $user): string
    {
        $expires = now()->addDays(self::COOKIE_DAYS)->getTimestamp();

        return $user->id.'|'.$expires.'|'.self::deviceSignature($user, $expires);
    }

    public static function trustedDevice(User $user, mixed $cookie): bool
    {
        $parts = is_string($cookie) ? explode('|', $cookie) : [];

        return count($parts) === 3
            && (int) $parts[0] === $user->id
            && (int) $parts[1] > now()->getTimestamp()
            && hash_equals(self::deviceSignature($user, (int) $parts[1]), $parts[2]);
    }

    private static function deviceSignature(User $user, int $expires): string
    {
        return hash_hmac('sha256', $user->id.'|'.$expires.'|'.$user->password.'|'.$user->two_factor_secret, (string) config('app.key'));
    }

    private static function recoveryHash(string $code): string
    {
        return hash('sha256', strtolower(trim($code)));
    }
}
