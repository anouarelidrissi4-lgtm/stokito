<?php

namespace App\Http\Middleware;

use App\Support\TwoFactor;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** A superadmin who turned on the second code sees nothing else until it is given (2026-12-25). */
class EnsureSecondFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! TwoFactor::enabled($user)
            || $request->session()->get(TwoFactor::SESSION) === $user->id
            || $request->routeIs('securite.code', 'securite.code.verifier', 'logout', 'locale.switch')) {
            return $next($request);
        }

        if (TwoFactor::trustedDevice($user, $request->cookie(TwoFactor::COOKIE))) {
            $request->session()->put(TwoFactor::SESSION, $user->id);

            return $next($request);
        }

        abort_if($request->expectsJson() || $request->hasHeader('X-Livewire') || ! $request->isMethod('GET'), 403, 'Code de sécurité demandé.');

        $request->session()->put('url.intended', $request->fullUrl());

        return redirect()->route('securite.code');
    }
}
