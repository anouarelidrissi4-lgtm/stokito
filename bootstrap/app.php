<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // before anything else: see the class
        $middleware->prepend(\App\Http\Middleware\RestoreLivewireHeader::class);
        // PayPal posts without our CSRF token; the route verifies PayPal's own signature instead
        $middleware->validateCsrfTokens(except: ['webhooks/paypal']);
        // cookies written by the browser (consent banner, Meta pixel): the server reads them as they are, for the Conversions API
        $middleware->encryptCookies(except: ['stk_consent', '_fbp', '_fbc']);
        $middleware->web(append: [
            \App\Http\Middleware\SetLocale::class,
            // Arabic: French texts left in the screens are translated (App\Support\ArabicUi)
            \App\Http\Middleware\TranslateArabicUi::class,
            // superadmin: second code after the password
            \App\Http\Middleware\EnsureSecondFactor::class,
            \App\Http\Middleware\EnsureProjectActive::class,
            // a locked till shows nothing but its lock screen
            \App\Http\Middleware\CaisseVerrouillee::class,
            \App\Http\Middleware\EnsureCodeVerified::class,
            // prévendeur, livreur, vendeur: their own page only
            \App\Http\Middleware\TerrainSeulement::class,
            \App\Http\Middleware\TrackLastSeen::class,
            \App\Http\Middleware\ProtegeTelechargements::class,
            // « Imprimer A5 » on the document PDFs
            \App\Http\Middleware\FormatA5::class,
            \App\Http\Middleware\SecurityHeaders::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // email the platform mailbox about real errors (throttled), see App\Support\ErrorAlert
        $exceptions->reportable(fn (\Throwable $e) => \App\Support\ErrorAlert::send($e));
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
