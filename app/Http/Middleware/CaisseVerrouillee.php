<?php

namespace App\Http\Middleware;

use App\Support\VerrouCaisse;
use Closure;
use Illuminate\Http\Request;

/** A locked till (2027-01-01) serves nothing behind the login but its lock screen and « Déconnexion ». */
class CaisseVerrouillee
{
    public const OUVERTES = ['caisse.verrou', 'caisse.verrou.ouvrir', 'caisse.verrou.poser', 'logout'];

    public function handle(Request $request, Closure $next)
    {
        if (! VerrouCaisse::ferme($request)) {
            return $next($request);
        }
        if ($request->hasHeader('X-Livewire')) {
            return response('', 423);
        }
        $route = $request->route();
        if (! $route || $route->named(...self::OUVERTES) || ! in_array('auth', $route->gatherMiddleware(), true)) {
            return $next($request);
        }

        return $request->expectsJson()
            ? response()->json(['message' => 'La caisse est verrouillée.'], 423)
            : redirect()->route('caisse.verrou');
    }
}
