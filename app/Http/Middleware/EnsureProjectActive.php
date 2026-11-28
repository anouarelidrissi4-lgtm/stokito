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

    public function handle(Request $request, Closure $next)
    {
        $u = $request->user();
        if ($u && $u->project_id && ! $u->isSuperAdmin() && ! $u->is_demo
            && ! DB::table('projects')->where('id', $u->project_id)->value('is_active')) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('status', self::MESSAGE);
        }

        return $next($request);
    }
}
