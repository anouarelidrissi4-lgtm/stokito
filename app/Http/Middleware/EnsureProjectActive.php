<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * A company deactivated by the superadmin can no longer use Stokito (2026-11-28; the « Désactiver » switch used to change
 * nothing). Its users are signed out on their next request; the login form refuses them too (LoginForm).
 */
class EnsureProjectActive
{
    public const MESSAGE = 'Ce compte est désactivé. Contactez l’équipe Stokito sur WhatsApp pour le réactiver.';

    /** a user switched off (« Inactif ») by the company or the superadmin (2026-12-05) */
    public const USER_MESSAGE = 'Cet utilisateur est désactivé. Contactez l’administrateur de votre société.';

    /** why this signed-in user must be signed out, or null */
    public static function refusal($u): ?string
    {
        if (! $u || $u->isSuperAdmin() || $u->is_demo) {
            return null;
        }
        if ($u->status === 'inactive') {
            return self::USER_MESSAGE;
        }

        return $u->project_id && ! DB::table('projects')->where('id', $u->project_id)->value('is_active') ? self::MESSAGE : null;
    }

    public function handle(Request $request, Closure $next)
    {
        // the superadmin inside a client account: may look at a switched-off one, never opens its profile page
        if (\App\Support\Impersonation::active()) {
            return $request->routeIs('profile')
                ? redirect()->route('dashboard')->with('error', 'Le profil du client se modifie depuis « Inscriptions ».')
                : $next($request);
        }
        if ($message = self::refusal($request->user())) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('status', $message);
        }

        return $next($request);
    }
}
