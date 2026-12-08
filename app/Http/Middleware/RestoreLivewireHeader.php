<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Livewire marks its requests with an empty « X-Livewire » header, and some phone proxies drop empty headers (2026-12-08).
 * Without it Laravel turns "" into null, and clearing a search box crashed the page. Runs before every other middleware.
 */
class RestoreLivewireHeader
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->isMethod('POST') && $request->is('livewire/update') && ! $request->headers->has('X-Livewire')) {
            $request->headers->set('X-Livewire', '1');
        }

        return $next($request);
    }
}
