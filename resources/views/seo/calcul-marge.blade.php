{{-- SEO tool page (FR), 2026-12-03 — cluster "marge": taux de marque (3 600, KD 29), calcul marge (2 900, KD 24),
     calcul taux de marge (2 400, KD 31), coefficient multiplicateur (2 400, KD 21), calcul de marge (1 900, KD 23),
     calcul marge commerciale (1 300, KD 27), calcul coefficient multiplicateur (390, KD 16), calcul prix de vente (320, KD 21).
     Semrush FR, 2026-12-03. The calculator runs in the browser only (Alpine). --}}
@php
    $url = route('seo.calcul-marge');
    $faqs = [
        ['Comment calculer une marge commerciale ?', 'Marge commerciale = prix de vente HT − prix d’achat HT. Un article acheté 60 € HT et vendu 90 € HT dégage 30 € de marge.'],
        ['Quelle différence entre taux de marge et taux de marque ?', 'Les deux partent de la même marge. Le taux de marge la rapporte au prix d’achat HT ; le taux de marque la rapporte au prix de vente HT. Pour 60 € d’achat et 90 € de vente : taux de marge 50 %, taux de marque 33,33 %.'],
        ['Qu’est-ce que le coefficient multiplicateur ?', 'Le nombre par lequel on multiplie le prix d’achat HT pour obtenir le prix de vente TTC. Avec 50 % de taux de marge et une TVA à 20 % : 1,5 × 1,2 = 1,8.'],
        ['Comment calculer un prix de vente à partir d’un taux de marque ?', 'Prix de vente HT = prix d’achat HT ÷ (1 − taux de marque). Pour 60 € d’achat et un taux de marque de 40 % : 60 ÷ 0,60 = 100 € HT.'],
        ['La TVA entre-t-elle dans la marge ?', 'Non. La marge se calcule sur des montants hors taxes : la TVA collectée est reversée à l’État. Seul le coefficient multiplicateur, tel qu’il est défini ici, part du hors taxes pour arriver au TTC. En franchise en base de TVA, choisissez 0 %.'],
        ['Cette marge est-elle mon bénéfice ?', 'Non. La marge commerciale ne tient pas encore compte du loyer, des salaires, du transport ou des autres charges. Il faut les en déduire pour connaître le résultat.'],
    ];
    $jsonLd = json_encode(['@context' => 'https://schema.org', '@graph' => [
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => url('/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Calcul de marge', 'item' => $url],
            ],
        ],
        [
            '@type' => 'WebApplication',
            'name' => 'Calculatrice de marge et de coefficient multiplicateur',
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
    $tab = 'h-11 px-5 rounded-lg border border-zinc-300 font-semibold';
    $card = 'rounded-xl border border-zinc-200 p-4 text-zinc-900';
@endphp
@component('layouts.public', [
    'title' => 'Calcul de marge : taux de marge, de marque et coefficient | Stokito',
    'description' => 'Calculatrice de marge gratuite : marge commerciale, taux de marge, taux de marque, coefficient multiplicateur et prix de vente, avec formules et exemples.',
    'canonical' => $url,
    'jsonLd' => $jsonLd,
])
<div>
    <script>
        window.stkMarge = function () {
            return {
                mode: 'marge', cible: 'marge',
                achat: '60', vente: '90', taux: '50', tva: '20', remise: '0',
                n(v) { const x = parseFloat(String(v).replace(/\s/g, '').replace(',', '.')); return isFinite(x) && x >= 0 ? x : 0; },
                get ht() {
                    const a = this.n(this.achat), t = this.n(this.taux);
                    if (this.mode === 'marge') return this.n(this.vente);
                    if (this.cible === 'marge') return a * (1 + t / 100);
                    if (this.cible === 'marque') return t < 100 ? a / (1 - t / 100) : NaN;
                    return a * t / (1 + this.n(this.tva) / 100);
                },
                get net() { return this.ht * (1 - Math.min(this.n(this.remise), 100) / 100); },
                get marge() { return this.net - this.n(this.achat); },
                get tauxMarge() { return this.n(this.achat) > 0 ? this.marge / this.n(this.achat) * 100 : NaN; },
                get tauxMarque() { return this.net > 0 ? this.marge / this.net * 100 : NaN; },
                get ttc() { return this.net * (1 + this.n(this.tva) / 100); },
                get coef() { return this.n(this.achat) > 0 ? this.ttc / this.n(this.achat) : NaN; },
                nb(v) { return isFinite(v) ? v.toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) : '—'; },
                eur(v) { return isFinite(v) ? this.nb(v) + ' €' : '—'; },
                pct(v) { return isFinite(v) ? this.nb(v) + ' %' : '—'; },
            };
        };
    </script>

    {{-- HERO --}}
    <section class="bg-zinc-900 text-white">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 pt-10 pb-14">
            <nav aria-label="Fil d’Ariane" class="text-xs text-zinc-400">
                <a href="{{ url('/') }}" class="hover:text-white">Accueil</a> <span aria-hidden="true">/</span> <span class="text-zinc-300">Calcul de marge</span>
            </nav>
            <p class="mt-8 text-sm font-semibold text-amber-300">Gratuit · sans inscription · HT et TTC</p>
            <h1 class="mt-3 text-4xl sm:text-5xl font-extrabold tracking-tight leading-[1.05]">Calcul de marge <span class="text-amber-300">et coefficient multiplicateur</span></h1>
            <p class="mt-5 text-lg text-zinc-300 leading-relaxed">La marge commerciale est la différence entre le <strong class="text-white">prix de vente HT</strong> et le <strong class="text-white">prix d’achat HT</strong>. Calculez-la, trouvez votre prix de vente et voyez ce qu’une remise vous coûte vraiment.</p>
        </div>
    </section>

    {{-- CALCULATOR --}}
    <section id="calculatrice" class="max-w-3xl mx-auto px-4 sm:px-6 pt-10 scroll-mt-24" x-data="stkMarge()">
        <div class="rounded-2xl border border-zinc-200 bg-white p-5 sm:p-8 shadow-lg">
            <h2 class="text-xl font-bold text-zinc-900">Calculatrice de marge</h2>
            <div class="mt-4 flex flex-wrap gap-3" role="group" aria-label="Type de calcul">
                <button type="button" @click="mode = 'marge'" :class="mode === 'marge' ? 'bg-zinc-900 text-white' : 'bg-white text-zinc-900'" class="{{ $tab }}">Calculer ma marge</button>
                <button type="button" @click="mode = 'prix'" :class="mode === 'prix' ? 'bg-zinc-900 text-white' : 'bg-white text-zinc-900'" class="{{ $tab }}">Trouver mon prix de vente</button>
            </div>

            <div class="mt-6 grid sm:grid-cols-2 gap-4 text-sm font-semibold text-zinc-700">
                <label class="block">Prix d’achat HT (€)<input type="text" inputmode="decimal" x-model="achat" class="{{ $input }}"></label>
                <label class="block" x-show="mode === 'marge'">Prix de vente HT (€)<input type="text" inputmode="decimal" x-model="vente" class="{{ $input }}"></label>
                <label class="block" x-show="mode === 'prix'" x-cloak>À partir de
                    <select x-model="cible" @change="taux = cible === 'coef' ? '1,8' : (cible === 'marque' ? '40' : '50')" class="{{ $input }}">
                        <option value="marge">un taux de marge (%)</option>
                        <option value="marque">un taux de marque (%)</option>
                        <option value="coef">un coefficient multiplicateur</option>
                    </select>
                </label>
                <label class="block" x-show="mode === 'prix'" x-cloak><span x-text="cible === 'coef' ? 'Coefficient' : 'Taux voulu (%)'">Taux voulu (%)</span><input type="text" inputmode="decimal" x-model="taux" class="{{ $input }}"></label>
                <label class="block">TVA
                    <select x-model="tva" class="{{ $input }}">
                        <option value="20">20 %</option>
                        <option value="10">10 %</option>
                        <option value="5.5">5,5 %</option>
                        <option value="2.1">2,1 %</option>
                        <option value="0">0 % (franchise de TVA)</option>
                    </select>
                </label>
                <label class="block">Remise accordée au client (%)<input type="text" inputmode="decimal" x-model="remise" class="{{ $input }}"></label>
            </div>

            <div class="mt-6 grid sm:grid-cols-3 gap-4" aria-live="polite">
                <div class="rounded-xl bg-[#ffcc00] p-4 text-zinc-900"><p class="text-sm font-semibold">Marge commerciale</p><p class="text-2xl font-extrabold" data-r="marge" x-text="eur(marge)">30,00 €</p></div>
                <div class="rounded-xl bg-zinc-900 p-4 text-white"><p class="text-sm font-semibold">Prix de vente HT</p><p class="text-2xl font-extrabold" data-r="net" x-text="eur(net)">90,00 €</p></div>
                <div class="{{ $card }}"><p class="text-sm font-semibold">Prix de vente TTC</p><p class="text-2xl font-extrabold" data-r="ttc" x-text="eur(ttc)">108,00 €</p></div>
                <div class="{{ $card }}"><p class="text-sm font-semibold">Taux de marge</p><p class="text-2xl font-extrabold" data-r="tm" x-text="pct(tauxMarge)">50,00 %</p></div>
                <div class="{{ $card }}"><p class="text-sm font-semibold">Taux de marque</p><p class="text-2xl font-extrabold" data-r="tq" x-text="pct(tauxMarque)">33,33 %</p></div>
                <div class="{{ $card }}"><p class="text-sm font-semibold">Coefficient</p><p class="text-2xl font-extrabold" data-r="coef" x-text="nb(coef)">1,80</p></div>
            </div>
            <p class="mt-3 text-sm font-semibold text-red-600" x-show="marge < 0" x-cloak>Vous vendez en dessous de votre prix d’achat.</p>
            <p class="mt-3 text-sm text-zinc-500">Les résultats tiennent compte de la remise. Vos chiffres restent dans votre navigateur.</p>
        </div>
    </section>

    <article class="max-w-3xl mx-auto px-4 sm:px-6 py-12 text-[17px] leading-[1.85] text-zinc-700">

        <h2 id="marge" class="mt-4 mb-5 text-2xl sm:text-3xl font-bold tracking-tight leading-tight text-zinc-900 scroll-mt-24">Calcul de la marge commerciale</h2>
        <div class="{{ $box }}"><strong class="text-zinc-900">Marge commerciale = prix de vente HT − prix d’achat HT</strong></div>
        <p class="mb-5">Une perceuse achetée <strong class="text-zinc-900">60 € HT</strong> et vendue <strong class="text-zinc-900">90 € HT</strong> dégage 30 € de marge. Au prix d’achat, ajoutez le transport et les frais directement liés à l’achat si vous voulez une marge proche de la réalité. Si le même article est acheté à des prix différents, partez de son <a href="{{ route('seo.cump') }}" class="{{ $a }}">coût moyen pondéré (CUMP)</a>. La TVA n’entre pas dans le calcul.</p>

        <h2 id="taux" class="{{ $h2 }}">Taux de marge et taux de marque</h2>
        <div class="{{ $box }}"><strong class="text-zinc-900">Taux de marge = marge ÷ prix d’achat HT × 100</strong><br><strong class="text-zinc-900">Taux de marque = marge ÷ prix de vente HT × 100</strong></div>
        <p class="mb-5">Avec la perceuse : 30 ÷ 60 = <strong class="text-zinc-900">50 % de taux de marge</strong>, mais 30 ÷ 90 = <strong class="text-zinc-900">33,33 % de taux de marque</strong>. Même marge, deux chiffres : précisez toujours lequel vous utilisez, avec votre comptable comme avec vos vendeurs.</p>
        <p class="mb-5">Pour passer de l’un à l’autre : taux de marque = taux de marge ÷ (1 + taux de marge), et taux de marge = taux de marque ÷ (1 − taux de marque), les taux écrits en décimales (50 % = 0,5).</p>

        <h2 id="coefficient" class="{{ $h2 }}">Le coefficient multiplicateur</h2>
        <div class="{{ $box }}"><strong class="text-zinc-900">Coefficient multiplicateur = prix de vente TTC ÷ prix d’achat HT</strong></div>
        <p class="mb-5">Il donne le prix en rayon en une seule opération : 60 € × <strong class="text-zinc-900">1,8</strong> = 108 € TTC. Certains le calculent en hors taxes (prix de vente HT ÷ prix d’achat HT, ici 1,5) : vérifiez la définition avant de comparer deux coefficients.</p>
        <p class="mb-3">Correspondances avec une TVA à 20 % :</p>
        <div class="my-6 overflow-x-auto rounded-xl border border-zinc-200 bg-white">
            <table class="w-full text-[15px]">
                <thead class="bg-zinc-50 text-zinc-500 text-sm"><tr><th class="text-start font-semibold px-4 py-3">Taux de marge</th><th class="text-start font-semibold px-4 py-3">Taux de marque</th><th class="text-start font-semibold px-4 py-3">Coefficient (TTC)</th></tr></thead>
                <tbody class="divide-y divide-zinc-100">
                    @foreach ([['25 %', '20 %', '1,50'], ['50 %', '33,33 %', '1,80'], ['66,67 %', '40 %', '2,00'], ['100 %', '50 %', '2,40'], ['150 %', '60 %', '3,00']] as [$tm, $tq, $k])
                        <tr><td class="px-4 py-3 font-semibold text-zinc-900">{{ $tm }}</td><td class="px-4 py-3">{{ $tq }}</td><td class="px-4 py-3">{{ $k }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <h2 id="prix-de-vente" class="{{ $h2 }}">Calculer un prix de vente</h2>
        <ul class="mb-6 list-disc ps-6 space-y-2">
            <li>avec un <strong class="text-zinc-900">taux de marge</strong> : prix de vente HT = prix d’achat HT × (1 + taux de marge) ;</li>
            <li>avec un <strong class="text-zinc-900">taux de marque</strong> : prix de vente HT = prix d’achat HT ÷ (1 − taux de marque) ;</li>
            <li>avec un <strong class="text-zinc-900">coefficient</strong> : prix de vente TTC = prix d’achat HT × coefficient.</li>
        </ul>
        <p class="mb-5">L’erreur classique : ajouter 40 % au prix d’achat en croyant obtenir 40 % de marque. 60 € + 40 % = 84 €, soit seulement 28,57 % de taux de marque. Pour 40 %, il faut vendre 100 € HT.</p>

        <h2 id="remise" class="{{ $h2 }}">Ce qu’une remise coûte à votre marge</h2>
        <p class="mb-5">Sur la perceuse, une remise de <strong class="text-zinc-900">10 %</strong> fait passer le prix de vente de 90 € à 81 € HT. La marge tombe de 30 € à 21 € : vous perdez <strong class="text-zinc-900">30 % de votre marge</strong>, pas 10 %. À ce prix, il faut vendre 10 perceuses pour gagner ce que 7 rapportaient au tarif normal.</p>

        <h2 id="excel" class="{{ $h2 }}">Calculer la marge sur Excel</h2>
        <p class="mb-3">Prix d’achat HT en A2, prix de vente HT en B2 (mettez les taux au format pourcentage) :</p>
        <p class="mb-1"><strong class="text-zinc-900">Marge</strong></p>
        <code class="{{ $code }}">=B2-A2</code>
        <p class="mb-1"><strong class="text-zinc-900">Taux de marge</strong></p>
        <code class="{{ $code }}">=(B2-A2)/A2</code>
        <p class="mb-1"><strong class="text-zinc-900">Taux de marque</strong></p>
        <code class="{{ $code }}">=(B2-A2)/B2</code>
        <p class="mb-1"><strong class="text-zinc-900">Coefficient (TVA 20 %)</strong></p>
        <code class="{{ $code }}">=B2*1,2/A2</code>

        <h2 id="logiciel" class="{{ $h2 }}">Suivre sa marge avec Stokito</h2>
        <p class="mb-5">Dans <a href="{{ url('/') }}" class="{{ $a }}">Stokito</a>, chaque produit garde son <strong class="text-zinc-900">prix d’achat et son prix de vente</strong>, et le tableau de bord suit la marge de vos ventes. Vous pouvez cacher les prix d’achat et les marges aux vendeurs.</p>
        <p class="mb-5">Pour aller plus loin : <a href="{{ route('seo.prix-revient') }}" class="{{ $a }}">prix de revient</a>, <a href="{{ route('seo.seuil') }}" class="{{ $a }}">seuil de rentabilité</a>, <a href="{{ route('seo.calcul-ht-ttc') }}" class="{{ $a }}">calcul HT TTC</a>, <a href="{{ route('seo.stock-securite') }}" class="{{ $a }}">calcul du stock de sécurité</a> et <a href="{{ route('seo.logiciel-gratuit') }}" class="{{ $a }}">logiciel de gestion de stock gratuit</a>.</p>
        <div class="my-8 rounded-2xl bg-zinc-900 text-white p-6 sm:p-8">
            <p class="text-xl font-bold">Connaissez votre marge sans tableur</p>
            <p class="mt-2 text-zinc-300">Stokito a un plan gratuit, sans carte bancaire : stock, devis, bons de livraison et {{ \App\Support\Plans::FREE_INVOICES_PER_MONTH }} factures par mois.</p>
            <div class="mt-5 flex flex-wrap gap-3">
                <a href="{{ route('register') }}" class="inline-flex items-center h-11 px-5 rounded-lg bg-[#ffcc00] text-zinc-900 font-semibold">Créer un compte gratuit</a>
                <a href="{{ route('demo.login') }}" class="inline-flex items-center h-11 px-5 rounded-lg border border-white/25 font-semibold hover:bg-white/10">Tester la démo</a>
            </div>
        </div>

        <p class="mb-5">Pour approfondir : <a href="{{ route('blog.show', 'marge-marque-coefficient-prix-de-vente') }}" class="{{ $a }}">taux de marge, taux de marque et coefficient</a>. Voir aussi : <a href="{{ route('blog.show', 'stock-dormant-surstock-comment-reduire') }}" class="{{ $a }}">stock dormant et surstock</a>. À lire aussi : <a href="{{ route('blog.show', 'methode-abc-pareto-gestion-de-stock') }}" class="{{ $a }}">méthode ABC (Pareto)</a>.</p>

        <p class="mb-5">À lire aussi : <a href="{{ route('blog.show', 'remise-rabais-ristourne-escompte-difference-facture') }}" class="{{ $a }}">remise, rabais, ristourne et escompte : les différences</a>.</p>

        <h2 id="faq" class="{{ $h2 }}">Questions fréquentes sur le calcul de marge</h2>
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
