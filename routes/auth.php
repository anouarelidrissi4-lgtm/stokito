<?php

use App\Http\Controllers\Auth\VerifyEmailController;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

Route::middleware('guest')->group(function () {
    // Public self-registration is disabled: accounts are created by an
    // admin from the Utilisateurs section. Old bookmarks/links to
    // /register are redirected to the login page instead of 404ing.
    // free self-service sign-up (2026-11-23)
    Volt::route('register', 'pages.auth.register')->name('register');
    // sign-up with the WhatsApp number only, no code (2026-12-23)
    Volt::route('whatsapp', 'pages.auth.register-whatsapp')->name('register.whatsapp');

    Volt::route('login', 'pages.auth.login')
        ->name('login');

    Volt::route('forgot-password', 'pages.auth.forgot-password')
        ->name('password.request');

    Volt::route('reset-password/{token}', 'pages.auth.reset-password')
        ->name('password.reset');
});

Route::middleware('auth')->group(function () {
    // the 6-digit code after a free sign-up (2026-12-07)
    Volt::route('verification-code', 'pages.auth.verify-code')
        ->name('verification.code');

    Volt::route('verify-email', 'pages.auth.verify-email')
        ->name('verification.notice');

    Route::get('verify-email/{id}/{hash}', VerifyEmailController::class)
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');

    Volt::route('confirm-password', 'pages.auth.confirm-password')
        ->name('password.confirm');
});
