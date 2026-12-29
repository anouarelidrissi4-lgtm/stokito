{{-- SEO tool page (FR), 2026-12-10 — Semrush FR: « remplir un cheque » 5 400 (KD 21), « comment remplir un cheque » 2 400 (KD 27),
     « remplir un chèque » 1 000 (KD 20), « chèque en blanc » 320 (KD 26, only a section), « imprimer chèque » 70 (KD 12), « écrire un chèque » 30.
     Sources read on 2026-12-10 (all Service-Public, not Légifrance which returned 403): F2402 « Paiement par chèque » (vérifié 16 juin 2026),
     F2403 chèque barré / certifié / de banque (vérifié 17 novembre 2025), F2409 vol d'un chèque (vérifié 7 janvier 2025).
     No official page read covers « chèque en blanc », stylo or ratures: those lines are marked as common practice.
     App facts: /cheques/ecrire is Premium, rule-based assistant, prints on the bank's own cheque, French positions approximate (NF K11-111, 175 x 80 mm). --}}
@php
    $url = route('seo.remplir-cheque');
    $sp = 'https://www.service-public.gouv.fr/particuliers/vosdroits/F2402';
    $sp2 = 'https://www.service-public.gouv.fr/particuliers/vosdroits/F2403';
    $sp3 = 'https://www.service-public.gouv.fr/particuliers/vosdroits/F2409';
    $faqs = [
        ['Comment remplir un chèque ?', 'Remplissez six éléments : le montant en chiffres, le montant en lettres, le nom du bénéficiaire après « à l’ordre de », le lieu, la date du jour et votre signature. Écrivez lisiblement et ne laissez pas de blanc qu’une autre personne pourrait compléter.'],
        ['Où écrit-on le montant en lettres ?', 'Sur la ligne qui suit « Payez contre ce chèque », au-dessus du nom du bénéficiaire. Le montant en chiffres va dans la case, en haut à droite. Si les deux ne correspondent pas, c’est la somme en lettres qui est retenue (Service-Public).'],
        ['Comment écrire un montant avec des centimes ?', 'Écrivez les euros, puis « et » et les centimes : 1 250,50 € s’écrit « mille deux cent cinquante euros et cinquante centimes ». La calculatrice ci-dessus le fait pour vous.'],
        ['Quelle date mettre sur un chèque ?', 'La date du jour où vous le rédigez. Le chèque doit préciser le lieu et cette date : si ces informations manquent ou si la date est fausse, vous risquez une amende de 6 % du montant du chèque, avec un minimum de 0,75 € (Service-Public).'],
        ['Combien de temps un chèque est-il valable ?', 'Un chèque émis est valable 1 an et 8 jours à partir de la date inscrite dessus. Passé ce délai, son bénéficiaire ne peut plus l’encaisser sur son compte (Service-Public).'],
        ['Existe-t-il un montant maximum pour un chèque ?', 'La réglementation ne fixe pas de montant maximal pour émettre un chèque. Le compte doit en revanche contenir la somme au moment de l’encaissement, sinon le chèque est sans provision.'],
        ['Qu’est-ce qu’un chèque en blanc ?', 'Un chèque signé dont le montant, et souvent le bénéficiaire, n’ont pas été remplis. Quiconque le détient peut le compléter : ne le remettez pas. Au sens figuré, « donner un chèque en blanc » veut dire donner carte blanche.'],
        ['Que faire en cas d’erreur sur un chèque ?', 'Le plus prudent est de ne pas l’utiliser et de remplir un autre chèque : un chèque raturé peut être refusé. Détruisez le chèque abîmé plutôt que de le laisser traîner.'],
    ];
    $jsonLd = json_encode(['@context' => 'https://schema.org', '@graph' => [
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => url('/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Logiciel devis facture gratuit', 'item' => route('seo.logiciel-devis-facture')],
                ['@type' => 'ListItem', 'position' => 3, 'name' => 'Remplir un chèque', 'item' => $url],
            ],
        ],
        [
            '@type' => 'WebApplication',
            'name' => 'Remplir un chèque : montant en lettres',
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
    $input = 'mt-1 w-full min-w-0 h-11 rounded-lg border border-zinc-300 bg-white px-3 text-zinc-900';
    $wrap = 'my-6 overflow-x-auto rounded-xl border border-zinc-200 bg-white';
    $th = 'text-start font-semibold px-3 py-3';
    $td = 'px-3 py-3 align-top';
    $n = 'inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-zinc-900 text-[11px] font-bold leading-none text-amber-300';
    $ink = 'font-serif italic text-zinc-900';
@endphp
@component('layouts.public', [
    'title' => 'Comment remplir un chèque : exemple et montant en lettres',
    'description' => 'Comment remplir un chèque pas à pas : les 6 mentions, un exemple, le montant en lettres écrit pour vous et les erreurs à éviter. Gratuit, sans inscription.',
    'canonical' => $url,
    'jsonLd' => $jsonLd,
])
<div>
    <script>
(function () {
    var U = ['zéro', 'un', 'deux', 'trois', 'quatre', 'cinq', 'six', 'sept', 'huit', 'neuf', 'dix', 'onze', 'douze', 'treize', 'quatorze', 'quinze', 'seize'];
    var T = ['', '', 'vingt', 'trente', 'quarante', 'cinquante', 'soixante'];

    function sous20(n) {
        return n < 17 ? U[n] : 'dix-' + U[n - 10];
    }

    function sous100(n, pluriel) {
        if (n < 20) { return sous20(n); }
        var d = Math.floor(n / 10), u = n % 10;
        if (d === 7) { return u === 1 ? 'soixante-et-onze' : 'soixante-' + sous20(10 + u); }
        if (d === 9) { return 'quatre-vingt-' + sous20(10 + u); }
        if (d === 8) { return u === 0 ? (pluriel ? 'quatre-vingts' : 'quatre-vingt') : 'quatre-vingt-' + U[u]; }
        return T[d] + (u === 0 ? '' : u === 1 ? '-et-un' : '-' + U[u]);
    }

    // pluriel: « cents » and « quatre-vingts » take an s only when nothing follows, or when a noun (million, milliard) follows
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

    // « 1250,5 », « 1 250.50 », « 1250 » -> { euros, cents } or null
    function lire(texte) {
        var t = String(texte || '').replace(/[\s\u00a0\u202f€]/g, '').replace(',', '.');
        if (!/^\d{1,12}(\.\d{1,2})?$/.test(t)) { return null; }
        var p = t.split('.');
        var c = p[1] ? parseInt((p[1] + '0').slice(0, 2), 10) : 0;
        return { euros: parseInt(p[0], 10), cents: c };
    }

    function enLettres(m) {
        var e = m.euros, unite = e > 1 ? 'euros' : 'euro';
        if (e >= 1e6 && e % 1e6 === 0) { unite = 'd’' + unite; }
        var s = nombre(e) + ' ' + unite;
        if (m.cents) { s += ' et ' + nombre(m.cents) + ' ' + (m.cents > 1 ? 'centimes' : 'centime'); }
        return s;
    }

    function grouper(n) {
        return String(n).replace(/\B(?=(\d{3})+(?!\d))/g, '\u202f');
    }

    function enChiffres(m) {
        return grouper(m.euros) + ',' + (m.cents < 10 ? '0' : '') + m.cents;
    }

    function aujourdhui() {
        var d = new Date(), z = function (x) { return (x < 10 ? '0' : '') + x; };
        return d.getFullYear() + '-' + z(d.getMonth() + 1) + '-' + z(d.getDate());
    }

    if (typeof window !== "undefined") { window.stkChequeApp = function () {
        return {
            montant: '1250,50',
            ordre: 'Garage Martin',
            lieu: 'Lyon',
            date: aujourdhui(),
            copie: false,
            get m() { return lire(this.montant); },
            get lettres() { return this.m ? enLettres(this.m) : ''; },
            get chiffres() { return this.m ? enChiffres(this.m) : ''; },
            get jour() {
                var p = String(this.date || '').split('-');
                return p.length === 3 && p[0].length === 4 ? p[2] + '/' + p[1] + '/' + p[0] : '';
            },
            copier: function () {
                var self = this;
                if (!this.lettres || !navigator.clipboard) { return; }
                navigator.clipboard.writeText(this.lettres).then(function () {
                    self.copie = true;
                    setTimeout(function () { self.copie = false; }, 1800);
                });
            }
        };
    }; }

    if (typeof module !== 'undefined') { module.exports = { nombre: nombre, lire: lire, enLettres: enLettres, enChiffres: enChiffres }; }
})();
    </script>

    <section class="bg-zinc-900 text-white">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 pt-10 pb-14">
            <nav aria-label="Fil d’Ariane" class="text-xs text-zinc-400">
                <a href="{{ url('/') }}" class="hover:text-white">Accueil</a> <span aria-hidden="true">/</span>
                <a href="{{ route('seo.logiciel-devis-facture') }}" class="hover:text-white">Logiciel devis facture gratuit</a> <span aria-hidden="true">/</span>
                <span class="text-zinc-300">Remplir un chèque</span>
            </nav>
            <p class="mt-8 text-sm font-semibold text-amber-300">Gratuit · sans inscription · montant en lettres automatique</p>
            <h1 class="mt-3 text-4xl sm:text-5xl font-extrabold tracking-tight leading-[1.05]">Comment remplir un chèque : <span class="text-amber-300">exemple pas à pas</span></h1>
            <p class="mt-5 text-lg text-zinc-300 leading-relaxed">Un chèque se remplit en <strong class="text-white">six endroits</strong> : montant en chiffres, montant en lettres, bénéficiaire, lieu, date et signature. Tapez vos informations ci-dessous : le chèque se remplit sous vos yeux et le montant s’écrit en lettres.</p>
        </div>
    </section>

    <section id="exemple" class="max-w-3xl mx-auto px-4 sm:px-6 pt-10 scroll-mt-24" x-data="stkChequeApp()">
        <div class="rounded-2xl border border-zinc-200 bg-white p-4 sm:p-8 shadow-lg">
            <h2 class="text-xl font-bold text-zinc-900">Remplir un chèque en ligne</h2>
            <p class="mt-1 text-sm text-zinc-500">Un exemple est déjà rempli. Changez les informations : le chèque et le montant en lettres suivent.</p>

            <div class="mt-5 grid grid-cols-2 gap-3 text-sm font-semibold text-zinc-700">
                <label class="block">Montant (€)<input type="text" inputmode="decimal" x-model="montant" class="{{ $input }}" :class="m ? '' : 'border-red-400'" autocomplete="off"></label>
                <label class="block">À l’ordre de<input type="text" x-model="ordre" maxlength="60" class="{{ $input }}" autocomplete="off"></label>
                <label class="block">Fait à<input type="text" x-model="lieu" maxlength="40" class="{{ $input }}" autocomplete="off"></label>
                <label class="block">Date<input type="date" x-model="date" class="{{ $input }}"></label>
            </div>
            <p class="mt-2 text-sm font-semibold text-red-600" x-show="!m" x-cloak>Entrez un montant en chiffres, par exemple 1250,50.</p>

            <div class="mt-6 rounded-lg border border-zinc-300 bg-[#fdfcf6] p-3 sm:p-5" role="img" aria-label="Exemple de chèque rempli : montant en chiffres, montant en lettres, bénéficiaire, lieu, date et signature">
                <div class="flex items-start justify-between gap-3 text-[10px] sm:text-xs uppercase tracking-wide text-zinc-400">
                    <span>Votre banque</span><span>Chèque</span>
                </div>
                <div class="mt-3 flex items-start gap-2">
                    <span class="{{ $n }} mt-1">2</span>
                    <div class="min-w-0 flex-1">
                        <p class="text-[10px] sm:text-xs text-zinc-500">Payez contre ce chèque</p>
                        <p class="{{ $ink }} min-h-[2.75rem] break-words border-b border-dotted border-zinc-400 text-sm sm:text-lg leading-snug" x-text="lettres">mille deux cent cinquante euros et cinquante centimes</p>
                    </div>
                </div>
                <div class="mt-3 flex items-end gap-3">
                    <div class="flex min-w-0 flex-1 items-start gap-2">
                        <span class="{{ $n }} mt-1">3</span>
                        <div class="min-w-0 flex-1">
                            <p class="text-[10px] sm:text-xs text-zinc-500">à l’ordre de</p>
                            <p class="{{ $ink }} min-h-[1.75rem] truncate border-b border-dotted border-zinc-400 text-sm sm:text-lg" x-text="ordre">Garage Martin</p>
                        </div>
                    </div>
                    <div class="flex shrink-0 items-center gap-2">
                        <span class="{{ $n }}">1</span>
                        <p class="{{ $ink }} min-w-[6.5rem] rounded border border-zinc-400 bg-white px-2 py-1 text-end text-sm sm:text-lg"><span x-text="chiffres ? chiffres + ' €' : '—'">1 250,50 €</span></p>
                    </div>
                </div>
                <div class="mt-5 flex items-end justify-between gap-3">
                    <div class="min-w-0 text-sm sm:text-base text-zinc-600">
                        <p class="flex flex-wrap items-center gap-x-1.5 gap-y-1">
                            <span>Fait à</span><span class="{{ $n }}">4</span><span class="{{ $ink }} font-semibold" x-text="lieu || '…'">Lyon</span>
                            <span>, le</span><span class="{{ $n }}">5</span><span class="{{ $ink }} font-semibold" x-text="jour || '…'">10/12/2026</span>
                        </p>
                    </div>
                    <div class="flex w-36 shrink-0 items-end gap-2 sm:w-44">
                        <span class="{{ $n }} mb-1">6</span>
                        <div class="h-12 flex-1 border-b border-zinc-400"><span class="text-[10px] text-zinc-400">Signature</span></div>
                    </div>
                </div>
            </div>

            <div class="mt-5 rounded-xl bg-[#ffcc00] p-4 text-zinc-900" aria-live="polite">
                <p class="text-sm font-bold">Montant en lettres</p>
                <p class="mt-1 text-lg font-extrabold leading-snug break-words" x-text="lettres || '—'">mille deux cent cinquante euros et cinquante centimes</p>
                <button type="button" @click="copier()" :disabled="!lettres" class="mt-3 h-10 px-4 rounded-lg bg-zinc-900 text-sm font-semibold text-white disabled:opacity-40">
                    <span x-text="copie ? 'Copié' : 'Copier le montant en lettres'">Copier le montant en lettres</span>
                </button>
            </div>
            <p class="mt-3 text-sm text-zinc-500">Ceci est une illustration : elle ne remplace pas votre chèque. Vos informations restent dans votre navigateur.</p>
        </div>
    </section>

    <article class="max-w-3xl mx-auto px-4 sm:px-6 py-12 text-[17px] leading-[1.85] text-zinc-700">

        <h2 id="mentions" class="mt-4 mb-5 text-2xl sm:text-3xl font-bold tracking-tight leading-tight text-zinc-900 scroll-mt-24">Remplir un chèque : les six éléments à écrire</h2>
        <p class="mb-5">Votre banque imprime déjà son nom, son adresse, la référence de votre compte et votre nom. Il reste à compléter, dans cet ordre (les numéros sont ceux du chèque ci-dessus) :</p>
        <ol class="mb-6 space-y-4">
            <li class="flex gap-3"><span class="{{ $n }} mt-2">1</span><span><strong class="text-zinc-900">Le montant en chiffres</strong>, dans la case prévue, avec les centimes : <em>1 250,50</em>.</span></li>
            <li class="flex gap-3"><span class="{{ $n }} mt-2">2</span><span><strong class="text-zinc-900">Le montant en lettres</strong>, sur la ligne qui suit « Payez contre ce chèque » : <em>mille deux cent cinquante euros et cinquante centimes</em>.</span></li>
            <li class="flex gap-3"><span class="{{ $n }} mt-2">3</span><span><strong class="text-zinc-900">Le bénéficiaire</strong> après « à l’ordre de » : le nom de la personne ou de l’entreprise qui sera payée, <a href="{{ $sp }}" class="{{ $a }}" rel="noopener" target="_blank">lisible</a>.</span></li>
            <li class="flex gap-3"><span class="{{ $n }} mt-2">4</span><span><strong class="text-zinc-900">Le lieu</strong> où vous rédigez le chèque : « Fait à Lyon ».</span></li>
            <li class="flex gap-3"><span class="{{ $n }} mt-2">5</span><span><strong class="text-zinc-900">La date</strong> du jour où vous le rédigez.</span></li>
            <li class="flex gap-3"><span class="{{ $n }} mt-2">6</span><span><strong class="text-zinc-900">Votre signature</strong>, <a href="{{ $sp }}" class="{{ $a }}" rel="noopener" target="_blank">conforme au modèle</a> que la banque connaît.</span></li>
        </ol>
        <div class="{{ $box }}"><strong class="text-zinc-900">Pour le bénéficiaire :</strong> un chèque barré d’avance ne se transmet pas à un tiers. Pour l’encaisser, il faut <a href="{{ $sp2 }}" class="{{ $a }}" rel="noopener" target="_blank">le signer au dos et le remettre à la banque</a>.</div>

        <h2 id="lettres" class="{{ $h2 }}">Écrire le montant en lettres</h2>
        <p class="mb-5">Par précaution, pour éviter les rajouts et les fraudes, les banques demandent que la somme soit inscrite <strong class="text-zinc-900">en chiffres et en lettres</strong>. En cas de désaccord entre les deux, <a href="{{ $sp }}" class="{{ $a }}" rel="noopener" target="_blank">c’est la somme en lettres qui est retenue</a> : vérifiez-la avec soin.</p>
        <p class="mb-5">Quelques repères, avec les exemples que produit la calculatrice :</p>
        <div class="{{ $wrap }}">
            <table class="w-full text-[15px]">
                <thead class="bg-zinc-50 text-zinc-500 text-sm"><tr><th class="{{ $th }}">En chiffres</th><th class="{{ $th }}">En lettres</th><th class="{{ $th }}">À retenir</th></tr></thead>
                <tbody class="divide-y divide-zinc-100">
                    <tr><td class="{{ $td }} font-semibold text-zinc-900">21,00 €</td><td class="{{ $td }}">vingt-et-un euros</td><td class="{{ $td }}">« et » et tirets entre les mots</td></tr>
                    <tr><td class="{{ $td }} font-semibold text-zinc-900">80,00 €</td><td class="{{ $td }}">quatre-vingts euros</td><td class="{{ $td }}">« quatre-vingts » : s quand rien ne suit</td></tr>
                    <tr><td class="{{ $td }} font-semibold text-zinc-900">200,00 €</td><td class="{{ $td }}">deux cents euros</td><td class="{{ $td }}">« cents » : s quand rien ne suit</td></tr>
                    <tr><td class="{{ $td }} font-semibold text-zinc-900">280,00 €</td><td class="{{ $td }}">deux cent quatre-vingts euros</td><td class="{{ $td }}">s sur « quatre-vingts », pas sur « cent »</td></tr>
                    <tr><td class="{{ $td }} font-semibold text-zinc-900">2 000,00 €</td><td class="{{ $td }}">deux mille euros</td><td class="{{ $td }}">« mille » ne change jamais</td></tr>
                    <tr><td class="{{ $td }} font-semibold text-zinc-900">1 250,50 €</td><td class="{{ $td }}">mille deux cent cinquante euros et cinquante centimes</td><td class="{{ $td }}">les centimes après « et »</td></tr>
                    <tr><td class="{{ $td }} font-semibold text-zinc-900">0,01 €</td><td class="{{ $td }}">zéro euro et un centime</td><td class="{{ $td }}">« euro » au singulier</td></tr>
                    <tr><td class="{{ $td }} font-semibold text-zinc-900">1 000 000,00 €</td><td class="{{ $td }}">un million d’euros</td><td class="{{ $td }}">« million » est un nom : « d’euros »</td></tr>
                </tbody>
            </table>
        </div>
        <p class="mb-5">La calculatrice écrit les nombres avec des tirets, comme le fait notre logiciel sur ses propres chèques. Il s’agit d’un usage courant de présentation, pas d’une règle de la banque. Pour un nombre hors chèque ou un montant en dirhams : le <a href="{{ route('seo.chiffre-lettre') }}" class="font-semibold text-zinc-900 underline decoration-amber-400 decoration-2 underline-offset-4">convertisseur de chiffre en lettre</a>.</p>

        <h2 id="date-lieu" class="{{ $h2 }}">La date, le lieu et la validité du chèque</h2>
        <p class="mb-5">Le chèque <a href="{{ $sp }}" class="{{ $a }}" rel="noopener" target="_blank">doit préciser le lieu et la date du jour de sa rédaction</a>. Si ces informations manquent ou si vous mettez une fausse date, vous risquez une <strong class="text-zinc-900">amende de 6 % du montant du chèque</strong>, avec un minimum de 0,75 €.</p>
        <p class="mb-5">Un chèque émis est valable <strong class="text-zinc-900">1 an et 8 jours</strong> à partir de la date inscrite dessus. Passé ce délai, le bénéficiaire ne peut plus l’encaisser sur son compte. Il n’existe pas de montant maximal fixé par la réglementation, mais la somme doit se trouver sur votre compte jusqu’à l’encaissement : sans provision, le bénéficiaire ne perçoit rien.</p>

        <h2 id="cheque-en-blanc" class="{{ $h2 }}">Chèque en blanc : pourquoi on n’en remet pas</h2>
        <p class="mb-5">Un chèque en blanc est un chèque <strong class="text-zinc-900">signé mais pas rempli</strong> : montant, et parfois bénéficiaire, restent vides. Celui qui le détient peut y inscrire ce qu’il veut. Si les banques demandent le montant en chiffres et en lettres, c’est justement pour éviter les rajouts et les fraudes.</p>
        <div class="{{ $box }}"><strong class="text-zinc-900">Règle simple :</strong> ne signez le chèque qu’une fois le montant, le bénéficiaire, le lieu et la date remplis. Dans le doute, mieux vaut un virement ou un chèque établi à l’instant devant la personne.</div>
        <p class="mb-5">Si un chèque est perdu ou volé, faites opposition auprès de votre banque. Confirmez-la <a href="{{ $sp3 }}" class="{{ $a }}" rel="noopener" target="_blank">par écrit dans les 48 heures</a>, faute de quoi l’opposition est annulée.</p>

        <h2 id="conseils" class="{{ $h2 }}">Les petits réflexes qui évitent les erreurs</h2>
        <ul class="mb-6 list-disc ps-6 space-y-2">
            <li>Remplissez le chèque en une fois, d’une écriture nette, avec un stylo à encre.</li>
            <li>Commencez à écrire contre le bord gauche de chaque zone et tracez un trait dans l’espace qui reste, pour qu’on ne puisse rien ajouter.</li>
            <li>Relisez le montant en lettres : c’est lui qui compte en cas de différence.</li>
            <li>Notez le bénéficiaire, la date et le montant sur le talon du chéquier : vous garderez une trace.</li>
            <li>Une erreur ? Recommencez sur un autre chèque plutôt que de raturer.</li>
        </ul>
        <p class="mb-5 text-[15px] text-zinc-500">Ces conseils sont des usages courants : aucune page officielle consultée n’en fait une règle.</p>

        <h2 id="stokito" class="{{ $h2 }}">Écrire et imprimer des chèques avec Stokito</h2>
        <p class="mb-5">Si vous remplissez des chèques toutes les semaines (fournisseurs, loyers, salaires), Stokito vous fait gagner du temps. Dans le plan Premium, <strong class="text-zinc-900">un assistant pose une question à la fois</strong> : banque, à l’ordre de, montant, date, lieu. Le chèque se remplit à l’écran, le montant s’écrit en lettres, et vous suivez vos chèques clients et fournisseurs avec vos <a href="{{ route('seo.logiciel-devis-facture') }}" class="{{ $a }}">factures et règlements</a>.</p>
        <p class="mb-5">Pour <strong class="text-zinc-900">imprimer un chèque</strong>, Stokito écrit les textes sur votre propre chéquier. Les positions de départ sont approximatives : la première fois avec une banque, faites un essai sur une feuille blanche, puis ajustez-les une seule fois dans « Réglage ».</p>
        <p class="mb-5"><a href="{{ route('register') }}" class="inline-flex items-center h-12 px-6 rounded-lg bg-[#ffcc00] text-zinc-900 font-semibold hover:bg-[#ffd633]">Créer mon compte gratuit</a></p>

        <h2 id="faq" class="{{ $h2 }}">Questions fréquentes sur le remplissage d’un chèque</h2>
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
        <p class="mt-8 text-sm text-zinc-500">Informations vérifiées en décembre 2026 sur Service-Public (fiches <a href="{{ $sp }}" class="underline" rel="noopener" target="_blank">F2402</a>, <a href="{{ $sp2 }}" class="underline" rel="noopener" target="_blank">F2403</a> et <a href="{{ $sp3 }}" class="underline" rel="noopener" target="_blank">F2409</a>), pour les chèques bancaires français. Cette page ne remplace pas l’avis de votre banque.</p>
    </article>
</div>
@endcomponent
