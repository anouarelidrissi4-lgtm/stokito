<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \App\Support\AdminSeulSupprime::register();   // only the admin deletes (2026-12-14)
        \App\Support\Toasts::register();   // green / red notifications after each action (2026-11-27)
        \App\Support\TenantRefs::register();   // a company only links its own records (2026-12-25)
    }
}
