<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Notes when a signed-in user last used the app (2026-11-28): at most one write every 5 minutes, demo excluded. */
class TrackLastSeen
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        $u = $request->user();
        if ($u && ! $u->is_demo && ! \App\Support\Impersonation::active() && (! $u->last_seen_at || $u->last_seen_at->lt(now()->subMinutes(5)))) {
            DB::table('users')->where('id', $u->id)->update(['last_seen_at' => now()]);   // no updated_at change, no events
        }

        return $response;
    }
}
