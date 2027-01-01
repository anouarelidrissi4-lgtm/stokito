<?php

namespace App\Support;

use App\Models\Societe;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/**
 * « Verrouiller la caisse » (2027-01-01): a till left open must not be used under the name of who left it. The lock is
 * kept on the server side (session, plus an encrypted cookie that outlives the session for « Se souvenir de moi »):
 * while it is on, App\Http\Middleware\CaisseVerrouillee answers nothing but the lock screen and « Déconnexion ».
 */
class VerrouCaisse
{
    public const COOKIE = 'stk_verrou';

    public const APRES_TICKET = -1;

    /** Ma Société › Verrouiller la caisse */
    public const CHOIX = [
        0 => 'Jamais',
        1 => 'Après 1 minute sans toucher',
        2 => 'Après 2 minutes sans toucher',
        5 => 'Après 5 minutes sans toucher',
        self::APRES_TICKET => 'Après chaque ticket (et après 2 minutes)',
    ];

    /** a company account, demo included (never the superadmin or a visit inside a client account) */
    public static function possible(): bool
    {
        $u = auth()->user();

        return $u && $u->project_id && ! $u->isSuperAdmin() && ! Impersonation::active();
    }

    /** what the company chose; 0 when the till is off */
    public static function reglage(): int
    {
        $s = self::possible() ? Societe::current() : null;

        if (! $s || ! $s->caisse_enabled) {
            return 0;
        }

        // the demo is shared by all visitors: each one keeps their own choice, so that nobody locks the others
        return auth()->user()->is_demo ? (int) session('demo_verrou', 0) : (int) $s->caisse_verrou;
    }

    /** the « Verrouiller » button is on the till */
    public static function bouton(): bool
    {
        return self::possible() && Societe::current()->caisse_enabled && (self::reglage() !== 0 || CodeCaisse::disponible());
    }

    /** idle minutes watched on this device: only where the till has been opened */
    public static function minutes(): int
    {
        if (! session('poste_caisse') || ($r = self::reglage()) === 0) {
            return 0;
        }

        return $r === self::APRES_TICKET ? 2 : $r;
    }

    public static function verrouiller(): void
    {
        if (! self::possible()) {
            return;
        }
        session()->put('caisse_verrou', auth()->id());
        Cookie::queue(Cookie::make(self::COOKIE, (string) auth()->id(), 60 * 24 * 30));
    }

    public static function ouvrir(): void
    {
        session()->forget(['caisse_verrou', 'caisse_a_confirmer']);
        session()->put('caisse_reprise', true);   // the idle clock of this device starts again
        Cookie::queue(Cookie::forget(self::COOKIE));
    }

    public static function ferme(Request $request): bool
    {
        $u = $request->user();
        if (! $u || ! self::possible()) {
            return false;
        }

        return (int) $request->session()->get('caisse_verrou') === $u->id || (int) $request->cookie(self::COOKIE) === $u->id;
    }
}
