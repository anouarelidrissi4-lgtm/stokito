{{-- Bare page for the payment (2026-12-05): no sidebar, no top bar, nothing to click away on. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex">
        <x-favicons />
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>Paiement · {{ config('app.name', 'Stokito') }}</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
        <style>[x-cloak]{display:none!important}</style>
    </head>
    <body class="antialiased bg-white font-sans text-zinc-900">
        {{ $slot }}
        {{-- the superadmin inside a client account must still see it, even here --}}
        @if (\App\Support\Impersonation::active())
            <div class="fixed z-[70] bottom-3 inset-x-3 sm:inset-x-auto sm:left-1/2 sm:-translate-x-1/2 sm:w-max sm:max-w-[95vw] flex flex-wrap items-center justify-center gap-3 rounded-xl bg-[#d92d20] px-4 py-2.5 text-sm text-white shadow-2xl">
                <span>Vous êtes dans le compte de <strong>{{ \App\Models\Societe::current()?->name }}</strong>. Un paiement serait réel.</span>
                <form method="POST" action="{{ route('superadmin.quitter') }}">@csrf<button type="submit" class="h-8 px-3 rounded-lg bg-white text-zinc-900 font-semibold whitespace-nowrap">Revenir à mon compte</button></form>
            </div>
        @endif
        @livewireScripts
    </body>
</html>
