<?php

namespace App\Http\Middleware;

use App\Support\Prevente;
use Closure;
use Illuminate\Http\Request;

/**
 * A prévendeur, a livreur or a vendeur only opens his own page (2026-12-26): every other page behind the login sends
 * him back there. His rights are empty too (User::hasPermission), so an action or a file cannot be reached either.
 */
class TerrainSeulement
{
    public const OUVERTES = ['terrain.*', 'logout', 'superadmin.quitter', 'verification.code'];

    public function handle(Request $request, Closure $next)
    {
        $u = $request->user();
        $route = $request->route();
        if (! $u?->terrain_role || $u->isAdmin() || $u->isSuperAdmin() || ! $route || $route->named(...self::OUVERTES)
            || ! in_array('auth', $route->gatherMiddleware(), true)) {
            return $next($request);
        }

        return redirect()->route(Prevente::PAGES[$u->terrain_role] ?? 'terrain.stock');
    }
}
