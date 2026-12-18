{{-- SEO page (FR), 2026-12-05 — "facture d'acompte" (~3 500 / month, KD 12-17, Semrush FR).
     Sources read on 2026-12-05: CGI art. 289 I-1 c (LEGIARTI000048827413) and art. 269 2 (LEGIARTI000044983827), both
     announced repealed from 2027-01-01 (recodification) ; justice.fr "acompte, avance, arrhes, avoir" (updated 2025-08-05) ;
     service-public F23208 (continuous numbering). The way the final invoice deducts the deposit is presented as practice.
     The example figures are those of the sample PDFs (rendered by the app). --}}
@php
    $url = route('seo.facture-acompte');
    $cgi289 = 'https://www.legifrance.gouv.fr/codes/article_lc/LEGIARTI000048827413';
    $cgi269 = 'https://www.legifrance.gouv.fr/codes/article_lc/LEGIARTI000044983827';
    $justice = 'https://www.justice.fr/fiche/acompte-avance-arrhes-avoir-differences';
    $faqs = [
        ['La facture d’acompte est-elle obligatoire ?', 'Oui dans les cas visés par l’article 289 du CGI : un acompte reçu avant une vente que vous devez facturer, typiquement à un autre professionnel. Certaines livraisons intracommunautaires exonérées font exception.'],
        ['La TVA est-elle due sur un acompte ?', 'Oui, à hauteur de la somme encaissée. Depuis le 1er janvier 2023, c’est aussi le cas pour les livraisons de biens (article 269 du CGI). En franchise en base, vous ne facturez pas de TVA.'],
        ['Quel pourcentage d’acompte demander ?', '30 % est un usage courant, pas une règle générale : le montant se convient avec le client sur le devis. Certains contrats ont des règles propres, vérifiez le vôtre.'],
        ['Comment numéroter une facture d’acompte ?', 'C’est une facture : elle prend un numéro dans votre suite chronologique continue, comme les autres.'],
        ['Quelle différence entre un acompte et des arrhes ?', 'L’acompte engage les deux parties. Avec des arrhes, le client peut renoncer en les perdant, et le vendeur en rendant le double. Pour un consommateur, sans précision, la somme versée est présumée être des arrhes.'],
        ['Que faire si la commande est annulée après la facture d’acompte ?', 'La facture émise ne se supprime pas de votre comptabilité : on la corrige avec une facture d’avoir, et on rembourse ou non selon ce qui a été convenu et les règles applicables.'],
    ];
    $jsonLd = json_encode(['@context' => 'https://schema.org', '@graph' => [
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => url('/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Facture d’acompte', 'item' => $url],
            ],
        ],
        [
            '@type' => 'Article', 'headline' => 'Facture d’acompte : modèle, mentions et TVA', 'url' => $url, 'inLanguage' => 'fr',
            'datePublished' => '2026-12-05', 'dateModified' => '2026-12-05',
            'image' => asset('images/acompte/exemple-facture-acompte.webp'),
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
    'title' => 'Facture d’acompte : modèle, mentions et TVA | Stokito',
    'description' => 'Facture d’acompte : quand elle est obligatoire, quoi y écrire, la TVA, la déduction sur la facture finale, avec un exemple chiffré et un modèle PDF.',
    'canonical' => $url,
    'jsonLd' => $jsonLd,
])
<div>
    <section class="bg-zinc-900 text-white">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 pt-10 pb-14">
            <nav aria-label="Fil d’Ariane" class="text-xs text-zinc-400">
                <a href="{{ url('/') }}" class="hover:text-white">Accueil</a> <span aria-hidden="true">/</span> <span class="text-zinc-300">Facture d’acompte</span>
            </nav>
            <p class="mt-8 text-sm font-semibold text-amber-300">Mentions · TVA · exemple PDF</p>
            <h1 class="mt-3 text-4xl sm:text-5xl font-extrabold tracking-tight leading-[1.05]">Facture d’acompte : <span class="text-amber-300">modèle et règles</span></h1>
            <p class="mt-5 text-lg text-zinc-300 leading-relaxed">Une <strong class="text-white">facture d’acompte</strong> constate une partie du prix payée avant la livraison ou la fin de la prestation. Ce montant est ensuite <strong class="text-white">déduit de la facture finale</strong>.</p>
            <div class="mt-7 flex flex-wrap gap-3">
                <a href="{{ route('register') }}" class="inline-flex items-center h-12 px-6 rounded-lg bg-[#ffcc00] text-zinc-900 font-semibold hover:bg-[#ffd633]">Créer mon compte gratuit</a>
                <a href="#exemple" class="inline-flex items-center h-12 px-6 rounded-lg border border-white/25 font-semibold hover:bg-white/10">Voir l’exemple</a>
            </div>
        </div>
    </section>

    <article class="max-w-3xl mx-auto px-4 sm:px-6 py-12 text-[17px] leading-[1.85] text-zinc-700">

        <h2 id="obligation" class="mt-4 mb-5 text-2xl sm:text-3xl font-bold tracking-tight leading-tight text-zinc-900 scroll-mt-24">Quand la facture d’acompte est-elle obligatoire ?</h2>
        <p class="mb-5">L’<a href="{{ $cgi289 }}" class="{{ $a }}" rel="noopener" target="_blank">article 289 du CGI</a> impose une facture pour les acomptes versés avant que l’opération ne soit effectuée, lorsque cette opération doit elle-même être facturée : c’est le cas courant d’une vente à un autre professionnel. Les livraisons intracommunautaires exonérées de biens font exception.</p>
        <p class="mb-5">Pour un particulier, la situation dépend du type de vente. Remettre un document daté qui indique la somme reçue et le devis concerné reste dans tous les cas une bonne habitude.</p>

        <h2 id="mentions" class="{{ $h2 }}">Les mentions d’une facture d’acompte</h2>
        <p class="mb-5">C’est une facture : reprenez les mentions habituelles, et dites clairement qu’il s’agit d’un acompte.</p>
        <ul class="mb-6 list-disc ps-6 space-y-2">
            <li>le titre <strong class="text-zinc-900">« Facture d’acompte »</strong> ;</li>
            <li>un numéro pris dans la <strong class="text-zinc-900">suite chronologique</strong> de vos factures, et la date d’émission ;</li>
            <li>la date de versement de l’acompte lorsqu’elle est connue et différente de la date de la facture ;</li>
            <li>vos coordonnées et identifiants (SIREN, numéro de TVA), ceux du client ;</li>
            <li>la référence du <strong class="text-zinc-900">devis ou de la commande</strong> et le pourcentage ou le montant demandé ;</li>
            <li>le montant HT, le taux et le montant de TVA, le total TTC ;</li>
            <li>en franchise en base : « TVA non applicable, article L. 223-3 du Code des impositions sur les biens et services (CIBS) » ;</li>
            <li>les conditions de paiement et les mentions propres à votre activité.</li>
        </ul>

        <h2 id="tva" class="{{ $h2 }}">TVA sur un acompte</h2>
        <p class="mb-5">Selon l’<a href="{{ $cgi269 }}" class="{{ $a }}" rel="noopener" target="_blank">article 269 du CGI</a>, la TVA sur un acompte devient exigible à son <strong class="text-zinc-900">encaissement</strong>, à hauteur de la somme reçue. Pour les livraisons de biens, c’est la règle depuis le 1er janvier 2023. Pour les prestations de services, la TVA est exigible à l’encaissement, sauf option pour les débits.</p>
        <p class="mb-5">Si le devis comporte plusieurs taux de TVA, répartissez l’acompte entre ces taux dans les mêmes proportions.</p>
        <p class="mb-5 text-[15px] text-zinc-500">Légifrance annonce que les articles 269 et 289 sont appelés à être abrogés à partir du 1er janvier 2027, dans le cadre d’une recodification : vérifiez la référence en vigueur à la date de votre facture.</p>

        <h2 id="exemple" class="{{ $h2 }}">Exemple chiffré : acompte de 30 %</h2>
        <p class="mb-5">Un devis de 1 000 € HT avec une remise de 100 €, TVA à 20 %, soit 1 080 € TTC. Le client verse 30 % à la commande.</p>
        <div class="my-6 overflow-x-auto rounded-xl border border-zinc-200 bg-white">
            <table class="w-full text-[15px]">
                <thead class="bg-zinc-50 text-zinc-500 text-sm"><tr><th class="{{ $th }}">Document</th><th class="{{ $th }}">HT</th><th class="{{ $th }}">TVA 20 %</th><th class="{{ $th }}">TTC</th></tr></thead>
                <tbody class="divide-y divide-zinc-100">
                    <tr><td class="px-4 py-3 font-semibold text-zinc-900">Devis après remise</td><td class="px-4 py-3">900 €</td><td class="px-4 py-3">180 €</td><td class="px-4 py-3">1 080 €</td></tr>
                    <tr><td class="px-4 py-3 font-semibold text-zinc-900">Facture d’acompte</td><td class="px-4 py-3">270 €</td><td class="px-4 py-3">54 €</td><td class="px-4 py-3">324 €</td></tr>
                    <tr><td class="px-4 py-3 font-semibold text-zinc-900">Facture finale (reste)</td><td class="px-4 py-3">630 €</td><td class="px-4 py-3">126 €</td><td class="px-4 py-3">756 €</td></tr>
                </tbody>
            </table>
        </div>
        <figure class="my-6">
            <img src="{{ asset('images/acompte/exemple-facture-acompte.webp') }}" width="1572" height="619" loading="lazy" alt="Exemple de facture d’acompte de 30 % et de facture finale avec l’acompte déduit" class="w-full h-auto rounded-xl border border-zinc-200 bg-white">
            <figcaption class="mt-2 text-sm text-zinc-500">La facture d’acompte (à gauche) et la facture finale (à droite). Société et client fictifs.</figcaption>
        </figure>
        <p class="mb-5"><a href="{{ asset('docs/exemple-facture-acompte.pdf') }}" class="{{ $a }}">Télécharger l’exemple de facture d’acompte (PDF)</a></p>

        <h2 id="finale" class="{{ $h2 }}">La facture finale : déduire l’acompte</h2>
        <p class="mb-5">En pratique, la facture finale (ou de solde) reprend la vente en entier, puis retire chaque acompte déjà facturé, avec son numéro et sa date, HT et TVA. Le total ne montre que ce qui reste à payer : la TVA de l’acompte n’est ainsi pas comptée deux fois.</p>

        <h2 id="arrhes" class="{{ $h2 }}">Acompte ou arrhes : écrivez-le sur le devis</h2>
        <p class="mb-5">Pour une vente à un consommateur, <a href="{{ $justice }}" class="{{ $a }}" rel="noopener" target="_blank">sans précision, la somme versée est présumée être des arrhes</a>. La différence est importante :</p>
        <ul class="mb-6 list-disc ps-6 space-y-2">
            <li><strong class="text-zinc-900">Acompte</strong> : les deux parties sont engagées à aller au bout de la vente.</li>
            <li><strong class="text-zinc-900">Arrhes</strong> : le client peut renoncer en les perdant ; si c’est le vendeur qui renonce, il rend le double.</li>
        </ul>
        <p class="mb-5">Des exceptions existent, notamment pour les ventes immobilières, les produits fabriqués sur mesure et lorsqu’un droit de rétractation s’applique.</p>

        <h2 id="stokito" class="{{ $h2 }}">Faire une facture d’acompte avec Stokito</h2>
        <ol class="mb-6 list-decimal ps-6 space-y-2">
            <li>Créez le <strong class="text-zinc-900">devis</strong> de votre client.</li>
            <li>Dans le menu du devis, choisissez <strong class="text-zinc-900">« Facture d’acompte »</strong>.</li>
            <li>Saisissez un pourcentage ou un montant TTC : la facture est numérotée à la suite et répartie par taux de TVA.</li>
            <li>Faites ensuite la facture finale depuis le devis ou le bon de livraison : l’acompte est déduit automatiquement.</li>
        </ol>
        <p class="mb-5">Le plan gratuit comprend 5 factures par mois, factures d’acompte comprises. Stokito ne fait pas les situations de travaux ni la retenue de garantie.</p>
        <p class="mb-5">Voir aussi le <a href="{{ route('seo.logiciel-devis-facture') }}" class="{{ $a }}">logiciel devis facture</a>, la <a href="{{ route('seo.pro-forma') }}" class="{{ $a }}">facture pro forma</a> et la <a href="{{ route('seo.facture-avoir') }}" class="{{ $a }}">facture d’avoir</a>.</p>

        <p class="mb-5">Pour approfondir : <a href="{{ route('blog.show', 'facture-acompte-avoir-pro-forma-difference') }}" class="{{ $a }}">acompte, avoir ou pro forma : quel document choisir</a> et <a href="{{ route('blog.show', 'mentions-obligatoires-facture-2026') }}" class="{{ $a }}">mentions obligatoires sur une facture</a>. Voir aussi : <a href="{{ route('blog.show', 'numerotation-des-factures-regles-exemples') }}" class="{{ $a }}">numérotation des factures</a>.</p>

        <h2 id="faq" class="{{ $h2 }}">Questions fréquentes sur la facture d’acompte</h2>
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
        <p class="mt-8 text-sm text-zinc-500">Informations générales vérifiées en décembre 2026. Cette page ne remplace pas l’avis d’un expert-comptable.</p>
    </article>
</div>
@endcomponent
