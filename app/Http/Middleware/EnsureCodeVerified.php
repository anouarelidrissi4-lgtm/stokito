<?php

namespace App\Http\Middleware;

use App\Support\Impersonation;
use Closure;
use Illuminate\Http\Request;

/** A new account still waiting for its code only sees the code page (public pages stay open). */
class EnsureCodeVerified
{
    public function handle(Request $request, Closure $next)
    {
        $u = $request->user();
        if (! $u || ! $u->verify_channel || Impersonation::active() || $request->hasHeader('X-Livewire')
            || $request->routeIs('verification.code', 'logout')
            || ! in_array('auth', $request->route()?->gatherMiddleware() ?? [], true)) {
            return $next($request);
        }

        return redirect()->route('verification.code');
    }
}
