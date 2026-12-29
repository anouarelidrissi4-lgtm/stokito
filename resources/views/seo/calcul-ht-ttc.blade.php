{{-- SEO tool page (FR), 2026-12-03 — cluster "calcul ht ttc" (9 900, KD 23), "convertir ttc en ht" (3 600, KD 23),
     "calculatrice tva" (6 600, KD 25), "calcul tva 20" (3 600, KD 29), "calcul tva" (49 500, KD 38). Semrush FR, 2026-12-03.
     One page for the whole intent (a second "calcul TVA" page would compete with it). Browser-only calculator (Alpine).
     VAT rate examples: impots.gouv.fr and service-public, read 2026-12-03. --}}
@php
    $url = route('seo.calcul-ht-ttc');
    $impots = 'https://www.impots.gouv.fr/portail/international-professionnel/fiscalite-des-entreprises';
    $faqs = [
        ['Comment calculer le TTC à partir du HT ?', 'Multipliez le prix HT par 1 plus le taux de TVA. À 20 %, TTC = HT × 1,2 : 100 € HT font 120 € TTC.'],
        ['Comment convertir un prix TTC en HT ?', 'Divisez le prix TTC par 1 plus le taux de TVA. À 20 %, HT = TTC ÷ 1,2 : 120 € TTC font 100 € HT.'],
        ['Pourquoi ne pas retirer 20 % du prix TTC ?', 'Parce que les 20 % se calculent sur le HT, pas sur le TTC. 120 € moins 20 % donnent 96 €, alors que le prix HT est 100 €.'],
        ['Comment calculer le montant de la TVA dans un prix TTC ?', 'TVA = TTC − TTC ÷ (1 + taux). À 20 %, cela revient à diviser le TTC par 6 : 120 € TTC contiennent 20 € de TVA.'],
        ['Quel taux de TVA appliquer ?', 'Le taux normal est de 20 %. Des taux de 10 %, 5,5 % et 2,1 % s’appliquent à certains produits et services. La Corse et l’outre-mer ont des taux spécifiques. En cas de doute, vérifiez auprès de votre comptable ou de l’administration fiscale.'],
        ['Que faire en franchise en base de TVA ?', 'Vous ne facturez pas de TVA : le prix n’a pas de version TTC différente du HT, et la facture porte la mention « TVA non applicable, article L. 223-3 du Code des impositions sur les biens et services (CIBS) » (ancienne référence : art. 293 B du CGI).'],
    ];
    $jsonLd = json_encode(['@context' => 'https://schema.org', '@graph' => [
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => url('/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Calcul HT TTC', 'item' => $url],
            ],
        ],
        [
            '@type' => 'WebApplication',
            'name' => 'Calculatrice HT TTC et TVA',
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
    $th = 'text-start font-semibold px-4 py-3';
@endphp
@component('layouts.public', [
    'title' => 'Calcul HT TTC : convertir un prix et calculer la TVA | Stokito',
    'description' => 'Calculatrice HT TTC gratuite : convertissez un prix HT en TTC ou TTC en HT et obtenez le montant de la TVA à 20, 10, 5,5 ou 2,1 %. Formules et exemples.',
    'canonical' => $url,
    'jsonLd' => $jsonLd,
])
<div>
    <script>
        window.stkTva = function () {
            return {
                sens: 'ht', montant: '100', taux: '20', autre: '8,5',
                n(v) { const x = parseFloat(String(v).replace(/\s/g, '').replace(',', '.')); return isFinite(x) && x >= 0 ? x : 0; },
                c(v) { return Math.round((v + Number.EPSILON) * 100) / 100; },
                get r() { return this.n(this.taux === 'autre' ? this.autre : this.taux) / 100; },
                get ht() { return this.sens === 'ht' ? this.c(this.n(this.montant)) : this.c(this.n(this.montant) / (1 + this.r)); },
                get tva() { return this.sens === 'ht' ? this.c(this.ht * this.r) : this.c(this.c(this.n(this.montant)) - this.ht); },
                get ttc() { return this.c(this.ht + this.tva); },
                eur(v) { return v.toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' €'; },
            };
        };
    </script>

    {{-- HERO --}}
    <section class="bg-zinc-900 text-white">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 pt-10 pb-14">
            <nav aria-label="Fil d’Ariane" class="text-xs text-zinc-400">
                <a href="{{ url('/') }}" class="hover:text-white">Accueil</a> <span aria-hidden="true">/</span> <span class="text-zinc-300">Calcul HT TTC</span>
            </nav>
            <p class="mt-8 text-sm font-semibold text-amber-300">Gratuit · sans inscription · TVA 20 / 10 / 5,5 / 2,1 %</p>
            <h1 class="mt-3 text-4xl sm:text-5xl font-extrabold tracking-tight leading-[1.05]">Calcul HT TTC <span class="text-amber-300">et montant de la TVA</span></h1>
            <p class="mt-5 text-lg text-zinc-300 leading-relaxed">Pour passer du hors taxes au toutes taxes comprises, multipliez par <strong class="text-white">1 + taux</strong> (1,2 à 20 %). Pour revenir au HT, <strong class="text-white">divisez</strong> par ce même nombre.</p>
        </div>
    </section>

    {{-- CALCULATOR --}}
    <section id="calculatrice" class="max-w-3xl mx-auto px-4 sm:px-6 pt-10 scroll-mt-24" x-data="stkTva()">
        <div class="rounded-2xl border border-zinc-200 bg-white p-5 sm:p-8 shadow-lg">
            <h2 class="text-xl font-bold text-zinc-900">Calculatrice HT ⇄ TTC</h2>
            <div class="mt-4 flex flex-wrap gap-3" role="group" aria-label="Sens du calcul">
                <button type="button" @click="sens = 'ht'" :class="sens === 'ht' ? 'bg-zinc-900 text-white' : 'bg-white text-zinc-900'" class="{{ $tab }}">J’ai le prix HT</button>
                <button type="button" @click="sens = 'ttc'" :class="sens === 'ttc' ? 'bg-zinc-900 text-white' : 'bg-white text-zinc-900'" class="{{ $tab }}">J’ai le prix TTC</button>
            </div>

            <div class="mt-6 grid sm:grid-cols-2 gap-4 text-sm font-semibold text-zinc-700">
                <label class="block"><span x-text="sens === 'ht' ? 'Montant HT (€)' : 'Montant TTC (€)'">Montant HT (€)</span><input type="text" inputmode="decimal" x-model="montant" class="{{ $input }}"></label>
                <label class="block">Taux de TVA
                    <select x-model="taux" class="{{ $input }}">
                        <option value="20">20 %</option>
                        <option value="10">10 %</option>
                        <option value="5.5">5,5 %</option>
                        <option value="2.1">2,1 %</option>
                        <option value="autre">Autre taux</option>
                    </select>
                </label>
                <label class="block" x-show="taux === 'autre'" x-cloak>Votre taux (%)<input type="text" inputmode="decimal" x-model="autre" class="{{ $input }}"></label>
            </div>

            <div class="mt-6 grid sm:grid-cols-3 gap-4" aria-live="polite">
                <div class="rounded-xl border border-zinc-200 p-4 text-zinc-900"><p class="text-sm font-semibold">Prix HT</p><p class="text-2xl font-extrabold" data-r="ht" x-text="eur(ht)">100,00 €</p></div>
                <div class="rounded-xl bg-[#ffcc00] p-4 text-zinc-900"><p class="text-sm font-semibold">Montant de la TVA</p><p class="text-2xl font-extrabold" data-r="tva" x-text="eur(tva)">20,00 €</p></div>
                <div class="rounded-xl bg-zinc-900 p-4 text-white"><p class="text-sm font-semibold">Prix TTC</p><p class="text-2xl font-extrabold" data-r="ttc" x-text="eur(ttc)">120,00 €</p></div>
            </div>
            <p class="mt-3 text-sm text-zinc-500">Montants arrondis au centime. Vos chiffres restent dans votre navigateur.</p>
        </div>
    </section>

    <article class="max-w-3xl mx-auto px-4 sm:px-6 py-12 text-[17px] leading-[1.85] text-zinc-700">

        <h2 id="ht-ttc" class="mt-4 mb-5 text-2xl sm:text-3xl font-bold tracking-tight leading-tight text-zinc-900 scroll-mt-24">Passer du HT au TTC</h2>
        <div class="{{ $box }}"><strong class="text-zinc-900">Prix TTC = prix HT × (1 + taux de TVA)</strong></div>
        <p class="mb-5">Un meuble vendu <strong class="text-zinc-900">250 € HT</strong> avec une TVA à 20 % coûte 250 × 1,2 = <strong class="text-zinc-900">300 € TTC</strong>, dont 50 € de TVA.</p>

        <h2 id="ttc-ht" class="{{ $h2 }}">Convertir un prix TTC en HT</h2>
        <div class="{{ $box }}"><strong class="text-zinc-900">Prix HT = prix TTC ÷ (1 + taux de TVA)</strong></div>
        <p class="mb-5">Pour un ticket de <strong class="text-zinc-900">90 € TTC</strong> à 20 % : 90 ÷ 1,2 = <strong class="text-zinc-900">75 € HT</strong>, et 15 € de TVA.</p>
        <p class="mb-5">L’erreur la plus fréquente : retirer 20 % du TTC. 90 € moins 20 % donnent 72 €, soit 3 € de moins que le vrai prix HT, parce que les 20 % portent sur le HT.</p>

        <h2 id="coefficients" class="{{ $h2 }}">Les coefficients selon le taux de TVA</h2>
        <div class="my-6 overflow-x-auto rounded-xl border border-zinc-200 bg-white">
            <table class="w-full text-[15px]">
                <thead class="bg-zinc-50 text-zinc-500 text-sm"><tr><th class="{{ $th }}">Taux</th><th class="{{ $th }}">HT → TTC</th><th class="{{ $th }}">TTC → HT</th><th class="{{ $th }}">Exemples</th></tr></thead>
                <tbody class="divide-y divide-zinc-100">
                    @foreach ([
                        ['20 %', '× 1,2', '÷ 1,2', 'Taux normal : la plupart des biens et services'],
                        ['10 %', '× 1,1', '÷ 1,1', 'Restauration, transport de voyageurs, hébergement hôtelier, travaux d’amélioration du logement'],
                        ['5,5 %', '× 1,055', '÷ 1,055', 'Produits alimentaires de première nécessité, livres, travaux de rénovation énergétique'],
                        ['2,1 %', '× 1,021', '÷ 1,021', 'Publications de presse, médicaments remboursables'],
                    ] as [$t, $up, $down, $ex])
                        <tr><td class="px-4 py-3 font-semibold text-zinc-900">{{ $t }}</td><td class="px-4 py-3">{{ $up }}</td><td class="px-4 py-3">{{ $down }}</td><td class="px-4 py-3">{{ $ex }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="mb-5">Ces exemples sont des repères : chaque taux a des conditions et des exceptions (les boissons alcoolisées restent par exemple à 20 %). La Corse et l’outre-mer ont des taux spécifiques. Source des exemples par taux : <a href="{{ $impots }}" target="_blank" rel="noopener" class="{{ $a }}">impots.gouv.fr</a>.</p>

        <h2 id="tableau" class="{{ $h2 }}">Tableau rapide à 20 %</h2>
        <div class="my-6 overflow-x-auto rounded-xl border border-zinc-200 bg-white">
            <table class="w-full text-[15px]">
                <thead class="bg-zinc-50 text-zinc-500 text-sm"><tr><th class="{{ $th }}">Montant</th><th class="{{ $th }}">S’il est HT : TTC</th><th class="{{ $th }}">S’il est TTC : HT</th></tr></thead>
                <tbody class="divide-y divide-zinc-100">
                    @foreach ([10, 50, 100, 250, 500, 1000, 5000] as $m)
                        <tr><td class="px-4 py-3 font-semibold text-zinc-900">{{ number_format($m, 0, ',', ' ') }} €</td><td class="px-4 py-3">{{ number_format($m * 1.2, 2, ',', ' ') }} €</td><td class="px-4 py-3">{{ number_format($m / 1.2, 2, ',', ' ') }} €</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <h2 id="excel" class="{{ $h2 }}">Calculer la TVA sur Excel</h2>
        <p class="mb-3">Montant en A2, taux à 20 % :</p>
        <p class="mb-1"><strong class="text-zinc-900">HT vers TTC</strong></p>
        <code class="{{ $code }}">=ARRONDI(A2*1,2;2)</code>
        <p class="mb-1"><strong class="text-zinc-900">TTC vers HT</strong></p>
        <code class="{{ $code }}">=ARRONDI(A2/1,2;2)</code>
        <p class="mb-1"><strong class="text-zinc-900">TVA contenue dans un TTC</strong></p>
        <code class="{{ $code }}">=A2-ARRONDI(A2/1,2;2)</code>

        <h2 id="facture" class="{{ $h2 }}">TVA sur vos devis et factures</h2>
        <p class="mb-5">Une facture doit montrer le prix unitaire HT, le taux de chaque ligne et les totaux HT et TTC. Dans <a href="{{ url('/') }}" class="{{ $a }}">Stokito</a>, une même facture peut mélanger plusieurs taux, avec une ligne de TVA par taux : les calculs se font tout seuls. Pour une seule facture, le <a href="{{ route('seo.generateur-facture') }}" class="{{ $a }}">générateur de facture PDF</a> suffit.</p>
        <p class="mb-5">Pour fixer vos prix : le <a href="{{ route('seo.calcul-marge') }}" class="{{ $a }}">calcul de marge et de coefficient multiplicateur</a>. Pour la gestion complète : le <a href="{{ route('seo.logiciel-devis-facture') }}" class="{{ $a }}">logiciel devis facture</a>. Pour écrire le total en toutes lettres : <a href="{{ route('seo.chiffre-lettre') }}" class="font-semibold text-zinc-900 underline decoration-amber-400 decoration-2 underline-offset-4">chiffre en lettre</a>.</p>
        <div class="my-8 rounded-2xl bg-zinc-900 text-white p-6 sm:p-8">
            <p class="text-xl font-bold">Des factures calculées sans erreur</p>
            <p class="mt-2 text-zinc-300">Stokito a un plan gratuit, sans carte bancaire : stock, devis, bons de livraison et {{ \App\Support\Plans::FREE_INVOICES_PER_MONTH }} factures par mois.</p>
            <div class="mt-5 flex flex-wrap gap-3">
                <a href="{{ route('register') }}" class="inline-flex items-center h-11 px-5 rounded-lg bg-[#ffcc00] text-zinc-900 font-semibold">Créer un compte gratuit</a>
                <a href="{{ route('demo.login') }}" class="inline-flex items-center h-11 px-5 rounded-lg border border-white/25 font-semibold hover:bg-white/10">Tester la démo</a>
            </div>
        </div>

        <p class="mb-5">Pour approfondir : <a href="{{ route('blog.show', 'mentions-obligatoires-facture-2026') }}" class="{{ $a }}">mentions obligatoires sur une facture</a> et <a href="{{ route('blog.show', 'marge-marque-coefficient-prix-de-vente') }}" class="{{ $a }}">taux de marge, taux de marque et coefficient</a>.</p>

        <p class="mb-5">À lire aussi : <a href="{{ route('blog.show', 'remise-rabais-ristourne-escompte-difference-facture') }}" class="{{ $a }}">remise, rabais, ristourne et escompte : les différences</a>.</p>

        <h2 id="faq" class="{{ $h2 }}">Questions fréquentes sur le calcul HT et TTC</h2>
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
