{{-- SEO page (FR), 2026-12-07 — "inventaire de stock" cluster, Semrush FR: inventaire tournant 480 (KD 13), comment faire un
     inventaire 320, inventaire permanent 260, inventaire de stock 210, fiche inventaire 140, inventaire annuel 70.
     Sources read on 2026-12-07: C. com. L123-12 (LEGIARTI000006219304), L123-22 (LEGIARTI000006219327), L123-28
     (LEGIARTI000019289307) ; PCG (ANC, version au 1er janvier 2026) art. 213-34. The ABC rhythm is an example, not a rule.
     App facts checked in app/Livewire/Inventaire/Form.php (integer quantities, gap valued at the product purchase price). --}}
@php
    $url = route('seo.inventaire');
    $l12312 = 'https://www.legifrance.gouv.fr/codes/article_lc/LEGIARTI000006219304';
    $l12322 = 'https://www.legifrance.gouv.fr/codes/article_lc/LEGIARTI000006219327';
    $l12328 = 'https://www.legifrance.gouv.fr/codes/article_lc/LEGIARTI000019289307';
    $pcg = 'https://www.anc.gouv.fr/plan-comptable-general-0';
    $faqs = [
        ['L’inventaire de stock est-il obligatoire ?', 'Pour un commerçant, oui : l’article L123-12 du Code de commerce impose de contrôler par inventaire, au moins une fois tous les douze mois, l’existence et la valeur du patrimoine de l’entreprise, stocks compris. L’article L123-28 prévoit une dérogation pour les personnes physiques au régime micro.'],
        ['Qu’est-ce qu’un inventaire tournant ?', 'C’est un comptage réparti sur l’année : on compte une partie des références à intervalles réguliers, au lieu de tout compter le même jour. Les produits les plus importants sont comptés plus souvent.'],
        ['Quelle différence entre inventaire permanent et inventaire intermittent ?', 'Avec l’inventaire permanent, chaque entrée et chaque sortie est enregistrée : le stock théorique est connu à tout moment. Avec l’inventaire intermittent, le stock n’est connu qu’au moment des comptages.'],
        ['Que doit contenir une fiche d’inventaire ?', 'La date, la zone et le nom de la personne qui compte, puis pour chaque ligne la référence, la désignation, l’emplacement, l’unité et la quantité comptée. Les écarts et les valeurs se calculent après le comptage.'],
        ['Comment calculer un écart d’inventaire ?', 'Écart = quantité comptée − stock théorique. Un résultat négatif est un manquant, un résultat positif un surplus. La valeur de l’écart est l’écart multiplié par le coût du produit.'],
        ['Combien de temps garder les documents d’inventaire ?', 'Le Code de commerce (article L123-22) impose de conserver dix ans les documents comptables et les pièces justificatives. Gardez les feuilles de comptage datées et signées avec ces pièces.'],
    ];
    $jsonLd = json_encode(['@context' => 'https://schema.org', '@graph' => [
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => url('/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Logiciel de gestion de stock gratuit', 'item' => route('seo.logiciel-gratuit')],
                ['@type' => 'ListItem', 'position' => 3, 'name' => 'Inventaire de stock', 'item' => $url],
            ],
        ],
        [
            '@type' => 'Article', 'headline' => 'Inventaire de stock : comment le faire, étape par étape', 'url' => $url, 'inLanguage' => 'fr',
            'datePublished' => '2026-12-07', 'dateModified' => '2026-12-07',
            'image' => asset('images/inventaire/exemple-fiche-inventaire.webp'),
            'author' => ['@type' => 'Organization', '@id' => 'https://stokito.com/#org', 'name' => 'Stokito', 'url' => url('/')],
            'publisher' => ['@type' => 'Organization', '@id' => 'https://stokito.com/#org', 'name' => 'Stokito', 'url' => url('/')],
        ],
        [
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faqs),
        ],
    ]], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $a = 'font-semibold text-zinc-900 underline decoration-amber-400 decoration-2 underline-offset-4';
    $h2 = 'mt-16 mb-5 pt-4 border-t border-zinc-200 text-2xl sm:text-3xl font-bold tracking-tight leading-tight text-zinc-900 scroll-mt-24';
    $h3 = 'mt-8 mb-3 text-xl font-bold text-zinc-900';
    $th = 'text-start font-semibold px-4 py-3';
    $td = 'px-4 py-3 align-top';
    $box = 'my-6 overflow-x-auto rounded-xl border border-zinc-200 bg-white';
@endphp
@component('layouts.public', [
    'title' => 'Inventaire de stock : annuel, tournant + fiche gratuite',
    'description' => 'Comment faire un inventaire de stock : étapes, inventaire tournant et permanent, calcul des écarts et fiche d’inventaire gratuite en Excel et PDF.',
    'canonical' => $url,
    'jsonLd' => $jsonLd,
])
<div>
    <section class="bg-zinc-900 text-white">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 pt-10 pb-14">
            <nav aria-label="Fil d’Ariane" class="text-xs text-zinc-400">
                <a href="{{ url('/') }}" class="hover:text-white">Accueil</a> <span aria-hidden="true">/</span>
                <a href="{{ route('seo.logiciel-gratuit') }}" class="hover:text-white">Logiciel de gestion de stock gratuit</a> <span aria-hidden="true">/</span>
                <span class="text-zinc-300">Inventaire de stock</span>
            </nav>
            <p class="mt-8 text-sm font-semibold text-amber-300">Méthode · inventaire tournant · fiche Excel et PDF</p>
            <h1 class="mt-3 text-4xl sm:text-5xl font-extrabold tracking-tight leading-[1.05]">Inventaire de stock : <span class="text-amber-300">comment le faire, étape par étape</span></h1>
            <p class="mt-5 text-lg text-zinc-300 leading-relaxed">Faire un <strong class="text-white">inventaire de stock</strong>, c’est compter ce qui est réellement en magasin, le comparer au stock enregistré, puis <strong class="text-white">expliquer et corriger les écarts</strong>.</p>
            <div class="mt-7 flex flex-wrap gap-3">
                <a href="#fiche" class="inline-flex items-center h-12 px-6 rounded-lg bg-[#ffcc00] text-zinc-900 font-semibold hover:bg-[#ffd633]">Télécharger la fiche gratuite</a>
                <a href="#tournant" class="inline-flex items-center h-12 px-6 rounded-lg border border-white/25 font-semibold hover:bg-white/10">Inventaire tournant</a>
            </div>
        </div>
    </section>

    <article class="max-w-3xl mx-auto px-4 sm:px-6 py-12 text-[17px] leading-[1.85] text-zinc-700">

        <h2 id="etapes" class="mt-4 mb-5 text-2xl sm:text-3xl font-bold tracking-tight leading-tight text-zinc-900 scroll-mt-24">Comment faire un inventaire en 7 étapes</h2>
        <ol class="mb-6 list-decimal ps-6 space-y-3">
            <li><strong class="text-zinc-900">Choisir la date et le périmètre</strong> : tout le magasin, ou une seule famille de produits. Un moment calme évite les erreurs.</li>
            <li><strong class="text-zinc-900">Ranger et repérer les zones</strong> : un produit au même endroit, des rayons numérotés, des <a href="{{ route('seo.etiquette-code-barre') }}" class="{{ $a }}">étiquettes code barre</a> lisibles.</li>
            <li><strong class="text-zinc-900">Mettre les documents à jour</strong> : réceptions, <a href="{{ route('seo.bon-de-livraison') }}" class="{{ $a }}">bons de livraison</a> et retours saisis avant le comptage.</li>
            <li><strong class="text-zinc-900">Bloquer les mouvements</strong> pendant le comptage, ou noter à part tout ce qui entre et sort.</li>
            <li><strong class="text-zinc-900">Compter à l’aveugle</strong> : la personne qui compte ne voit pas le stock théorique, pour ne pas recopier le chiffre attendu.</li>
            <li><strong class="text-zinc-900">Recompter les gros écarts</strong> et chercher leur cause : document oublié, erreur d’unité (boîte ou pièce), casse, vol.</li>
            <li><strong class="text-zinc-900">Corriger le stock et archiver</strong> : date, noms, quantités comptées, écarts et valeur des écarts.</li>
        </ol>

        <h2 id="obligation" class="{{ $h2 }}">L’inventaire est-il obligatoire ?</h2>
        <p class="mb-5">En France, l’<a href="{{ $l12312 }}" class="{{ $a }}" rel="noopener" target="_blank">article L123-12 du Code de commerce</a> demande à toute personne ayant la qualité de commerçant de « contrôler par inventaire, au moins une fois tous les douze mois, l’existence et la valeur des éléments actifs et passifs du patrimoine de l’entreprise ». Le stock en fait partie.</p>
        <p class="mb-5">L’<a href="{{ $l12328 }}" class="{{ $a }}" rel="noopener" target="_blank">article L123-28</a> permet aux personnes physiques au régime micro de ne pas établir de comptes annuels, par dérogation à ces règles. Elles gardent des obligations de registres. Compter son stock reste utile pour connaître sa marge réelle.</p>
        <p class="mb-5">Les documents comptables et les pièces justificatives se conservent <a href="{{ $l12322 }}" class="{{ $a }}" rel="noopener" target="_blank">pendant dix ans</a> : gardez vos feuilles de comptage datées et signées.</p>

        <h2 id="types" class="{{ $h2 }}">Annuel, permanent, intermittent, tournant : les différences</h2>
        <div class="{{ $box }}">
            <table class="w-full text-[15px]">
                <thead class="bg-zinc-50 text-zinc-500 text-sm"><tr><th class="{{ $th }}">Type</th><th class="{{ $th }}">Principe</th><th class="{{ $th }}">Pour qui</th></tr></thead>
                <tbody class="divide-y divide-zinc-100">
                    <tr><td class="{{ $td }} font-semibold text-zinc-900">Inventaire annuel</td><td class="{{ $td }}">Tout compter une fois, souvent à la clôture de l’exercice</td><td class="{{ $td }}">Petit stock, activité qui peut s’arrêter un jour</td></tr>
                    <tr><td class="{{ $td }} font-semibold text-zinc-900">Inventaire intermittent</td><td class="{{ $td }}">Le stock n’est connu qu’au moment des comptages</td><td class="{{ $td }}">Suivi sans enregistrement des mouvements</td></tr>
                    <tr><td class="{{ $td }} font-semibold text-zinc-900">Inventaire permanent</td><td class="{{ $td }}">Chaque entrée et sortie est enregistrée, le stock théorique est connu à tout moment</td><td class="{{ $td }}">Commerce, négoce, tout stock suivi par logiciel</td></tr>
                    <tr><td class="{{ $td }} font-semibold text-zinc-900">Inventaire tournant</td><td class="{{ $td }}">Compter une partie des références à intervalles réguliers</td><td class="{{ $td }}">Beaucoup de références, pas de fermeture possible</td></tr>
                </tbody>
            </table>
        </div>
        <p class="mb-5">L’inventaire permanent ne remplace pas le comptage : la casse, les vols et les erreurs de saisie ne s’enregistrent pas tout seuls.</p>

        <h2 id="tournant" class="{{ $h2 }}">L’inventaire tournant (comptage cyclique)</h2>
        <p class="mb-5">Au lieu de fermer pour tout compter, vous comptez <strong class="text-zinc-900">quelques références chaque jour ou chaque semaine</strong>. Les erreurs se découvrent plus tôt, quand leur cause se retrouve encore.</p>
        <h3 class="{{ $h3 }}">Organiser le comptage avec la méthode ABC</h3>
        <p class="mb-5">Classez vos produits selon leur poids dans les ventes ou dans la valeur du stock, puis comptez les plus importants plus souvent. Exemple avec 400 références ; le rythme est à adapter à votre activité :</p>
        <div class="{{ $box }}">
            <table class="w-full text-[15px]">
                <thead class="bg-zinc-50 text-zinc-500 text-sm"><tr><th class="{{ $th }}">Classe</th><th class="{{ $th }}">Références</th><th class="{{ $th }}">Rythme</th><th class="{{ $th }}">Comptages par mois</th></tr></thead>
                <tbody class="divide-y divide-zinc-100">
                    <tr><td class="{{ $td }} font-semibold text-zinc-900">A (les plus importants)</td><td class="{{ $td }}">80</td><td class="{{ $td }}">chaque mois</td><td class="{{ $td }}">80</td></tr>
                    <tr><td class="{{ $td }} font-semibold text-zinc-900">B</td><td class="{{ $td }}">120</td><td class="{{ $td }}">chaque trimestre</td><td class="{{ $td }}">40</td></tr>
                    <tr><td class="{{ $td }} font-semibold text-zinc-900">C (nombreux, peu de valeur)</td><td class="{{ $td }}">200</td><td class="{{ $td }}">une fois par an</td><td class="{{ $td }}">environ 17</td></tr>
                </tbody>
            </table>
        </div>
        <p class="mb-5">Soit environ 137 références par mois, <strong class="text-zinc-900">6 à 7 par jour ouvré</strong>, au lieu de 400 en une fois.</p>
        <p class="mb-5">Les textes cités plus haut ne disent pas si un inventaire tournant peut remplacer le comptage de fin d’exercice : faites valider votre organisation par votre expert-comptable.</p>

        <h2 id="fiche" class="{{ $h2 }}">Fiche d’inventaire gratuite (Excel et PDF)</h2>
        <p class="mb-5">Deux fichiers, sans inscription :</p>
        <ul class="mb-6 list-disc ps-6 space-y-2">
            <li><a href="{{ asset('docs/feuille-inventaire-vierge.pdf') }}" class="{{ $a }}">Feuille de comptage à imprimer (PDF)</a> : référence, désignation, emplacement, unité, quantité comptée et signatures. Elle ne montre pas le stock théorique.</li>
            <li><a href="{{ asset('docs/fiche-inventaire-stock.xlsx') }}" class="{{ $a }}">Fiche d’inventaire Excel (.xlsx)</a> : 300 lignes, écarts, valeur comptée et valeur des écarts calculés automatiquement, avec un onglet d’exemple.</li>
        </ul>
        <figure class="my-6">
            <img src="{{ asset('images/inventaire/exemple-fiche-inventaire.webp') }}" width="1650" height="528" loading="lazy" alt="Exemple de fiche d’inventaire remplie : stock théorique, quantité comptée, écart et valeur de l’écart par produit" class="w-full h-auto rounded-xl border border-zinc-200 bg-white">
            <figcaption class="mt-2 text-sm text-zinc-500">Une fiche d’inventaire remplie, avec les écarts et leur valeur. Données fictives.</figcaption>
        </figure>

        <h2 id="ecarts" class="{{ $h2 }}">Calculer les écarts et la valeur du stock</h2>
        <p class="mb-5"><strong class="text-zinc-900">Écart = quantité comptée − stock théorique.</strong> Pour les vis de l’exemple : 45 − 48 = −3 boîtes, soit −12,60 € à 4,20 € la boîte. Sur les quatre lignes, la valeur des écarts est de −72,60 € et le stock compté vaut 1 558,00 €.</p>
        <p class="mb-5">Pour des articles identiques achetés à des prix différents, le <a href="{{ $pcg }}" class="{{ $a }}" rel="noopener" target="_blank">Plan comptable général</a> (article 213-34) prévoit deux méthodes : le <strong class="text-zinc-900">coût moyen pondéré (CUMP)</strong> ou le <strong class="text-zinc-900">premier entré, premier sorti (PEPS, ou FIFO)</strong>. La <a href="{{ route('seo.cump') }}" class="{{ $a }}">calculatrice CUMP et FIFO</a> compare les deux sur vos chiffres.</p>
        <p class="mb-5">Après l’inventaire, vérifiez aussi vos seuils : la <a href="{{ route('seo.stock-securite') }}" class="{{ $a }}">calculatrice de stock de sécurité</a> et le <a href="{{ route('seo.calcul-marge') }}" class="{{ $a }}">calcul de marge</a> ne valent que si le stock est juste.</p>

        <h2 id="stokito" class="{{ $h2 }}">Faire l’inventaire avec Stokito</h2>
        <p class="mb-5">Stokito sert aussi de <a href="{{ route('seo.logiciel-inventaire') }}" class="{{ $a }}">logiciel d’inventaire gratuit</a> :</p>
        <ol class="mb-6 list-decimal ps-6 space-y-2">
            <li>Dans <strong class="text-zinc-900">Catalogue › Inventaire</strong>, ajoutez un inventaire.</li>
            <li>Filtrez par catégorie ou cherchez un produit par référence, nom ou code-barres, puis saisissez la quantité comptée. Les produits laissés vides ne changent pas : vous pouvez donc compter une famille à la fois.</li>
            <li>L’écart s’affiche ligne par ligne, avec sa valeur au prix d’achat de la fiche produit.</li>
            <li>Validez : le stock prend la quantité comptée, chaque écart devient un mouvement de stock, et l’inventaire reste consultable et imprimable.</li>
        </ol>
        <figure class="my-6">
            <img src="{{ asset('images/screens/screen-inventaire.webp') }}?v=20261125m" width="1400" height="871" loading="lazy" alt="Écran d’inventaire dans Stokito : stock système, quantité comptée et écart par produit" class="w-full h-auto rounded-xl border border-zinc-200 bg-white">
            <figcaption class="mt-2 text-sm text-zinc-500">L’inventaire dans Stokito (démo, données fictives).</figcaption>
        </figure>
        <p class="mb-5">Ce que Stokito ne fait pas encore : les quantités comptées sont des nombres entiers, les comptages ne sont pas planifiés automatiquement (pas de classement ABC), et la valeur des écarts n’est pas calculée en CUMP ni en FIFO.</p>
        <p class="mb-5">Voir aussi le <a href="{{ route('seo.logiciel-gratuit') }}" class="{{ $a }}">logiciel de gestion de stock gratuit</a>, la <a href="{{ route('seo.stock-excel') }}" class="{{ $a }}">gestion de stock sur Excel</a> et le <a href="{{ route('blog.show', 'gestion-de-stock') }}" class="{{ $a }}">guide de la gestion de stock</a>.</p>
        <p class="mb-5"><a href="{{ route('register') }}" class="inline-flex items-center h-12 px-6 rounded-lg bg-[#ffcc00] text-zinc-900 font-semibold hover:bg-[#ffd633]">Créer mon compte gratuit</a></p>

        <p class="mb-5">Pour approfondir : <a href="{{ route('blog.show', 'rupture-de-stock-causes-solutions') }}" class="{{ $a }}">rupture de stock : causes et solutions</a> et <a href="{{ route('blog.show', 'gestion-de-stock-quincaillerie-btp') }}" class="{{ $a }}">gestion de stock d’une quincaillerie ou d’un négoce BTP</a>. Voir aussi : <a href="{{ route('blog.show', 'rotation-des-stocks-formule-calcul') }}" class="{{ $a }}">taux de rotation des stocks</a> et <a href="{{ route('blog.show', 'stock-dormant-surstock-comment-reduire') }}" class="{{ $a }}">stock dormant et surstock</a>. À lire aussi : <a href="{{ route('blog.show', 'methode-abc-pareto-gestion-de-stock') }}" class="{{ $a }}">méthode ABC (Pareto)</a>. Pour piloter votre stock : <a href="{{ route('blog.show', 'indicateurs-gestion-de-stock-kpi-formules') }}" class="{{ $a }}">les 8 indicateurs de gestion de stock (KPI)</a>.</p>

        <p class="mb-5">À lire aussi : <a href="{{ route('blog.show', 'ecart-d-inventaire-calcul-causes-reduire') }}" class="{{ $a }}">écart d’inventaire : calcul, causes et réduction</a>.</p>

        <h2 id="faq" class="{{ $h2 }}">Questions fréquentes sur l’inventaire de stock</h2>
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
        <p class="mt-8 text-sm text-zinc-500">Informations générales vérifiées en décembre 2026, pour la France. Cette page ne remplace pas l’avis d’un expert-comptable.</p>
    </article>
</div>
    <x-liens-metiers bloc />
@endcomponent
