{{-- SEO tool page (FR), 2026-12-03 — cluster "stock de sécurité" (480, KD 17), "stock de sécurité formule" (140, KD 17),
     "calcul (du) stock de sécurité" (110 + 110, KD 14-18), "formule (de) stock de sécurité" (110 + 90). Semrush FR, 2026-12-03.
     The calculator runs in the browser only (Alpine). Goes deeper than /blog/gestion-de-stock, which links here. --}}
@php
    $url = route('seo.stock-securite');
    $faqs = [
        ['Quelle est la formule du stock de sécurité ?', 'La plus utilisée en petite entreprise : (consommation maximale par jour × délai de livraison maximal) − (consommation moyenne par jour × délai moyen). Avec 20 et 12 unités par jour et des délais de 10 et 6 jours : 200 − 72 = 128 unités.'],
        ['Comment calculer le point de commande ?', 'Point de commande = consommation moyenne par jour × délai de livraison moyen + stock de sécurité. Quand le stock atteint ce niveau, vous passez commande.'],
        ['Quelle différence entre stock de sécurité et stock d’alerte ?', 'Le stock de sécurité est la réserve qui couvre les imprévus. Le stock d’alerte, ou point de commande, est le niveau qui déclenche la commande : il comprend le stock de sécurité plus ce que vous allez vendre pendant le délai de livraison.'],
        ['Quel coefficient Z choisir ?', '1,28 pour un taux de service de 90 %, 1,65 pour 95 %, 2,05 pour 98 % et 2,33 pour 99 %. Plus le taux visé est élevé, plus le stock de sécurité, donc l’argent immobilisé, augmente.'],
        ['Faut-il un stock de sécurité pour tous les produits ?', 'Non. Commencez par les produits qui se vendent le plus ou dont la rupture vous fait perdre des clients. Pour un article rare, bon marché et livré vite, une réserve de quelques jours suffit souvent.'],
        ['À quelle fréquence recalculer le stock de sécurité ?', 'Dès que les ventes changent (saison, nouveau gros client) ou que le fournisseur change de délai. Sinon, une révision tous les trois mois est un bon rythme.'],
    ];
    $jsonLd = json_encode(['@context' => 'https://schema.org', '@graph' => [
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => url('/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Calcul du stock de sécurité', 'item' => $url],
            ],
        ],
        [
            '@type' => 'WebApplication',
            'name' => 'Calculatrice de stock de sécurité',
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
    $code = 'block mb-5 overflow-x-auto rounded-lg border border-zinc-200 bg-white px-4 py-3 text-sm';
    $input = 'mt-1 w-full h-11 rounded-lg border border-zinc-300 bg-white px-3 text-zinc-900';
@endphp
@component('layouts.public', [
    'title' => 'Stock de sécurité : formule, calcul et calculatrice gratuite | Stokito',
    'description' => 'Calculez votre stock de sécurité et votre point de commande : calculatrice gratuite, trois formules expliquées avec exemples, coefficient Z et formules Excel.',
    'canonical' => $url,
    'jsonLd' => $jsonLd,
])
<div>
    <script>
        window.stkSecurite = function () {
            return {
                methode: 'max',
                d: '12', dmax: '20', l: '6', lmax: '10', jours: '4', sigma: '4', sigmal: '0', z: '1.65', prix: '8',
                n(v) { const x = parseFloat(String(v).replace(/\s/g, '').replace(',', '.')); return isFinite(x) && x >= 0 ? x : 0; },
                get brut() {
                    if (this.methode === 'jours') return this.n(this.d) * this.n(this.jours);
                    if (this.methode === 'max') return this.n(this.dmax) * this.n(this.lmax) - this.n(this.d) * this.n(this.l);
                    return this.n(this.z) * Math.sqrt(this.n(this.l) * this.n(this.sigma) ** 2 + this.n(this.d) ** 2 * this.n(this.sigmal) ** 2);
                },
                get securite() { return Math.max(0, Math.ceil(this.brut - 1e-9)); },
                get commande() { return Math.ceil(this.n(this.d) * this.n(this.l) + this.securite - 1e-9); },
                get valeur() { return this.securite * this.n(this.prix); },
                get incoherent() { return this.methode === 'max' && (this.n(this.dmax) < this.n(this.d) || this.n(this.lmax) < this.n(this.l)); },
                fmt(v) { return v.toLocaleString('fr-FR', { maximumFractionDigits: 2 }); },
            };
        };
    </script>

    {{-- HERO --}}
    <section class="bg-zinc-900 text-white">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 pt-10 pb-14">
            <nav aria-label="Fil d’Ariane" class="text-xs text-zinc-400">
                <a href="{{ url('/') }}" class="hover:text-white">Accueil</a> <span aria-hidden="true">/</span> <span class="text-zinc-300">Calcul du stock de sécurité</span>
            </nav>
            <p class="mt-8 text-sm font-semibold text-amber-300">Gratuit · sans inscription · 3 méthodes</p>
            <h1 class="mt-3 text-4xl sm:text-5xl font-extrabold tracking-tight leading-[1.05]">Stock de sécurité : <span class="text-amber-300">formule et calcul</span></h1>
            <p class="mt-5 text-lg text-zinc-300 leading-relaxed">Le stock de sécurité est la réserve qui évite la rupture quand les ventes accélèrent ou que le fournisseur a du retard. Formule la plus simple : <strong class="text-white">(consommation max × délai max) − (consommation moyenne × délai moyen)</strong>.</p>
        </div>
    </section>

    {{-- CALCULATOR --}}
    <section id="calculatrice" class="max-w-3xl mx-auto px-4 sm:px-6 pt-10 scroll-mt-24" x-data="stkSecurite()">
        <div class="rounded-2xl border border-zinc-200 bg-white p-5 sm:p-8 shadow-lg">
            <h2 class="text-xl font-bold text-zinc-900">Calculatrice de stock de sécurité</h2>
            <div class="mt-4 flex flex-wrap gap-3" role="group" aria-label="Méthode de calcul">
                <button type="button" @click="methode = 'max'" :class="methode === 'max' ? 'bg-zinc-900 text-white' : 'bg-white text-zinc-900'" class="h-11 px-5 rounded-lg border border-zinc-300 font-semibold">Maximum − moyenne</button>
                <button type="button" @click="methode = 'jours'" :class="methode === 'jours' ? 'bg-zinc-900 text-white' : 'bg-white text-zinc-900'" class="h-11 px-5 rounded-lg border border-zinc-300 font-semibold">Jours de couverture</button>
                <button type="button" @click="methode = 'stat'" :class="methode === 'stat' ? 'bg-zinc-900 text-white' : 'bg-white text-zinc-900'" class="h-11 px-5 rounded-lg border border-zinc-300 font-semibold">Statistique (Z)</button>
            </div>

            <div class="mt-6 grid sm:grid-cols-2 gap-4 text-sm font-semibold text-zinc-700">
                <label class="block">Consommation moyenne par jour (unités)<input type="text" inputmode="decimal" x-model="d" class="{{ $input }}"></label>
                <label class="block">Délai de livraison moyen (jours)<input type="text" inputmode="decimal" x-model="l" class="{{ $input }}"></label>
                <label class="block" x-show="methode === 'max'">Consommation maximale par jour<input type="text" inputmode="decimal" x-model="dmax" class="{{ $input }}"></label>
                <label class="block" x-show="methode === 'max'">Délai de livraison maximal (jours)<input type="text" inputmode="decimal" x-model="lmax" class="{{ $input }}"></label>
                <label class="block" x-show="methode === 'jours'" x-cloak>Jours de sécurité voulus<input type="text" inputmode="decimal" x-model="jours" class="{{ $input }}"></label>
                <label class="block" x-show="methode === 'stat'" x-cloak>Écart type des ventes par jour<input type="text" inputmode="decimal" x-model="sigma" class="{{ $input }}"></label>
                <label class="block" x-show="methode === 'stat'" x-cloak>Écart type du délai (jours, 0 si stable)<input type="text" inputmode="decimal" x-model="sigmal" class="{{ $input }}"></label>
                <label class="block" x-show="methode === 'stat'" x-cloak>Taux de service visé
                    <select x-model="z" class="{{ $input }}">
                        <option value="1.28">90 % (Z = 1,28)</option>
                        <option value="1.65">95 % (Z = 1,65)</option>
                        <option value="2.05">98 % (Z = 2,05)</option>
                        <option value="2.33">99 % (Z = 2,33)</option>
                    </select>
                </label>
                <label class="block">Prix d’achat unitaire HT (€, facultatif)<input type="text" inputmode="decimal" x-model="prix" class="{{ $input }}"></label>
            </div>

            <p class="mt-4 text-sm font-semibold text-red-600" x-show="incoherent" x-cloak>Le maximum doit être au moins égal à la moyenne.</p>

            <div class="mt-6 grid sm:grid-cols-3 gap-4" aria-live="polite">
                <div class="rounded-xl bg-[#ffcc00] p-4 text-zinc-900">
                    <p class="text-sm font-semibold">Stock de sécurité</p>
                    <p class="text-3xl font-extrabold" data-r="securite" x-text="fmt(securite)">128</p>
                </div>
                <div class="rounded-xl bg-zinc-900 p-4 text-white">
                    <p class="text-sm font-semibold">Point de commande</p>
                    <p class="text-3xl font-extrabold" data-r="commande" x-text="fmt(commande)">200</p>
                </div>
                <div class="rounded-xl border border-zinc-200 p-4 text-zinc-900">
                    <p class="text-sm font-semibold">Argent immobilisé</p>
                    <p class="text-3xl font-extrabold" data-r="valeur" x-text="fmt(valeur) + ' €'">1 024 €</p>
                </div>
            </div>
            <p class="mt-3 text-sm text-zinc-500">Résultats arrondis à l’unité supérieure. Vos chiffres restent dans votre navigateur.</p>
        </div>
    </section>

    <article class="max-w-3xl mx-auto px-4 sm:px-6 py-12 text-[17px] leading-[1.85] text-zinc-700">

        <h2 id="definition" class="mt-4 mb-5 text-2xl sm:text-3xl font-bold tracking-tight leading-tight text-zinc-900 scroll-mt-24">Qu’est-ce que le stock de sécurité ?</h2>
        <p class="mb-5">Le <strong class="text-zinc-900">stock de sécurité</strong> est la quantité gardée en plus de ce que vous comptez vendre avant la prochaine livraison. Il couvre deux imprévus : des <strong class="text-zinc-900">ventes plus fortes</strong> que d’habitude et un <strong class="text-zinc-900">fournisseur en retard</strong>. Trop petit, vous tombez en rupture ; trop grand, votre argent dort dans le dépôt.</p>

        <h2 id="formules" class="{{ $h2 }}">Les trois formules du stock de sécurité</h2>
        <p class="mb-5">Prenons un même produit pour les trois : des sacs d’enduit, <strong class="text-zinc-900">12 par jour</strong> en moyenne, livrés en <strong class="text-zinc-900">6 jours</strong>, achetés 8 € HT le sac.</p>

        <h3 class="mt-8 mb-3 text-xl font-bold text-zinc-900">1. Jours de couverture</h3>
        <div class="{{ $box }}"><strong class="text-zinc-900">Stock de sécurité = consommation moyenne par jour × jours de sécurité</strong></div>
        <p class="mb-5">Avec 4 jours de sécurité : 12 × 4 = <strong class="text-zinc-900">48 sacs</strong>. Rapide et lisible, mais le nombre de jours est choisi au jugé. À réserver aux produits réguliers et peu coûteux.</p>

        <h3 class="mt-8 mb-3 text-xl font-bold text-zinc-900">2. Maximum − moyenne</h3>
        <div class="{{ $box }}"><strong class="text-zinc-900">Stock de sécurité = (consommation max × délai max) − (consommation moyenne × délai moyen)</strong></div>
        <p class="mb-5">Si vous montez à 20 sacs les jours chargés et que la livraison prend parfois 10 jours : (20 × 10) − (12 × 6) = 200 − 72 = <strong class="text-zinc-900">128 sacs</strong>. Cette formule protège contre le pire cas des deux côtés en même temps : elle est prudente, parfois très large.</p>

        <h3 class="mt-8 mb-3 text-xl font-bold text-zinc-900">3. Méthode statistique (coefficient Z)</h3>
        <div class="{{ $box }}"><strong class="text-zinc-900">Délai stable : Z × écart type des ventes par jour × √délai</strong><br><strong class="text-zinc-900">Délai variable : Z × √(délai × écart type des ventes² + consommation moyenne² × écart type du délai²)</strong></div>
        <p class="mb-5">Avec un écart type de 4 sacs par jour et un taux de service de 95 % (Z = 1,65) : 1,65 × 4 × √6 ≈ 16,2, soit <strong class="text-zinc-900">17 sacs</strong>. Si le délai varie aussi, avec un écart type de 1,5 jour : <strong class="text-zinc-900">34 sacs</strong>.</p>
        <p class="mb-5">Le taux de service est ici la probabilité de ne pas tomber en rupture pendant un réapprovisionnement. La formule suppose des ventes assez régulières, réparties autour de leur moyenne : elle convient mal aux produits vendus rarement ou par grosses commandes.</p>

        <h3 class="mt-8 mb-3 text-xl font-bold text-zinc-900">Quelle méthode choisir ?</h3>
        <div class="my-6 overflow-x-auto rounded-xl border border-zinc-200 bg-white">
            <table class="w-full text-[15px]">
                <thead class="bg-zinc-50 text-zinc-500 text-sm"><tr><th class="text-start font-semibold px-4 py-3">Votre situation</th><th class="text-start font-semibold px-4 py-3">Méthode</th><th class="text-start font-semibold px-4 py-3">Exemple</th></tr></thead>
                <tbody class="divide-y divide-zinc-100">
                    <tr><td class="px-4 py-3 font-semibold text-zinc-900">Vous débutez, peu d’historique</td><td class="px-4 py-3">Jours de couverture</td><td class="px-4 py-3">48 sacs</td></tr>
                    <tr><td class="px-4 py-3 font-semibold text-zinc-900">Rupture très coûteuse</td><td class="px-4 py-3">Maximum − moyenne</td><td class="px-4 py-3">128 sacs</td></tr>
                    <tr><td class="px-4 py-3 font-semibold text-zinc-900">Ventes enregistrées chaque jour</td><td class="px-4 py-3">Statistique</td><td class="px-4 py-3">17 à 34 sacs</td></tr>
                </tbody>
            </table>
        </div>
        <p class="mb-5">Les écarts sont importants : de 17 à 128 sacs pour le même produit, soit de 136 € à 1 024 € immobilisés. Choisissez selon ce que coûte une rupture, puis ajustez après quelques mois.</p>

        <h2 id="point-de-commande" class="{{ $h2 }}">Stock de sécurité, point de commande et stock d’alerte</h2>
        <div class="{{ $box }}"><strong class="text-zinc-900">Point de commande = consommation moyenne par jour × délai moyen + stock de sécurité</strong></div>
        <p class="mb-5">Avec la méthode « maximum − moyenne » : 12 × 6 + 128 = <strong class="text-zinc-900">200 sacs</strong>. Dès que le stock descend à 200, vous commandez. On parle souvent de <strong class="text-zinc-900">stock d’alerte</strong> ou de <strong class="text-zinc-900">seuil d’alerte</strong> pour ce niveau ; le vocabulaire varie d’une entreprise à l’autre, vérifiez ce que le vôtre désigne.</p>

        <h2 id="excel" class="{{ $h2 }}">Calculer le stock de sécurité sur Excel</h2>
        <p class="mb-3">Mettez les ventes quotidiennes d’un produit en <strong class="text-zinc-900">B2:B91</strong> (90 jours), le délai moyen en E1 et le délai maximal en E2 (Excel en français) :</p>
        <p class="mb-1"><strong class="text-zinc-900">Maximum − moyenne</strong></p>
        <code class="{{ $code }}">=ARRONDI.SUP(MAX(B2:B91)*E2-MOYENNE(B2:B91)*E1;0)</code>
        <p class="mb-1"><strong class="text-zinc-900">Statistique, délai stable, 95 %</strong></p>
        <code class="{{ $code }}">=ARRONDI.SUP(LOI.NORMALE.STANDARD.INVERSE(0,95)*ECARTYPE.STANDARD(B2:B91)*RACINE(E1);0)</code>
        <p class="mb-5">Comptez aussi les jours sans vente (écrivez 0), sinon la moyenne est trop haute. Pour suivre entrées et sorties, partez de notre <a href="{{ route('seo.stock-excel') }}" class="{{ $a }}">modèle de gestion de stock Excel gratuit</a>.</p>

        <h2 id="erreurs" class="{{ $h2 }}">Les erreurs fréquentes</h2>
        <ul class="mb-6 list-disc ps-6 space-y-2">
            <li><strong class="text-zinc-900">Mélanger les unités</strong> : des ventes par semaine avec un délai en jours.</li>
            <li><strong class="text-zinc-900">Compter les jours de rupture comme des jours sans demande</strong> : la consommation paraît plus faible qu’elle n’est.</li>
            <li><strong class="text-zinc-900">Prendre le délai annoncé</strong> par le fournisseur au lieu du délai réellement constaté.</li>
            <li><strong class="text-zinc-900">Garder le même chiffre toute l’année</strong> alors que le produit est saisonnier.</li>
            <li><strong class="text-zinc-900">Calculer sur un stock faux</strong> : faites un <a href="{{ route('seo.inventaire') }}" class="{{ $a }}">inventaire</a> d’abord.</li>
        </ul>

        <h2 id="logiciel" class="{{ $h2 }}">Utiliser le résultat dans Stokito</h2>
        <p class="mb-5">Dans <a href="{{ url('/') }}" class="{{ $a }}">Stokito</a>, chaque produit a un <strong class="text-zinc-900">seuil d’alerte</strong> : saisissez-y votre point de commande, et le tableau de bord liste les produits en stock bas. Le stock baisse avec les bons de livraison et les ventes, sans ressaisie. Stokito ne calcule pas encore le stock de sécurité à votre place.</p>
        <p class="mb-5">Pour la suite : le <a href="{{ route('seo.calcul-marge') }}" class="{{ $a }}">calcul de marge</a>, le <a href="{{ route('blog.show', 'gestion-de-stock') }}" class="{{ $a }}">guide de la gestion de stock</a> (rotation, inventaire), le <a href="{{ route('seo.cump') }}" class="{{ $a }}">calcul du CUMP</a> et notre <a href="{{ route('seo.logiciel-gratuit') }}" class="{{ $a }}">logiciel de gestion de stock gratuit</a>.</p>
        <div class="my-8 rounded-2xl bg-zinc-900 text-white p-6 sm:p-8">
            <p class="text-xl font-bold">Ne découvrez plus la rupture au comptoir</p>
            <p class="mt-2 text-zinc-300">Stokito a un plan gratuit, sans carte bancaire : stock, devis, bons de livraison et {{ \App\Support\Plans::FREE_INVOICES_PER_MONTH }} factures par mois.</p>
            <div class="mt-5 flex flex-wrap gap-3">
                <a href="{{ route('register') }}" class="inline-flex items-center h-11 px-5 rounded-lg bg-[#ffcc00] text-zinc-900 font-semibold">Créer un compte gratuit</a>
                <a href="{{ route('demo.login') }}" class="inline-flex items-center h-11 px-5 rounded-lg border border-white/25 font-semibold hover:bg-white/10">Tester la démo</a>
            </div>
        </div>

        <p class="mb-5">Pour approfondir : <a href="{{ route('blog.show', 'rupture-de-stock-causes-solutions') }}" class="{{ $a }}">rupture de stock : causes et solutions</a>. Voir aussi : <a href="{{ route('blog.show', 'rotation-des-stocks-formule-calcul') }}" class="{{ $a }}">taux de rotation des stocks</a> et <a href="{{ route('blog.show', 'stock-dormant-surstock-comment-reduire') }}" class="{{ $a }}">stock dormant et surstock</a>. À lire aussi : <a href="{{ route('blog.show', 'point-de-commande-seuil-de-reapprovisionnement-formule') }}" class="{{ $a }}">point de commande</a>. Pour piloter votre stock : <a href="{{ route('blog.show', 'indicateurs-gestion-de-stock-kpi-formules') }}" class="{{ $a }}">les 8 indicateurs de gestion de stock (KPI)</a>.</p>

        <h2 id="faq" class="{{ $h2 }}">Questions fréquentes sur le stock de sécurité</h2>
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
