<?php

namespace App\Http\Controllers;

use App\Support\TwoFactor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/** Plain pages on purpose: no Livewire and no analytics script ever sees the key or the codes. */
class SecondFactorController extends Controller
{
    public function code(Request $request)
    {
        if (! TwoFactor::enabled($request->user()) || $request->session()->get(TwoFactor::SESSION) === $request->user()->id) {
            return redirect()->route('dashboard');
        }

        return view('securite.code');
    }

    public function verify(Request $request)
    {
        $user = $request->user();
        abort_unless(TwoFactor::enabled($user), 403);
        $this->check($request, fn (string $code) => TwoFactor::accept($user, $code));

        $request->session()->regenerate();
        $request->session()->put(TwoFactor::SESSION, $user->id);
        if ($request->boolean('appareil')) {
            Cookie::queue(TwoFactor::COOKIE, TwoFactor::deviceToken($user), TwoFactor::COOKIE_DAYS * 1440, null, null, null, true, false, 'lax');
        }

        return redirect()->intended(route('dashboard'));
    }

    public function show(Request $request)
    {
        $user = $request->user();
        abort_unless($user->isSuperAdmin(), 403);
        if (TwoFactor::enabled($user)) {
            return view('securite.reglage', ['actif' => true, 'codes' => session('2fa_codes'), 'left' => count((array) $user->two_factor_recovery)]);
        }
        // the key stays in the session until a first code proves the phone has it
        $secret = $request->session()->get('2fa_secret') ?: TwoFactor::newSecret();
        $request->session()->put('2fa_secret', $secret);
        $url = 'otpauth://totp/Stokito:'.rawurlencode($user->identifiant()).'?secret='.$secret.'&issuer=Stokito';

        return view('securite.reglage', ['actif' => false, 'secret' => $secret, 'url' => $url]);
    }

    public function enable(Request $request)
    {
        $user = $request->user();
        abort_unless($user->isSuperAdmin() && ! TwoFactor::enabled($user), 403);
        $secret = (string) $request->session()->get('2fa_secret');
        abort_if($secret === '', 419);

        $step = null;
        $this->check($request, function (string $code) use ($secret, &$step) {
            return ($step = TwoFactor::match($secret, $code)) !== null;
        });

        $codes = TwoFactor::enable($user, $secret, $step);
        $request->session()->forget('2fa_secret');
        $request->session()->put(TwoFactor::SESSION, $user->id);
        Log::info('superadmin.2fa.active', ['par' => $user->id]);

        return redirect()->route('securite.2fa')->with('2fa_codes', $codes);
    }

    public function disable(Request $request)
    {
        $user = $request->user();
        abort_unless(TwoFactor::enabled($user), 403);
        $this->check($request, fn (string $code) => TwoFactor::accept($user, $code));

        TwoFactor::disable($user);
        Cookie::queue(Cookie::forget(TwoFactor::COOKIE));
        Log::info('superadmin.2fa.coupe', ['par' => $user->id]);

        return redirect()->route('securite.2fa');
    }

    /** five wrong tries a minute, then wait */
    private function check(Request $request, \Closure $test): void
    {
        $code = (string) $request->validate(['code' => 'required|string|max:20'])['code'];
        $key = '2fa|'.$request->user()->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['code' => 'Trop d’essais. Attendez '.RateLimiter::availableIn($key).' secondes.']);
        }
        if (! $test($code)) {
            RateLimiter::hit($key, 60);
            Log::warning('superadmin.2fa.faux', ['par' => $request->user()->id, 'ip' => $request->ip()]);
            throw ValidationException::withMessages(['code' => 'Code incorrect.']);
        }
        RateLimiter::clear($key);
    }
}
