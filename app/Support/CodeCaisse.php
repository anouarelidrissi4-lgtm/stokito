<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

/**
 * « Changer de caissier » (2027-01-01): several people share one till. Each user can have a 4-digit code; typing it on
 * the till signs that user in without e-mail and password. The code only works from a session already open in the same
 * company, and is locked for 15 minutes after 5 wrong tries.
 */
class CodeCaisse
{
    public const TRIES = 5;

    public const LOCK = 900;

    /** the made-up accounts of the public demos and their codes: written on the screen, set again by demo:reset */
    public const DEMO = [
        'demo@stockpilot.cloud' => '1234', 'demo-caisse1@stockpilot.cloud' => '2222', 'demo-caisse2@stockpilot.cloud' => '3333',
        'demo-ma@stockpilot.cloud' => '1234', 'demo-ma-caisse1@stockpilot.cloud' => '2222', 'demo-ma-caisse2@stockpilot.cloud' => '3333',
    ];

    /** the switch is offered to a company account with at least two users at the till */
    public static function disponible(): bool
    {
        $u = auth()->user();

        return $u && $u->project_id && ! $u->isSuperAdmin() && ! Impersonation::active()
            && self::equipe()->count() > 1;
    }

    /** the users of this company who may stand at the till (never an account protected by a second code; the demo and the real accounts never see each other) */
    public static function equipe(): Collection
    {
        return User::where('project_id', auth()->user()->project_id)->where('is_demo', (bool) auth()->user()->is_demo)->where('is_superadmin', false)
            ->whereNull('terrain_role')->whereNull('two_factor_confirmed_at')->orderBy('name')->get()
            ->filter(fn (User $u) => $u->status !== 'inactive' && $u->hasPermission('caisse'))->values();
    }

    /** signs the chosen user in; returns the reason when it is refused, else null */
    public static function changer(int $id, string $code): ?string
    {
        abort_unless(self::disponible(), 403);
        $cible = self::equipe()->firstWhere('id', $id);
        abort_unless($cible && $cible->id !== auth()->id() && $cible->pin_code, 404);

        if ($refus = self::verifier($cible, $code)) {
            return $refus;
        }

        self::entrer($cible);

        return null;
    }

    /** a colleague without a code chooses one on the till, then is signed in; never without a password */
    public static function premierCode(int $id, string $mdp, string $code): ?string
    {
        abort_unless(self::disponible(), 403);
        $cible = self::equipe()->firstWhere('id', $id);
        abort_unless($cible && $cible->id !== auth()->id() && ! $cible->pin_code, 404);

        if ($refus = self::creer($cible, $mdp, $code)) {
            return $refus;
        }
        self::entrer($cible);

        return null;
    }

    /**
     * Sets a first code, with the password of that user or of an administrator of the company. Without that, anyone at
     * the till could give the boss a code and enter their account.
     */
    public static function creer(User $cible, string $mdp, string $code): ?string
    {
        if ($cible->is_demo) {
            return 'Action désactivée dans la démo.';
        }
        if (! preg_match('/^\d{4}$/', $code)) {
            return 'Le code doit faire exactement 4 chiffres.';
        }
        $cle = 'nouveau-code:'.$cible->id;
        if (RateLimiter::tooManyAttempts($cle, self::TRIES)) {
            return 'Trop d’essais. Réessayez dans '.max(1, (int) ceil(RateLimiter::availableIn($cle) / 60)).' min.';
        }
        $admins = User::where('project_id', $cible->project_id)->where('role', 'admin')->where('is_demo', false)
            ->where('is_superadmin', false)->whereNull('two_factor_confirmed_at')->get()
            ->filter(fn (User $u) => $u->status !== 'inactive');
        if ($mdp === '' || ! $admins->push($cible)->contains(fn (User $u) => Hash::check($mdp, $u->password))) {
            RateLimiter::hit($cle, self::LOCK);

            return 'Mot de passe incorrect.';
        }
        RateLimiter::clear($cle);
        self::definir($cible, $code);
        Log::info('caisse.code_cree', ['par' => auth()->id(), 'pour' => $cible->id, 'projet' => $cible->project_id]);

        return null;
    }

    private static function entrer(User $cible): void
    {
        $avant = auth()->id();
        $garde = Auth::guard('web');
        // a « Se souvenir de moi » cookie must follow the new user, or the old one would come back when the session ends
        $garde->login($cible, request()->cookies->has($garde->getRecallerName()));
        session()->forget(['copilot.thread', 'auth.password_confirmed_at']);
        VerrouCaisse::ouvrir();
        Log::info('caisse.caissier', ['de' => $avant, 'a' => $cible->id, 'projet' => $cible->project_id]);
    }

    /** the 4-digit code of one user, locked after TRIES wrong ones; returns the reason when it is refused */
    public static function verifier(User $cible, string $code): ?string
    {
        $cle = 'code-caisse:'.$cible->id;
        // the demo codes are on the screen and shared by all visitors: nothing to protect, and one must not lock the others
        if (! $cible->is_demo && RateLimiter::tooManyAttempts($cle, self::TRIES)) {
            return 'Trop d’essais. Réessayez dans '.max(1, (int) ceil(RateLimiter::availableIn($cle) / 60))
                .' min, ou passez par « Déconnexion » avec le mot de passe.';
        }
        if (! $cible->pin_code || ! preg_match('/^\d{4}$/', $code) || ! Hash::check($code, $cible->pin_code)) {
            RateLimiter::hit($cle, self::LOCK);

            return 'Code incorrect.';
        }
        RateLimiter::clear($cle);

        return null;
    }

    /** the code shown next to a name, in the demo only */
    public static function codeDemo(User $u): ?string
    {
        return $u->is_demo ? (self::DEMO[$u->email] ?? null) : null;
    }

    public static function definir(User $u, ?string $code): void
    {
        $u->forceFill(['pin_code' => $code ? Hash::make($code) : null])->save();
    }
}
