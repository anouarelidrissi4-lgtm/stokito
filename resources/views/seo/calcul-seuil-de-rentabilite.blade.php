{{-- SEO tool page (FR), 2026-12-14 — Semrush FR cluster « seuil de rentabilité »: seuil de rentabilité 3 600 (KD 44), calcul seuil de rentabilité 1 900 (KD 23),
     calcul du seuil de rentabilité 1 600 (KD 23), seuil de rentabilité calcul 1 600 (KD 18), seuil de rentabilité formule 1 600 (KD 26), calcul de seuil de rentabilité 1 300 (KD 24),
     formule seuil de rentabilité 1 300 (KD 18), calculer seuil de rentabilité 720 (KD 21), définition 260, en quantité 170, en valeur 140, graphique 70, exemple 90, point mort 110.
     Pure accounting arithmetic, no legal claim, so no external source is cited. The calculator runs in the browser only (Alpine). The default figures give the worked example of the page. --}}
@php
    $url = route('seo.seuil');
    $faqs = [
        ['Comment calculer le seuil de rentabilité ?', 'Seuil de rentabilité (en valeur) = charges fixes ÷ taux de marge sur coûts variables. Le taux de marge sur coûts variables est (chiffre d’affaires − charges variables) ÷ chiffre d’affaires. Avec 3 000 € de charges fixes et 40 % de taux : 3 000 ÷ 0,40 = 7 500 € de chiffre d’affaires.'],
        ['Comment calculer le seuil de rentabilité en quantité ?', 'Seuil en quantité = charges fixes ÷ marge sur coût variable unitaire, arrondi à l’unité supérieure. Pour 3 000 € de charges fixes, un prix de vente de 25 € et un coût variable de 15 € : 3 000 ÷ 10 = 300 unités.'],
        ['Quelle différence entre seuil de rentabilité et point mort ?', 'Le seuil de rentabilité est un montant de chiffre d’affaires (ou une quantité) : celui où le résultat est nul. Le point mort est souvent utilisé pour la date à laquelle ce seuil est atteint dans l’année ou dans le mois. Certains auteurs emploient les deux mots comme synonymes.'],
        ['Qu’est-ce qu’une charge fixe, qu’est-ce qu’une charge variable ?', 'Une charge fixe ne change pas avec le volume des ventes sur la période (loyer, assurance, abonnements, salaires fixes). Une charge variable évolue avec les ventes (achat des marchandises, matières, emballage, commissions). Une charge mixte se sépare en une part fixe et une part variable.'],
        ['Le seuil de rentabilité est-il mon bénéfice ?', 'Non. C’est le niveau de ventes où vous ne gagnez ni ne perdez rien. Au-dessus, chaque euro de marge sur coûts variables devient du résultat ; en dessous, vous perdez de l’argent.'],
        ['Comment calculer le seuil avec plusieurs produits ?', 'Prenez le chiffre d’affaires total et les charges variables totales de la période : le taux de marge sur coûts variables obtenu est une moyenne pondérée par votre mix de ventes. Utilisez l’onglet « J’ai mon chiffre d’affaires et mes charges variables ». Si le mix change, le seuil change.'],
        ['Que faire si le calculateur dit que le seuil n’existe pas ?', 'Cela veut dire que le prix de vente est inférieur ou égal au coût variable (ou que les charges variables dépassent le chiffre d’affaires) : chaque vente supplémentaire augmente la perte. Il faut augmenter le prix ou baisser le coût variable avant de parler de seuil.'],
        ['Ce calculateur est-il gratuit ?', 'Oui, sans inscription et sans limite. Les calculs se font dans votre navigateur : ce que vous saisissez n’est pas envoyé à notre serveur.'],
    ];
    $jsonLd = json_encode(['@context' => 'https://schema.org', '@graph' => [
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => url('/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Calcul du seuil de rentabilité', 'item' => $url],
            ],
        ],
        [
            '@type' => 'WebApplication',
            'name' => 'Calculateur de seuil de rentabilité',
            'url' => $url,
            'applicationCategory' => 'BusinessApplication',
            'operatingSystem' => 'Tous (navigateur web)',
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
    $code = 'block mb-5 overflow-x-auto rounded-lg border border-zinc-200 bg-white px-4 py-3 text-sm';
    $input = 'mt-1 w-full min-w-0 h-11 rounded-lg border border-zinc-300 bg-white px-3 text-zinc-900';
    $tab = 'h-11 px-5 rounded-lg border border-zinc-300 font-semibold';
    $card = 'rounded-xl border border-zinc-200 p-4 text-zinc-900';
@endphp
@component('layouts.public', [
    'title' => 'Calcul du seuil de rentabilité : calculateur, formule et exemple',
    'description' => 'Calculateur de seuil de rentabilité gratuit : en valeur, en quantité et point mort en jours, avec le graphique, les formules et un exemple chiffré.',
    'canonical' => $url,
    'jsonLd' => $jsonLd,
])
<div>
    <script>
(function () {
    /* Seuil de rentabilité : calcul + graphique dans le navigateur. Rien n'est envoyé au serveur. */

    /* "1 250,5", "1250.50", "25 €" -> nombre >= 0, ou null (vide ou invalide) */
    function num(texte) {
        var t = String(texte == null ? '' : texte).replace(/[\s  €]/g, '').replace(',', '.');
        if (!/^\d{1,12}(\.\d{1,4})?$/.test(t)) { return null; }
        return parseFloat(t);
    }

    function arrondi(x) { return Math.round(x * 1e6) / 1e6; }
    function haut(x) { return Math.ceil(arrondi(x)); }

    var JOURS = { an: 365, mois: 30 };

    /* s: { mode: 'produit' | 'ca', periode: 'an' | 'mois', cf, pv, cvu, qte, ca, cv } (texts) -> result */
    function calcul(s) {
        var r = { ok: false, erreur: '' };
        var cf = num(s.cf);
        if (cf === null) { r.erreur = 'Indiquez vos charges fixes de la période (0 si aucune).'; return r; }
        var taux, ca = null, mu = null;
        if (s.mode === 'ca') {
            ca = num(s.ca);
            var cv = num(s.cv);
            if (ca === null || ca === 0) { r.erreur = 'Indiquez le chiffre d’affaires de la période.'; return r; }
            if (cv === null) { r.erreur = 'Indiquez vos charges variables de la période (0 si aucune).'; return r; }
            if (cv >= ca) { r.erreur = 'Les charges variables dépassent le chiffre d’affaires : chaque vente creuse la perte, le seuil de rentabilité n’existe pas.'; return r; }
            taux = (ca - cv) / ca;
            r.cv = cv;
        } else {
            var pv = num(s.pv), cvu = num(s.cvu), qte = String(s.qte || '').trim() === '' ? null : num(s.qte);
            if (pv === null || pv === 0) { r.erreur = 'Indiquez le prix de vente unitaire HT.'; return r; }
            if (cvu === null) { r.erreur = 'Indiquez le coût variable unitaire (0 si aucun).'; return r; }
            if (qte === null && String(s.qte || '').trim() !== '') { r.erreur = 'La quantité prévue doit être un nombre (ou laissez vide).'; return r; }
            if (cvu >= pv) { r.erreur = 'Le prix de vente doit dépasser le coût variable unitaire : sinon chaque vente creuse la perte et le seuil n’existe pas.'; return r; }
            mu = pv - cvu;
            taux = mu / pv;
            r.pv = pv;
            r.cvu = cvu;
            r.margeUnitaire = mu;
            r.seuilQte = haut(cf / mu);
            if (qte !== null && qte > 0) { ca = qte * pv; r.qte = qte; }
        }
        r.ok = true;
        r.cf = cf;
        r.taux = taux;
        r.seuilVal = cf / taux;
        r.ca = ca;
        if (ca !== null) {
            r.margeCV = ca * taux;
            r.resultat = ca * taux - cf;
            r.securite = ca - r.seuilVal;
            r.indice = (ca - r.seuilVal) / ca;
            var jp = JOURS[s.periode] || JOURS.an;
            r.jp = jp;
            r.atteint = r.seuilVal <= ca + 1e-9;
            r.jours = r.atteint ? haut(r.seuilVal / ca * jp) : null;
        }
        return r;
    }

    function fmt(n, dec) {
        var p = Math.abs(n).toFixed(dec).split('.');
        var ent = p[0].replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
        return (n < 0 && Number(Math.abs(n).toFixed(dec)) !== 0 ? '−' : '') + ent + (p[1] ? ',' + p[1] : '');
    }
    function eur(n) { return isFinite(n) ? fmt(n, 2) + ' €' : '—'; }
    function pct(n) { return isFinite(n) ? fmt(n * 100, 2) + ' %' : '—'; }

    /* geometry of the chart: recettes (y = x) against total costs (y = cf + (1 - taux) x), x = chiffre d'affaires */
    function graphique(r) {
        if (!r || !r.ok) { return null; }
        var W = 640, H = 340, L = 56, Rr = 20, T = 20, B = 44;
        var xmax = Math.max(r.seuilVal * 1.8, (r.ca || 0) * 1.15, 1);
        var cout = function (x) { return r.cf + (1 - r.taux) * x; };
        var ymax = Math.max(xmax, cout(xmax), 1);
        var X = function (x) { return arrondi(L + (x / xmax) * (W - L - Rr)); };
        var Y = function (y) { return arrondi(H - B - (y / ymax) * (H - T - B)); };
        var o = {
            W: W, H: H, L: L, B: B, base: H - B,
            recettes: 'M' + X(0) + ' ' + Y(0) + ' L' + X(xmax) + ' ' + Y(xmax),
            couts: 'M' + X(0) + ' ' + Y(cout(0)) + ' L' + X(xmax) + ' ' + Y(cout(xmax)),
            fixes: 'M' + X(0) + ' ' + Y(r.cf) + ' L' + X(xmax) + ' ' + Y(r.cf),
            px: X(r.seuilVal), py: Y(r.seuilVal),
            xmax: xmax, ymax: ymax
        };
        o.versX = 'M' + o.px + ' ' + o.py + ' L' + o.px + ' ' + (H - B);
        o.perte = 'M' + X(0) + ' ' + Y(0) + ' L' + o.px + ' ' + o.py + ' L' + X(0) + ' ' + Y(r.cf) + ' Z';
        o.benefice = 'M' + o.px + ' ' + o.py + ' L' + X(xmax) + ' ' + Y(xmax) + ' L' + X(xmax) + ' ' + Y(cout(xmax)) + ' Z';
        if (r.ca !== null && r.ca !== undefined) { o.cx = X(r.ca); }
        return o;
    }

    /* placeholder while the form is invalid (the chart is hidden then, but its bindings still run) */
    var VIDE = { W: 640, H: 340, L: 56, B: 44, base: 296, recettes: '', couts: '', fixes: '', versX: '', perte: '', benefice: '', px: 0, py: 0, xmax: 0, ymax: 0 };

    if (typeof window !== 'undefined') {
        window.stkSeuilApp = function () {
            return {
                mode: 'produit', periode: 'mois',
                cf: '3000', pv: '25', cvu: '15', qte: '400', ca: '10000', cv: '6000',
                get r() { return calcul({ mode: this.mode, periode: this.periode, cf: this.cf, pv: this.pv, cvu: this.cvu, qte: this.qte, ca: this.ca, cv: this.cv }); },
                get g() { return graphique(this.r) || VIDE; },
                eur: eur, pct: pct,
                entier: function (n) { return isFinite(n) ? fmt(n, 0) : '—'; },
                get labelPeriode() { return this.periode === 'an' ? 'l’année' : 'le mois'; },
                get pointMort() {
                    var r = this.r;
                    if (!r.ok || r.ca === null || r.ca === undefined) { return '—'; }
                    if (!r.atteint) { return 'Non atteint'; }
                    return r.jours === 0 ? 'Dès le 1er jour' : 'Après ' + fmt(r.jours, 0) + ' jour' + (r.jours > 1 ? 's' : '');
                },
                get pointMortDetail() {
                    var r = this.r;
                    if (!r.ok || r.ca === null || r.ca === undefined) { return 'Renseignez le chiffre d’affaires prévu pour le connaître.'; }
                    if (!r.atteint) { return 'Il manque ' + eur(r.seuilVal - r.ca) + ' de chiffre d’affaires.'; }
                    return 'Sur ' + (r.jp === 365 ? 'une année de 365 jours' : 'un mois de 30 jours') + ', ventes réparties régulièrement.';
                }
            };
        };
    }

    if (typeof module !== 'undefined') { module.exports = { num: num, calcul: calcul, graphique: graphique, fmt: fmt, eur: eur, pct: pct }; }
})();
    </script>

    <section class="bg-zinc-900 text-white">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 pt-10 pb-14">
            <nav aria-label="Fil d’Ariane" class="text-xs text-zinc-400">
                <a href="{{ url('/') }}" class="hover:text-white">Accueil</a> <span aria-hidden="true">/</span> <span class="text-zinc-300">Calcul du seuil de rentabilité</span>
            </nav>
            <p class="mt-8 text-sm font-semibold text-amber-300">Gratuit · sans inscription · avec graphique</p>
            <h1 class="mt-3 text-4xl sm:text-5xl font-extrabold tracking-tight leading-[1.05]">Calcul du seuil de rentabilité : <span class="text-amber-300">calculateur gratuit</span></h1>
            <p class="mt-5 text-lg text-zinc-300 leading-relaxed">Le seuil de rentabilité est le <strong class="text-white">chiffre d’affaires à partir duquel vous ne perdez plus d’argent</strong>. Entrez vos charges fixes et votre marge : vous obtenez le seuil en valeur, en quantité, le point mort et le graphique.</p>
        </div>
    </section>

    <section id="calculateur" class="max-w-3xl mx-auto px-4 sm:px-6 pt-10 scroll-mt-24" x-data="stkSeuilApp()">
        <div class="rounded-2xl border border-zinc-200 bg-white p-4 sm:p-8 shadow-lg">
            <h2 class="text-xl font-bold text-zinc-900">Calculateur de seuil de rentabilité</h2>
            <div class="mt-4 flex flex-wrap gap-3" role="group" aria-label="Type de calcul">
                <button type="button" @click="mode = 'produit'" :class="mode === 'produit' ? 'bg-zinc-900 text-white' : 'bg-white text-zinc-900'" class="{{ $tab }}">Je connais mon prix et mon coût</button>
                <button type="button" @click="mode = 'ca'" :class="mode === 'ca' ? 'bg-zinc-900 text-white' : 'bg-white text-zinc-900'" class="{{ $tab }}">J’ai mon chiffre d’affaires et mes charges variables</button>
            </div>

            <div class="mt-6 grid sm:grid-cols-2 gap-4 text-sm font-semibold text-zinc-700">
                <label class="block">Période du calcul
                    <select x-model="periode" class="{{ $input }}">
                        <option value="mois">Un mois</option>
                        <option value="an">Une année</option>
                    </select>
                </label>
                <label class="block">Charges fixes de la période (€)<input id="s-cf" type="text" inputmode="decimal" x-model="cf" autocomplete="off" class="{{ $input }}"></label>

                <template x-if="mode === 'produit'">
                    <div class="contents">
                        <label class="block">Prix de vente unitaire HT (€)<input type="text" inputmode="decimal" x-model="pv" autocomplete="off" class="{{ $input }}"></label>
                        <label class="block">Coût variable unitaire (€)<input type="text" inputmode="decimal" x-model="cvu" autocomplete="off" class="{{ $input }}"></label>
                        <label class="block sm:col-span-2 sm:max-w-xs">Quantité prévue sur la période <span class="font-normal text-zinc-500">(facultatif)</span><input type="text" inputmode="numeric" x-model="qte" autocomplete="off" class="{{ $input }}"></label>
                    </div>
                </template>
                <template x-if="mode === 'ca'">
                    <div class="contents">
                        <label class="block">Chiffre d’affaires HT de la période (€)<input type="text" inputmode="decimal" x-model="ca" autocomplete="off" class="{{ $input }}"></label>
                        <label class="block">Charges variables de la période (€)<input type="text" inputmode="decimal" x-model="cv" autocomplete="off" class="{{ $input }}"></label>
                    </div>
                </template>
            </div>
            <p class="mt-3 text-sm text-zinc-500">Montants hors taxes. Les charges variables sont celles qui augmentent avec les ventes (achat des marchandises, emballage, commissions).</p>

            <p class="mt-5 rounded-lg border-l-4 border-red-400 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700" x-show="!r.ok" x-text="r.erreur" role="alert"></p>

            <div x-show="r.ok" x-cloak>
                <div class="mt-6 grid sm:grid-cols-3 gap-4" aria-live="polite">
                    <div class="rounded-xl bg-[#ffcc00] p-4 text-zinc-900 sm:col-span-2"><p class="text-sm font-semibold">Seuil de rentabilité en valeur</p><p class="text-3xl font-extrabold" data-r="seuil" x-text="eur(r.seuilVal)">7 500,00 €</p><p class="mt-1 text-sm">de chiffre d’affaires HT sur <span x-text="labelPeriode">le mois</span></p></div>
                    <div class="rounded-xl bg-zinc-900 p-4 text-white" x-show="mode === 'produit'"><p class="text-sm font-semibold">Seuil en quantité</p><p class="text-3xl font-extrabold" data-r="qte" x-text="entier(r.seuilQte)">300</p><p class="mt-1 text-sm text-zinc-300">unités vendues</p></div>
                    <div class="rounded-xl bg-zinc-900 p-4 text-white" x-show="mode === 'ca'"><p class="text-sm font-semibold">Taux de marge sur coûts variables</p><p class="text-3xl font-extrabold" data-r="taux2" x-text="pct(r.taux)">40,00 %</p></div>
                    <div class="{{ $card }}" x-show="mode === 'produit'"><p class="text-sm font-semibold">Marge unitaire</p><p class="text-2xl font-extrabold" data-r="mu" x-text="eur(r.margeUnitaire)">10,00 €</p></div>
                    <div class="{{ $card }}" x-show="mode === 'produit'"><p class="text-sm font-semibold">Taux de marge sur coûts variables</p><p class="text-2xl font-extrabold" data-r="taux" x-text="pct(r.taux)">40,00 %</p></div>
                    <div class="{{ $card }}"><p class="text-sm font-semibold">Point mort</p><p class="text-2xl font-extrabold" data-r="pm" x-text="pointMort">Après 23 jours</p><p class="mt-1 text-xs text-zinc-500" x-text="pointMortDetail"></p></div>
                    <div class="{{ $card }}" x-show="r.ca !== null && r.ca !== undefined"><p class="text-sm font-semibold">Marge de sécurité</p><p class="text-2xl font-extrabold" data-r="sec" x-text="eur(r.securite)">2 500,00 €</p><p class="mt-1 text-xs text-zinc-500" x-text="'Indice de sécurité : ' + pct(r.indice)"></p></div>
                    <div class="{{ $card }}" x-show="r.ca !== null && r.ca !== undefined"><p class="text-sm font-semibold">Résultat prévu</p><p class="text-2xl font-extrabold" data-r="res" x-text="eur(r.resultat)">1 000,00 €</p><p class="mt-1 text-xs text-zinc-500">Marge sur coûts variables − charges fixes.</p></div>
                </div>

                <div class="mt-6" x-show="r.ok">
                    <p class="text-sm font-bold text-zinc-900">Graphique du seuil de rentabilité</p>
                    <svg viewBox="0 0 640 340" class="mt-2 w-full h-auto rounded-xl border border-zinc-200 bg-white" role="img" aria-label="Graphique : les recettes et les coûts totaux se croisent au seuil de rentabilité. À gauche du croisement, c’est la zone de perte ; à droite, la zone de bénéfice.">
                        <g>
                                <path :d="g.perte" fill="#fde2e2" opacity="0.7"></path>
                                <path :d="g.benefice" fill="#fff3bf" opacity="0.9"></path>
                                <line :x1="g.L" :y1="g.base" :x2="g.W - 20" :y2="g.base" stroke="#71717a" stroke-width="1"></line>
                                <line :x1="g.L" y1="20" :x2="g.L" :y2="g.base" stroke="#71717a" stroke-width="1"></line>
                                <path :d="g.fixes" fill="none" stroke="#a1a1aa" stroke-width="1.5" stroke-dasharray="5 4"></path>
                                <path :d="g.couts" fill="none" stroke="#b45309" stroke-width="3"></path>
                                <path :d="g.recettes" fill="none" stroke="#18181b" stroke-width="3"></path>
                                <path :d="g.versX" fill="none" stroke="#18181b" stroke-width="1" stroke-dasharray="3 3"></path>
                                <circle :cx="g.px" :cy="g.py" r="7" fill="#ffcc00" stroke="#18181b" stroke-width="2"></circle>
                                <text :x="Math.min(g.px + 14, g.W - 190)" :y="Math.min(g.py + 30, g.base - 8)" font-size="14" font-weight="700" fill="#18181b" stroke="#fff" stroke-width="4" paint-order="stroke" x-text="'Seuil : ' + eur(r.seuilVal)"></text>
                                <text :x="g.L" :y="g.H - 14" font-size="12" fill="#52525b">0 €</text>
                                <text :x="g.W - 20" :y="g.H - 14" font-size="12" fill="#52525b" text-anchor="end" x-text="'Chiffre d’affaires : ' + eur(g.xmax)"></text>
                                <text x="64" y="16" font-size="12" fill="#52525b">Euros</text>
                        </g>
                    </svg>
                    <ul class="mt-3 flex flex-wrap gap-x-6 gap-y-1 text-sm text-zinc-700">
                        <li><span class="inline-block w-5 h-1 bg-zinc-900 align-middle"></span> Chiffre d’affaires (recettes)</li>
                        <li><span class="inline-block w-5 h-1 align-middle" style="background:#b45309"></span> Coûts totaux (fixes + variables)</li>
                        <li><span class="inline-block w-5 border-t-2 border-dashed border-zinc-400 align-middle"></span> Charges fixes</li>
                    </ul>
                </div>
                <p class="mt-4 text-sm text-zinc-500">Les calculs restent dans votre navigateur. Hypothèses : prix, coûts variables et charges fixes constants sur la période.</p>
            </div>
        </div>
    </section>

    <article class="max-w-3xl mx-auto px-4 sm:px-6 py-12 text-[17px] leading-[1.85] text-zinc-700">

        <h2 id="definition" class="mt-4 mb-5 text-2xl sm:text-3xl font-bold tracking-tight leading-tight text-zinc-900 scroll-mt-24">Définition : qu’est-ce que le seuil de rentabilité ?</h2>
        <p class="mb-5">Le seuil de rentabilité est le <strong class="text-zinc-900">niveau d’activité pour lequel le résultat est nul</strong> : le chiffre d’affaires couvre exactement toutes les charges, fixes et variables. En dessous, l’entreprise perd de l’argent ; au-dessus, elle gagne de l’argent. On l’exprime en euros de chiffre d’affaires (seuil en valeur) ou en nombre d’unités vendues (seuil en quantité).</p>
        <p class="mb-5">Le <strong class="text-zinc-900">point mort</strong> en est proche : c’est souvent la date, dans l’année ou le mois, à laquelle le seuil est atteint. Plus il arrive tôt, plus l’entreprise est à l’aise.</p>

        <h2 id="formule" class="{{ $h2 }}">La formule du seuil de rentabilité</h2>
        <p class="mb-1"><strong class="text-zinc-900">1. Marge sur coûts variables</strong> (appelée aussi marge sur coût variable)</p>
        <code class="{{ $code }}">marge sur coûts variables = chiffre d’affaires − charges variables</code>
        <p class="mb-1"><strong class="text-zinc-900">2. Taux de marge sur coûts variables</strong></p>
        <code class="{{ $code }}">taux = marge sur coûts variables ÷ chiffre d’affaires</code>
        <p class="mb-1"><strong class="text-zinc-900">3. Seuil de rentabilité en valeur</strong></p>
        <code class="{{ $code }}">seuil en valeur = charges fixes ÷ taux de marge sur coûts variables</code>
        <p class="mb-1"><strong class="text-zinc-900">4. Seuil de rentabilité en quantité</strong></p>
        <code class="{{ $code }}">seuil en quantité = charges fixes ÷ (prix de vente unitaire − coût variable unitaire)</code>
        <p class="mb-1"><strong class="text-zinc-900">5. Point mort</strong></p>
        <code class="{{ $code }}">point mort (en jours) = seuil en valeur ÷ chiffre d’affaires de la période × nombre de jours de la période</code>
        <p class="mb-1"><strong class="text-zinc-900">6. Marge de sécurité et indice de sécurité</strong></p>
        <code class="{{ $code }}">marge de sécurité = chiffre d’affaires − seuil · indice de sécurité = marge de sécurité ÷ chiffre d’affaires</code>
        <p class="mb-5 text-[15px] text-zinc-500">Le calculateur compte 365 jours pour une année et 30 jours pour un mois. Certains cours scolaires comptent 360 jours par an : le résultat varie alors de quelques jours.</p>

        <h2 id="exemple" class="{{ $h2 }}">Exemple chiffré de calcul du seuil de rentabilité</h2>
        <p class="mb-5">Une boutique a <strong class="text-zinc-900">3 000 € de charges fixes par mois</strong> (loyer, assurance, abonnements, salaire fixe). Elle vend un article <strong class="text-zinc-900">25 € HT</strong> acheté <strong class="text-zinc-900">15 €</strong> (coût variable), et en vend 400 par mois. Ce sont les valeurs préremplies du calculateur.</p>
        <div class="mb-6 overflow-x-auto rounded-xl border border-zinc-200">
            <table class="w-full min-w-[30rem] text-left text-[15px]">
                <thead class="bg-[#ffcc00] text-zinc-900"><tr><th class="px-4 py-3">Étape</th><th class="px-4 py-3">Calcul</th><th class="px-4 py-3">Résultat</th></tr></thead>
                <tbody class="divide-y divide-zinc-200 bg-white">
                    <tr><td class="px-4 py-3">Marge unitaire</td><td class="px-4 py-3">25 − 15</td><td class="px-4 py-3 font-semibold text-zinc-900">10 €</td></tr>
                    <tr><td class="px-4 py-3">Taux de marge sur coûts variables</td><td class="px-4 py-3">10 ÷ 25</td><td class="px-4 py-3 font-semibold text-zinc-900">40 %</td></tr>
                    <tr><td class="px-4 py-3">Seuil en quantité</td><td class="px-4 py-3">3 000 ÷ 10</td><td class="px-4 py-3 font-semibold text-zinc-900">300 articles</td></tr>
                    <tr><td class="px-4 py-3">Seuil en valeur</td><td class="px-4 py-3">3 000 ÷ 0,40</td><td class="px-4 py-3 font-semibold text-zinc-900">7 500 €</td></tr>
                    <tr><td class="px-4 py-3">Chiffre d’affaires prévu</td><td class="px-4 py-3">400 × 25</td><td class="px-4 py-3 font-semibold text-zinc-900">10 000 €</td></tr>
                    <tr><td class="px-4 py-3">Marge de sécurité</td><td class="px-4 py-3">10 000 − 7 500</td><td class="px-4 py-3 font-semibold text-zinc-900">2 500 € (indice 25 %)</td></tr>
                    <tr><td class="px-4 py-3">Point mort</td><td class="px-4 py-3">7 500 ÷ 10 000 × 30 jours</td><td class="px-4 py-3 font-semibold text-zinc-900">22,5, soit 23 jours</td></tr>
                    <tr><td class="px-4 py-3">Résultat du mois</td><td class="px-4 py-3">10 000 × 40 % − 3 000</td><td class="px-4 py-3 font-semibold text-zinc-900">1 000 €</td></tr>
                </tbody>
            </table>
        </div>
        <p class="mb-5">Lecture : la boutique couvre toutes ses charges à partir de 300 articles vendus. Au-delà, chaque article laisse 10 € de résultat.</p>

        <h2 id="charges" class="{{ $h2 }}">Charges fixes ou charges variables : bien les classer</h2>
        <div class="mb-6 overflow-x-auto rounded-xl border border-zinc-200">
            <table class="w-full min-w-[30rem] text-left text-[15px]">
                <thead class="bg-[#ffcc00] text-zinc-900"><tr><th class="px-4 py-3">Charges fixes</th><th class="px-4 py-3">Charges variables</th></tr></thead>
                <tbody class="divide-y divide-zinc-200 bg-white">
                    <tr><td class="px-4 py-3">Loyer et charges locatives</td><td class="px-4 py-3">Achat des marchandises ou des matières</td></tr>
                    <tr><td class="px-4 py-3">Assurances, abonnements, logiciel</td><td class="px-4 py-3">Emballage, transport lié aux ventes</td></tr>
                    <tr><td class="px-4 py-3">Salaires fixes</td><td class="px-4 py-3">Commissions des vendeurs</td></tr>
                    <tr><td class="px-4 py-3">Amortissement du matériel</td><td class="px-4 py-3">Frais de paiement proportionnels à la vente</td></tr>
                </tbody>
            </table>
        </div>
        <div class="{{ $box }}"><strong class="text-zinc-900">Cotisations proportionnelles au chiffre d’affaires :</strong> si vos cotisations sociales sont un pourcentage de votre chiffre d’affaires (cas du micro-entrepreneur), comptez-les dans les charges variables, pas dans les charges fixes. Le taux de marge sur coûts variables baisse d’autant.</div>
        <p class="mb-5">Une charge mixte, comme une facture d’électricité avec abonnement et consommation, se coupe en deux : l’abonnement en charge fixe, la consommation en charge variable.</p>

        <h2 id="plusieurs" class="{{ $h2 }}">Seuil de rentabilité avec plusieurs produits</h2>
        <p class="mb-5">Quand vous vendez plusieurs produits, chacun a sa marge. Prenez le chiffre d’affaires total et les charges variables totales de la période, puis utilisez l’onglet « J’ai mon chiffre d’affaires et mes charges variables » : le taux obtenu est une moyenne pondérée par vos ventes. Gardez en tête que ce seuil dépend du mix : si vous vendez davantage de produits à faible marge, il monte.</p>

        <h2 id="limites" class="{{ $h2 }}">Les limites du seuil de rentabilité</h2>
        <ul class="mb-6 list-disc ps-6 space-y-2">
            <li>Il suppose un prix de vente et un coût variable <strong class="text-zinc-900">constants</strong> ; une remise ou une hausse de prix d’achat le déplace.</li>
            <li>Les charges fixes sont supposées stables sur la période. Un nouveau loyer ou un recrutement les change.</li>
            <li>Il ne dit pas <strong class="text-zinc-900">quand vous serez payé</strong> : un client qui règle à 60 jours pèse sur la trésorerie même si le seuil est dépassé.</li>
            <li>Il est calculé sur des montants hors taxes.</li>
        </ul>

        <h2 id="stokito" class="{{ $h2 }}">Trouver vos chiffres dans Stokito</h2>
        <p class="mb-5">Pour remplir le calculateur, il faut deux choses : le <strong class="text-zinc-900">prix d’achat et le prix de vente</strong> de vos produits, et votre <strong class="text-zinc-900">chiffre d’affaires du mois</strong>. Dans <a href="{{ url('/') }}" class="{{ $a }}">Stokito</a>, chaque produit garde son prix d’achat et son prix de vente, et le tableau de bord suit le chiffre d’affaires et la marge de vos ventes. Le <a href="{{ route('seo.cump') }}" class="{{ $a }}">coût moyen unitaire pondéré</a> donne un coût d’achat fiable quand vos prix d’achat changent.</p>
        <p class="mb-5">Stokito ne calcule pas le seuil de rentabilité : utilisez cette page avec les chiffres de votre tableau de bord. Pour aller plus loin, voyez aussi le <a href="{{ route('seo.calcul-marge') }}" class="{{ $a }}">calcul de marge</a> et le <a href="{{ route('seo.prix-revient') }}" class="{{ $a }}">calcul du prix de revient</a>.</p>
        <div class="my-8 rounded-2xl bg-zinc-900 text-white p-6 sm:p-8">
            <p class="text-xl font-bold">Suivez vos ventes et votre marge sans tableur</p>
            <p class="mt-2 text-zinc-300">Stokito a un plan gratuit, sans carte bancaire : stock, devis, bons de livraison et {{ \App\Support\Plans::FREE_INVOICES_PER_MONTH }} factures par mois.</p>
            <div class="mt-5 flex flex-wrap gap-3">
                <a href="{{ route('register') }}" class="inline-flex items-center h-11 px-5 rounded-lg bg-[#ffcc00] text-zinc-900 font-semibold">Créer un compte gratuit</a>
                <a href="{{ route('demo.login') }}" class="inline-flex items-center h-11 px-5 rounded-lg border border-white/25 font-semibold hover:bg-white/10">Tester la démo</a>
            </div>
        </div>

        <p class="mb-5">Pour approfondir : <a href="{{ route('blog.show', 'marge-marque-coefficient-prix-de-vente') }}" class="{{ $a }}">taux de marge, taux de marque et coefficient</a>. Voir aussi : <a href="{{ route('blog.show', 'bfr-besoin-en-fonds-de-roulement-commerce-calcul') }}" class="{{ $a }}">BFR d’un commerce</a>.</p>

        <h2 id="faq" class="{{ $h2 }}">Questions fréquentes sur le seuil de rentabilité</h2>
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
        <p class="mt-8 text-sm text-zinc-500">Ce calculateur donne une estimation à partir de vos chiffres ; il ne remplace pas l’avis d’un expert-comptable.</p>
    </article>
</div>
@endcomponent
