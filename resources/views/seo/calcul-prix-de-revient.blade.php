{{-- SEO tool page (FR), 2026-12-14 — Semrush FR head « prix de revient » 2 400 (KD 27) from earlier research; the broad-match CSV of the cluster was requested and is NOT read yet:
     re-check the H2s against it when it arrives (formule, calcul, définition, unitaire, coût de revient).
     Pure management-accounting arithmetic (coût d'achat -> coût de production -> coût de revient), so no legal claim and no external source. Calculator in the browser only (Alpine).
     Default figures give the worked example of the page. --}}
@php
    $url = route('seo.prix-revient');
    $faqs = [
        ['Comment calculer le prix de revient ?', 'Prix de revient = coût d’achat + coûts de production (main-d’œuvre directe et charges indirectes) + coûts de distribution et d’administration. Pour obtenir le prix de revient unitaire, divisez ce total par le nombre d’unités produites ou achetées. Avec 2 300 € de coûts pour 100 unités : 2 300 ÷ 100 = 23 € l’unité.'],
        ['Quelle est la différence entre prix d’achat et prix de revient ?', 'Le prix d’achat est ce que le fournisseur facture. Le prix de revient y ajoute tout ce que le produit vous coûte avant d’être vendu : transport et frais d’approche, main-d’œuvre, part des charges indirectes, emballage, livraison, commissions. Il est donc toujours supérieur ou égal au prix d’achat.'],
        ['Prix de revient et coût de revient, est-ce la même chose ?', 'Dans l’usage courant, oui : les deux mots désignent ce que coûte un produit ou un service une fois toutes les charges rattachées. On parle de coût de revient pour le total, et de prix de revient (ou coût de revient unitaire) pour une unité.'],
        ['Quelle différence entre charges directes et charges indirectes ?', 'Une charge directe se rattache sans calcul à un produit précis (la matière, les heures de fabrication). Une charge indirecte profite à plusieurs produits (loyer de l’atelier, électricité, outillage) : il faut la répartir avec une clé, par exemple le nombre d’unités ou les heures de main-d’œuvre.'],
        ['Comment passer du prix de revient au prix de vente ?', 'Ajoutez votre marge. Avec un taux de marge de 40 % : prix de vente HT = prix de revient × 1,40. Avec un taux de marque de 40 % : prix de vente HT = prix de revient ÷ (1 − 0,40). Le calculateur fait les deux, puis ajoute la TVA.'],
        ['Comment calculer le prix de revient d’un service ?', 'Comptez le temps passé multiplié par un taux horaire (qui inclut vos charges), le matériel consommé, les déplacements et la part de vos charges indirectes. Pensez aussi au temps non facturé : devis, trajets, administratif.'],
        ['La TVA entre-t-elle dans le prix de revient ?', 'Non, calculez en hors taxes : la TVA que vous payez à vos fournisseurs est en principe récupérable si vous êtes assujetti à la TVA. En franchise en base de TVA, elle ne se récupère pas et fait donc partie de vos coûts.'],
        ['Ce calculateur est-il gratuit ?', 'Oui, sans inscription et sans limite. Les calculs se font dans votre navigateur : ce que vous saisissez n’est pas envoyé à notre serveur.'],
    ];
    $jsonLd = json_encode(['@context' => 'https://schema.org', '@graph' => [
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => url('/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Calcul du prix de revient', 'item' => $url],
            ],
        ],
        [
            '@type' => 'WebApplication',
            'name' => 'Calculateur de prix de revient',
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
    'title' => 'Calcul du prix de revient : calculateur, formule et exemple',
    'description' => 'Calculateur de prix de revient gratuit : coût d’achat, coût de production, coût de revient unitaire, puis prix de vente avec votre marge. Formules et exemple.',
    'canonical' => $url,
    'jsonLd' => $jsonLd,
])
<div>
    <script>
(function () {
    /* Prix de revient : coût d'achat -> coût de production -> coût de revient -> prix de vente. Tout se calcule dans le navigateur. */

    /* "1 250,5", "1250.50", "25 €" -> nombre >= 0, ou null (invalide). Vide = null aussi : voir opt(). */
    function num(texte) {
        var t = String(texte == null ? '' : texte).replace(/[\s  €%]/g, '').replace(',', '.');
        if (!/^\d{1,12}(\.\d{1,4})?$/.test(t)) { return null; }
        return parseFloat(t);
    }

    /* optional field: empty means 0, anything else must be a valid number (else NaN) */
    function opt(texte) {
        return String(texte == null ? '' : texte).trim() === '' ? 0 : (num(texte) === null ? NaN : num(texte));
    }

    var CHAMPS = [
        ['achats', 'les achats de marchandises ou de matières'], ['fraisAchat', 'les frais d’achat'], ['heures', 'les heures de main-d’œuvre'],
        ['taux', 'le taux horaire'], ['indirects', 'les charges indirectes'], ['distrib', 'les frais de distribution'], ['admin', 'les frais administratifs']
    ];

    /* s: { qte, achats, fraisAchat, heures, taux, indirects, distrib, admin, cible: 'marge'|'marque'|'prix', pourcent, prixVente, tva } (texts) -> result */
    function calcul(s) {
        var r = { ok: false, erreur: '', parts: [] };
        var qte = num(s.qte);
        if (qte === null || qte <= 0) { r.erreur = 'Indiquez la quantité produite ou achetée (supérieure à 0).'; return r; }
        var v = {};
        for (var i = 0; i < CHAMPS.length; i++) {
            v[CHAMPS[i][0]] = opt(s[CHAMPS[i][0]]);
            if (isNaN(v[CHAMPS[i][0]])) { r.erreur = 'Vérifiez ' + CHAMPS[i][1] + ' : un nombre est attendu (ou laissez vide).'; return r; }
        }
        r.qte = qte;
        r.coutAchat = v.achats + v.fraisAchat;
        r.mod = v.heures * v.taux;
        r.indirects = v.indirects;
        r.coutProduction = r.coutAchat + r.mod + v.indirects;
        r.distrib = v.distrib;
        r.admin = v.admin;
        r.coutRevient = r.coutProduction + v.distrib + v.admin;
        if (r.coutRevient <= 0) { r.erreur = 'Entrez au moins un coût pour calculer le prix de revient.'; return r; }
        r.unitaire = r.coutRevient / qte;
        r.parts = [
            ['Achats', v.achats], ['Frais d’achat', v.fraisAchat], ['Main-d’œuvre', r.mod], ['Charges indirectes', v.indirects], ['Distribution', v.distrib], ['Administration', v.admin]
        ].filter(function (p) { return p[1] > 0; }).map(function (p) { return { nom: p[0], montant: p[1], part: p[1] / r.coutRevient }; });

        var tva = s.tva === '' || s.tva == null ? 20 : num(s.tva);
        if (tva === null) { tva = 20; }
        var pv;
        if (s.cible === 'prix') {
            pv = num(s.prixVente);
            if (pv === null || pv === 0) { r.erreur = 'Indiquez votre prix de vente unitaire HT.'; return r; }
        } else {
            var p = num(s.pourcent);
            if (p === null) { r.erreur = 'Indiquez le taux voulu (par exemple 40).'; return r; }
            if (s.cible === 'marque') {
                if (p >= 100) { r.erreur = 'Un taux de marque doit rester inférieur à 100 %.'; return r; }
                pv = r.unitaire / (1 - p / 100);
            } else {
                pv = r.unitaire * (1 + p / 100);
            }
        }
        r.ok = true;
        r.pvHT = pv;
        r.tva = tva;
        r.pvTTC = pv * (1 + tva / 100);
        r.margeUnitaire = pv - r.unitaire;
        r.tauxMarge = (pv - r.unitaire) / r.unitaire;
        r.tauxMarque = (pv - r.unitaire) / pv;
        r.resultatLot = r.margeUnitaire * qte;
        r.perte = r.margeUnitaire < -1e-9;
        return r;
    }

    function fmt(n, dec) {
        var p = Math.abs(n).toFixed(dec).split('.');
        var ent = p[0].replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
        return (n < 0 && Number(Math.abs(n).toFixed(dec)) !== 0 ? '−' : '') + ent + (p[1] ? ',' + p[1] : '');
    }
    function eur(n) { return isFinite(n) ? fmt(n, 2) + ' €' : '—'; }
    function pct(n) { return isFinite(n) ? fmt(n * 100, 2) + ' %' : '—'; }

    if (typeof window !== 'undefined') {
        window.stkPrixRevientApp = function () {
            return {
                qte: '100', achats: '1200', fraisAchat: '100', heures: '20', taux: '25', indirects: '300', distrib: '150', admin: '50',
                cible: 'marge', pourcent: '40', prixVente: '32', tva: '20',
                get r() {
                    return calcul({ qte: this.qte, achats: this.achats, fraisAchat: this.fraisAchat, heures: this.heures, taux: this.taux, indirects: this.indirects,
                        distrib: this.distrib, admin: this.admin, cible: this.cible, pourcent: this.pourcent, prixVente: this.prixVente, tva: this.tva });
                },
                eur: eur, pct: pct,
                couleur: function (i) { return ['#18181b', '#ffcc00', '#71717a', '#fcd34d', '#d4d4d8', '#52525b'][i % 6]; },
                get libelleTaux() { return this.cible === 'marque' ? 'Taux de marque voulu (%)' : 'Taux de marge voulu (%)'; }
            };
        };
    }

    if (typeof module !== 'undefined') { module.exports = { num: num, opt: opt, calcul: calcul, fmt: fmt, eur: eur, pct: pct }; }
})();
    </script>

    <section class="bg-zinc-900 text-white">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 pt-10 pb-14">
            <nav aria-label="Fil d’Ariane" class="text-xs text-zinc-400">
                <a href="{{ url('/') }}" class="hover:text-white">Accueil</a> <span aria-hidden="true">/</span> <span class="text-zinc-300">Calcul du prix de revient</span>
            </nav>
            <p class="mt-8 text-sm font-semibold text-amber-300">Gratuit · sans inscription · HT et TTC</p>
            <h1 class="mt-3 text-4xl sm:text-5xl font-extrabold tracking-tight leading-[1.05]">Calcul du prix de revient : <span class="text-amber-300">calculateur gratuit</span></h1>
            <p class="mt-5 text-lg text-zinc-300 leading-relaxed">Le prix de revient est <strong class="text-white">ce qu’un produit ou un service vous coûte vraiment</strong> avant d’être vendu. Entrez vos coûts : vous obtenez le prix de revient unitaire, puis le prix de vente qui assure votre marge.</p>
        </div>
    </section>

    <section id="calculateur" class="max-w-3xl mx-auto px-4 sm:px-6 pt-10 scroll-mt-24" x-data="stkPrixRevientApp()">
        <div class="rounded-2xl border border-zinc-200 bg-white p-4 sm:p-8 shadow-lg">
            <h2 class="text-xl font-bold text-zinc-900">Calculateur de prix de revient</h2>
            <p class="mt-1 text-sm text-zinc-500">Calculez sur un lot : toutes les valeurs sont hors taxes et pour la même quantité. Les champs vides comptent pour 0.</p>

            <div class="mt-5 grid sm:grid-cols-2 gap-4 text-sm font-semibold text-zinc-700">
                <label class="block sm:col-span-2 sm:max-w-xs">Quantité produite ou achetée<input id="p-qte" type="text" inputmode="decimal" x-model="qte" autocomplete="off" class="{{ $input }}"></label>
                <label class="block">Achats de marchandises ou matières (€)<input type="text" inputmode="decimal" x-model="achats" autocomplete="off" class="{{ $input }}"></label>
                <label class="block">Frais d’achat : transport, douane (€)<input type="text" inputmode="decimal" x-model="fraisAchat" autocomplete="off" class="{{ $input }}"></label>
                <label class="block">Heures de main-d’œuvre directe<input type="text" inputmode="decimal" x-model="heures" autocomplete="off" class="{{ $input }}"></label>
                <label class="block">Taux horaire chargé (€/h)<input type="text" inputmode="decimal" x-model="taux" autocomplete="off" class="{{ $input }}"></label>
                <label class="block">Charges indirectes imputées au lot (€)<input type="text" inputmode="decimal" x-model="indirects" autocomplete="off" class="{{ $input }}"></label>
                <label class="block">Frais de distribution : livraison, emballage (€)<input type="text" inputmode="decimal" x-model="distrib" autocomplete="off" class="{{ $input }}"></label>
                <label class="block">Frais administratifs et commerciaux (€)<input type="text" inputmode="decimal" x-model="admin" autocomplete="off" class="{{ $input }}"></label>
            </div>

            <p class="mt-7 text-sm font-bold text-zinc-900">Votre prix de vente</p>
            <div class="mt-3 flex flex-wrap gap-3" role="group" aria-label="Calcul du prix de vente">
                <button type="button" @click="cible = 'marge'" :class="cible === 'marge' ? 'bg-zinc-900 text-white' : 'bg-white text-zinc-900'" class="{{ $tab }}">Je veux un taux de marge</button>
                <button type="button" @click="cible = 'marque'" :class="cible === 'marque' ? 'bg-zinc-900 text-white' : 'bg-white text-zinc-900'" class="{{ $tab }}">Je veux un taux de marque</button>
                <button type="button" @click="cible = 'prix'" :class="cible === 'prix' ? 'bg-zinc-900 text-white' : 'bg-white text-zinc-900'" class="{{ $tab }}">Je connais déjà mon prix</button>
            </div>
            <div class="mt-4 grid sm:grid-cols-2 gap-4 text-sm font-semibold text-zinc-700">
                <label class="block" x-show="cible !== 'prix'"><span x-text="libelleTaux">Taux de marge voulu (%)</span><input type="text" inputmode="decimal" x-model="pourcent" autocomplete="off" class="{{ $input }}"></label>
                <label class="block" x-show="cible === 'prix'" x-cloak>Prix de vente unitaire HT (€)<input type="text" inputmode="decimal" x-model="prixVente" autocomplete="off" class="{{ $input }}"></label>
                <label class="block">TVA
                    <select x-model="tva" class="{{ $input }}">
                        <option value="20">20 %</option>
                        <option value="10">10 %</option>
                        <option value="5.5">5,5 %</option>
                        <option value="2.1">2,1 %</option>
                        <option value="0">0 % (franchise de TVA)</option>
                    </select>
                </label>
            </div>

            <p class="mt-5 rounded-lg border-l-4 border-red-400 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700" x-show="!r.ok" x-text="r.erreur" role="alert"></p>

            <div x-show="r.ok" x-cloak>
                <div class="mt-6 grid sm:grid-cols-3 gap-4" aria-live="polite">
                    <div class="rounded-xl bg-[#ffcc00] p-4 text-zinc-900 sm:col-span-2"><p class="text-sm font-semibold">Prix de revient unitaire</p><p class="text-3xl font-extrabold" data-r="unitaire" x-text="eur(r.unitaire)">23,00 €</p><p class="mt-1 text-sm">pour <span x-text="r.qte">100</span> unité(s) : coût de revient total <span x-text="eur(r.coutRevient)"></span></p></div>
                    <div class="rounded-xl bg-zinc-900 p-4 text-white"><p class="text-sm font-semibold">Prix de vente HT</p><p class="text-3xl font-extrabold" data-r="pvht" x-text="eur(r.pvHT)">32,20 €</p></div>
                    <div class="{{ $card }}"><p class="text-sm font-semibold">Prix de vente TTC</p><p class="text-2xl font-extrabold" data-r="pvttc" x-text="eur(r.pvTTC)">38,64 €</p></div>
                    <div class="{{ $card }}"><p class="text-sm font-semibold">Marge unitaire</p><p class="text-2xl font-extrabold" data-r="mu" x-text="eur(r.margeUnitaire)">9,20 €</p><p class="mt-1 text-xs text-zinc-500" x-text="'Marge sur le lot : ' + eur(r.resultatLot)"></p></div>
                    <div class="{{ $card }}"><p class="text-sm font-semibold">Taux de marge · taux de marque</p><p class="text-xl font-extrabold" data-r="taux" x-text="pct(r.tauxMarge) + ' · ' + pct(r.tauxMarque)">40,00 % · 28,57 %</p></div>
                </div>
                <p class="mt-3 text-sm font-semibold text-red-600" x-show="r.perte" x-cloak>Ce prix est inférieur à votre prix de revient : vous vendez à perte.</p>

                <div class="mt-6">
                    <p class="text-sm font-bold text-zinc-900">D’où vient le prix de revient ?</p>
                    <div class="mt-2 flex h-5 w-full overflow-hidden rounded-full border border-zinc-200" role="img" aria-label="Répartition du prix de revient entre les postes de coûts">
                        <template x-for="(p, i) in r.parts" :key="p.nom"><div :style="'width:' + (p.part * 100) + '%;background:' + couleur(i)"></div></template>
                    </div>
                    <ul class="mt-3 grid sm:grid-cols-2 gap-x-6 gap-y-1 text-sm text-zinc-700">
                        <template x-for="(p, i) in r.parts" :key="p.nom"><li class="flex items-center gap-2"><span class="inline-block h-3 w-3 rounded-sm border border-zinc-300" :style="'background:' + couleur(i)"></span><span class="flex-1" x-text="p.nom"></span><span class="font-semibold text-zinc-900" x-text="eur(p.montant)"></span><span class="w-16 text-right text-zinc-500" x-text="pct(p.part)"></span></li></template>
                    </ul>
                    <div class="mt-4 overflow-x-auto rounded-xl border border-zinc-200">
                        <table class="w-full min-w-[26rem] text-left text-[15px]">
                            <tbody class="divide-y divide-zinc-200 bg-white">
                                <tr><td class="px-4 py-2">Coût d’achat (achats + frais d’achat)</td><td class="px-4 py-2 text-right font-semibold text-zinc-900" x-text="eur(r.coutAchat)"></td></tr>
                                <tr><td class="px-4 py-2">Coût de production (+ main-d’œuvre + charges indirectes)</td><td class="px-4 py-2 text-right font-semibold text-zinc-900" x-text="eur(r.coutProduction)"></td></tr>
                                <tr><td class="px-4 py-2">Coût de revient (+ distribution + administration)</td><td class="px-4 py-2 text-right font-semibold text-zinc-900" x-text="eur(r.coutRevient)"></td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <p class="mt-4 text-sm text-zinc-500">Vos chiffres restent dans votre navigateur.</p>
            </div>
        </div>
    </section>

    <article class="max-w-3xl mx-auto px-4 sm:px-6 py-12 text-[17px] leading-[1.85] text-zinc-700">

        <h2 id="definition" class="mt-4 mb-5 text-2xl sm:text-3xl font-bold tracking-tight leading-tight text-zinc-900 scroll-mt-24">Définition : qu’est-ce que le prix de revient ?</h2>
        <p class="mb-5">Le prix de revient, ou <strong class="text-zinc-900">coût de revient</strong>, est la somme de tout ce qu’un produit ou un service a coûté à l’entreprise jusqu’à sa vente : l’achat, la fabrication, le stockage, la livraison, une part des frais généraux. Rapporté à une seule unité, c’est le <strong class="text-zinc-900">prix de revient unitaire</strong> : le prix sous lequel vous perdez de l’argent.</p>
        <p class="mb-5">Il se distingue du prix d’achat (la facture du fournisseur) et du prix de vente (ce que paie le client). La différence entre prix de vente HT et prix de revient est votre marge réelle.</p>

        <h2 id="formule" class="{{ $h2 }}">La formule du prix de revient</h2>
        <p class="mb-1"><strong class="text-zinc-900">1. Coût d’achat</strong></p>
        <code class="{{ $code }}">coût d’achat = prix d’achat HT + frais d’achat (transport, douane, assurance)</code>
        <p class="mb-1"><strong class="text-zinc-900">2. Coût de production</strong> (si vous fabriquez ou transformez)</p>
        <code class="{{ $code }}">coût de production = coût d’achat des matières + main-d’œuvre directe + charges indirectes de production</code>
        <p class="mb-1"><strong class="text-zinc-900">3. Coût de revient</strong></p>
        <code class="{{ $code }}">coût de revient = coût de production + frais de distribution + frais administratifs et commerciaux</code>
        <p class="mb-1"><strong class="text-zinc-900">4. Prix de revient unitaire</strong></p>
        <code class="{{ $code }}">prix de revient unitaire = coût de revient ÷ nombre d’unités</code>
        <p class="mb-1"><strong class="text-zinc-900">5. Prix de vente</strong></p>
        <code class="{{ $code }}">taux de marge : prix de vente HT = prix de revient × (1 + taux)   ·   taux de marque : prix de vente HT = prix de revient ÷ (1 − taux)</code>
        <p class="mb-5 text-[15px] text-zinc-500">Si vous revendez sans transformer, ignorez la main-d’œuvre et les charges indirectes de production : le coût d’achat remplace le coût de production.</p>

        <h2 id="exemple" class="{{ $h2 }}">Exemple chiffré de calcul du prix de revient</h2>
        <p class="mb-5">Un atelier fabrique un lot de <strong class="text-zinc-900">100 pièces</strong>. Ce sont les valeurs préremplies du calculateur.</p>
        <div class="mb-6 overflow-x-auto rounded-xl border border-zinc-200">
            <table class="w-full min-w-[28rem] text-left text-[15px]">
                <thead class="bg-[#ffcc00] text-zinc-900"><tr><th class="px-4 py-3">Poste</th><th class="px-4 py-3">Calcul</th><th class="px-4 py-3 text-right">Montant</th></tr></thead>
                <tbody class="divide-y divide-zinc-200 bg-white">
                    <tr><td class="px-4 py-3">Achats de matières</td><td class="px-4 py-3"></td><td class="px-4 py-3 text-right">1 200 €</td></tr>
                    <tr><td class="px-4 py-3">Frais d’achat (transport)</td><td class="px-4 py-3"></td><td class="px-4 py-3 text-right">100 €</td></tr>
                    <tr><td class="px-4 py-3 font-semibold text-zinc-900">Coût d’achat</td><td class="px-4 py-3">1 200 + 100</td><td class="px-4 py-3 text-right font-semibold text-zinc-900">1 300 €</td></tr>
                    <tr><td class="px-4 py-3">Main-d’œuvre directe</td><td class="px-4 py-3">20 h × 25 €</td><td class="px-4 py-3 text-right">500 €</td></tr>
                    <tr><td class="px-4 py-3">Charges indirectes de production</td><td class="px-4 py-3"></td><td class="px-4 py-3 text-right">300 €</td></tr>
                    <tr><td class="px-4 py-3 font-semibold text-zinc-900">Coût de production</td><td class="px-4 py-3">1 300 + 500 + 300</td><td class="px-4 py-3 text-right font-semibold text-zinc-900">2 100 €</td></tr>
                    <tr><td class="px-4 py-3">Distribution (emballage, livraison)</td><td class="px-4 py-3"></td><td class="px-4 py-3 text-right">150 €</td></tr>
                    <tr><td class="px-4 py-3">Administration et commercial</td><td class="px-4 py-3"></td><td class="px-4 py-3 text-right">50 €</td></tr>
                    <tr><td class="px-4 py-3 font-semibold text-zinc-900">Coût de revient</td><td class="px-4 py-3">2 100 + 150 + 50</td><td class="px-4 py-3 text-right font-semibold text-zinc-900">2 300 €</td></tr>
                    <tr><td class="px-4 py-3 font-semibold text-zinc-900">Prix de revient unitaire</td><td class="px-4 py-3">2 300 ÷ 100</td><td class="px-4 py-3 text-right font-semibold text-zinc-900">23 €</td></tr>
                    <tr><td class="px-4 py-3">Prix de vente HT, marge de 40 %</td><td class="px-4 py-3">23 × 1,40</td><td class="px-4 py-3 text-right">32,20 €</td></tr>
                    <tr><td class="px-4 py-3">Prix de vente TTC (TVA 20 %)</td><td class="px-4 py-3">32,20 × 1,20</td><td class="px-4 py-3 text-right">38,64 €</td></tr>
                </tbody>
            </table>
        </div>
        <p class="mb-5">Le même prix de vente correspond à un taux de marque de 28,57 % (9,20 ÷ 32,20). Pour comprendre la différence entre les deux taux, voyez le <a href="{{ route('seo.calcul-marge') }}" class="{{ $a }}">calcul de marge</a>.</p>

        <h2 id="charges" class="{{ $h2 }}">Charges directes et indirectes : comment les classer</h2>
        <div class="mb-6 overflow-x-auto rounded-xl border border-zinc-200">
            <table class="w-full min-w-[30rem] text-left text-[15px]">
                <thead class="bg-[#ffcc00] text-zinc-900"><tr><th class="px-4 py-3">Charges directes</th><th class="px-4 py-3">Charges indirectes</th></tr></thead>
                <tbody class="divide-y divide-zinc-200 bg-white">
                    <tr><td class="px-4 py-3">Matières et marchandises du produit</td><td class="px-4 py-3">Loyer de l’atelier ou du magasin</td></tr>
                    <tr><td class="px-4 py-3">Heures de fabrication du produit</td><td class="px-4 py-3">Électricité, assurance, abonnements</td></tr>
                    <tr><td class="px-4 py-3">Emballage propre au produit</td><td class="px-4 py-3">Outillage, entretien, comptabilité</td></tr>
                    <tr><td class="px-4 py-3">Transport d’une commande précise</td><td class="px-4 py-3">Salaire de l’administratif</td></tr>
                </tbody>
            </table>
        </div>
        <p class="mb-5">Une charge indirecte se répartit avec une <strong class="text-zinc-900">clé de répartition</strong> : par exemple, la part de chaque produit dans le nombre d’unités fabriquées, ou dans les heures de main-d’œuvre. Si votre atelier supporte 1 000 € de charges indirectes par mois et fabrique 4 produits à parts égales, chacun reçoit 250 €. Le calculateur attend le montant déjà réparti pour ce lot.</p>

        <h2 id="erreurs" class="{{ $h2 }}">Les oublis qui faussent le prix de revient</h2>
        <ul class="mb-6 list-disc ps-6 space-y-2">
            <li><strong class="text-zinc-900">Les frais d’approche</strong> : transport, douane et assurance d’achat augmentent le coût de chaque unité.</li>
            <li><strong class="text-zinc-900">Les pertes</strong> : casse, chutes, invendus. Ajoutez-les aux achats ou aux charges indirectes du lot.</li>
            <li><strong class="text-zinc-900">Votre propre temps</strong> : un taux horaire à 0 € donne un prix de revient trop bas.</li>
            <li><strong class="text-zinc-900">Les frais de livraison et d’emballage</strong>, souvent oubliés parce qu’ils ne figurent pas sur la facture du fournisseur.</li>
            <li><strong class="text-zinc-900">Les prix qui changent</strong> : recalculez quand vos prix d’achat bougent. Le <a href="{{ route('seo.cump') }}" class="{{ $a }}">coût moyen unitaire pondéré</a> donne un prix d’achat moyen fiable.</li>
        </ul>

        <p class="mb-5">Dans le bâtiment, ce calcul s’appelle l’étude de prix et part du <a href="{{ route('seo.debourse-sec') }}" class="{{ $a }}">déboursé sec</a> de chaque ouvrage.</p>

        <h2 id="stokito" class="{{ $h2 }}">Garder ses prix d’achat et sa marge à jour avec Stokito</h2>
        <p class="mb-5">Le prix de revient n’a de valeur que si vos prix d’achat sont justes. Dans <a href="{{ url('/') }}" class="{{ $a }}">Stokito</a>, chaque produit garde son prix d’achat et son prix de vente, et le tableau de bord suit la marge de vos ventes. Stokito ne calcule pas le prix de revient d’une fabrication : utilisez cette page avec vos chiffres. Voyez aussi le <a href="{{ route('seo.seuil') }}" class="{{ $a }}">seuil de rentabilité</a> pour savoir combien vendre pour couvrir vos charges fixes.</p>
        <div class="my-8 rounded-2xl bg-zinc-900 text-white p-6 sm:p-8">
            <p class="text-xl font-bold">Suivez vos prix d’achat et votre marge sans tableur</p>
            <p class="mt-2 text-zinc-300">Stokito a un plan gratuit, sans carte bancaire : stock, devis, bons de livraison et {{ \App\Support\Plans::FREE_INVOICES_PER_MONTH }} factures par mois.</p>
            <div class="mt-5 flex flex-wrap gap-3">
                <a href="{{ route('register') }}" class="inline-flex items-center h-11 px-5 rounded-lg bg-[#ffcc00] text-zinc-900 font-semibold">Créer un compte gratuit</a>
                <a href="{{ route('demo.login') }}" class="inline-flex items-center h-11 px-5 rounded-lg border border-white/25 font-semibold hover:bg-white/10">Tester la démo</a>
            </div>
        </div>

        <p class="mb-5">Pour approfondir : <a href="{{ route('blog.show', 'marge-marque-coefficient-prix-de-vente') }}" class="{{ $a }}">taux de marge, taux de marque et coefficient</a>.</p>

        <p class="mb-5">À lire aussi : <a href="{{ route('blog.show', 'remise-rabais-ristourne-escompte-difference-facture') }}" class="{{ $a }}">remise, rabais, ristourne et escompte : les différences</a>.</p>

        <h2 id="faq" class="{{ $h2 }}">Questions fréquentes sur le prix de revient</h2>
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
    <x-liens-metiers bloc />
@endcomponent
