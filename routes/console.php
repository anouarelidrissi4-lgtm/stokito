<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Public demo (/demo) is rebuilt every night so visitors always find clean sample data.
\Illuminate\Support\Facades\Schedule::command('demo:reset')->dailyAt('03:40');
\Illuminate\Support\Facades\Schedule::command('demo:reset --country=MA')->dailyAt('03:45');
\Illuminate\Support\Facades\Schedule::command('factures:relancer')->dailyAt('09:00');
\Illuminate\Support\Facades\Schedule::command('caisse:cloturer')->dailyAt('00:15');
\Illuminate\Support\Facades\Schedule::command('onboarding:rappel')->hourly();   // one reminder to sign-ups that created nothing (2026-12-17)
\Illuminate\Support\Facades\Schedule::command('depenses:recurrentes')->dailyAt('06:10');
\Illuminate\Support\Facades\Schedule::command('seo:indexnow')->weeklyOn(1, '07:30');
