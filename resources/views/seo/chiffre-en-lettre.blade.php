{{-- SEO tool page (FR), 2026-12-29 — Semrush FR bulk of 2026-12-03: « chiffre en lettre » cluster ~22 600/month, KD 18-34.
     Spelling rules read on 2026-12-29: Académie française, « Questions de langue », Nombres (traditional hyphens, the 1990
     « all hyphens » variant, vingt / cent / mille). Invoice mentions: Service-Public F31808 (vérifié 11 août 2026): amount in
     words is not in the list. Cheque rule: F2402. App fact: invoice, quote and credit note PDFs print the total in words. --}}
@php
    $url = route('seo.chiffre-lettre');
    $academie = 'https://www.academie-francaise.fr/questions-de-langue';
    $sp = 'https://entreprendre.service-public.gouv.fr/vosdroits/F31808';
    $sp2 = 'https://www.service-public.gouv.fr/particuliers/vosdroits/F2402';
    $classique = fn (int $v) => str_replace('-et-', ' et ', \App\Support\MontantEnLettres::nombre($v));
    $rectifie = function (int $v) use ($classique) {
        $t = explode(' ', $classique($v));
        $s = $t[0];
        for ($i = 1; $i < count($t); $i++) {
            $s .= (preg_match('/^milli(on|ard)s?$/', $t[$i - 1]) || preg_match('/^milli(on|ard)s?$/', $t[$i]) ? ' ' : '-').$t[$i];
        }

        return $s;
    };
    $faqs = [
        ['Comment écrire 80 en lettres ?', '« Quatre-vingts », avec un s. Le s disparaît quand un autre nombre ou « mille » suit : quatre-vingt-deux, quatre-vingt mille.'],
        ['Quand « cent » prend-il un s ?', 'Quand il est multiplié et que rien ne le suit : deux cents. Il reste invariable devant un autre nombre ou « mille » : deux cent vingt, deux cent mille. Il prend le s devant « million » et « milliard » : deux cents millions.'],
        ['« Mille » prend-il un s ?', 'Non, « mille » est toujours invariable : deux mille, cinq cent mille.'],
        ['Faut-il mettre des traits d’union dans les nombres ?', 'Les deux écritures sont admises. L’écriture traditionnelle relie par un trait d’union les éléments inférieurs à cent, sauf avec « et » : vingt et un. Les rectifications de 1990 permettent de relier tous les éléments : vingt-et-un, deux-cent-trois.'],
        ['Comment écrire un montant avec des centimes ?', 'Écrivez la partie entière avec la monnaie, puis « et » et les centimes : 1 250,50 € s’écrit « mille deux cent cinquante euros et cinquante centimes ».'],
        ['Comment écrire un million d’euros en lettres ?', '« Un million d’euros » : « million » est un nom, il est suivi de « d’euros » ou « de dirhams » quand aucun autre nombre ne vient après.'],
        ['Le montant en lettres est-il obligatoire sur une facture ?', 'En France, la liste des mentions obligatoires publiée par Service-Public ne demande pas le montant en lettres. C’est une précaution facultative.'],
    ];
    $jsonLd = json_encode(['@context' => 'https://schema.org', '@graph' => [
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => url('/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Générateur de facture PDF', 'item' => route('seo.generateur-facture')],
                ['@type' => 'ListItem', 'position' => 3, 'name' => 'Chiffre en lettre', 'item' => $url],
            ],
        ],
        [
            '@type' => 'WebApplication',
            'name' => 'Convertisseur de chiffres en lettres',
            'url' => $url,
            'applicationCategory' => 'BusinessApplication',
            'operatingSystem' => 'Web',
            'inLanguage' => 'fr',
            'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'EUR'],
            'publisher' => ['@type' => 'Organization', '@id' => 'https://stokito.com/#org', 'name' => 'Stokito', 'url' => url('/')],
        ],
        [
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faqs),
        ],
    ]], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $a = 'font-semibold text-zinc-900 underline decoration-amber-400 decoration-2 underline-offset-4';
    $h2 = 'mt-16 mb-5 pt-4 border-t border-zinc-200 text-2xl sm:text-3xl font-bold tracking-tight leading-tight text-zinc-900 scroll-mt-24';
    $box = 'my-5 rounded-xl border-l-4 border-amber-300 bg-[#fff8db] px-5 py-4 text-[16px]';
    $input = 'mt-1 w-full min-w-0 h-12 rounded-lg border border-zinc-300 bg-white px-3 text-zinc-900';
    $wrap = 'my-6 overflow-x-auto rounded-xl border border-zinc-200 bg-white';
    $th = 'text-start font-semibold px-3 py-3';
    $td = 'px-3 py-3 align-top';
@endphp
@component('layouts.public', [
    'title' => 'Chiffre en lettre : convertisseur gratuit (euros, dirhams)',
    'description' => 'Écrivez un chiffre en lettre en un clic : nombres, euros ou dirhams, orthographe classique ou 1990. Tableau de 1 à 100 et règles. Gratuit, sans inscription.',
    'canonical' => $url,
    'jsonLd' => $jsonLd,
])
<div>
    <script>
(function () {
    var U = ['zéro', 'un', 'deux', 'trois', 'quatre', 'cinq', 'six', 'sept', 'huit', 'neuf', 'dix', 'onze', 'douze', 'treize', 'quatorze', 'quinze', 'seize'];
    var T = ['', '', 'vingt', 'trente', 'quarante', 'cinquante', 'soixante'];
    var MONNAIE = { euro: ['euro', 'euros'], dirham: ['dirham', 'dirhams'] };

    function sous20(n) {
        return n < 17 ? U[n] : 'dix-' + U[n - 10];
    }

    // classic spelling: hyphens under a hundred, except around « et »
    function sous100(n, pluriel) {
        if (n < 20) { return sous20(n); }
        var d = Math.floor(n / 10), u = n % 10;
        if (d === 7) { return u === 1 ? 'soixante et onze' : 'soixante-' + sous20(10 + u); }
        if (d === 9) { return 'quatre-vingt-' + sous20(10 + u); }
        if (d === 8) { return u === 0 ? (pluriel ? 'quatre-vingts' : 'quatre-vingt') : 'quatre-vingt-' + U[u]; }
        return T[d] + (u === 0 ? '' : u === 1 ? ' et un' : '-' + U[u]);
    }

    // « cents » and « quatre-vingts » take an s when nothing follows, or before million / milliard
    function sous1000(n, pluriel) {
        var h = Math.floor(n / 100), r = n % 100;
        if (h === 0) { return sous100(r, pluriel); }
        var cent = h === 1 ? 'cent' : U[h] + ' cent' + (r === 0 && pluriel ? 's' : '');
        return r === 0 ? cent : cent + ' ' + sous100(r, pluriel);
    }

    function nombre(n) {
        if (n === 0) { return 'zéro'; }
        var g = [Math.floor(n / 1e9) % 1000, Math.floor(n / 1e6) % 1000, Math.floor(n / 1e3) % 1000, n % 1000], out = [];
        if (g[0]) { out.push(g[0] === 1 ? 'un milliard' : sous1000(g[0], true) + ' milliards'); }
        if (g[1]) { out.push(g[1] === 1 ? 'un million' : sous1000(g[1], true) + ' millions'); }
        if (g[2]) { out.push(g[2] === 1 ? 'mille' : sous1000(g[2], false) + ' mille'); }
        if (g[3]) { out.push(sous1000(g[3], true)); }
        return out.join(' ');
    }

    // 1990 spelling: hyphens everywhere inside the number; « million » and « milliard » are nouns and stay apart
    function rectifie(texte) {
        var t = texte.split(' '), s = t[0], nom = /^milli(on|ard)s?$/;
        for (var i = 1; i < t.length; i++) { s += (nom.test(t[i - 1]) || nom.test(t[i]) ? ' ' : '-') + t[i]; }
        return s;
    }

    // « 1 250,5 », « 1250.50 », « 3,14 » -> { entier, decimales } or null
    function lire(texte, max) {
        var t = String(texte || '').replace(/[\s\u00a0\u202f€]/g, '').replace(/(dhs?|mad)$/i, '').replace(',', '.');
        if (!/^\d{1,12}(\.\d*)?$/.test(t)) { return null; }
        var p = t.split('.'), d = p[1] || '';
        if (d.length > max) { return null; }
        return { entier: parseInt(p[0], 10), decimales: d };
    }

    function convertir(texte, type, style) {
        var monnaie = MONNAIE[type], v = lire(texte, monnaie ? 2 : 6);
        if (!v) { return ''; }
        var ecrit = function (n) { return style === '1990' ? rectifie(nombre(n)) : nombre(n); };
        var s = ecrit(v.entier);
        if (monnaie) {
            var e = v.entier, unite = monnaie[e > 1 ? 1 : 0];
            if (e >= 1e6 && e % 1e6 === 0) { unite = (/^[aeiou]/.test(unite) ? 'd’' : 'de ') + unite; }
            s += ' ' + unite;
            var c = v.decimales ? parseInt((v.decimales + '0').slice(0, 2), 10) : 0;
            if (c) { s += ' et ' + ecrit(c) + ' ' + (c > 1 ? 'centimes' : 'centime'); }
        } else if (/[1-9]/.test(v.decimales)) {
            var zeros = v.decimales.match(/^0*/)[0].length;
            s += ' virgule ' + new Array(zeros + 1).join('zéro ') + ecrit(parseInt(v.decimales, 10));
        }
        return s.charAt(0).toUpperCase() + s.slice(1);
    }

    if (typeof window !== "undefined") { window.stkChiffreApp = function () {
        return {
            valeur: '1250,50',
            type: 'euro',
            style: 'classique',
            copie: '',
            get lettres() { return convertir(this.valeur, this.type, this.style); },
            get phrase() {
                var l = this.lettres;
                return l && this.type !== 'nombre' ? 'Arrêtée la présente facture à la somme de : ' + l.charAt(0).toLowerCase() + l.slice(1) + '.' : '';
            },
            copier: function (quoi) {
                var self = this, texte = this[quoi];
                if (!texte || !navigator.clipboard) { return; }
                navigator.clipboard.writeText(texte).then(function () {
                    self.copie = quoi;
                    setTimeout(function () { self.copie = ''; }, 1800);
                });
            }
        };
    }; }

    if (typeof module !== 'undefined') { module.exports = { nombre: nombre, rectifie: rectifie, lire: lire, convertir: convertir }; }
})();
    </script>

    <section class="bg-zinc-900 text-white">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 pt-10 pb-14">
            <nav aria-label="Fil d’Ariane" class="text-xs text-zinc-400">
                <a href="{{ url('/') }}" class="hover:text-white">Accueil</a> <span aria-hidden="true">/</span>
                <a href="{{ route('seo.generateur-facture') }}" class="hover:text-white">Générateur de facture PDF</a> <span aria-hidden="true">/</span>
                <span class="text-zinc-300">Chiffre en lettre</span>
            </nav>
            <p class="mt-8 text-sm font-semibold text-amber-300">Gratuit · sans inscription · euros et dirhams</p>
            <h1 class="mt-3 text-4xl sm:text-5xl font-extrabold tracking-tight leading-[1.05]">Chiffre en lettre : <span class="text-amber-300">convertisseur gratuit</span></h1>
            <p class="mt-5 text-lg text-zinc-300 leading-relaxed">Tapez un nombre ou un montant : il s’écrit <strong class="text-white">en toutes lettres</strong>, prêt à copier sur une facture, un devis ou un chèque.</p>
        </div>
    </section>

    <section id="convertisseur" class="max-w-3xl mx-auto px-4 sm:px-6 pt-10 scroll-mt-24" x-data="stkChiffreApp()">
        <div class="rounded-2xl border border-zinc-200 bg-white p-4 sm:p-8 shadow-lg">
            <h2 class="text-xl font-bold text-zinc-900">Convertir des chiffres en lettres</h2>

            <div class="mt-5 grid sm:grid-cols-3 gap-3 text-sm font-semibold text-zinc-700">
                <label class="block">Nombre ou montant<input type="text" inputmode="decimal" x-model="valeur" class="{{ $input }} text-lg" :class="lettres ? '' : 'border-red-400'" autocomplete="off"></label>
                <label class="block">Écrire comme
                    <select x-model="type" class="{{ $input }}">
                        <option value="euro">Montant en euros</option>
                        <option value="dirham">Montant en dirhams</option>
                        <option value="nombre">Nombre simple</option>
                    </select>
                </label>
                <label class="block">Orthographe
                    <select x-model="style" class="{{ $input }}">
                        <option value="classique">Traditionnelle</option>
                        <option value="1990">1990 (traits d’union)</option>
                    </select>
                </label>
            </div>
            <p class="mt-2 text-sm font-semibold text-red-600" x-show="!lettres" x-cloak>Entrez un nombre positif, par exemple 1250,50 (2 décimales au plus pour un montant).</p>

            <div class="mt-5 rounded-xl bg-[#ffcc00] p-4 sm:p-5 text-zinc-900" aria-live="polite">
                <p class="text-sm font-bold">En toutes lettres</p>
                <p class="mt-1 text-xl sm:text-2xl font-extrabold leading-snug break-words" data-r="lettres" x-text="lettres || '—'">Mille deux cent cinquante euros et cinquante centimes</p>
                <button type="button" @click="copier('lettres')" :disabled="!lettres" class="mt-3 h-10 px-4 rounded-lg bg-zinc-900 text-sm font-semibold text-white disabled:opacity-40">
                    <span x-text="copie === 'lettres' ? 'Copié' : 'Copier'">Copier</span>
                </button>
            </div>

            <div class="mt-3 rounded-xl border border-zinc-200 p-4 text-zinc-900" x-show="phrase">
                <p class="text-sm font-bold">La phrase pour votre facture</p>
                <p class="mt-1 leading-relaxed break-words" data-r="phrase" x-text="phrase">Arrêtée la présente facture à la somme de : mille deux cent cinquante euros et cinquante centimes.</p>
                <button type="button" @click="copier('phrase')" class="mt-3 h-10 px-4 rounded-lg border border-zinc-300 text-sm font-semibold">
                    <span x-text="copie === 'phrase' ? 'Copié' : 'Copier la phrase'">Copier la phrase</span>
                </button>
            </div>
            <p class="mt-3 text-sm text-zinc-500">Jusqu’à 999 999 999 999. Vos chiffres restent dans votre navigateur.</p>
        </div>
    </section>

    <article class="max-w-3xl mx-auto px-4 sm:px-6 py-12 text-[17px] leading-[1.85] text-zinc-700">

        <h2 id="regles" class="mt-4 mb-5 text-2xl sm:text-3xl font-bold tracking-tight leading-tight text-zinc-900 scroll-mt-24">Écrire un nombre en lettres : les règles</h2>
        <ul class="mb-6 list-disc ps-6 space-y-2">
            <li><strong class="text-zinc-900">Traits d’union</strong> : traditionnellement entre les éléments inférieurs à cent, sauf avec « et » (vingt-trois, mais vingt et un).</li>
            <li><strong class="text-zinc-900">Variante de 1990</strong> : un trait d’union entre tous les éléments du nombre (quatre-mille-deux-cent-quatre-vingt-dix-huit, vingt-et-un).</li>
            <li><strong class="text-zinc-900">Vingt et cent</strong> prennent un s quand ils sont multipliés et que rien ne les suit (quatre-vingts, deux cents), jamais devant « mille ».</li>
            <li><strong class="text-zinc-900">Mille</strong> est invariable : cinq cent mille.</li>
            <li><strong class="text-zinc-900">Million et milliard</strong> sont des noms : ils prennent le s, et « vingt » ou « cent » aussi devant eux (deux cents millions).</li>
        </ul>
        <p class="mb-5">Les deux écritures sont correctes. Source : <a href="{{ $academie }}" class="{{ $a }}" rel="noopener" target="_blank">Académie française, rubrique « Nombres »</a>.</p>

        <h2 id="un-a-cent" class="{{ $h2 }}">Chiffres en lettres de 1 à 100</h2>
        <p class="mb-4">Écriture traditionnelle. Avec la variante de 1990, « vingt et un » s’écrit aussi « vingt-et-un ».</p>
        <ul class="my-6 columns-2 sm:columns-3 gap-6 rounded-xl border border-zinc-200 bg-white p-5 text-[15px] leading-7">
            @foreach (range(1, 100) as $v)
                <li class="break-inside-avoid"><strong class="text-zinc-900">{{ $v }}</strong> {{ $classique($v) }}</li>
            @endforeach
        </ul>

        <h2 id="grands-nombres" class="{{ $h2 }}">Cent, mille, million : les grands nombres en lettres</h2>
        <div class="{{ $wrap }}">
            <table class="w-full text-[15px]">
                <thead class="bg-zinc-50 text-zinc-500 text-sm"><tr><th class="{{ $th }}">Chiffres</th><th class="{{ $th }}">Traditionnelle</th><th class="{{ $th }}">Variante de 1990</th></tr></thead>
                <tbody class="divide-y divide-zinc-100">
                    @foreach ([101, 200, 201, 280, 1000, 1001, 1200, 1999, 2000, 10000, 80000, 100000, 200000, 1000000, 2500000, 1000000000] as $v)
                        <tr><td class="{{ $td }} font-semibold text-zinc-900 whitespace-nowrap">{{ number_format($v, 0, ',', ' ') }}</td><td class="{{ $td }}">{{ $classique($v) }}</td><td class="{{ $td }}">{{ $rectifie($v) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <h2 id="montant" class="{{ $h2 }}">Écrire un montant en lettres : euros et dirhams</h2>
        <p class="mb-5">La partie entière vient d’abord avec sa monnaie, puis « et » et les centimes. <strong class="text-zinc-900">1 250,50 €</strong> : « mille deux cent cinquante euros et cinquante centimes ». <strong class="text-zinc-900">4 500 DH</strong> : « quatre mille cinq cents dirhams ».</p>
        <p class="mb-5">Après « million » ou « milliard » sans autre nombre, on ajoute « de » : « deux millions de dirhams », « un million d’euros ».</p>
        <div class="{{ $box }}"><strong class="text-zinc-900">Sur un chèque</strong>, si la somme en chiffres et la somme en lettres diffèrent, <a href="{{ $sp2 }}" class="{{ $a }}" rel="noopener" target="_blank">c’est la somme en lettres qui est retenue</a>. Voir <a href="{{ route('seo.remplir-cheque') }}" class="{{ $a }}">comment remplir un chèque</a>.</div>

        <h2 id="facture" class="{{ $h2 }}">Le montant en lettres sur une facture ou un devis</h2>
        <p class="mb-5">La formule courante est : <em>« Arrêtée la présente facture à la somme de : … »</em>. Pour un devis : <em>« Arrêté le présent devis à la somme de : … »</em>.</p>
        <p class="mb-5">En France, <a href="{{ $sp }}" class="{{ $a }}" rel="noopener" target="_blank">la liste des mentions obligatoires d’une facture</a> ne demande pas le montant en lettres : c’est une précaution facultative, qui rend le total plus difficile à modifier.</p>
        <p class="mb-5">Pour une facture complète, utilisez le <a href="{{ route('seo.generateur-facture') }}" class="{{ $a }}">générateur de facture PDF</a> ou, au Maroc, le <a href="{{ route('seo.generateur-facture-maroc') }}" class="{{ $a }}">générateur de facture en dirhams</a> : le total s’y écrit en toutes lettres.</p>
        <div class="my-8 rounded-2xl bg-zinc-900 text-white p-6 sm:p-8">
            <p class="text-xl font-bold">Le total en lettres, sans le taper</p>
            <p class="mt-2 text-zinc-300">Sur vos factures, devis et avoirs, Stokito écrit la somme en toutes lettres tout seul. Plan gratuit, sans carte bancaire : stock, devis, bons de livraison et {{ \App\Support\Plans::FREE_INVOICES_PER_MONTH }} factures par mois.</p>
            <div class="mt-5 flex flex-wrap gap-3">
                <a href="{{ route('register') }}" class="inline-flex items-center h-11 px-5 rounded-lg bg-[#ffcc00] text-zinc-900 font-semibold">Créer un compte gratuit</a>
                <a href="{{ route('demo.login') }}" class="inline-flex items-center h-11 px-5 rounded-lg border border-white/25 font-semibold hover:bg-white/10">Tester la démo</a>
            </div>
        </div>

        <h2 id="excel" class="{{ $h2 }}">Écrire un chiffre en lettre avec Excel</h2>
        <p class="mb-5">Excel n’a pas de fonction intégrée qui écrit un nombre en toutes lettres en français : il faut une macro (VBA) ou un complément. Pour quelques montants, le convertisseur ci-dessus est plus rapide : copiez le résultat et collez-le dans votre cellule.</p>

        <h2 id="faq" class="{{ $h2 }}">Questions fréquentes sur les chiffres en lettres</h2>
        <div class="divide-y divide-zinc-200 rounded-xl border border-zinc-200 bg-white" x-data="{ open: 0 }">
            @foreach ($faqs as $i => [$q, $ans])
                <div>
                    <button type="button" @click="open = open === {{ $i }} ? null : {{ $i }}" class="w-full flex items-center gap-4 px-5 py-4 text-start font-semibold text-zinc-900">
                        <span class="flex-1">{{ $q }}</span><span class="text-xl leading-none text-zinc-400" x-text="open === {{ $i }} ? '−' : '+'">+</span>
                    </button>
                    <div x-show="open === {{ $i }}" @if ($i !== 0) x-cloak @endif class="px-5 pb-5 text-[16px] text-zinc-600">{{ $ans }}</div>
                </div>
            @endforeach
        </div>
        <p class="mt-8 text-sm text-zinc-500">Règles et informations vérifiées en décembre 2026.</p>
    </article>
</div>
@endcomponent
