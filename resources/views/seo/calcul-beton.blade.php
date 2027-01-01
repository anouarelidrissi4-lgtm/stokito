{{-- SEO tool page (FR), 2027-01-01 — Semrush FR « calcul béton » 1 000/mois (KD 25) + « calculateur béton » 480 (KD 19), export du propriétaire.
     Quantities are usual orders of magnitude per m³ (sand 680 kg, gravel 1 200 kg, water 175 L), not a mix design. Calculator in the browser (Alpine). --}}
@php
    $url = route('seo.calcul-beton');
    $img = 'https://stokito.com/images/btp/';
    $faqs = [
        ['Comment calculer le volume de béton ?', 'Pour une dalle : longueur × largeur × épaisseur, toutes en mètres. Une dalle de 5 m × 4 m sur 12 cm fait 5 × 4 × 0,12 = 2,4 m³. Ajoutez 5 à 10 % pour les pertes.'],
        ['Combien de sacs de ciment pour 1 m³ de béton ?', 'À 350 kg de ciment par m³ : 10 sacs de 35 kg, 14 sacs de 25 kg ou 7 sacs de 50 kg.'],
        ['Quelle quantité de sable et de gravier pour 1 m³ ?', 'En ordre de grandeur, environ 680 kg de sable et 1 200 kg de gravier pour 1 m³, avec environ 175 litres d’eau. Les quantités exactes dépendent de vos granulats et de leur humidité.'],
        ['Quel dosage pour une dalle ?', 'Le dosage courant d’une dalle en béton armé est de 350 kg de ciment par m³. Pour un ouvrage porteur, suivez les plans et l’étude du bureau d’études.'],
        ['Faut-il préparer le béton ou le commander en toupie ?', 'Pour quelques poteaux ou une petite dalle, la bétonnière convient. Au-delà d’un à deux m³, comparez avec le béton prêt à l’emploi livré en toupie : il arrive en une fois, avec une qualité régulière.'],
        ['Combien pèse 1 m³ de béton ?', 'Environ 2,4 tonnes pour un béton courant frais. C’est à prévoir pour le transport et pour ce que le support peut recevoir.'],
    ];
    $jsonLd = json_encode(['@context' => 'https://schema.org', '@graph' => [
        ['@type' => 'WebPage', '@id' => $url.'#page', 'url' => $url, 'name' => 'Calcul béton : calculateur de volume, ciment, sable et gravier', 'inLanguage' => 'fr', 'dateModified' => '2027-01-01',
            'about' => 'Calcul des quantités de béton', 'primaryImageOfPage' => $img.'calcul-beton-volume-dalle.webp'],
        ['@type' => 'BreadcrumbList', 'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => url('/')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Calcul béton', 'item' => $url],
        ]],
        ['@type' => 'WebApplication', 'name' => 'Calculateur béton', 'url' => $url, 'applicationCategory' => 'UtilitiesApplication', 'operatingSystem' => 'Tous (navigateur web)',
            'inLanguage' => 'fr', 'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'EUR'],
            'publisher' => ['@type' => 'Organization', '@id' => 'https://stokito.com/#org', 'name' => 'Stokito', 'url' => url('/')]],
        ['@type' => 'FAQPage', 'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faqs)],
    ]], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $a = 'font-semibold text-zinc-900 underline decoration-amber-400 decoration-2 underline-offset-4';
    $h2 = 'mt-16 mb-5 pt-4 border-t border-zinc-200 text-2xl sm:text-3xl font-bold tracking-tight leading-tight text-zinc-900 scroll-mt-24';
    $h3 = 'mt-8 mb-2 text-xl font-bold text-zinc-900';
    $code = 'block mb-5 overflow-x-auto rounded-lg border border-zinc-200 bg-white px-4 py-3 text-sm';
    $input = 'mt-1 w-full min-w-0 h-11 rounded-lg border border-zinc-300 bg-white px-3 text-zinc-900';
    $tab = 'h-11 px-5 rounded-lg border border-zinc-300 font-semibold';
    $wrap = 'mb-6 overflow-x-auto rounded-xl border border-zinc-200';
    $fig = 'my-8 overflow-hidden rounded-xl border border-zinc-200 bg-white';
    $cap = 'border-t border-zinc-200 px-3 py-2 text-xs text-zinc-600';
@endphp
@component('layouts.public', [
    'title' => 'Calcul béton : calculateur m³, ciment, sable, gravier',
    'description' => 'Calcul béton gratuit : volume en m³ d’une dalle ou d’un poteau, sacs de ciment, sable, gravier et eau selon le dosage. Formules, tableaux et exemple.',
    'canonical' => $url,
    'jsonLd' => $jsonLd,
    'ogImage' => $img.'calcul-beton-volume-dalle.webp',
    'ogImageAlt' => 'Calcul béton : volume d’une dalle = longueur × largeur × épaisseur',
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
                <a href="{{ url('/') }}" class="hover:text-white">Accueil</a> <span aria-hidden="true">/</span> <span class="text-zinc-300">Calcul béton</span>
            </nav>
            <p class="mt-8 text-sm font-semibold text-amber-300">Gratuit · sans inscription · dalle, semelle, poteau</p>
            <h1 class="mt-3 text-4xl sm:text-5xl font-extrabold tracking-tight leading-[1.05]">Calcul béton : <span class="text-amber-300">volume, ciment, sable et gravier</span></h1>
            <p class="mt-5 text-lg text-zinc-300 leading-relaxed">Pour un calcul béton, on multiplie <strong class="text-white">longueur × largeur × épaisseur</strong>, puis on applique le dosage. Entrez vos dimensions : le calculateur donne le volume, les sacs de ciment, le sable, le gravier et l’eau.</p>
        </div>
    </section>

    <section id="calculateur" class="max-w-3xl mx-auto px-4 sm:px-6 pt-10 scroll-mt-24" x-data="stkBetonApp()">
        <div class="rounded-2xl border border-zinc-200 bg-white p-4 sm:p-8 shadow-lg">
            <h2 class="text-xl font-bold text-zinc-900">Calculateur béton</h2>
            <div class="mt-4 flex flex-wrap gap-3" role="group" aria-label="Forme de l’ouvrage">
                <button type="button" @click="forme = 'rect'" :class="forme === 'rect' ? 'bg-zinc-900 text-white' : 'bg-white text-zinc-900'" class="{{ $tab }}">Dalle ou semelle</button>
                <button type="button" @click="forme = 'rond'" :class="forme === 'rond' ? 'bg-zinc-900 text-white' : 'bg-white text-zinc-900'" class="{{ $tab }}">Poteau ou plot rond</button>
            </div>
            <div class="mt-5 grid sm:grid-cols-3 gap-4 text-sm font-semibold text-zinc-700">
                <label class="block" x-show="forme === 'rect'">Longueur (m)<input type="text" inputmode="decimal" x-model="longueur" class="{{ $input }}"></label>
                <label class="block" x-show="forme === 'rect'">Largeur (m)<input type="text" inputmode="decimal" x-model="largeur" class="{{ $input }}"></label>
                <label class="block" x-show="forme === 'rect'">Épaisseur (cm)<input type="text" inputmode="decimal" x-model="epaisseur" class="{{ $input }}"></label>
                <label class="block" x-show="forme === 'rond'" x-cloak>Diamètre (cm)<input type="text" inputmode="decimal" x-model="diametre" class="{{ $input }}"></label>
                <label class="block" x-show="forme === 'rond'" x-cloak>Hauteur (m)<input type="text" inputmode="decimal" x-model="hauteur" class="{{ $input }}"></label>
                <label class="block">Nombre d’ouvrages identiques<input type="text" inputmode="decimal" x-model="nombre" class="{{ $input }}"></label>
                <label class="block">Dosage en ciment
                    <select x-model="dosage" class="{{ $input }}">
                        <option value="150">150 kg/m³</option>
                        <option value="250">250 kg/m³</option>
                        <option value="300">300 kg/m³</option>
                        <option value="350">350 kg/m³</option>
                        <option value="400">400 kg/m³</option>
                    </select>
                </label>
                <label class="block">Sac de ciment
                    <select x-model="sac" class="{{ $input }}">
                        <option value="25">25 kg</option>
                        <option value="35">35 kg</option>
                        <option value="50">50 kg</option>
                    </select>
                </label>
                <label class="block">Pertes (%)<input type="text" inputmode="decimal" x-model="pertes" class="{{ $input }}"></label>
            </div>

            <p class="mt-5 rounded-lg border-l-4 border-red-400 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700" x-show="!r.ok" x-text="r.erreur" role="alert"></p>

            <div x-show="r.ok" x-cloak aria-live="polite">
                <div class="mt-6 grid sm:grid-cols-2 gap-4">
                    <div class="rounded-xl bg-[#ffcc00] p-4 text-zinc-900"><p class="text-sm font-semibold">Volume à commander (pertes comprises)</p><p class="text-3xl font-extrabold" data-r="volume" x-text="r.ok ? dec(r.avecPertes, 2) + ' m³' : ''"></p><p class="mt-1 text-sm" x-text="r.ok ? 'Volume net : ' + dec(r.volume, 2) + ' m³' : ''"></p></div>
                    <div class="rounded-xl bg-zinc-900 p-4 text-white"><p class="text-sm font-semibold">Ciment</p><p class="text-3xl font-extrabold" data-r="sacs" x-text="r.ok ? r.sacs + ' sacs' : ''"></p><p class="mt-1 text-sm" x-text="r.ok ? dec(r.ciment, 0) + ' kg, en sacs de ' + sac + ' kg' : ''"></p></div>
                </div>
                <div class="mt-4 grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="rounded-xl border border-zinc-200 p-4 text-zinc-900"><p class="text-sm font-semibold">Sable</p><p class="text-2xl font-extrabold" data-r="sable" x-text="r.ok ? dec(r.sable / 1000, 2) + ' t' : ''"></p></div>
                    <div class="rounded-xl border border-zinc-200 p-4 text-zinc-900"><p class="text-sm font-semibold">Gravier</p><p class="text-2xl font-extrabold" data-r="gravier" x-text="r.ok ? dec(r.gravier / 1000, 2) + ' t' : ''"></p></div>
                    <div class="rounded-xl border border-zinc-200 p-4 text-zinc-900"><p class="text-sm font-semibold">Eau (environ)</p><p class="text-2xl font-extrabold" data-r="eau" x-text="r.ok ? dec(r.eau, 0) + ' L' : ''"></p></div>
                </div>
                <p class="mt-4 text-sm text-zinc-500">Ordres de grandeur pour préparer un achat ; ce n’est pas une étude de formulation.</p>
            </div>
        </div>
    </section>

    <article class="max-w-3xl mx-auto px-4 sm:px-6 py-12 text-[17px] leading-[1.85] text-zinc-700">

        <h2 id="formule" class="mt-4 mb-5 text-2xl sm:text-3xl font-bold tracking-tight leading-tight text-zinc-900 scroll-mt-24">Calcul béton : la formule du volume</h2>
        <code class="{{ $code }}">dalle, semelle : volume (m³) = longueur (m) × largeur (m) × épaisseur (m)</code>
        <code class="{{ $code }}">poteau, plot rond : volume (m³) = 3,1416 × rayon (m)² × hauteur (m)</code>
        <p class="mb-5">Le piège le plus courant est l’unité : une épaisseur de 12 cm s’écrit <strong class="text-zinc-900">0,12 m</strong>. Une forme compliquée se découpe en rectangles ; calculez chacun puis additionnez.</p>
        <figure class="{{ $fig }}">
            <img src="/images/btp/calcul-beton-volume-dalle.webp" width="1200" height="620" loading="lazy" alt="Calcul béton d’une dalle : longueur 5 m × largeur 4 m × épaisseur 0,12 m = 2,4 m³" class="w-full">
            <figcaption class="{{ $cap }}">Volume d’une dalle : les trois dimensions en mètres.</figcaption>
        </figure>

        <h2 id="exemple" class="{{ $h2 }}">Exemple : une terrasse de 5 m × 4 m sur 12 cm</h2>
        <div class="{{ $wrap }}">
            <table class="w-full text-left text-[13px] leading-snug sm:text-[15px]">
                <thead class="bg-[#ffcc00] text-zinc-900"><tr><th class="px-2 sm:px-4 py-3">Étape</th><th class="px-2 sm:px-4 py-3">Calcul</th><th class="px-2 sm:px-4 py-3 text-right">Résultat</th></tr></thead>
                <tbody class="divide-y divide-zinc-200 bg-white">
                    <tr><td class="px-2 sm:px-4 py-3">Volume net</td><td class="px-2 sm:px-4 py-3">5 × 4 × 0,12</td><td class="px-2 sm:px-4 py-3 text-right">2,4 m³</td></tr>
                    <tr><td class="px-2 sm:px-4 py-3">Avec 5 % de pertes</td><td class="px-2 sm:px-4 py-3">2,4 × 1,05</td><td class="px-2 sm:px-4 py-3 text-right">2,52 m³</td></tr>
                    <tr><td class="px-2 sm:px-4 py-3">Ciment à 350 kg/m³</td><td class="px-2 sm:px-4 py-3">2,52 × 350</td><td class="px-2 sm:px-4 py-3 text-right">882 kg, 26 sacs de 35 kg</td></tr>
                    <tr><td class="px-2 sm:px-4 py-3">Sable</td><td class="px-2 sm:px-4 py-3">2,52 × 680</td><td class="px-2 sm:px-4 py-3 text-right">1,71 t</td></tr>
                    <tr><td class="px-2 sm:px-4 py-3">Gravier</td><td class="px-2 sm:px-4 py-3">2,52 × 1 200</td><td class="px-2 sm:px-4 py-3 text-right">3,02 t</td></tr>
                    <tr><td class="px-2 sm:px-4 py-3">Eau</td><td class="px-2 sm:px-4 py-3">2,52 × 175</td><td class="px-2 sm:px-4 py-3 text-right">environ 440 L</td></tr>
                </tbody>
            </table>
        </div>
        <p class="mb-5">Avec presque 5 tonnes de sable et gravier à manutentionner, c’est typiquement le volume pour lequel on compare la bétonnière et la toupie.</p>

        <h2 id="dosage" class="{{ $h2 }}">Quel dosage choisir : ciment par m³ selon l’ouvrage</h2>
        <div class="{{ $wrap }}">
            <table class="w-full text-left text-[13px] leading-snug sm:text-[15px]">
                <thead class="bg-[#ffcc00] text-zinc-900"><tr><th class="px-2 sm:px-4 py-3">Dosage</th><th class="px-2 sm:px-4 py-3">Usage courant</th><th class="px-2 sm:px-4 py-3 text-right">Sacs de 35 kg par m³</th><th class="px-2 sm:px-4 py-3 text-right">Sacs de 25 kg</th></tr></thead>
                <tbody class="divide-y divide-zinc-200 bg-white">
                    <tr><td class="px-2 sm:px-4 py-3 font-semibold text-zinc-900">150 kg</td><td class="px-2 sm:px-4 py-3">Béton de propreté sous les fondations</td><td class="px-2 sm:px-4 py-3 text-right">4,3</td><td class="px-2 sm:px-4 py-3 text-right">6</td></tr>
                    <tr><td class="px-2 sm:px-4 py-3 font-semibold text-zinc-900">250 kg</td><td class="px-2 sm:px-4 py-3">Remplissage, ouvrages peu sollicités</td><td class="px-2 sm:px-4 py-3 text-right">7,1</td><td class="px-2 sm:px-4 py-3 text-right">10</td></tr>
                    <tr><td class="px-2 sm:px-4 py-3 font-semibold text-zinc-900">300 kg</td><td class="px-2 sm:px-4 py-3">Semelles et dallages courants</td><td class="px-2 sm:px-4 py-3 text-right">8,6</td><td class="px-2 sm:px-4 py-3 text-right">12</td></tr>
                    <tr><td class="px-2 sm:px-4 py-3 font-semibold text-zinc-900">350 kg</td><td class="px-2 sm:px-4 py-3">Dalles, poteaux, poutres en béton armé</td><td class="px-2 sm:px-4 py-3 text-right">10</td><td class="px-2 sm:px-4 py-3 text-right">14</td></tr>
                    <tr><td class="px-2 sm:px-4 py-3 font-semibold text-zinc-900">400 kg</td><td class="px-2 sm:px-4 py-3">Ouvrages très sollicités</td><td class="px-2 sm:px-4 py-3 text-right">11,4</td><td class="px-2 sm:px-4 py-3 text-right">16</td></tr>
                </tbody>
            </table>
        </div>
        <p class="mb-5">Ces usages sont indicatifs. Un élément porteur (plancher, poutre, fondation d’une maison) se fait selon les plans : la classe de résistance et l’exposition du béton comptent autant que le poids de ciment. Pour aller plus loin : l’article <a href="https://fr.wikipedia.org/wiki/B%C3%A9ton" target="_blank" rel="noopener" class="{{ $a }}">Béton</a> et la documentation d’<a href="https://www.infociments.fr/betons" target="_blank" rel="noopener" class="{{ $a }}">Infociments</a>.</p>

        <h2 id="sac" class="{{ $h2 }}">La recette pour 1 sac de ciment de 35 kg</h2>
        <p class="mb-5">Sur le chantier, on gâche rarement 1 m³ d’un coup. À 350 kg/m³, <strong class="text-zinc-900">un sac de 35 kg donne environ 0,1 m³ de béton</strong> avec :</p>
        <ul class="mb-6 list-disc ps-6 space-y-2">
            <li>environ <strong class="text-zinc-900">68 kg de sable</strong> ;</li>
            <li>environ <strong class="text-zinc-900">120 kg de gravier</strong> ;</li>
            <li>environ <strong class="text-zinc-900">17 litres d’eau</strong>, moins si le sable est mouillé.</li>
        </ul>
        <h3 class="{{ $h3 }}">L’ordre qui marche à la bétonnière</h3>
        <p class="mb-5">Mettez une partie de l’eau, puis le gravier, le ciment, le sable, et complétez avec le reste d’eau petit à petit. Trop d’eau rend le béton facile à tirer mais moins résistant et plus sujet aux fissures. Portez des gants et des bottes : le ciment frais brûle la peau.</p>

        <h2 id="volumes" class="{{ $h2 }}">Volumes de béton pour les dalles les plus courantes</h2>
        <div class="{{ $wrap }}">
            <table class="w-full text-left text-[13px] leading-snug sm:text-[15px]">
                <thead class="bg-[#ffcc00] text-zinc-900"><tr><th class="px-2 sm:px-4 py-3">Surface</th><th class="px-2 sm:px-4 py-3 text-right">10 cm</th><th class="px-2 sm:px-4 py-3 text-right">12 cm</th><th class="px-2 sm:px-4 py-3 text-right">15 cm</th></tr></thead>
                <tbody class="divide-y divide-zinc-200 bg-white">
                    <tr><td class="px-2 sm:px-4 py-3">10 m²</td><td class="px-2 sm:px-4 py-3 text-right">1,0 m³</td><td class="px-2 sm:px-4 py-3 text-right">1,2 m³</td><td class="px-2 sm:px-4 py-3 text-right">1,5 m³</td></tr>
                    <tr><td class="px-2 sm:px-4 py-3">20 m²</td><td class="px-2 sm:px-4 py-3 text-right">2,0 m³</td><td class="px-2 sm:px-4 py-3 text-right">2,4 m³</td><td class="px-2 sm:px-4 py-3 text-right">3,0 m³</td></tr>
                    <tr><td class="px-2 sm:px-4 py-3">30 m²</td><td class="px-2 sm:px-4 py-3 text-right">3,0 m³</td><td class="px-2 sm:px-4 py-3 text-right">3,6 m³</td><td class="px-2 sm:px-4 py-3 text-right">4,5 m³</td></tr>
                    <tr><td class="px-2 sm:px-4 py-3">50 m²</td><td class="px-2 sm:px-4 py-3 text-right">5,0 m³</td><td class="px-2 sm:px-4 py-3 text-right">6,0 m³</td><td class="px-2 sm:px-4 py-3 text-right">7,5 m³</td></tr>
                </tbody>
            </table>
        </div>
        <p class="mb-5">Volumes nets, sans les pertes. Un support mal nivelé consomme vite plusieurs centimètres de plus : mesurez l’épaisseur en plusieurs points avant de commander.</p>

        <h2 id="autres" class="{{ $h2 }}">Semelle filante et poteaux : deux autres calculs</h2>
        <h3 class="{{ $h3 }}">Une semelle filante de 20 m</h3>
        <p class="mb-5">Une semelle de 20 m de long, 40 cm de large et 25 cm de haut : 20 × 0,40 × 0,25 = <strong class="text-zinc-900">2 m³</strong> nets. Avec 10 % de pertes, parce que le fond de fouille est rarement régulier, on prévoit 2,2 m³, soit 660 kg de ciment à 300 kg/m³ : 19 sacs de 35 kg. Dans le calculateur, choisissez « Dalle ou semelle » et saisissez 20, 0,40 et 25.</p>
        <h3 class="{{ $h3 }}">Six poteaux ronds de 30 cm</h3>
        <p class="mb-5">Un poteau de 30 cm de diamètre et 3 m de haut : 3,1416 × 0,15² × 3 = 0,21 m³. Pour six poteaux, 1,27 m³ nets. Choisissez « Poteau ou plot rond », puis indiquez 6 dans le nombre d’ouvrages.</p>

        <h2 id="toupie" class="{{ $h2 }}">Bétonnière ou toupie : comment décider</h2>
        <div class="{{ $wrap }}">
            <table class="w-full text-left text-[13px] leading-snug sm:text-[15px]">
                <thead class="bg-[#ffcc00] text-zinc-900"><tr><th class="px-2 sm:px-4 py-3">Critère</th><th class="px-2 sm:px-4 py-3">Bétonnière sur place</th><th class="px-2 sm:px-4 py-3">Béton prêt à l’emploi</th></tr></thead>
                <tbody class="divide-y divide-zinc-200 bg-white">
                    <tr><td class="px-2 sm:px-4 py-3 font-semibold text-zinc-900">Volume</td><td class="px-2 sm:px-4 py-3">Petites quantités, en plusieurs fois</td><td class="px-2 sm:px-4 py-3">À partir d’un à deux m³ d’un seul coup</td></tr>
                    <tr><td class="px-2 sm:px-4 py-3 font-semibold text-zinc-900">Main-d’œuvre</td><td class="px-2 sm:px-4 py-3">Gâchage et brouettage à compter</td><td class="px-2 sm:px-4 py-3">Mise en place seulement, mais sans pause</td></tr>
                    <tr><td class="px-2 sm:px-4 py-3 font-semibold text-zinc-900">Régularité</td><td class="px-2 sm:px-4 py-3">Dépend des seaux et de l’eau ajoutée</td><td class="px-2 sm:px-4 py-3">Formule préparée en centrale</td></tr>
                    <tr><td class="px-2 sm:px-4 py-3 font-semibold text-zinc-900">Accès</td><td class="px-2 sm:px-4 py-3">Passe partout</td><td class="px-2 sm:px-4 py-3">Le camion doit approcher, sinon pompe</td></tr>
                </tbody>
            </table>
        </div>
        <p class="mb-5">Les centrales appliquent souvent un volume minimum et des frais pour un camion incomplet : demandez le prix livré avant de comparer avec vos sacs et vos granulats.</p>

        <h2 id="preparer" class="{{ $h2 }}">Avant et après le coulage d’une dalle</h2>
        <ol class="mb-6 list-decimal ps-6 space-y-2">
            <li><strong class="text-zinc-900">Le fond</strong> : terre végétale retirée, sol compacté, couche de graviers (hérisson) nivelée.</li>
            <li><strong class="text-zinc-900">Le coffrage</strong> : planches bien calées, à la bonne hauteur, avec une légère pente pour évacuer l’eau dehors.</li>
            <li><strong class="text-zinc-900">Le ferraillage</strong> : treillis soudé posé sur des cales, jamais à même le sol.</li>
            <li><strong class="text-zinc-900">Le coulage</strong> : en une fois si possible, tiré à la règle, puis taloché.</li>
            <li><strong class="text-zinc-900">La cure</strong> : gardez la surface humide ou couverte plusieurs jours ; un béton qui sèche trop vite fissure.</li>
        </ol>
        <p class="mb-5">Évitez de couler quand il gèle ou par forte chaleur sans protection. La résistance de référence d’un béton se mesure à 28 jours : attendez avant de charger fortement l’ouvrage.</p>

        <h2 id="erreurs" class="{{ $h2 }}">Les erreurs qui faussent la quantité</h2>
        <ul class="mb-6 list-disc ps-6 space-y-2">
            <li>Saisir l’épaisseur en mètres dans un champ en centimètres, ou l’inverse.</li>
            <li>Mesurer une seule fois une épaisseur qui varie d’un coin à l’autre.</li>
            <li>Oublier les pertes : fond de bétonnière, coffrage qui s’écarte, sol irrégulier.</li>
            <li>Commander le ciment au plus juste : arrondissez au sac supérieur.</li>
        </ul>

        <h2 id="devis" class="{{ $h2 }}">Du calcul béton au devis et au stock</h2>
        <p class="mb-5">Les quantités servent deux fois : pour acheter, et pour chiffrer le client. Multipliez-les par vos prix d’achat et ajoutez le temps de coulage : vous avez le <a href="{{ route('seo.debourse-sec') }}" class="{{ $a }}">déboursé sec</a> de l’ouvrage, puis son prix de vente.</p>
        <p class="mb-5">Dans <a href="{{ url('/') }}" class="{{ $a }}">Stokito</a>, ciment, sable et gravier sont des produits avec leur stock et leur prix d’achat. Vous les reprenez sur un devis, et une sortie de stock vers un chantier ajoute leur coût à ce chantier. Stokito ne calcule pas les volumes : utilisez cette page, puis saisissez les quantités.</p>
        <figure class="{{ $fig }}">
            <img src="/images/btp/calcul-beton-devis-ciment-sable-gravier.webp" width="1200" height="800" loading="lazy" alt="Devis dans Stokito avec les quantités du calcul béton : ciment, sable, gravier et main-d’œuvre" class="w-full">
            <figcaption class="{{ $cap }}">Un devis avec les quantités de la terrasse (données fictives).</figcaption>
        </figure>
        <figure class="{{ $fig }}">
            <img src="/images/btp/calcul-beton-stock-materiaux.webp" width="1200" height="800" loading="lazy" alt="Liste des produits Stokito avec le stock de ciment, sable, gravier et treillis soudé" class="w-full">
            <figcaption class="{{ $cap }}">Le stock de matériaux, avec prix d’achat et seuil d’alerte (données fictives).</figcaption>
        </figure>
        <p class="mb-5">Pour les artisans, la page <a href="{{ route('seo.facturation-btp') }}" class="{{ $a }}">logiciel de facturation BTP</a> détaille les devis, la TVA travaux et l’assurance décennale.</p>
        <div class="my-8 rounded-2xl bg-zinc-900 text-white p-6 sm:p-8">
            <p class="text-xl font-bold">Vos devis et votre stock de matériaux au même endroit</p>
            <p class="mt-2 text-zinc-300">Plan gratuit sans carte bancaire : devis, bons de livraison, stock et {{ \App\Support\Plans::FREE_INVOICES_PER_MONTH }} factures par mois.</p>
            <div class="mt-5 flex flex-wrap gap-3">
                <a href="{{ route('register') }}" class="inline-flex items-center h-11 px-5 rounded-lg bg-[#ffcc00] text-zinc-900 font-semibold">Créer un compte gratuit</a>
                <a href="{{ route('demo.login') }}" class="inline-flex items-center h-11 px-5 rounded-lg border border-white/25 font-semibold hover:bg-white/10">Tester la démo</a>
            </div>
        </div>

        <h2 id="faq" class="{{ $h2 }}">Questions fréquentes sur le calcul du béton</h2>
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
    </article>
</div>
@endcomponent
