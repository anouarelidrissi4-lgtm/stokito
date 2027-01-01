{{-- locked till (2027-01-01): pick a name, type the code; my own account also opens with my password --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <x-favicons />
    <title>Stokito</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700{{ app()->getLocale() === 'ar' ? '|tajawal:400,500,700,800' : '' }}&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
</head>
<body class="sp-app antialiased bg-zinc-900 min-h-screen flex items-center justify-center p-3">
    <main class="w-full max-w-md bg-white rounded-xl shadow-2xl overflow-hidden" data-sp="verrou">
        <div class="bg-[#ffcc00] text-zinc-900 px-4 py-4 text-center">
            <h1 class="ind-h text-2xl">Choisissez votre compte</h1>
            <p class="text-sm font-semibold">{{ $societe }}</p>
        </div>
        <div class="p-4 space-y-3">
            @if ($moi->is_demo)
                <p class="text-xs text-center text-zinc-500">Démo : le code est affiché sous chaque nom.</p>
            @endif
            <div class="grid grid-cols-2 gap-2">
                @foreach (collect([$moi])->concat($autres) as $m)
                    <button type="button" data-id="{{ $m->id }}" data-code="{{ $m->pin_code ? 1 : 0 }}" data-moi="{{ $m->id === $moi->id ? 1 : 0 }}" data-nom="{{ $m->name }}"
                        class="qui border border-zinc-200 rounded-lg px-3 py-3 text-start font-semibold leading-snug">
                        {{ $m->name }}
                        @if (! $m->pin_code)<span class="block text-xs font-normal text-zinc-500">pas encore de code</span>@endif
                        @if ($code = \App\Support\CodeCaisse::codeDemo($m))<span class="block text-xs font-normal text-zinc-500">code {{ $code }}</span>@endif
                    </button>
                @endforeach
            </div>

            @if (session('verrou_erreur'))<p class="text-sm font-semibold text-center text-[#b42318]" role="alert">{{ session('verrou_erreur') }}</p>@endif

            <form method="POST" action="{{ route('caisse.verrou.ouvrir') }}" id="ouvrir" class="space-y-3">
                @csrf
                <input type="hidden" name="id" id="id" value="{{ $choisi }}">
                <input type="hidden" name="code" id="code">
                <div id="pave">
                    <p class="text-sm font-semibold text-center">Tapez le code à 4 chiffres</p>
                    <div class="my-3 flex justify-center gap-3" aria-hidden="true">
                        @for ($n = 1; $n <= 4; $n++)<span class="rond w-4 h-4 rounded-full border-2 border-zinc-900"></span>@endfor
                    </div>
                    <div class="grid grid-cols-3 gap-2 max-w-[260px] mx-auto" dir="ltr">
                        @foreach (range(1, 9) as $n)
                            <button type="button" data-chiffre="{{ $n }}" class="h-14 border border-zinc-200 rounded-lg text-2xl font-bold bg-white active:bg-[#ffcc00]">{{ $n }}</button>
                        @endforeach
                        <span></span>
                        <button type="button" data-chiffre="0" class="h-14 border border-zinc-200 rounded-lg text-2xl font-bold bg-white active:bg-[#ffcc00]">0</button>
                        <button type="button" id="effacer" class="h-14 border border-zinc-200 rounded-lg text-sm font-semibold bg-zinc-50">Effacer</button>
                    </div>
                </div>
                <div id="nouveau-bloc" hidden class="space-y-2">
                    <p class="text-sm font-semibold"><span id="titre-autre">Créer le code de</span> <span id="nom"></span></p>
                    <label class="block text-xs text-zinc-600"><span id="aide-autre">Son mot de passe, ou celui de l’administrateur</span><span id="aide-moi" hidden>Mon mot de passe</span>
                        <input id="password-neuf" type="password" autocomplete="new-password" readonly onpointerdown="this.removeAttribute('readonly')" onfocus="this.removeAttribute('readonly')" class="mt-1 w-full rounded-md border-gray-300 text-sm"></label>
                    <label class="block text-xs text-zinc-600"><span>Nouveau code à 4 chiffres</span> <span id="facultatif" hidden>(facultatif)</span>
                        <input id="nouveau" name="nouveau" type="password" inputmode="numeric" maxlength="4" autocomplete="new-password" class="mt-1 w-full rounded-md border-gray-300 text-sm"></label>
                    <button type="submit" class="w-full bg-[#16a34a] text-white px-4 py-2.5 rounded-lg text-sm font-semibold hover:bg-[#15803d]"><span id="bouton-autre">Créer le code et entrer</span><span id="bouton-moi" hidden>Entrer</span></button>
                </div>
                <div id="mdp" class="border-t border-zinc-200 pt-3" @if ($moi->is_demo) hidden @endif>
                    <label class="block text-sm font-semibold" for="password">Ou avec mon mot de passe</label>
                    <div class="mt-1 flex gap-2">
                        <input id="password" name="password" type="password" autocomplete="new-password" readonly onpointerdown="this.removeAttribute('readonly')" onfocus="this.removeAttribute('readonly')" class="flex-1 min-w-0 rounded-md border-gray-300 text-sm">
                        <button type="submit" class="bg-[#16a34a] text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-[#15803d]">Ouvrir</button>
                    </div>
                </div>
            </form>

            <form method="POST" action="{{ route('logout') }}" class="text-center border-t border-zinc-200 pt-3">
                @csrf
                <button type="submit" class="text-sm font-semibold text-zinc-600 underline">Déconnexion</button>
            </form>
        </div>
    </main>
    <script>
        (function () {
            var id = document.getElementById('id'), code = document.getElementById('code'), form = document.getElementById('ouvrir');
            var pave = document.getElementById('pave'), mdp = document.getElementById('mdp'), champ = document.getElementById('password');
            var bloc = document.getElementById('nouveau-bloc'), neuf = document.getElementById('nouveau'), champNeuf = document.getElementById('password-neuf');
            var qui = document.querySelectorAll('.qui'), ronds = document.querySelectorAll('.rond'), envoye = false;
            function dessiner() {
                ronds.forEach(function (r, i) { r.style.background = code.value.length > i ? '#18181b' : 'transparent'; });
            }
            function choisir(b) {
                id.value = b.dataset.id; code.value = ''; champ.value = ''; champNeuf.value = ''; neuf.value = '';
                qui.forEach(function (x) { x.style.background = x === b ? '#ffcc00' : ''; x.style.borderColor = x === b ? '#111' : ''; });
                var aCode = b.dataset.code === '1', moi = b.dataset.moi === '1';
                pave.hidden = !aCode;
                bloc.hidden = aCode;
                mdp.hidden = !(aCode && moi) || {{ $moi->is_demo ? 'true' : 'false' }};
                // only the fields on screen are sent
                champ.name = mdp.hidden ? '' : 'password';
                champNeuf.name = bloc.hidden ? '' : 'password';
                neuf.name = bloc.hidden ? '' : 'nouveau';
                document.getElementById('nom').textContent = b.dataset.nom;
                document.getElementById('aide-autre').hidden = moi;
                document.getElementById('aide-moi').hidden = !moi;
                document.getElementById('facultatif').hidden = !moi;
                document.getElementById('titre-autre').hidden = moi;
                document.getElementById('bouton-autre').hidden = moi;
                document.getElementById('bouton-moi').hidden = !moi;
                dessiner();
            }
            function taper(c) {
                if (envoye || pave.hidden || code.value.length >= 4) return;
                code.value += c; dessiner();
                if (code.value.length === 4) { envoye = true; champ.value = ''; form.submit(); }
            }
            qui.forEach(function (b) { b.addEventListener('click', function () { choisir(b); }); if (b.dataset.id === id.value) choisir(b); });
            document.querySelectorAll('[data-chiffre]').forEach(function (b) { b.addEventListener('click', function () { taper(b.dataset.chiffre); }); });
            document.getElementById('effacer').addEventListener('click', function () { code.value = code.value.slice(0, -1); dessiner(); });
            document.addEventListener('keydown', function (e) {
                if (e.target.tagName === 'INPUT') return;
                if (/^\d$/.test(e.key)) { e.preventDefault(); taper(e.key); }
                else if (e.key === 'Backspace') { e.preventDefault(); code.value = code.value.slice(0, -1); dessiner(); }
            });
        })();
    </script>
</body>
</html>
