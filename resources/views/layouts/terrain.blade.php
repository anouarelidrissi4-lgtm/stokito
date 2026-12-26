{{-- Phone layout of the field staff (2026-12-26): their own page and nothing else, big targets, no side menu. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <x-favicons />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <title>{{ config('app.name', 'Stokito') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700{{ app()->getLocale() === 'ar' ? '|tajawal:400,500,700,800' : '' }}&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    <style>input:not([type=checkbox]):not([type=radio]),select,textarea{font-size:16px!important}</style>
</head>
<body class="sp-app antialiased bg-zinc-50 text-zinc-900">
    <header class="sticky top-0 z-30 bg-white border-b border-zinc-200">
        <div class="mx-auto max-w-2xl h-14 px-4 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="grid place-items-center w-9 h-9 shrink-0 rounded-lg bg-[#ffcc00] text-zinc-900"><x-sp-icon name="cube" class="w-5 h-5" /></span>
                <div class="min-w-0 leading-tight">
                    <p class="font-bold truncate">{{ auth()->user()->name }}</p>
                    <p class="text-xs text-zinc-500 truncate">{{ \App\Models\Societe::current()->name }}</p>
                </div>
            </div>
            <div class="flex items-center gap-1 shrink-0">
                @if (app()->getLocale() === 'ar')
                    <a href="{{ route('locale.switch', 'fr') }}" class="h-10 px-3 inline-flex items-center rounded-lg text-sm font-semibold text-zinc-600 hover:bg-zinc-100">Français</a>
                @else
                    <a href="{{ route('locale.switch', 'ar') }}" class="h-10 px-3 inline-flex items-center rounded-lg text-sm font-semibold text-zinc-600 hover:bg-zinc-100">العربية</a>
                @endif
                <form method="POST" action="{{ route('logout') }}">@csrf
                    <button type="submit" class="h-10 w-10 grid place-items-center rounded-lg text-zinc-500 hover:bg-zinc-100" title="Déconnexion" aria-label="Déconnexion"><x-sp-icon name="logout" class="w-5 h-5" /></button>
                </form>
            </div>
        </div>
    </header>
    <main class="mx-auto max-w-2xl px-4 py-4">{{ $slot }}</main>
    @if (\App\Support\Impersonation::active())
        <div class="fixed z-[70] top-16 inset-x-3 flex flex-wrap items-center justify-center gap-3 rounded-xl bg-[#d92d20] px-4 py-2 text-sm text-white shadow-2xl">
            <span>Vous êtes dans le compte de <strong>{{ auth()->user()->name }}</strong>.</span>
            <form method="POST" action="{{ route('superadmin.quitter') }}">@csrf<button type="submit" class="h-8 px-3 rounded-lg bg-white text-zinc-900 font-semibold">Revenir à mon compte</button></form>
        </div>
    @endif
    <script>if ('serviceWorker' in navigator) navigator.serviceWorker.register('/sw.js').catch(function () {});</script>
    @livewireScripts
</body>
</html>
