{{-- SEO tool page (FR), 2027-01-01 — Semrush FR « déboursé sec » 590/mois, KD 17, CPC 10,46 $ (export du propriétaire).
     Arithmetic only; rates are the reader's own. Stokito has no ouvrage library with déboursés: said plainly. Calculator in the browser (Alpine). --}}
@php
    $url = route('seo.debourse-sec');
    $img = 'https://stokito.com/images/btp/';
    $faqs = [
        ['Qu’est-ce que le déboursé sec ?', 'Le déboursé sec (DS) est ce qu’un ouvrage coûte directement à l’entreprise : les matériaux, la main-d’œuvre de production et le matériel utilisé pour le réaliser. Il ne comprend ni les frais de chantier, ni les frais généraux, ni le bénéfice.'],
        ['Comment calculer un déboursé sec ?', 'Pour une unité d’ouvrage (1 m², 1 m³, 1 ml), additionnez les matériaux (quantité × prix d’achat HT), la main-d’œuvre (temps en heures × taux horaire chargé) et le matériel. Multipliez ensuite par la quantité à réaliser.'],
        ['Quelle différence entre déboursé sec et prix de revient ?', 'Le prix de revient ajoute au déboursé sec les frais de chantier et les frais généraux de l’entreprise. Le prix de vente ajoute encore le bénéfice et les aléas.'],
        ['Qu’est-ce que le coefficient K ?', 'C’est le rapport entre le prix de vente HT et le déboursé sec : K = PV HT ÷ DS. Une fois K connu avec vos propres frais, un ouvrage dont le DS est de 54,40 € se vend 54,40 × K.'],
        ['Faut-il compter la TVA dans le déboursé sec ?', 'Non. Le déboursé sec se calcule hors taxes, si votre entreprise récupère la TVA. La TVA s’ajoute à la fin, sur le devis.'],
        ['Quel taux horaire utiliser ?', 'Le taux horaire chargé : salaire, charges sociales, congés et indemnités, rapportés aux heures réellement passées à produire. Votre expert-comptable peut vous le donner à partir de vos comptes.'],
    ];
    $jsonLd = json_encode(['@context' => 'https://schema.org', '@graph' => [
        ['@type' => 'WebPage', '@id' => $url.'#page', 'url' => $url, 'name' => 'Déboursé sec : calcul, formule et calculatrice', 'inLanguage' => 'fr', 'dateModified' => '2027-01-01',
            'about' => 'Déboursé sec dans le bâtiment', 'primaryImageOfPage' => $img.'debourse-sec-du-cout-au-prix-de-vente.webp'],
        ['@type' => 'BreadcrumbList', 'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => url('/')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Déboursé sec', 'item' => $url],
        ]],
        ['@type' => 'WebApplication', 'name' => 'Calculateur de déboursé sec', 'url' => $url, 'applicationCategory' => 'BusinessApplication', 'operatingSystem' => 'Tous (navigateur web)',
            'inLanguage' => 'fr', 'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'EUR'],
            'publisher' => ['@type' => 'Organization', '@id' => 'https://stokito.com/#org', 'name' => 'Stokito', 'url' => url('/')]],
        ['@type' => 'FAQPage', 'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faqs)],
    ]], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $a = 'font-semibold text-zinc-900 underline decoration-amber-400 decoration-2 underline-offset-4';
    $h2 = 'mt-16 mb-5 pt-4 border-t border-zinc-200 text-2xl sm:text-3xl font-bold tracking-tight leading-tight text-zinc-900 scroll-mt-24';
    $h3 = 'mt-8 mb-2 text-xl font-bold text-zinc-900';
    $code = 'block mb-5 overflow-x-auto rounded-lg border border-zinc-200 bg-white px-4 py-3 text-sm';
    $input = 'mt-1 w-full min-w-0 h-11 rounded-lg border border-zinc-300 bg-white px-3 text-zinc-900';
    $wrap = 'mb-6 overflow-x-auto rounded-xl border border-zinc-200';
    $fig = 'my-8 overflow-hidden rounded-xl border border-zinc-200 bg-white';
    $cap = 'border-t border-zinc-200 px-3 py-2 text-xs text-zinc-600';
@endphp
@component('layouts.public', [
    'title' => 'Déboursé sec : calcul, formule et calculatrice BTP',
    'description' => 'Déboursé sec dans le bâtiment : définition, formule, exemple au m² et calculatrice gratuite avec prix de revient, prix de vente et coefficient K.',
    'canonical' => $url,
    'jsonLd' => $jsonLd,
    'ogImage' => $img.'debourse-sec-du-cout-au-prix-de-vente.webp',
    'ogImageAlt' => 'Schéma du déboursé sec au prix de vente HT',
])
<div>
    <script>
(function (racine) {
    /* Calculateurs « déboursé sec » et « béton ». Tout se calcule dans le navigateur. */

    /* "1 250,5", "1250.50", "25 €" -> nombre >= 0 ; vide = 0 ; invalide = NaN */
    function num(texte) {
        var t = String(texte == null ? '' : texte).replace(/[\s  €%]/g, '').replace(',', '.');
        if (t === '') { return 0; }
        if (!/^\d{1,9}(\.\d{1,4})?$/.test(t)) { return NaN; }
        return parseFloat(t);
    }

    /* s: { lignes: [{nom, qte, pu}], heures, taux, materiel, fc, fg, ben, quantite } (texts)
       frais de chantier : % du déboursé sec ; frais généraux : % de (DS + frais de chantier) ; bénéfice : % du prix de revient */
    function debourse(s) {
        var r = { ok: false, erreur: '' };
        var mat = 0;
        for (var i = 0; i < s.lignes.length; i++) {
            var q = num(s.lignes[i].qte), p = num(s.lignes[i].pu);
            if (isNaN(q) || isNaN(p)) { r.erreur = 'Vérifiez la ligne de matériau ' + (i + 1) + ' : un nombre est attendu.'; return r; }
            mat += q * p;
        }
        var heures = num(s.heures), taux = num(s.taux), materiel = num(s.materiel), fc = num(s.fc), fg = num(s.fg), ben = num(s.ben), quantite = num(s.quantite);
        if ([heures, taux, materiel, fc, fg, ben, quantite].some(isNaN)) { r.erreur = 'Un des champs contient autre chose qu’un nombre.'; return r; }
        if (quantite <= 0) { r.erreur = 'Indiquez la quantité d’ouvrage (supérieure à 0).'; return r; }
        r.materiaux = mat;
        r.mainOeuvre = heures * taux;
        r.materiel = materiel;
        r.ds = mat + r.mainOeuvre + materiel;
        if (r.ds <= 0) { r.erreur = 'Entrez au moins un coût pour calculer le déboursé sec.'; return r; }
        r.fraisChantier = r.ds * fc / 100;
        r.fraisGeneraux = (r.ds + r.fraisChantier) * fg / 100;
        r.revient = r.ds + r.fraisChantier + r.fraisGeneraux;
        r.benefice = r.revient * ben / 100;
        r.pv = r.revient + r.benefice;
        r.k = r.pv / r.ds;
        r.quantite = quantite;
        r.totalDs = r.ds * quantite;
        r.totalPv = r.pv * quantite;
        r.totalHeures = heures * quantite;
        r.ok = true;
        return r;
    }

    var SABLE = 680, GRAVIER = 1200, EAU = 175; /* par m³ de béton, ordres de grandeur */

    /* s: { forme: 'rect'|'rond', longueur, largeur (m), epaisseur (cm), diametre (cm), hauteur (m), nombre, dosage (kg/m³), sac (kg), pertes (%) } */
    function beton(s) {
        var r = { ok: false, erreur: '' };
        var n = num(s.nombre), dosage = num(s.dosage), sac = num(s.sac), pertes = num(s.pertes);
        var dims = s.forme === 'rond' ? [num(s.diametre), num(s.hauteur)] : [num(s.longueur), num(s.largeur), num(s.epaisseur)];
        if (dims.concat([n, dosage, sac, pertes]).some(isNaN)) { r.erreur = 'Un des champs contient autre chose qu’un nombre.'; return r; }
        if (dims.some(function (d) { return d <= 0; }) || n <= 0) { r.erreur = 'Entrez des dimensions et un nombre supérieurs à 0.'; return r; }
        if (dosage <= 0 || sac <= 0) { r.erreur = 'Choisissez un dosage et une taille de sac.'; return r; }
        var un = s.forme === 'rond'
            ? Math.PI * Math.pow(dims[0] / 100, 2) / 4 * dims[1]
            : dims[0] * dims[1] * dims[2] / 100;
        r.volume = un * n;
        r.avecPertes = r.volume * (1 + pertes / 100);
        r.ciment = r.avecPertes * dosage;
        r.sacs = Math.ceil(r.ciment / sac - 1e-9);
        r.sable = r.avecPertes * SABLE;
        r.gravier = r.avecPertes * GRAVIER;
        r.eau = r.avecPertes * EAU;
        r.ok = true;
        return r;
    }

    function fmt(n, dec) {
        return (isFinite(n) ? n : 0).toLocaleString('fr-FR', { minimumFractionDigits: dec, maximumFractionDigits: dec });
    }

    racine.stkCalc = { num: num, debourse: debourse, beton: beton };

    racine.stkDebourseApp = function () {
        return {
            lignes: [{ nom: 'Parpaings 20 × 20 × 50', qte: '10', pu: '1,50' }, { nom: 'Mortier (m³)', qte: '0,02', pu: '120' }],
            heures: '1', taux: '35', materiel: '2', fc: '8', fg: '15', ben: '8', quantite: '40',
            ajouter: function () { this.lignes.push({ nom: '', qte: '', pu: '' }); },
            retirer: function (i) { this.lignes.splice(i, 1); },
            get r() { return debourse(this); },
            eur: function (n) { return fmt(n, 2) + ' €'; },
            dec: function (n, d) { return fmt(n, d); }
        };
    };

    racine.stkBetonApp = function () {
        return {
            forme: 'rect', longueur: '5', largeur: '4', epaisseur: '12', diametre: '30', hauteur: '3',
            nombre: '1', dosage: '350', sac: '35', pertes: '5',
            get r() { return beton(this); },
            dec: function (n, d) { return fmt(n, d); }
        };
    };
})(typeof window === 'undefined' ? module.exports : window);
    </script>

    <section class="bg-zinc-900 text-white">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 pt-10 pb-14">
            <nav aria-label="Fil d’Ariane" class="text-xs text-zinc-400">
                <a href="{{ url('/') }}" class="hover:text-white">Accueil</a> <span aria-hidden="true">/</span> <span class="text-zinc-300">Déboursé sec</span>
            </nav>
            <p class="mt-8 text-sm font-semibold text-amber-300">BTP · gratuit · sans inscription</p>
            <h1 class="mt-3 text-4xl sm:text-5xl font-extrabold tracking-tight leading-[1.05]">Déboursé sec : <span class="text-amber-300">calcul, formule et calculatrice</span></h1>
            <p class="mt-5 text-lg text-zinc-300 leading-relaxed">Le déboursé sec est <strong class="text-white">ce qu’un ouvrage vous coûte directement</strong> : matériaux, main-d’œuvre et matériel. C’est la base d’un devis de travaux juste. Entrez vos chiffres : vous obtenez le déboursé sec, le prix de revient, le prix de vente HT et votre coefficient.</p>
        </div>
    </section>

    <section id="calculateur" class="max-w-3xl mx-auto px-4 sm:px-6 pt-10 scroll-mt-24" x-data="stkDebourseApp()">
        <div class="rounded-2xl border border-zinc-200 bg-white p-4 sm:p-8 shadow-lg">
            <h2 class="text-xl font-bold text-zinc-900">Calculateur de déboursé sec</h2>
            <p class="mt-1 text-sm text-zinc-500">Tout est <strong>pour 1 unité d’ouvrage</strong> (1 m², 1 m³, 1 ml…), hors taxes. L’exemple prérempli est 1 m² de mur en parpaings de 20 : remplacez-le par vos chiffres.</p>

            <p class="mt-6 text-sm font-bold text-zinc-900">Matériaux</p>
            <template x-for="(l, i) in lignes" :key="i">
                <div class="mt-3 grid grid-cols-[1fr_1fr_2.5rem] sm:grid-cols-[1fr_4.5rem_5.5rem_2.5rem] gap-2 items-end text-sm">
                    <label class="block min-w-0 col-span-3 sm:col-span-1"><span class="sr-only">Matériau</span><input type="text" x-model="l.nom" placeholder="Matériau" class="{{ $input }}"></label>
                    <label class="block"><span class="sr-only">Quantité</span><input type="text" inputmode="decimal" x-model="l.qte" placeholder="Qté" class="{{ $input }}"></label>
                    <label class="block"><span class="sr-only">Prix unitaire HT</span><input type="text" inputmode="decimal" x-model="l.pu" placeholder="Prix €" class="{{ $input }}"></label>
                    <button type="button" @click="retirer(i)" class="h-11 rounded-lg border border-zinc-300 text-zinc-500" aria-label="Retirer la ligne">×</button>
                </div>
            </template>
            <button type="button" @click="ajouter()" class="mt-3 h-11 rounded-lg border border-zinc-300 px-4 text-sm font-semibold text-zinc-900">Ajouter un matériau</button>

            <div class="mt-6 grid sm:grid-cols-3 gap-4 text-sm font-semibold text-zinc-700">
                <label class="block">Main-d’œuvre (heures)<input type="text" inputmode="decimal" x-model="heures" class="{{ $input }}"></label>
                <label class="block">Taux horaire chargé (€)<input type="text" inputmode="decimal" x-model="taux" class="{{ $input }}"></label>
                <label class="block">Matériel (€)<input type="text" inputmode="decimal" x-model="materiel" class="{{ $input }}"></label>
                <label class="block">Frais de chantier (% du DS)<input type="text" inputmode="decimal" x-model="fc" class="{{ $input }}"></label>
                <label class="block">Frais généraux (%)<input type="text" inputmode="decimal" x-model="fg" class="{{ $input }}"></label>
                <label class="block">Bénéfice et aléas (%)<input type="text" inputmode="decimal" x-model="ben" class="{{ $input }}"></label>
                <label class="block">Quantité à réaliser<input type="text" inputmode="decimal" x-model="quantite" class="{{ $input }}"></label>
            </div>

            <p class="mt-5 rounded-lg border-l-4 border-red-400 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700" x-show="!r.ok" x-text="r.erreur" role="alert"></p>

            <div x-show="r.ok" x-cloak aria-live="polite">
                <div class="mt-6 grid sm:grid-cols-3 gap-4">
                    <div class="rounded-xl bg-[#ffcc00] p-4 text-zinc-900"><p class="text-sm font-semibold">Déboursé sec / unité</p><p class="text-2xl font-extrabold" data-r="ds" x-text="r.ok ? eur(r.ds) : ''"></p></div>
                    <div class="rounded-xl border border-zinc-200 p-4 text-zinc-900"><p class="text-sm font-semibold">Prix de revient / unité</p><p class="text-2xl font-extrabold" data-r="pr" x-text="r.ok ? eur(r.revient) : ''"></p></div>
                    <div class="rounded-xl bg-zinc-900 p-4 text-white"><p class="text-sm font-semibold">Prix de vente HT / unité</p><p class="text-2xl font-extrabold" data-r="pv" x-text="r.ok ? eur(r.pv) : ''"></p></div>
                </div>
                <div class="mt-4 overflow-x-auto rounded-xl border border-zinc-200">
                    <table class="w-full text-left text-[15px]">
                        <tbody class="divide-y divide-zinc-200 bg-white">
                            <tr><td class="px-4 py-2">Matériaux + main-d’œuvre + matériel</td><td class="px-4 py-2 text-right font-semibold text-zinc-900" x-text="r.ok ? eur(r.materiaux) + ' + ' + eur(r.mainOeuvre) + ' + ' + eur(r.materiel) : ''"></td></tr>
                            <tr><td class="px-4 py-2">Frais de chantier, puis frais généraux</td><td class="px-4 py-2 text-right font-semibold text-zinc-900" x-text="r.ok ? eur(r.fraisChantier) + ' + ' + eur(r.fraisGeneraux) : ''"></td></tr>
                            <tr><td class="px-4 py-2">Bénéfice et aléas</td><td class="px-4 py-2 text-right font-semibold text-zinc-900" x-text="r.ok ? eur(r.benefice) : ''"></td></tr>
                            <tr><td class="px-4 py-2">Coefficient K (prix de vente ÷ déboursé sec)</td><td class="px-4 py-2 text-right font-semibold text-zinc-900" data-r="k" x-text="r.ok ? dec(r.k, 3) : ''"></td></tr>
                            <tr><td class="px-4 py-2">Pour toute la quantité : déboursé sec · vente HT</td><td class="px-4 py-2 text-right font-semibold text-zinc-900" x-text="r.ok ? eur(r.totalDs) + ' · ' + eur(r.totalPv) : ''"></td></tr>
                            <tr><td class="px-4 py-2">Heures de travail à prévoir</td><td class="px-4 py-2 text-right font-semibold text-zinc-900" x-text="r.ok ? dec(r.totalHeures, 1) + ' h' : ''"></td></tr>
                        </tbody>
                    </table>
                </div>
                <p class="mt-4 text-sm text-zinc-500">Vos chiffres restent dans votre navigateur.</p>
            </div>
        </div>
    </section>

    <article class="max-w-3xl mx-auto px-4 sm:px-6 py-12 text-[17px] leading-[1.85] text-zinc-700">

        <h2 id="definition" class="mt-4 mb-5 text-2xl sm:text-3xl font-bold tracking-tight leading-tight text-zinc-900 scroll-mt-24">Déboursé sec : la définition en une minute</h2>
        <p class="mb-5">Le <strong class="text-zinc-900">déboursé sec</strong>, souvent abrégé DS, regroupe les dépenses qui disparaîtraient si vous ne faisiez pas cet ouvrage : les matériaux qui restent dans le bâtiment, les heures des ouvriers qui le posent, la location ou l’usure du matériel qui sert à le faire. Tout le reste (encadrement du chantier, bureau, assurances, véhicules, bénéfice) vient après.</p>
        <p class="mb-5">On le calcule toujours <strong class="text-zinc-900">par unité d’ouvrage</strong> : un mètre carré de mur, un mètre cube de béton, un mètre linéaire de clôture. Les quantités à réaliser viennent du <a href="https://fr.wikipedia.org/wiki/M%C3%A9tr%C3%A9" target="_blank" rel="noopener" class="{{ $a }}">métré</a> : c’est la mesure des surfaces, volumes et longueurs sur plan ou sur place.</p>

        <h2 id="formule" class="{{ $h2 }}">La formule du déboursé sec au prix de vente</h2>
        <code class="{{ $code }}">déboursé sec = matériaux + (heures × taux horaire chargé) + matériel</code>
        <code class="{{ $code }}">prix de revient = déboursé sec + frais de chantier + frais généraux</code>
        <code class="{{ $code }}">prix de vente HT = prix de revient + bénéfice et aléas</code>
        <code class="{{ $code }}">coefficient K = prix de vente HT ÷ déboursé sec</code>
        <figure class="{{ $fig }}">
            <img src="/images/btp/debourse-sec-du-cout-au-prix-de-vente.webp" width="1200" height="620" loading="lazy" alt="Schéma du déboursé sec : matériaux, main-d’œuvre et matériel, puis frais de chantier, frais généraux et bénéfice jusqu’au prix de vente HT" class="w-full">
            <figcaption class="{{ $cap }}">Du déboursé sec au prix de vente HT, avec l’exemple de 1 m² de mur.</figcaption>
        </figure>
        <p class="mb-5">Attention à la <strong class="text-zinc-900">base de chaque pourcentage</strong> : 10 % du déboursé sec et 10 % du prix de vente ne donnent pas le même montant. Le calculateur ci-dessus applique les frais de chantier au déboursé sec, les frais généraux au total obtenu, puis le bénéfice au prix de revient. Si votre comptable exprime vos frais autrement, gardez sa méthode et utilisez le calculateur pour le seul déboursé sec.</p>

        <h2 id="exemple" class="{{ $h2 }}">Exemple : le déboursé sec d’un m² de mur en parpaings</h2>
        <p class="mb-5">Les prix et les temps ci-dessous sont <strong class="text-zinc-900">des chiffres d’exemple</strong>, pas des références du marché. Remplacez-les par vos tarifs fournisseurs et vos temps réels.</p>
        <div class="{{ $wrap }}">
            <table class="w-full text-left text-[13px] leading-snug sm:text-[15px]">
                <thead class="bg-[#ffcc00] text-zinc-900"><tr><th class="px-2 sm:px-4 py-3">Poste</th><th class="px-2 sm:px-4 py-3">Calcul</th><th class="px-2 sm:px-4 py-3 text-right">Montant HT</th></tr></thead>
                <tbody class="divide-y divide-zinc-200 bg-white">
                    <tr><td class="px-2 sm:px-4 py-3">Parpaings 20 × 20 × 50</td><td class="px-2 sm:px-4 py-3">10 × 1,50 €</td><td class="px-2 sm:px-4 py-3 text-right">15,00 €</td></tr>
                    <tr><td class="px-2 sm:px-4 py-3">Mortier</td><td class="px-2 sm:px-4 py-3">0,02 m³ × 120 €</td><td class="px-2 sm:px-4 py-3 text-right">2,40 €</td></tr>
                    <tr><td class="px-2 sm:px-4 py-3">Main-d’œuvre</td><td class="px-2 sm:px-4 py-3">1 h × 35 €</td><td class="px-2 sm:px-4 py-3 text-right">35,00 €</td></tr>
                    <tr><td class="px-2 sm:px-4 py-3">Matériel</td><td class="px-2 sm:px-4 py-3">bétonnière, échafaudage</td><td class="px-2 sm:px-4 py-3 text-right">2,00 €</td></tr>
                    <tr><td class="px-2 sm:px-4 py-3 font-semibold text-zinc-900">Déboursé sec</td><td class="px-2 sm:px-4 py-3">15 + 2,40 + 35 + 2</td><td class="px-2 sm:px-4 py-3 text-right font-semibold text-zinc-900">54,40 €</td></tr>
                    <tr><td class="px-2 sm:px-4 py-3">Frais de chantier (8 %)</td><td class="px-2 sm:px-4 py-3">54,40 × 0,08</td><td class="px-2 sm:px-4 py-3 text-right">4,35 €</td></tr>
                    <tr><td class="px-2 sm:px-4 py-3">Frais généraux (15 %)</td><td class="px-2 sm:px-4 py-3">58,75 × 0,15</td><td class="px-2 sm:px-4 py-3 text-right">8,81 €</td></tr>
                    <tr><td class="px-2 sm:px-4 py-3 font-semibold text-zinc-900">Prix de revient</td><td class="px-2 sm:px-4 py-3">54,40 + 4,35 + 8,81</td><td class="px-2 sm:px-4 py-3 text-right font-semibold text-zinc-900">67,56 €</td></tr>
                    <tr><td class="px-2 sm:px-4 py-3">Bénéfice et aléas (8 %)</td><td class="px-2 sm:px-4 py-3">67,56 × 0,08</td><td class="px-2 sm:px-4 py-3 text-right">5,41 €</td></tr>
                    <tr><td class="px-2 sm:px-4 py-3 font-semibold text-zinc-900">Prix de vente HT</td><td class="px-2 sm:px-4 py-3">K = 1,341</td><td class="px-2 sm:px-4 py-3 text-right font-semibold text-zinc-900">72,97 €</td></tr>
                </tbody>
            </table>
        </div>
        <p class="mb-5">Pour 40 m² : 2 176 € de déboursé sec, 40 heures de travail à caler dans le planning et un prix de vente d’environ 2 919 € HT. La main-d’œuvre pèse ici près des deux tiers du déboursé : une erreur sur le temps coûte bien plus qu’une erreur sur le prix du parpaing.</p>

        <h2 id="materiaux" class="{{ $h2 }}">Comment chiffrer chaque poste sans se tromper</h2>
        <h3 class="{{ $h3 }}">Les matériaux</h3>
        <p class="mb-5">Prenez le <strong class="text-zinc-900">prix d’achat HT réel</strong>, remise fournisseur déduite et transport compris. Ajoutez les pertes : coupes, casse, fond de sac. Pour un ouvrage en béton, partez du volume puis des dosages : notre <a href="{{ route('seo.calcul-beton') }}" class="{{ $a }}">calcul béton</a> donne le ciment, le sable et le gravier à compter.</p>
        <h3 class="{{ $h3 }}">La main-d’œuvre</h3>
        <p class="mb-5">Le temps unitaire est le nombre d’heures nécessaires pour faire une unité d’ouvrage, préparation et nettoyage compris. Le meilleur chiffre est le vôtre : notez les heures de vos derniers chantiers et divisez par la quantité réalisée. Multipliez par le taux horaire <strong class="text-zinc-900">chargé</strong>, pas par le salaire net.</p>
        <h3 class="{{ $h3 }}">Le matériel</h3>
        <p class="mb-5">Une location se répartit sur la quantité réalisée : une nacelle à 300 € pour 100 m² de façade ajoute 3 € au m². Pour le matériel qui vous appartient, comptez son usure, son entretien et son carburant.</p>

        <h2 id="frais" class="{{ $h2 }}">Frais de chantier, frais généraux : que mettre dans chaque case</h2>
        <div class="{{ $wrap }}">
            <table class="w-full text-left text-[13px] leading-snug sm:text-[15px]">
                <thead class="bg-[#ffcc00] text-zinc-900"><tr><th class="px-2 sm:px-4 py-3">Case</th><th class="px-2 sm:px-4 py-3">Ce qu’on y met</th></tr></thead>
                <tbody class="divide-y divide-zinc-200 bg-white">
                    <tr><td class="px-2 sm:px-4 py-3 font-semibold text-zinc-900">Déboursé sec</td><td class="px-2 sm:px-4 py-3">Matériaux posés, heures de production, matériel de l’ouvrage</td></tr>
                    <tr><td class="px-2 sm:px-4 py-3 font-semibold text-zinc-900">Frais de chantier</td><td class="px-2 sm:px-4 py-3">Encadrement, installation, clôture, benne, eau et électricité du chantier</td></tr>
                    <tr><td class="px-2 sm:px-4 py-3 font-semibold text-zinc-900">Frais généraux</td><td class="px-2 sm:px-4 py-3">Loyer, administratif, comptable, assurances, véhicules, téléphone</td></tr>
                    <tr><td class="px-2 sm:px-4 py-3 font-semibold text-zinc-900">Bénéfice et aléas</td><td class="px-2 sm:px-4 py-3">Marge de l’entreprise et réserve pour les imprévus</td></tr>
                </tbody>
            </table>
        </div>
        <p class="mb-5">Pour connaître votre taux de frais généraux, divisez les frais généraux d’une année par le total des déboursés et frais de chantier de la même année. La logique est celle du <a href="{{ route('seo.prix-revient') }}" class="{{ $a }}">calcul du prix de revient</a>, appliquée au bâtiment (voir aussi la notion de <a href="https://fr.wikipedia.org/wiki/Prix_de_revient" target="_blank" rel="noopener" class="{{ $a }}">coût de revient</a>).</p>

        <h2 id="erreurs" class="{{ $h2 }}">Les erreurs qui font perdre de l’argent sur un chantier</h2>
        <ul class="mb-6 list-disc ps-6 space-y-2">
            <li><strong class="text-zinc-900">Reprendre un ancien devis</strong> alors que les prix des matériaux ont changé.</li>
            <li><strong class="text-zinc-900">Oublier les temps improductifs</strong> : déchargement, installation, reprises, nettoyage.</li>
            <li><strong class="text-zinc-900">Confondre marge et coefficient</strong> : multiplier par 1,30 ne donne pas 30 % du prix de vente. Voyez le <a href="{{ route('seo.calcul-marge') }}" class="{{ $a }}">calcul de marge</a>.</li>
            <li><strong class="text-zinc-900">Ne jamais comparer</strong> le déboursé prévu avec les dépenses réelles une fois le chantier fini.</li>
        </ul>

        <h2 id="peinture" class="{{ $h2 }}">Deuxième exemple : 1 m² de peinture en deux couches</h2>
        <p class="mb-5">Là encore, les chiffres servent d’illustration.</p>
        <div class="{{ $wrap }}">
            <table class="w-full text-left text-[13px] leading-snug sm:text-[15px]">
                <thead class="bg-[#ffcc00] text-zinc-900"><tr><th class="px-2 sm:px-4 py-3">Poste</th><th class="px-2 sm:px-4 py-3">Calcul</th><th class="px-2 sm:px-4 py-3 text-right">Montant HT</th></tr></thead>
                <tbody class="divide-y divide-zinc-200 bg-white">
                    <tr><td class="px-2 sm:px-4 py-3">Peinture, 2 couches</td><td class="px-2 sm:px-4 py-3">0,25 L × 9 €</td><td class="px-2 sm:px-4 py-3 text-right">2,25 €</td></tr>
                    <tr><td class="px-2 sm:px-4 py-3">Bâche, ruban, petit matériel</td><td class="px-2 sm:px-4 py-3">forfait au m²</td><td class="px-2 sm:px-4 py-3 text-right">0,50 €</td></tr>
                    <tr><td class="px-2 sm:px-4 py-3">Main-d’œuvre</td><td class="px-2 sm:px-4 py-3">0,25 h × 35 €</td><td class="px-2 sm:px-4 py-3 text-right">8,75 €</td></tr>
                    <tr><td class="px-2 sm:px-4 py-3 font-semibold text-zinc-900">Déboursé sec</td><td class="px-2 sm:px-4 py-3">2,25 + 0,50 + 8,75</td><td class="px-2 sm:px-4 py-3 text-right font-semibold text-zinc-900">11,50 €</td></tr>
                    <tr><td class="px-2 sm:px-4 py-3">Prix de vente HT avec K = 1,341</td><td class="px-2 sm:px-4 py-3">11,50 × 1,341</td><td class="px-2 sm:px-4 py-3 text-right">15,42 €</td></tr>
                </tbody>
            </table>
        </div>
        <p class="mb-5">Le même coefficient sert à deux ouvrages tant que vos frais ne changent pas. Refaites-le au moins une fois par an, avec vos comptes.</p>

        <h2 id="devis" class="{{ $h2 }}">Déboursé sec et devis : ce que voit le client</h2>
        <p class="mb-5">Le déboursé sec est un document <strong class="text-zinc-900">interne</strong>. Le client reçoit un devis avec, pour chaque ouvrage, la quantité, le prix de vente unitaire HT, la TVA et le total. Vos frais et votre marge n’y apparaissent pas.</p>
        <ul class="mb-6 list-disc ps-6 space-y-2">
            <li><strong class="text-zinc-900">Décrivez l’ouvrage</strong>, pas seulement les fournitures : « mur en parpaings de 20, fourni et posé ».</li>
            <li><strong class="text-zinc-900">Donnez une durée de validité</strong> : les prix des matériaux bougent.</li>
            <li><strong class="text-zinc-900">Séparez les options</strong> pour que le client puisse en retirer une sans tout refaire.</li>
            <li><strong class="text-zinc-900">Sous-traitance</strong> : le prix du sous-traitant est un coût direct ; ajoutez-le au déboursé ou suivez-le à part, mais toujours de la même manière.</li>
        </ul>

        <h2 id="suivi" class="{{ $h2 }}">Vérifier le déboursé prévu avec les dépenses réelles</h2>
        <p class="mb-5">Un déboursé sec est une prévision. Dans <a href="{{ url('/') }}" class="{{ $a }}">Stokito</a>, le module <strong class="text-zinc-900">Chantiers</strong> permet de la confronter au réel : saisissez votre déboursé total comme budget du chantier, puis rattachez-lui les achats, les dépenses, les sorties de stock et, avec le module Personnel des offres payantes, les journées pointées. Une alerte apparaît à 90 % du budget.</p>
        <figure class="{{ $fig }}">
            <img src="/images/btp/debourse-sec-suivi-chantier.webp" width="1200" height="800" loading="lazy" alt="Fiche chantier dans Stokito pour suivre le déboursé sec réel : facturé HT, coûts HT, marge et budget" class="w-full">
            <figcaption class="{{ $cap }}">Fiche d’un chantier dans Stokito (données fictives) : facturé, coûts, marge et budget.</figcaption>
        </figure>
        <p class="mb-5">Stokito <strong class="text-zinc-900">ne contient pas de bibliothèque d’ouvrages avec déboursés</strong> et ne calcule pas de métré : préparez le déboursé ici ou dans votre tableur, puis faites le devis dans Stokito. Le détail de ce que fait le logiciel pour les artisans est sur la page <a href="{{ route('seo.facturation-btp') }}" class="{{ $a }}">logiciel de facturation BTP</a>.</p>
        <div class="my-8 rounded-2xl bg-zinc-900 text-white p-6 sm:p-8">
            <p class="text-xl font-bold">Du déboursé au devis, puis à la facture</p>
            <p class="mt-2 text-zinc-300">Plan gratuit sans carte bancaire : devis, bons de livraison, stock, chantiers et {{ \App\Support\Plans::FREE_INVOICES_PER_MONTH }} factures par mois.</p>
            <div class="mt-5 flex flex-wrap gap-3">
                <a href="{{ route('register') }}" class="inline-flex items-center h-11 px-5 rounded-lg bg-[#ffcc00] text-zinc-900 font-semibold">Créer un compte gratuit</a>
                <a href="{{ route('demo.login') }}" class="inline-flex items-center h-11 px-5 rounded-lg border border-white/25 font-semibold hover:bg-white/10">Tester la démo</a>
            </div>
        </div>

        <h2 id="faq" class="{{ $h2 }}">Questions fréquentes sur le déboursé sec</h2>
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
        <p class="mt-8 text-sm text-zinc-500">Ce calculateur donne une estimation à partir de vos chiffres ; il ne remplace pas l’étude de prix d’un professionnel ni l’avis de votre expert-comptable.</p>
    </article>
</div>
@endcomponent
