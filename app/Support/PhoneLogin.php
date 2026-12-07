<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

/** The WhatsApp number as a way to sign in. Stored as international digits. */
class PhoneLogin
{
    public static function normalize(?string $raw, string $country): ?string
    {
        $d = Relance::phone($raw, $country);

        return $d && strlen($d) <= 15 ? $d : null;
    }

    /**
     * The stored number matching what was typed. The login form has no country field and « 06… » exists in several
     * countries, so every reading is tried and the password decides.
     */
    public static function match(string $raw, string $password): ?string
    {
        $candidates = collect(array_keys(Countries::ALL))->map(fn ($cc) => self::normalize($raw, $cc))->filter()->unique()->values();
        if ($candidates->isEmpty()) {
            return null;
        }

        return User::whereIn('phone', $candidates)->get()->first(fn (User $u) => Hash::check($password, $u->password))?->phone;
    }
}
