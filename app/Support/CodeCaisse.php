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

    /** the switch is offered to a real company account with at least two users at the till */
    public static function disponible(): bool
    {
        $u = auth()->user();

        return $u && $u->project_id && ! $u->is_demo && ! $u->isSuperAdmin() && ! Impersonation::active()
            && self::equipe()->count() > 1;
    }

    /** the users of this company who may stand at the till (never an account protected by a second code) */
    public static function equipe(): Collection
    {
        return User::where('project_id', auth()->user()->project_id)->where('is_demo', false)->where('is_superadmin', false)
            ->whereNull('terrain_role')->whereNull('two_factor_confirmed_at')->orderBy('name')->get()
            ->filter(fn (User $u) => $u->status !== 'inactive' && $u->hasPermission('caisse'))->values();
    }

    /** signs the chosen user in; returns the reason when it is refused, else null */
    public static function changer(int $id, string $code): ?string
    {
        abort_unless(self::disponible(), 403);
        $cible = self::equipe()->firstWhere('id', $id);
        abort_unless($cible && $cible->id !== auth()->id() && $cible->pin_code, 404);

        $cle = 'code-caisse:'.$cible->id;
        if (RateLimiter::tooManyAttempts($cle, self::TRIES)) {
            return 'Trop d’essais. Réessayez dans '.max(1, (int) ceil(RateLimiter::availableIn($cle) / 60))
                .' min, ou passez par « Déconnexion » avec le mot de passe.';
        }
        if (! preg_match('/^\d{4}$/', $code) || ! Hash::check($code, $cible->pin_code)) {
            RateLimiter::hit($cle, self::LOCK);

            return 'Code incorrect.';
        }
        RateLimiter::clear($cle);

        $avant = auth()->id();
        $garde = Auth::guard('web');
        // a « Se souvenir de moi » cookie must follow the new user, or the old one would come back when the session ends
        $garde->login($cible, request()->cookies->has($garde->getRecallerName()));
        session()->forget(['copilot.thread', 'auth.password_confirmed_at']);
        Log::info('caisse.caissier', ['de' => $avant, 'a' => $cible->id, 'projet' => $cible->project_id]);

        return null;
    }

    public static function definir(User $u, ?string $code): void
    {
        $u->forceFill(['pin_code' => $code ? Hash::make($code) : null])->save();
    }
}
