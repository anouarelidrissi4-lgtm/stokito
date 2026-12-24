<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <x-favicons />
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <script>
            if (localStorage.getItem('theme') === 'dark') {
                document.documentElement.classList.add('dark');
            }
            if (localStorage.getItem('sp-nav-off') === '1') {
                document.documentElement.classList.add('sp-navoff');
            }
        </script>

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700{{ app()->getLocale() === 'ar' ? '|tajawal:400,500,700,800' : '' }}&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <script src="https://cdn.jsdelivr.net/npm/@zxing/library@0.21.3/umd/index.min.js" defer></script>
        @livewireStyles
        @if (is_array(session('gtm_event')))@include('partials.analytics')@endif
        <style>@media (max-width: 767px){input:not([type=checkbox]):not([type=radio]):not([type=range]):not([type=file]),select,textarea{font-size:16px!important}}</style>
</head>
    <body class="sp-app antialiased bg-zinc-50 {{ auth()->user()?->hasPermission('telecharger') ? '' : 'sp-no-dl' }} {{ \App\Support\AdminSeulSupprime::autorise() ? '' : 'sp-no-del' }}" x-data="{ nav: false }" @keydown.escape.window="nav = false">
        <div class="min-h-screen flex flex-col">

            {{-- desktop: little arrow on the edge of the side menu, slides it in / out (2026-12-15) --}}
            @if (auth()->user()->project_id)
                <button type="button" data-sp="nav-edge" onclick="document.querySelector('[data-sp=nav-toggle]')?.click()" class="sp-edge hidden sm:flex" title="{{ __('Masquer le menu') }}" aria-label="{{ __('Masquer le menu') }}">
                    <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4"><path d="M12.5 4.5 7 10l5.5 5.5"/></svg>
                </button>
            @endif

            <!-- Top bar -->
            <header class="sp-topbar sticky top-0 h-16 backdrop-blur border-b border-zinc-200 flex items-center justify-between gap-2 px-3 sm:px-6 shrink-0 z-30 print:hidden">
                <div class="flex items-center gap-2 text-zinc-900 min-w-0">
                    @if (auth()->user()->project_id)
                        <button type="button" @click="nav = true" class="sm:hidden p-2 -ms-1 rounded-lg text-zinc-500 hover:bg-zinc-100 hover:text-zinc-900" aria-label="{{ __('Menu') }}"><x-sp-icon name="menu" class="w-6 h-6" /></button>
                    @endif
                    {{-- desktop: hide / show the side menu to widen the page (2026-12-14) --}}
                    @if (auth()->user()->project_id)
                        <button type="button" data-sp="nav-toggle" x-data="{ off: document.documentElement.classList.contains('sp-navoff') }"
                            @click="off = ! off; document.documentElement.classList.toggle('sp-navoff', off); localStorage.setItem('sp-nav-off', off ? '1' : '0')"
                            class="hidden sm:inline-flex items-center justify-center h-9 w-9 -ms-1 rounded-lg text-zinc-500 hover:bg-zinc-100 hover:text-zinc-900"
                            :title="off ? '{{ __('Afficher le menu') }}' : '{{ __('Masquer le menu') }}'" aria-label="{{ __('Masquer le menu') }}"><x-sp-icon name="menu" class="w-6 h-6" /></button>
                    @endif
                    <a href="{{ route('dashboard') }}" wire:navigate class="flex items-center gap-2 min-w-0">
                        <span class="grid place-items-center w-9 h-9 rounded-lg bg-[#ffcc00] text-zinc-900"><x-sp-icon name="cube" class="w-5 h-5" /></span>
                        <span class="ind-h text-xl {{ auth()->user()->isSuperAdmin() ? 'hidden sm:inline' : '' }}">{{ config('app.name', 'Stokito') }}</span>
                    </a>
                    @if (auth()->user()->isSuperAdmin())
                        <x-superadmin-badge />
                    @endif
                </div>

                <div class="flex items-center gap-1.5 sm:gap-2">
                    @if (auth()->user()->project_id)
                        <livewire:global-search />
                        @if (auth()->user()?->hasPermission('copilot') && ! auth()->user()->isDemo())
                            <a href="{{ route('copilot') }}" wire:navigate title="Copilot IA" class="hidden lg:flex items-center gap-1.5 h-9 px-3 border border-zinc-200 text-zinc-800 hover:bg-zinc-50 text-sm font-medium {{ request()->routeIs('copilot') ? '!bg-zinc-900 !text-white !border-zinc-900' : '' }} rounded-lg">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 3l1.8 4.7L18.5 9.5l-4.7 1.8L12 16l-1.8-4.7L5.5 9.5l4.7-1.8z"/><path d="M19 15l.9 2.1L22 18l-2.1.9L19 21l-.9-2.1L16 18l2.1-.9z"/></svg>
                                Copilot
                            </a>
                        @endif
                    @endif
                    <!-- Dark mode toggle -->
                    <button type="button"
                        x-data="{ dark: document.documentElement.classList.contains('dark') }"
                        @click="dark = !dark; document.documentElement.classList.toggle('dark', dark); localStorage.setItem('theme', dark ? 'dark' : 'light')"
                        class="h-9 w-9 flex items-center justify-center rounded-lg text-zinc-500 hover:bg-zinc-100 hover:text-zinc-900"
                        :title="dark ? '{{ __('Mode clair') }}' : '{{ __('Mode sombre') }}'">
                        <x-sp-icon name="moon" class="w-5 h-5" x-show="!dark" />
                        <x-sp-icon name="sun" class="w-5 h-5" x-show="dark" x-cloak />
                    </button>

                    <!-- Language switcher -->
                    <div x-data="{ open: false }" class="relative">
                        <button @click="open = ! open" type="button" class="flex items-center gap-1.5 h-9 px-2.5 rounded-lg text-zinc-600 text-sm font-medium hover:bg-zinc-100">
                            <x-sp-icon name="globe" class="w-4 h-4" /> <span class="{{ \App\Support\Impersonation::admin() ? 'hidden sm:inline' : '' }}">{{ strtoupper(app()->getLocale()) }}</span>
                        </button>
                        <div x-show="open" @click.outside="open = false" x-cloak
                            class="absolute {{ app()->getLocale() === 'ar' ? 'left-0' : 'right-0' }} mt-2 w-40 bg-white rounded-lg shadow-lg overflow-hidden z-40 text-sm">
                            <a href="{{ route('locale.switch', 'fr') }}" class="block px-3 py-2 hover:bg-gray-100 text-gray-700">Français</a>
                            <a href="{{ route('locale.switch', 'en') }}" class="block px-3 py-2 hover:bg-gray-100 text-gray-700">English</a>
                            <a href="{{ route('locale.switch', 'ar') }}" class="block px-3 py-2 hover:bg-gray-100 text-gray-700">العربية</a>
                        </div>
                    </div>

                    <span class="hidden md:inline-flex items-center gap-1.5 h-9 px-3 border border-zinc-200 text-zinc-600 text-xs max-w-[200px] rounded-lg">
                        <x-sp-icon name="user" class="w-4 h-4 shrink-0" /><span class="truncate">{{ auth()->user()->name }}</span>
                    </span>

                    @if (\App\Support\Magasins::enabled())
                        <livewire:magasin-actif />
                    @endif

                    @if (\App\Support\Impersonation::admin())
                        <livewire:changer-compte />
                    @endif

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="h-9 w-9 sm:w-auto sm:px-3 flex items-center justify-center gap-1.5 rounded-lg text-zinc-500 text-sm font-medium hover:bg-zinc-100 hover:text-zinc-900" title="{{ __('Deconnexion') }}">
                            <x-sp-icon name="logout" class="w-5 h-5" /><span class="hidden sm:inline">{{ __('Deconnexion') }}</span>
                        </button>
                    </form>
                </div>
            </header>

            <div class="flex flex-1 min-h-0">
                @include('layout.navigation')

                <div class="flex-1 flex flex-col min-w-0">
                    @if (auth()->user()->isDemo())
                        <div class="bg-amber-50 text-amber-900 border-b border-amber-200 text-xs text-center py-1.5 px-4 print:hidden flex items-center justify-center gap-3 flex-wrap">
                            <span>{{ __('Mode demo - les donnees sont fictives et reinitialisees regulierement.') }}</span>
                            <form method="POST" action="{{ route('logout') }}" class="inline">
                                @csrf
                                <button type="submit" class="underline hover:no-underline">{{ __('Quitter le mode demo') }}</button>
                            </form>
                        </div>
                    @endif
                    <!-- Page Heading -->
                    @if (isset($header))
                        <div class="px-4 sm:px-6 lg:px-8 pt-6 lg:pt-8 print:hidden w-full mx-auto max-w-[1600px]">
                            {{ $header }}
                        </div>
                    @endif

                    <!-- Page Content -->
                    <main class="flex-1 min-w-0 w-full mx-auto max-w-[1600px] {{ \App\Support\Impersonation::active() ? 'pb-28' : '' }}">
                        {{ $slot }}
                    </main>
                    @if (auth()->user()?->hasPermission('copilot') && ! auth()->user()->isDemo() && ! request()->routeIs('copilot', 'caisse.*'))
                        <a href="{{ route('copilot') }}" wire:navigate title="Copilot IA" class="lg:hidden fixed bottom-4 end-4 z-30 inline-flex items-center justify-center w-12 h-12 rounded-full bg-zinc-900 text-white shadow-lg hover:bg-zinc-700 print:hidden">
                            <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 3l1.8 4.7L18.5 9.5l-4.7 1.8L12 16l-1.8-4.7L5.5 9.5l4.7-1.8z"/><path d="M19 15l.9 2.1L22 18l-2.1.9L19 21l-.9-2.1L16 18l2.1-.9z"/></svg>
                            <span class="sr-only">Copilot</span>
                        </a>
                    @endif
                </div>
            </div>
        </div>
        {{-- iPhone/iPad: no install prompt, so explain "Sur l'écran d'accueil" (2026-11-26) --}}
        @if (\App\Support\Impersonation::active())
            <div class="sp-impersonation fixed z-[70] bottom-3 inset-x-3 sm:inset-x-auto sm:left-1/2 sm:-translate-x-1/2 sm:w-max sm:max-w-[95vw] flex flex-wrap items-center justify-center gap-3 rounded-xl bg-[#d92d20] px-4 py-2.5 text-sm text-white shadow-2xl print:hidden">
                <span>Vous êtes dans le compte de <strong>{{ \App\Models\Societe::current()?->name }}</strong> ({{ auth()->user()->name }}). Ce que vous faites est réel.</span>
                <form method="POST" action="{{ route('superadmin.quitter') }}">@csrf<button type="submit" class="h-8 px-3 rounded-lg bg-white text-zinc-900 font-semibold whitespace-nowrap">Revenir à mon compte</button></form>
            </div>
        @endif
        <x-row-bar />
        <div id="stk-ios-help" hidden class="fixed z-[60] inset-x-3 bottom-3 sm:inset-x-auto sm:end-4 sm:max-w-sm rounded-xl border border-zinc-200 bg-white p-4 text-sm text-zinc-800 shadow-2xl">
            <p class="font-semibold text-zinc-900">{{ __("Installer Stokito sur l'iPhone") }}</p>
            <p class="mt-1">{{ __("Dans Safari, touchez le bouton Partager (le carré avec une flèche), puis « Sur l'écran d'accueil ».") }}</p>
            <button type="button" onclick="this.parentElement.hidden = true" class="mt-3 h-9 px-4 rounded-lg bg-zinc-900 text-white font-semibold">{{ __('Compris') }}</button>
        </div>
        {{-- phone without an install prompt from Chrome (already asked, already installed, other browser): explain by hand (2026-12-24) --}}
        <div id="stk-android-help" hidden class="fixed z-[60] inset-x-3 bottom-3 sm:inset-x-auto sm:end-4 sm:max-w-sm rounded-xl border border-zinc-200 bg-white p-4 text-sm text-zinc-800 shadow-2xl">
            <p class="font-semibold text-zinc-900">{{ __('Installer Stokito sur le téléphone') }}</p>
            <p class="mt-1">{{ __('Dans Chrome, touchez le menu ⋮ puis « Installer l’application » (ou « Ajouter à l’écran d’accueil »). Si Stokito est déjà installé, ouvrez-le depuis son icône.') }}</p>
            <button type="button" onclick="this.parentElement.hidden = true" class="mt-3 h-9 px-4 rounded-lg bg-zinc-900 text-white font-semibold">{{ __('Compris') }}</button>
        </div>
        <script>
            (function () {
                if (window.stkPwa) return;
                window.stkPwa = { prompt: null };
                var standalone = matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
                var ios = /iphone|ipad|ipod/i.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
                var phone = matchMedia('(pointer: coarse)').matches;
                function show() {
                    document.querySelectorAll('[data-stk-install]').forEach(function (b) { b.style.display = (standalone || !(window.stkPwa.prompt || ios || phone)) ? 'none' : ''; });
                }
                if ('serviceWorker' in navigator) navigator.serviceWorker.register('/sw.js').catch(function () {});
                window.addEventListener('beforeinstallprompt', function (e) { e.preventDefault(); window.stkPwa.prompt = e; show(); });
                window.addEventListener('appinstalled', function () { window.stkPwa.prompt = null; standalone = true; show(); });
                document.addEventListener('click', function (e) {
                    if (!e.target.closest('[data-stk-install]')) return;
                    if (window.stkPwa.prompt) { window.stkPwa.prompt.prompt(); window.stkPwa.prompt = null; show(); }
                    else if (ios) document.getElementById('stk-ios-help').hidden = false;
                    else document.getElementById('stk-android-help').hidden = false;
                });
                document.addEventListener('livewire:navigated', show);
                document.addEventListener('DOMContentLoaded', show);
                show();
            })();
        </script>
        {{-- notifications (2026-11-27): green = done, red = problem. Page-load messages come from the session, actions send "stk-toast". --}}
        <script>window.stkFlash = @js(array_filter(['success' => is_string(session('success')) ? session('success') : null, 'error' => is_string(session('error')) ? session('error') : null]));</script>
        <script>
            (function () {
                if (window.stkToast) return;
                var ok = { bg: 'rgba(220,252,231,.82)', border: 'rgba(22,163,74,.35)', fg: '#166534', icon: '<path d="M5 12.5l4.5 4.5L19 7.5"/>' },
                    ko = { bg: 'rgba(254,226,226,.85)', border: 'rgba(220,38,38,.35)', fg: '#991b1b', icon: '<path d="M12 7v6"/><path d="M12 17h.01"/>' };
                window.stkToast = function (type, message) {
                    if (!message) return;
                    var box = document.getElementById('stk-toasts');
                    if (!box) {
                        box = document.createElement('div');
                        box.id = 'stk-toasts';
                        box.setAttribute('aria-live', 'polite');
                        box.style.cssText = 'position:fixed;z-index:9999;top:16px;left:0;right:0;display:flex;flex-direction:column;align-items:center;gap:8px;padding:0 16px;pointer-events:none';
                        document.body.appendChild(box);
                    }
                    var t = type === 'error' ? ko : ok, el = document.createElement('div');
                    el.setAttribute('role', type === 'error' ? 'alert' : 'status');
                    el.setAttribute('data-stk-toast', type);
                    el.style.cssText = 'pointer-events:auto;display:flex;align-items:flex-start;gap:10px;max-width:460px;width:100%;background:' + t.bg + ';color:' + t.fg + ';border:1px solid ' + t.border + ';-webkit-backdrop-filter:blur(8px);backdrop-filter:blur(8px);border-radius:12px;padding:12px 14px;font:600 14px/1.4 inherit;box-shadow:0 8px 20px -8px rgba(0,0,0,.18);opacity:0;transform:translateY(-8px);transition:all .2s ease';
                    el.innerHTML = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="flex:none;margin-top:1px">' + t.icon + '</svg><span style="flex:1"></span><button type="button" aria-label="Fermer" style="flex:none;background:none;border:0;color:inherit;opacity:.6;cursor:pointer;font-size:18px;line-height:1">&times;</button>';
                    el.querySelector('span').textContent = message;
                    var close = function () { el.style.opacity = '0'; el.style.transform = 'translateY(-8px)'; setTimeout(function () { el.remove(); }, 200); };
                    el.querySelector('button').onclick = close;
                    box.appendChild(el);
                    requestAnimationFrame(function () { el.style.opacity = '1'; el.style.transform = 'none'; });
                    setTimeout(close, type === 'error' ? 8000 : 3500);
                };
                /* confirmation in the middle of the screen after a save (2026-11-27, idea from Stokio): green glass card + OK */
                window.stkConfirm = function (title, message) {
                    if (!title) return;
                    var old = document.getElementById('stk-confirm'); if (old) old.remove();
                    var dark = document.documentElement.classList.contains('dark');
                    var w = document.createElement('div');
                    w.id = 'stk-confirm';
                    w.setAttribute('role', 'dialog'); w.setAttribute('aria-modal', 'true'); w.setAttribute('aria-labelledby', 'stk-confirm-title');
                    w.style.cssText = 'position:fixed;inset:0;z-index:10000;display:flex;align-items:center;justify-content:center;padding:16px;background:rgba(9,9,11,.28);-webkit-backdrop-filter:blur(3px);backdrop-filter:blur(3px);opacity:0;transition:opacity .18s ease';
                    w.innerHTML = '<div style="width:100%;max-width:420px;border-radius:18px;overflow:hidden;border:1px solid rgba(22,163,74,.35);background:' + (dark ? 'rgba(24,24,27,.78)' : 'rgba(255,255,255,.78)') + ';-webkit-backdrop-filter:blur(16px) saturate(1.4);backdrop-filter:blur(16px) saturate(1.4);box-shadow:0 24px 60px -12px rgba(0,0,0,.35);transform:translateY(10px) scale(.97);transition:transform .2s ease">'
                        + '<div style="display:flex;align-items:center;gap:12px;padding:16px 20px;background:linear-gradient(135deg,rgba(22,163,74,.88),rgba(21,128,61,.78));color:#fff">'
                        + '<span style="flex:none;display:grid;place-items:center;width:34px;height:34px;border-radius:999px;background:rgba(255,255,255,.22)"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span>'
                        + '<p id="stk-confirm-title" style="margin:0;font:700 18px/1.3 inherit"></p></div>'
                        + '<p data-msg style="margin:0;padding:18px 20px 6px;font:500 15px/1.5 inherit;color:' + (dark ? '#e4e4e7' : '#3f3f46') + '"></p>'
                        + '<div style="display:flex;justify-content:flex-end;padding:12px 20px 18px"><button type="button" data-ok style="min-width:96px;height:42px;padding:0 20px;border:0;border-radius:10px;background:#16a34a;color:#fff;font:700 15px/1 inherit;cursor:pointer;box-shadow:0 6px 14px -6px rgba(22,163,74,.7)">OK</button></div></div>';
                    w.querySelector('#stk-confirm-title').textContent = String(title).replace(/[.\s]+$/, '');
                    w.querySelector('[data-msg]').textContent = message || 'Tout est enregistré. Vous pouvez continuer.';
                    var card = w.firstChild, ok = w.querySelector('[data-ok]');
                    var close = function () { document.removeEventListener('keydown', key); w.style.opacity = '0'; setTimeout(function () { w.remove(); }, 180); };
                    var key = function (e) { if (e.key === 'Escape' || e.key === 'Enter') { e.preventDefault(); close(); } };
                    ok.onclick = close;
                    w.addEventListener('click', function (e) { if (e.target === w) close(); });
                    document.addEventListener('keydown', key);
                    document.body.appendChild(w);
                    requestAnimationFrame(function () { w.style.opacity = '1'; card.style.transform = 'none'; ok.focus({ preventScroll: true }); });
                };
                function showFlash() {
                    var f = window.stkFlash; window.stkFlash = null;
                    if (!f) return;
                    if (f.error) stkToast('error', f.error);
                    if (f.success) stkConfirm(f.success);   // a save that sends you back to a list: confirmation card
                }
                document.addEventListener('livewire:navigated', showFlash);
                document.addEventListener('livewire:init', function () {
                    Livewire.on('stk-toast', function (e) { e = Array.isArray(e) ? e[0] : e; stkToast(e.type, e.message); });
                    Livewire.on('stk-confirm', function (e) { e = Array.isArray(e) ? e[0] : e; stkConfirm(e.title, e.message); });
                    Livewire.hook('request', function (r) {
                        r.fail(function (f) {
                            if (f.status === 419) return;   // expired session: Livewire asks to reload
                            f.preventDefault();
                            stkToast('error', f.status === 403 ? 'Action non autorisée pour votre compte.' : 'Une erreur est survenue (' + f.status + '). Réessayez ou contactez le support.');
                        });
                    });
                });
            })();
        </script>
        @livewireScripts
    </body>
</html>
