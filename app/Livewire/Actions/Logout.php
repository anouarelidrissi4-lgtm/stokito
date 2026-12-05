<?php

namespace App\Livewire\Actions;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

class Logout
{
    /**
     * Log the current user out of the application.
     */
    public function __invoke(): void
    {
        // from inside a client account: keep the client's own « remember me » devices signed in
        \App\Support\Impersonation::active()
            ? Auth::guard('web')->logoutCurrentDevice()
            : Auth::guard('web')->logout();

        Session::invalidate();
        Session::regenerateToken();
    }
}
