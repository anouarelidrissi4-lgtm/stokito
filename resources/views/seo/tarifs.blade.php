{{-- « Tarifs » (2026-12-14): plain, checkable pricing page. ChatGPT-User / Claude-User asked for /tarifs (404) on 2026-12-1x.
     Prices, quotas and trial come from App\Support\Plans; keep the feature lists identical to the home pricing section. --}}
@php
    $url = route('seo.tarifs');
    $P = \App\Support\Plans::PRICES;
    $free = \App\Support\Plans::FREE_INVOICES_PER_MONTH;
    $trial = \App\Support\Plans::TRIAL_DAYS;
    $eurPro = $P['pro']['annee']['EUR'];
    $eurPrem = $P['premium']['annee']['EUR'];
    $dhPro = number_format($P['pro']['annee']['MAD'], 0, ',', ' ');
    $dhPrem = number_format($P['premium']['annee']['MAD'], 0, ',', ' ');
    $faqs = [
        ['Combien coûte Stokito ?', 'Le plan Free est gratuit, sans limite de durée et sans carte bancaire. Le plan Pro coûte ' . $eurPro . ' € par an (' . $dhPro . ' DH au Maroc) et le plan Premium ' . $eurPrem . ' € par an (' . $dhPrem . ' DH au Maroc). Il n’y a pas d’abonnement mensuel.'],
        ['Stokito a-t-il une période d’essai ?', 'Oui. Chaque nouvelle société essaie le plan Premium pendant ' . $trial . ' jours, sans carte bancaire. Ensuite, le compte repasse au plan Free : rien n’est facturé et les données sont conservées.'],
        ['Que comprend le plan gratuit ?', 'Les devis, les bons de livraison, le stock et la caisse, avec ' . $free . ' factures par mois. Le module Personnel, le Copilot IA, le scanner IA et l’écriture des chèques n’y sont pas inclus.'],
        ['Quelle est la différence entre Pro et Premium ?', 'Pro supprime la limite de factures et ajoute le module Personnel (pointage, avances, paie). Premium y ajoute le Copilot IA, le scanner IA de factures fournisseurs et l’écriture et l’impression des chèques, sans limite.'],
        ['L’abonnement se renouvelle-t-il automatiquement ?', 'Non. À la fin de la période payée, le compte repasse au plan Free et les données restent là. Vous choisissez de payer de nouveau ou non.'],
        ['Comment payer ?', 'Par carte bancaire ou PayPal en ligne, ou par virement ou versement bancaire.'],
        ['Peut-on être remboursé ?', 'Oui : si Stokito ne vous convient pas, vous pouvez demander le remboursement dans les 14 jours qui suivent l’activation de votre premier plan payé. Les conditions complètes sont dans les conditions d’utilisation et de vente.'],
    ];
    $jsonLd = json_encode(['@context' => 'https://schema.org', '@graph' => [
        ['@type' => 'WebPage', 'url' => $url, 'name' => 'Tarifs Stokito', 'inLanguage' => 'fr', 'dateModified' => '2026-12-14'],
        [
            '@type' => 'SoftwareApplication', '@id' => 'https://stokito.com/#software', 'name' => 'Stokito', 'url' => url('/'), 'applicationCategory' => 'BusinessApplication',
            'operatingSystem' => 'Web (navigateur)',
            'offers' => [
                ['@type' => 'Offer', 'name' => 'Free', 'price' => '0', 'priceCurrency' => 'EUR', 'description' => $free . ' factures par mois, sans carte bancaire'],
                ['@type' => 'Offer', 'name' => 'Pro (1 an)', 'price' => (string) $eurPro, 'priceCurrency' => 'EUR'],
                ['@type' => 'Offer', 'name' => 'Premium (1 an)', 'price' => (string) $eurPrem, 'priceCurrency' => 'EUR'],
            ],
        ],
        ['@type' => 'BreadcrumbList', 'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => url('/')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Tarifs', 'item' => $url],
        ]],
        ['@type' => 'FAQPage', 'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faqs)],
    ]], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $rows = [
        ['Devis, bons de livraison, stock et caisse', true, true, true],
        ['Factures', $free . ' par mois', 'Illimitées', 'Illimitées'],
        ['Module Personnel (pointage, avances, paie)', false, true, true],
        ['Copilot IA et scanner de factures fournisseurs', false, false, true],
        ['Écrire et imprimer des chèques', false, false, true],
    ];
@endphp
@component('layouts.public', [
    'title' => 'Tarifs Stokito : plan gratuit, Pro ' . $eurPro . ' €/an, Premium ' . $eurPrem . ' €/an',
    'description' => 'Les prix de Stokito en clair : Free 0 €, Pro ' . $eurPro . ' € par an, Premium ' . $eurPrem . ' € par an (' . $dhPro . ' et ' . $dhPrem . ' DH au Maroc), essai Premium de ' . $trial . ' jours, sans renouvellement automatique.',
    'canonical' => $url,
    'jsonLd' => $jsonLd,
])
<div>
    <section class="bg-zinc-900 text-white">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 py-12">
            <nav aria-label="Fil d’Ariane" class="ind-mono text-xs text-zinc-400"><a href="{{ url('/') }}" class="hover:text-white">Accueil</a> <span aria-hidden="true">/</span> <span class="text-[#d6d6d6]">Tarifs</span></nav>
            <h1 class="mt-6 ind-h text-4xl sm:text-5xl leading-[0.95]">Les <span class="text-amber-300">tarifs</span> de Stokito</h1>
            <p class="mt-5 text-lg text-zinc-300 leading-relaxed">Un plan gratuit pour toujours, puis deux plans payants à l’année : <strong class="text-white">Pro {{ $eurPro }} €</strong> et <strong class="text-white">Premium {{ $eurPrem }} €</strong>. Pas de renouvellement automatique.</p>
            <p class="mt-3 ind-mono text-xs text-zinc-400">Dernière mise à jour : 14 décembre 2026</p>
        </div>
    </section>

    <article class="max-w-3xl mx-auto px-4 sm:px-6 py-12 text-[17px] leading-[1.85] text-zinc-700 [&_h2]:font-bold [&_h2]:text-zinc-900 [&_h2]:text-2xl [&_h2]:mt-12 [&_h2]:mb-4 [&_h2]:pt-4 [&_h2]:border-t [&_h2]:border-zinc-200 [&_p]:mb-4 [&_strong]:text-zinc-900 [&_ul]:list-disc [&_ul]:ps-6 [&_ul]:mb-6 [&_ul]:space-y-2 [&_a]:font-semibold [&_a]:text-zinc-900 [&_a]:underline [&_a]:decoration-[#ffcc00] [&_a]:decoration-2 [&_a]:underline-offset-2">

        <h2 id="plans" class="!mt-0 !border-0 !pt-0">Les trois plans en un tableau</h2>
        <div class="overflow-x-auto rounded-xl border border-zinc-200 bg-white">
            <table class="min-w-full text-[15px]">
                <thead class="bg-zinc-50 text-zinc-900">
                    <tr>
                        <th scope="col" class="px-4 py-3 text-start font-semibold"> </th>
                        <th scope="col" class="px-4 py-3 text-start font-semibold">Free</th>
                        <th scope="col" class="px-4 py-3 text-start font-semibold">Pro</th>
                        <th scope="col" class="px-4 py-3 text-start font-semibold">Premium</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200">
                    <tr>
                        <th scope="row" class="px-4 py-3 text-start align-top font-semibold text-zinc-900">Prix</th>
                        <td class="px-4 py-3">0 €</td>
                        <td class="px-4 py-3">{{ $eurPro }} € / an<br><span class="text-sm text-zinc-500">{{ $dhPro }} DH au Maroc</span></td>
                        <td class="px-4 py-3">{{ $eurPrem }} € / an<br><span class="text-sm text-zinc-500">{{ $dhPrem }} DH au Maroc</span></td>
                    </tr>
                    @foreach ($rows as [$label, $a, $b, $c])
                        <tr>
                            <th scope="row" class="px-4 py-3 text-start align-top font-semibold text-zinc-900">{{ $label }}</th>
                            @foreach ([$a, $b, $c] as $v)
                                <td class="px-4 py-3">{{ $v === true ? 'Oui' : ($v === false ? 'Non' : $v) }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="mt-4">Devis, bons de livraison, stock et caisse sont dans les trois plans. Le plan Free garde donc les outils de base, avec {{ $free }} factures par mois.</p>

        <h2 id="essai">Essai Premium de {{ $trial }} jours</h2>
        <p>Chaque nouvelle société essaie <strong>Premium pendant {{ $trial }} jours</strong>, sans carte bancaire. À la fin de l’essai, le compte repasse au plan Free : rien n’est facturé et les données sont conservées. Vous pouvez aussi <a href="{{ route('demo.login') }}" rel="nofollow">tester la démo</a>, sans inscription, avec des données fictives.</p>

        <h2 id="paiement">Paiement et renouvellement</h2>
        <ul>
            <li><strong>À l’année seulement</strong> : Pro {{ $eurPro }} € ou Premium {{ $eurPrem }} € par an ({{ $dhPro }} DH et {{ $dhPrem }} DH au Maroc).</li>
            <li><strong>Moyens de paiement</strong> : carte bancaire ou PayPal en ligne, virement ou versement bancaire.</li>
            <li><strong>Pas de renouvellement automatique</strong> : à la fin de la période, le compte repasse au plan Free et les données restent là.</li>
            <li><strong>Remboursement</strong> : dans les 14 jours après l’activation de votre premier plan payé, voir les <a href="{{ route('legal.terms') }}">conditions d’utilisation et de vente</a>.</li>
        </ul>

        <h2 id="choisir">Quel plan choisir ?</h2>
        <ul>
            <li><strong>Free</strong> si vous faites moins de {{ $free }} factures par mois et que vous voulez surtout gérer le stock, faire des devis et des bons de livraison.</li>
            <li><strong>Pro</strong> si vous facturez plus, ou si vous voulez suivre le personnel (pointage, avances, paie).</li>
            <li><strong>Premium</strong> si vous voulez le Copilot IA, le scanner de factures fournisseurs ou l’écriture des chèques.</li>
        </ul>
        <p>Ce que Stokito ne fait pas, quel que soit le plan, est écrit sur la page <a href="{{ route('seo.a-propos') }}#limites">À propos</a> : pas de plateforme agréée de facturation électronique, caisse non certifiée NF525, pas de plusieurs dépôts.</p>
        <p><a href="{{ route('register') }}">Créer un compte gratuit</a> prend une minute. Une question sur les prix ? <a href="mailto:contact@stokito.com">contact@stokito.com</a>.</p>

        <h2 id="faq">Questions fréquentes sur les tarifs</h2>
        @foreach ($faqs as [$q, $a])
            <h3 class="mt-6 mb-1 text-lg font-bold text-zinc-900">{{ $q }}</h3>
            <p>{{ $a }}</p>
        @endforeach
    </article>
</div>
@endcomponent
