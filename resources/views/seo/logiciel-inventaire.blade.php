{{-- SEO page (FR), 2026-12-08 — "logiciel inventaire" (1 000, KD 22, CPC $5.04), Semrush FR. SERP = "free software" lists, so the
     page stays on stock counting and answers the choosing questions honestly. How-to lives in /inventaire-de-stock.
     App facts checked in app/Livewire/Inventaire/Form.php: counts are saved as a draft per user (App\Support\InventaireDraft),
     system stock always visible, integer quantities, gap valued at the product purchase price, barcode = exact search.
     Screenshots: temporary copy of the app with demo data (stockpilot-seo/logiciel-inventaire/shots.py). --}}
@php
    $url = route('seo.logiciel-inventaire');
    $free = \App\Support\Plans::FREE_INVOICES_PER_MONTH;
    $pro = \App\Support\Plans::PRICES['pro']['annee']['EUR'];
    $faqs = [
        ['Existe-t-il un logiciel d’inventaire gratuit ?', 'Oui. L’inventaire fait partie du plan gratuit de Stokito, sans carte bancaire. Les limites du plan gratuit portent sur le nombre de factures ('.$free.' par mois) et sur les fonctions IA, pas sur l’inventaire.'],
        ['Faut-il installer un logiciel ?', 'Non. Stokito s’utilise dans le navigateur, sur ordinateur, tablette ou téléphone, avec une connexion Internet.'],
        ['Peut-on faire l’inventaire avec un téléphone ?', 'Oui, dans le navigateur du téléphone : le produit, la quantité comptée et l’écart tiennent sur l’écran, et la saisie est enregistrée si vous quittez la page.'],
        ['Peut-on utiliser une douchette code-barres ?', 'Oui pour trouver un produit : la douchette écrit le code dans la recherche. La quantité comptée se saisit ensuite ; chaque lecture n’ajoute pas une unité.'],
        ['Peut-on importer ses produits depuis Excel ?', 'Oui. Les produits s’importent avec leurs références, désignations, catégories, unités, prix et quantités, puis vous les vérifiez avec un premier inventaire.'],
        ['Quelle différence avec un logiciel de gestion de stock ?', 'La gestion de stock suit les entrées et les sorties au quotidien. L’inventaire vérifie, par un comptage, que le stock enregistré correspond à ce qui est en magasin. Stokito fait les deux.'],
    ];
    $jsonLd = json_encode(['@context' => 'https://schema.org', '@graph' => [
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => url('/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Logiciel de gestion de stock gratuit', 'item' => route('seo.logiciel-gratuit')],
                ['@type' => 'ListItem', 'position' => 3, 'name' => 'Logiciel d’inventaire gratuit', 'item' => $url],
            ],
        ],
        [
            '@type' => 'SoftwareApplication', '@id' => 'https://stokito.com/#software', 'publisher' => ['@type' => 'Organization', '@id' => 'https://stokito.com/#org', 'name' => 'Stokito', 'url' => 'https://stokito.com/'],
            'name' => 'Stokito',
            'applicationCategory' => 'BusinessApplication',
            'operatingSystem' => 'Web',
            'url' => url('/'),
            'description' => 'Logiciel de gestion de stock en ligne relié aux devis, bons de livraison et factures.',
            'screenshot' => asset('images/inventaire/logiciel-inventaire-saisie.webp'),
            'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'EUR'],
        ],
        [
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faqs),
        ],
    ]], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $a = 'font-semibold text-zinc-900 underline decoration-amber-400 decoration-2 underline-offset-4';
    $h2 = 'mt-16 mb-5 pt-4 border-t border-zinc-200 text-2xl sm:text-3xl font-bold tracking-tight leading-tight text-zinc-900 scroll-mt-24';
    $wrap = 'my-6 overflow-x-auto rounded-xl border border-zinc-200 bg-white';
    $th = 'text-start font-semibold px-4 py-3';
    $td = 'px-4 py-3 align-top';
    $cta = 'inline-flex items-center h-12 px-6 rounded-lg bg-[#ffcc00] text-zinc-900 font-semibold hover:bg-[#ffd633]';
@endphp
@component('layouts.public', [
    'title' => 'Logiciel d’inventaire gratuit en ligne : comptage et écarts',
    'description' => 'Logiciel d’inventaire gratuit en ligne : saisissez les quantités comptées, voyez les écarts et leur valeur, corrigez le stock. Sans installation.',
    'canonical' => $url,
    'jsonLd' => $jsonLd,
])
<div>
    <section class="bg-zinc-900 text-white">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 pt-10 pb-14">
            <nav aria-label="Fil d’Ariane" class="text-xs text-zinc-400">
                <a href="{{ url('/') }}" class="hover:text-white">Accueil</a> <span aria-hidden="true">/</span>
                <a href="{{ route('seo.logiciel-gratuit') }}" class="hover:text-white">Logiciel de gestion de stock gratuit</a> <span aria-hidden="true">/</span>
                <span class="text-zinc-300">Logiciel d’inventaire</span>
            </nav>
            <p class="mt-8 text-sm font-semibold text-amber-300">Gratuit · en ligne · sans installation</p>
            <h1 class="mt-3 text-4xl sm:text-5xl font-extrabold tracking-tight leading-[1.05]">Logiciel d’inventaire gratuit : <span class="text-amber-300">comptez, comparez, corrigez</span></h1>
            <p class="mt-5 text-lg text-zinc-300 leading-relaxed">Vous saisissez ce que vous avez compté. Stokito le compare au stock enregistré, montre <strong class="text-white">chaque écart et sa valeur</strong>, puis met le stock à jour en une validation.</p>
            <div class="mt-7 flex flex-wrap gap-3">
                <a href="{{ route('register') }}" class="{{ $cta }}">Créer un compte gratuit</a>
                <a href="{{ route('demo.login') }}" rel="nofollow" class="inline-flex items-center h-12 px-6 rounded-lg border border-white/25 font-semibold hover:bg-white/10">Tester la démo</a>
            </div>
        </div>
    </section>

    <article class="max-w-3xl mx-auto px-4 sm:px-6 py-12 text-[17px] leading-[1.85] text-zinc-700">

        <h2 id="saisie" class="mt-4 mb-5 text-2xl sm:text-3xl font-bold tracking-tight leading-tight text-zinc-900 scroll-mt-24">La saisie du comptage</h2>
        <figure class="mb-6">
            <img src="{{ asset('images/inventaire/logiciel-inventaire-saisie.webp') }}" width="1728" height="1125" alt="Logiciel d’inventaire Stokito : stock système, quantité comptée et écart pour chaque produit" class="w-full h-auto rounded-xl border border-zinc-200 bg-white shadow-lg">
            <figcaption class="mt-2 text-sm text-zinc-500">Un inventaire en cours : 6 produits comptés, 3 écarts. Données fictives.</figcaption>
        </figure>
        <ul class="mb-6 list-disc ps-6 space-y-2">
            <li>une ligne par produit, avec le <strong class="text-zinc-900">stock système</strong>, la case « Compté » et l’<strong class="text-zinc-900">écart</strong> ;</li>
            <li>recherche par référence, désignation ou code-barres, et filtre par <strong class="text-zinc-900">catégorie</strong> ;</li>
            <li>les produits laissés vides <strong class="text-zinc-900">ne changent pas</strong> : vous pouvez ne compter qu’une famille ;</li>
            <li>le total en bas : produits comptés, nombre d’écarts et valeur des écarts.</li>
        </ul>

        <h2 id="ecarts" class="{{ $h2 }}">Après la validation : les écarts et leur valeur</h2>
        <figure class="mb-6">
            <img src="{{ asset('images/inventaire/logiciel-inventaire-ecarts.webp') }}" width="1750" height="800" loading="lazy" alt="Inventaire validé dans Stokito : écarts par produit et valeur totale des écarts au prix d’achat" class="w-full h-auto rounded-xl border border-zinc-200 bg-white shadow-lg">
            <figcaption class="mt-2 text-sm text-zinc-500">L’inventaire validé, les écarts en premier. Données fictives.</figcaption>
        </figure>
        <p class="mb-5">À la validation, le stock prend la quantité comptée et chaque écart devient un mouvement de stock. L’inventaire reçoit un numéro, garde la date et le nom de la personne, et reste <strong class="text-zinc-900">consultable et imprimable</strong>. La valeur des écarts est calculée au prix d’achat de la fiche produit, et peut être cachée aux utilisateurs qui n’ont pas le droit de voir les prix d’achat.</p>

        <h2 id="code-barre" class="{{ $h2 }}">Avec une douchette ou un téléphone</h2>
        <p class="mb-5">Une douchette USB écrit le code-barres dans la recherche : le produit s’affiche, vous tapez la quantité. Sur téléphone, tout se passe dans le navigateur, sans application à installer. Vos rayons n’ont pas encore de codes ? Imprimez-les avec le <a href="{{ route('seo.etiquette-code-barre') }}" class="{{ $a }}">créateur d’étiquettes code barre</a>.</p>

        <h2 id="choisir" class="{{ $h2 }}">Choisir un logiciel d’inventaire : 9 questions</h2>
        <p class="mb-5">Posez-les à n’importe quel éditeur. Voici nos réponses, y compris les « non ».</p>
        <div class="{{ $wrap }}">
            <table class="w-full text-[15px]">
                <thead class="bg-zinc-50 text-zinc-500 text-sm"><tr><th class="{{ $th }}">Question</th><th class="{{ $th }}">Stokito</th></tr></thead>
                <tbody class="divide-y divide-zinc-100">
                    @foreach ([
                        ['Le stock suit-il les ventes et les achats tout seul ?', 'Oui', 'bons de livraison, factures, caisse et réceptions de bons de commande'],
                        ['Peut-on compter une seule famille de produits ?', 'Oui', 'filtre par catégorie'],
                        ['La valeur des écarts est-elle calculée ?', 'Oui', 'au prix d’achat de la fiche produit'],
                        ['Fonctionne-t-il sans Internet ?', 'Non', 'une connexion est nécessaire'],
                        ['Peut-on interrompre un comptage et le reprendre ?', 'Oui', 'la saisie est enregistrée au fur et à mesure, et un produit dont le stock a bougé entre-temps est signalé'],
                        ['Peut-on masquer le stock théorique pendant le comptage ?', 'Non', 'pour compter à l’aveugle, utilisez d’abord la feuille à imprimer'],
                        ['Les quantités décimales sont-elles acceptées ?', 'Non', 'nombres entiers seulement'],
                        ['Gère-t-il plusieurs dépôts ?', 'Non', 'un seul stock par entreprise'],
                        ['Valorise-t-il en CUMP ou en FIFO ?', 'Non', 'dernier prix d’achat'],
                    ] as [$q, $yes, $detail])
                        <tr><td class="{{ $td }} font-semibold text-zinc-900">{{ $q }}</td><td class="{{ $td }}"><strong class="{{ $yes === 'Oui' ? 'text-emerald-600' : 'text-rose-600' }}">{{ $yes }}</strong> : {{ $detail }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="mb-5">La <a href="{{ route('seo.inventaire') }}#fiche" class="{{ $a }}">feuille de comptage à imprimer</a> est gratuite, et la <a href="{{ route('seo.cump') }}" class="{{ $a }}">calculatrice CUMP et FIFO</a> aussi.</p>

        <h2 id="excel" class="{{ $h2 }}">Excel ou logiciel d’inventaire ?</h2>
        <div class="{{ $wrap }}">
            <table class="w-full text-[15px]">
                <thead class="bg-zinc-50 text-zinc-500 text-sm"><tr><th class="{{ $th }}"></th><th class="{{ $th }}">Fichier Excel</th><th class="{{ $th }}">Logiciel</th></tr></thead>
                <tbody class="divide-y divide-zinc-100">
                    <tr><td class="{{ $td }} font-semibold text-zinc-900">Stock théorique</td><td class="{{ $td }}">à tenir à la main</td><td class="{{ $td }}">suit les documents de vente et d’achat</td></tr>
                    <tr><td class="{{ $td }} font-semibold text-zinc-900">Correction du stock</td><td class="{{ $td }}">à recopier</td><td class="{{ $td }}">à la validation</td></tr>
                    <tr><td class="{{ $td }} font-semibold text-zinc-900">Historique</td><td class="{{ $td }}">un fichier par comptage</td><td class="{{ $td }}">liste des inventaires datés et numérotés</td></tr>
                    <tr><td class="{{ $td }} font-semibold text-zinc-900">Sans Internet</td><td class="{{ $td }}">oui</td><td class="{{ $td }}">non</td></tr>
                </tbody>
            </table>
        </div>
        <p class="mb-5">Pour un petit stock compté une fois par an, une <a href="{{ route('seo.inventaire') }}#fiche" class="{{ $a }}">fiche d’inventaire Excel</a> peut suffire. Le logiciel devient utile quand les ventes bougent le stock tous les jours.</p>
        <p class="mb-5">Stokito est fait pour le <strong class="text-zinc-900">stock de marchandises</strong> d’un commerce ou d’un négoce. Il n’est pas conçu pour l’inventaire d’un parc informatique, un état des lieux immobilier ou l’inventaire d’une collection personnelle.</p>

        <h2 id="prix" class="{{ $h2 }}">Combien ça coûte ?</h2>
        <p class="mb-5">Le <strong class="text-zinc-900">plan gratuit</strong> comprend le stock et l’inventaire, les devis, les bons de livraison, la caisse et {{ $free }} factures par mois, sans carte bancaire. Les factures illimitées sont dans le plan Pro, à {{ $pro }} € par an.</p>

        <h2 id="demarrer" class="{{ $h2 }}">Faire son premier inventaire</h2>
        <ol class="mb-6 list-decimal ps-6 space-y-2">
            <li>Créez votre compte et ajoutez vos produits, ou importez-les depuis Excel (<a href="{{ route('seo.stock-excel') }}" class="{{ $a }}">modèle gratuit</a>).</li>
            <li>Ouvrez <strong class="text-zinc-900">Catalogue › Inventaire</strong> et ajoutez un inventaire.</li>
            <li>Comptez une catégorie, saisissez, validez, puis passez à la suivante.</li>
        </ol>
        <p class="mb-5">La méthode complète (préparation, inventaire tournant, obligations) est dans notre page <a href="{{ route('seo.inventaire') }}" class="{{ $a }}">inventaire de stock</a>. Pour le suivi au quotidien, voyez le <a href="{{ route('seo.logiciel-gratuit') }}" class="{{ $a }}">logiciel de gestion de stock gratuit</a>.</p>
        <div class="my-8 rounded-2xl bg-zinc-900 text-white p-6 sm:p-8">
            <p class="text-xl font-bold">Votre prochain inventaire sans ressaisie</p>
            <p class="mt-2 text-zinc-300">Un compte gratuit, sans carte bancaire, dans votre navigateur.</p>
            <div class="mt-5 flex flex-wrap gap-3">
                <a href="{{ route('register') }}" class="{{ $cta }}">Créer un compte gratuit</a>
                <a href="{{ route('demo.login') }}" rel="nofollow" class="inline-flex items-center h-12 px-6 rounded-lg border border-white/25 font-semibold hover:bg-white/10">Tester la démo</a>
            </div>
        </div>

        <p class="mb-5">Pour approfondir : <a href="{{ route('blog.show', 'rupture-de-stock-causes-solutions') }}" class="{{ $a }}">rupture de stock : causes et solutions</a> et <a href="{{ route('blog.show', 'gestion-de-stock-quincaillerie-btp') }}" class="{{ $a }}">gestion de stock d’une quincaillerie ou d’un négoce BTP</a>. Voir aussi : <a href="{{ route('blog.show', 'rotation-des-stocks-formule-calcul') }}" class="{{ $a }}">taux de rotation des stocks</a> et <a href="{{ route('blog.show', 'stock-dormant-surstock-comment-reduire') }}" class="{{ $a }}">stock dormant et surstock</a>. À lire aussi : <a href="{{ route('blog.show', 'methode-abc-pareto-gestion-de-stock') }}" class="{{ $a }}">méthode ABC (Pareto)</a> et <a href="{{ route('blog.show', 'point-de-commande-seuil-de-reapprovisionnement-formule') }}" class="{{ $a }}">point de commande</a>. Pour piloter votre stock : <a href="{{ route('blog.show', 'indicateurs-gestion-de-stock-kpi-formules') }}" class="{{ $a }}">les 8 indicateurs de gestion de stock (KPI)</a>.</p>

        <p class="mb-5">À lire aussi : <a href="{{ route('blog.show', 'ecart-d-inventaire-calcul-causes-reduire') }}" class="{{ $a }}">écart d’inventaire : calcul, causes et réduction</a>.</p>

        <h2 id="faq" class="{{ $h2 }}">Questions fréquentes sur le logiciel d’inventaire</h2>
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
    <x-liens-metiers bloc />
@endcomponent
