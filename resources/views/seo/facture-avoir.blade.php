{{-- SEO page (FR), 2026-12-03 — "facture d'avoir" (1 600, KD 20), "avoir facture" (1 000, KD 27), "avoir comptable" (260, KD 19).
     Semrush FR, 2026-12-03. Sources read 2026-12-03: CGI art. 289 I-5 (consolidated 2021 version on Légifrance),
     CGI art. 272 (Légifrance, marked repealed from 2027-01-01), BOFiP BOI-TVA-DECLA-30-20-20-10 (numbering).
     « Avoir net de taxe » is deliberately not covered: no official page was read about it. --}}
@php
    $url = route('seo.facture-avoir');
    $pdfEx = '/docs/exemple-facture-avoir.pdf';
    $bofip = 'https://bofip.impots.gouv.fr/doctrine/pgp/140-PGP';
    $faqs = [
        ['Qu’est-ce qu’une facture d’avoir ?', 'Un document qui annule ou réduit une facture déjà émise : retour de marchandise, erreur, remise accordée après coup ou vente annulée. Il fait référence à la facture d’origine.'],
        ['Peut-on modifier ou supprimer une facture déjà émise ?', 'Non, on la laisse en place et on la corrige par un nouveau document, avoir ou facture rectificative. La numérotation des factures doit rester continue.'],
        ['Quelles mentions mettre sur un avoir ?', 'La mention « Avoir », un numéro et une date, les coordonnées du vendeur et du client, la référence précise de la facture d’origine, la désignation de ce qui est crédité, les montants HT, la TVA par taux et le TTC.'],
        ['Faut-il rembourser le client après un avoir ?', 'Pas forcément : l’avoir peut être déduit d’une prochaine facture ou remboursé, selon ce que vous convenez avec le client et selon la situation.'],
        ['Un avoir peut-il être partiel ?', 'Oui. Il peut porter sur une partie seulement de la facture, par exemple quelques articles retournés ou une remise sur le total.'],
        ['Comment dit-on avoir en anglais ?', 'Credit note.'],
    ];
    $jsonLd = json_encode(['@context' => 'https://schema.org', '@graph' => [
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => url('/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Facture d’avoir', 'item' => $url],
            ],
        ],
        [
            '@type' => 'Article', 'headline' => 'Facture d’avoir : quand la faire, mentions et exemple', 'url' => $url, 'inLanguage' => 'fr',
            'datePublished' => '2026-12-03', 'dateModified' => '2026-12-03',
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
    $th = 'text-start font-semibold px-4 py-3';
@endphp
@component('layouts.public', [
    'title' => 'Facture d’avoir : exemple, mentions et quand la faire | Stokito',
    'description' => 'Facture d’avoir : dans quels cas l’établir, mentions à indiquer, avoir total ou partiel, exemple en PDF et différence avec la facture rectificative.',
    'canonical' => $url,
    'jsonLd' => $jsonLd,
    'ogImage' => url('/images/avoir/exemple-facture-avoir.webp'),
])
<div>
    <section class="bg-zinc-900 text-white">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 pt-10 pb-14">
            <nav aria-label="Fil d’Ariane" class="text-xs text-zinc-400">
                <a href="{{ url('/') }}" class="hover:text-white">Accueil</a> <span aria-hidden="true">/</span> <span class="text-zinc-300">Facture d’avoir</span>
            </nav>
            <p class="mt-8 text-sm font-semibold text-amber-300">Définition · mentions · exemple PDF</p>
            <h1 class="mt-3 text-4xl sm:text-5xl font-extrabold tracking-tight leading-[1.05]">Facture d’avoir : <span class="text-amber-300">corriger une facture émise</span></h1>
            <p class="mt-5 text-lg text-zinc-300 leading-relaxed">Une <strong class="text-white">facture d’avoir</strong> annule ou réduit une facture déjà envoyée. On ne modifie pas l’ancienne : on établit un avoir qui y fait référence.</p>
            <div class="mt-7 flex flex-wrap gap-3">
                <a href="{{ $pdfEx }}" download class="inline-flex items-center h-12 px-6 rounded-lg bg-[#ffcc00] text-zinc-900 font-semibold hover:bg-[#ffd633]">Télécharger l’exemple</a>
                <a href="#mentions" class="inline-flex items-center h-12 px-6 rounded-lg border border-white/25 font-semibold hover:bg-white/10">Les mentions</a>
            </div>
        </div>
    </section>

    <article class="max-w-3xl mx-auto px-4 sm:px-6 py-12 text-[17px] leading-[1.85] text-zinc-700">

        <h2 id="quand" class="mt-4 mb-5 text-2xl sm:text-3xl font-bold tracking-tight leading-tight text-zinc-900 scroll-mt-24">Quand faire un avoir ?</h2>
        <ul class="mb-6 list-disc ps-6 space-y-2">
            <li><strong class="text-zinc-900">Retour de marchandise</strong> : tout ou partie des articles facturés revient.</li>
            <li><strong class="text-zinc-900">Erreur sur la facture</strong> : prix, quantité, article ou client.</li>
            <li><strong class="text-zinc-900">Remise accordée après coup</strong> : geste commercial, défaut constaté à la réception.</li>
            <li><strong class="text-zinc-900">Vente ou prestation annulée</strong> alors que la facture est déjà émise.</li>
        </ul>
        <p class="mb-5">Selon l’article 289 du Code général des impôts, un document qui modifie la facture initiale et y fait référence de façon spécifique et non équivoque est <strong class="text-zinc-900">lui-même traité comme une facture</strong> : il doit en porter les mentions. Et pour récupérer la TVA d’une vente annulée, l’article 272 demande que la facture initiale ait d’abord été rectifiée.</p>

        <h2 id="mentions" class="{{ $h2 }}">Les mentions d’une facture d’avoir</h2>
        <ul class="mb-6 list-disc ps-6 space-y-2">
            <li>le mot <strong class="text-zinc-900">« Avoir »</strong>, clairement visible ;</li>
            <li>un <strong class="text-zinc-900">numéro</strong> dans une suite chronologique continue (une série propre aux avoirs est pratique) et la <strong class="text-zinc-900">date</strong> ;</li>
            <li>le vendeur et le client, avec leurs identifiants ;</li>
            <li>la <strong class="text-zinc-900">référence de la facture d’origine</strong> : numéro et date ;</li>
            <li>la désignation de ce qui est crédité, ou le motif ;</li>
            <li>les montants HT, la <strong class="text-zinc-900">TVA par taux</strong> et le total TTC.</li>
        </ul>
        <p class="mb-5">Pour les règles de numérotation, voir le <a href="{{ $bofip }}" target="_blank" rel="noopener" class="{{ $a }}">BOFiP</a>. En cas de doute sur la TVA, demandez à votre expert-comptable.</p>

        <h2 id="exemple" class="{{ $h2 }}">Exemple de facture d’avoir</h2>
        <p class="mb-5">Un client retourne quatre sacs d’enduit endommagés, facturés 100 € HT, soit <strong class="text-zinc-900">120 € TTC</strong> avec la TVA à 20 %. L’avoir reprend ce montant et cite la facture d’origine (entreprises fictives).</p>
        <figure class="my-8">
            <img src="/images/avoir/exemple-facture-avoir.webp" width="909" height="860" loading="lazy" alt="Exemple de facture d’avoir : référence de la facture d’origine, 100 € HT, TVA 20 % et 120 € TTC" class="w-full rounded-xl border border-zinc-200 shadow-lg">
            <figcaption class="mt-2 text-sm text-zinc-500">Avoir produit par Stokito (données fictives). <a href="{{ $pdfEx }}" download class="{{ $a }}">Télécharger l’exemple en PDF</a>.</figcaption>
        </figure>

        <h2 id="total-partiel" class="{{ $h2 }}">Avoir total, avoir partiel, facture rectificative</h2>
        <div class="my-6 overflow-x-auto rounded-xl border border-zinc-200 bg-white">
            <table class="w-full text-[15px]">
                <thead class="bg-zinc-50 text-zinc-500 text-sm"><tr><th class="{{ $th }}">Document</th><th class="{{ $th }}">Effet</th><th class="{{ $th }}">Exemple</th></tr></thead>
                <tbody class="divide-y divide-zinc-100">
                    <tr><td class="px-4 py-3 font-semibold text-zinc-900">Avoir total</td><td class="px-4 py-3">Annule toute la facture</td><td class="px-4 py-3">Commande annulée, mauvais client</td></tr>
                    <tr><td class="px-4 py-3 font-semibold text-zinc-900">Avoir partiel</td><td class="px-4 py-3">Réduit le montant dû</td><td class="px-4 py-3">Quelques articles retournés</td></tr>
                    <tr><td class="px-4 py-3 font-semibold text-zinc-900">Facture rectificative</td><td class="px-4 py-3">Remplace la facture par une version corrigée</td><td class="px-4 py-3">Mention ou prix erroné à refaire</td></tr>
                </tbody>
            </table>
        </div>

        <h2 id="logiciel" class="{{ $h2 }}">Faire un avoir avec Stokito</h2>
        <ol class="mb-6 list-decimal ps-6 space-y-2">
            <li>Ouvrez « Avoirs » dans les ventes et choisissez le client, puis la <strong class="text-zinc-900">facture concernée</strong>.</li>
            <li>Saisissez le montant TTC à créditer, ou reprenez tout ce qui reste.</li>
            <li>Indiquez le motif et enregistrez : le solde du client est mis à jour.</li>
            <li>Téléchargez le <strong class="text-zinc-900">PDF</strong> : la TVA vient de la facture et la référence est indiquée.</li>
        </ol>
        <p class="mb-5">Stokito empêche de créditer plus que le montant de la facture. L’avoir sort en PDF classique : il n’est pas encore produit au format Factur-X. Si la marchandise revient, une case à cocher permet de la remettre en stock, article par article. Vérifiez dans « Ma Société » que l’en-tête est activé pour que vos coordonnées apparaissent.</p>
        <p class="mb-5">Voir aussi le <a href="{{ route('seo.logiciel-devis-facture') }}" class="{{ $a }}">logiciel devis facture</a>, la <a href="{{ route('seo.pro-forma') }}" class="{{ $a }}">facture pro forma</a> et <a href="{{ route('blog.show', 'transformer-devis-en-facture') }}" class="{{ $a }}">comment transformer un devis en facture</a>.</p>
        <div class="my-8 rounded-2xl bg-zinc-900 text-white p-6 sm:p-8">
            <p class="text-xl font-bold">Vos factures et vos avoirs au même endroit</p>
            <p class="mt-2 text-zinc-300">Stokito a un plan gratuit, sans carte bancaire : stock, devis, bons de livraison et {{ \App\Support\Plans::FREE_INVOICES_PER_MONTH }} factures par mois.</p>
            <div class="mt-5 flex flex-wrap gap-3">
                <a href="{{ route('register') }}" class="inline-flex items-center h-11 px-5 rounded-lg bg-[#ffcc00] text-zinc-900 font-semibold">Créer un compte gratuit</a>
                <a href="{{ route('demo.login') }}" class="inline-flex items-center h-11 px-5 rounded-lg border border-white/25 font-semibold hover:bg-white/10">Tester la démo</a>
            </div>
        </div>

        <p class="mb-5">Pour approfondir : <a href="{{ route('blog.show', 'facture-acompte-avoir-pro-forma-difference') }}" class="{{ $a }}">acompte, avoir ou pro forma : quel document choisir</a> et <a href="{{ route('blog.show', 'mentions-obligatoires-facture-2026') }}" class="{{ $a }}">mentions obligatoires sur une facture</a>. Voir aussi : <a href="{{ route('blog.show', 'numerotation-des-factures-regles-exemples') }}" class="{{ $a }}">numérotation des factures</a>.</p>

        <h2 id="faq" class="{{ $h2 }}">Questions fréquentes sur la facture d’avoir</h2>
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
        <p class="mt-8 text-sm text-zinc-500">Sources consultées le 3 décembre 2026 : Légifrance (Code général des impôts, articles 289 et 272, ce dernier devant être remplacé à partir de 2027) et BOFiP. Cette page ne remplace pas l’avis d’un expert-comptable.</p>
    </article>
</div>
@endcomponent
