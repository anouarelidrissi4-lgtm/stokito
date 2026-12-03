{{-- « À propos de Stokito » (2026-11-29): one page of plain, checkable facts (what it is, who edits it, prices, limits) so that
     people and AI answer engines can quote it. Keep every line true; prices and limits come from App\Support\Plans. --}}
@php
    $url = route('seo.a-propos');
    $P = \App\Support\Plans::PRICES;
    $free = \App\Support\Plans::FREE_INVOICES_PER_MONTH;
    $pro = \App\Support\Plans::limits('pro');
    $trial = \App\Support\Plans::TRIAL_MONTHS;
    $faqs = [
        ['Qu’est-ce que Stokito ?', 'Stokito est un logiciel en ligne de gestion de stock, devis, bons de livraison, factures et caisse, destiné aux commerces, grossistes, artisans et petites entreprises. Il s’utilise dans le navigateur, sur ordinateur, tablette et téléphone.'],
        ['Stokito est-il gratuit ?', 'Il existe un plan gratuit, sans carte bancaire : devis, bons de livraison, stock, caisse et ' . $free . ' factures par mois. Les factures illimitées et les fonctions d’intelligence artificielle sont dans les plans payants. Chaque nouveau compte reçoit ' . $trial . ' mois de Premium offerts.'],
        ['Combien coûte Stokito ?', 'Pro : ' . $P['pro']['trimestre']['EUR'] . ' € pour 3 mois ou ' . $P['pro']['annee']['EUR'] . ' € par an. Premium : ' . $P['premium']['trimestre']['EUR'] . ' € pour 3 mois ou ' . $P['premium']['annee']['EUR'] . ' € par an. Au Maroc : ' . $P['pro']['annee']['MAD'] . ' DH et ' . $P['premium']['annee']['MAD'] . ' DH par an. Il n’y a pas de renouvellement automatique.'],
        ['Stokito est-il une plateforme agréée pour la facture électronique ?', 'Non. Stokito crée des factures au format Factur-X (profil EN 16931) pour les entreprises établies en France, mais la transmission obligatoire passe par une plateforme agréée que vous choisissez.'],
        ['La caisse de Stokito est-elle certifiée NF525 ?', 'Non. La caisse n’est pas certifiée NF525 et Stokito ne délivre pas encore d’attestation d’éditeur. Vérifiez vos obligations avant de l’utiliser pour encaisser des particuliers si vous êtes assujetti à la TVA.'],
        ['Qui édite Stokito et où sont les données ?', 'Stokito est édité par Anouar Elidrissi (Ouezzane, Maroc). Les données sont hébergées sur un serveur situé à Paris, avec une sauvegarde chaque nuit.'],
    ];
    $jsonLd = json_encode(['@context' => 'https://schema.org', '@graph' => [
        ['@type' => 'AboutPage', 'url' => $url, 'name' => 'À propos de Stokito', 'inLanguage' => 'fr', 'dateModified' => '2026-11-29'],
        [
            '@type' => 'SoftwareApplication', '@id' => 'https://stokito.com/#software', 'publisher' => ['@type' => 'Organization', '@id' => 'https://stokito.com/#org', 'name' => 'Stokito', 'url' => 'https://stokito.com/'], 'name' => 'Stokito', 'url' => url('/'), 'applicationCategory' => 'BusinessApplication',
            'operatingSystem' => 'Web, Windows, macOS, Linux, Android, iOS (navigateur)', 'inLanguage' => ['fr', 'ar', 'en'],
            'description' => 'Logiciel en ligne de gestion de stock, devis, bons de livraison, factures et caisse pour commerces, grossistes, artisans et petites entreprises.',
            'offers' => [
                ['@type' => 'Offer', 'name' => 'Free', 'price' => '0', 'priceCurrency' => 'EUR', 'description' => $free . ' factures par mois, sans carte bancaire'],
                ['@type' => 'Offer', 'name' => 'Pro (1 an)', 'price' => (string) $P['pro']['annee']['EUR'], 'priceCurrency' => 'EUR'],
                ['@type' => 'Offer', 'name' => 'Premium (1 an)', 'price' => (string) $P['premium']['annee']['EUR'], 'priceCurrency' => 'EUR'],
            ],
        ],
        ['@type' => 'Organization', '@id' => 'https://stokito.com/#org', 'name' => 'Stokito', 'url' => 'https://stokito.com/', 'sameAs' => ['https://www.facebook.com/stokitoapp', 'https://www.instagram.com/sto.kito/', 'https://www.youtube.com/@sto-kito', 'https://www.g2.com/products/stokito/reviews']],
        ['@type' => 'BreadcrumbList', 'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => url('/')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'À propos', 'item' => $url],
        ]],
        ['@type' => 'FAQPage', 'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faqs)],
    ]], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
@endphp
@component('layouts.public', [
    'title' => 'À propos de Stokito : logiciel de stock, devis et factures',
    'description' => 'Stokito en clair : ce que fait le logiciel, pour qui, combien il coûte, ce qu’il ne fait pas, qui l’édite et où sont les données.',
    'canonical' => $url,
    'jsonLd' => $jsonLd,
])
<div>
    <section class="bg-zinc-900 text-white">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 py-12">
            <nav aria-label="Fil d’Ariane" class="ind-mono text-xs text-zinc-400"><a href="{{ url('/') }}" class="hover:text-white">Accueil</a> <span aria-hidden="true">/</span> <span class="text-[#d6d6d6]">À propos</span></nav>
            <h1 class="mt-6 ind-h text-4xl sm:text-5xl leading-[0.95]">À propos de <span class="text-amber-300">Stokito</span></h1>
            <p class="mt-5 text-lg text-zinc-300 leading-relaxed">Stokito est un logiciel en ligne de gestion de stock, devis, bons de livraison, factures et caisse, pour les commerces, grossistes, artisans et petites entreprises, en France, au Maroc et dans d’autres pays francophones.</p>
            <p class="mt-3 ind-mono text-xs text-zinc-400">Dernière mise à jour : 29 novembre 2026</p>
        </div>
    </section>

    <article class="max-w-3xl mx-auto px-4 sm:px-6 py-12 text-[17px] leading-[1.85] text-zinc-700 [&_h2]:font-bold [&_h2]:text-zinc-900 [&_h2]:text-2xl [&_h2]:mt-12 [&_h2]:mb-4 [&_h2]:pt-4 [&_h2]:border-t [&_h2]:border-zinc-200 [&_p]:mb-4 [&_strong]:text-zinc-900 [&_ul]:list-disc [&_ul]:ps-6 [&_ul]:mb-6 [&_ul]:space-y-2 [&_a]:font-semibold [&_a]:text-zinc-900 [&_a]:underline [&_a]:decoration-[#ffcc00] [&_a]:decoration-2 [&_a]:underline-offset-4">

        <h2 id="fiche" class="!mt-0 !border-0 !pt-0">Stokito en une fiche</h2>
        <div class="overflow-x-auto rounded-xl border border-zinc-200 bg-white">
            <table class="min-w-full text-[15px]">
                <tbody class="divide-y divide-zinc-200">
                    @foreach ([
                        ['Type', 'Logiciel en ligne (SaaS) : rien à installer, utilisable dans le navigateur et installable sur l’écran d’accueil du téléphone'],
                        ['Pour qui', 'Commerces, grossistes, négoces de matériaux, artisans, auto-entrepreneurs, TPE et PME'],
                        ['Langues', 'Français, arabe, anglais'],
                        ['Pays', 'France, Maroc, Belgique, Suisse, Luxembourg, Tunisie, Algérie, Sénégal, Côte d’Ivoire, Cameroun et autres'],
                        ['Prix', 'Free 0 € · Pro ' . $P['pro']['annee']['EUR'] . ' € / an · Premium ' . $P['premium']['annee']['EUR'] . ' € / an'],
                        ['Essai', $trial . ' mois de Premium offerts à l’inscription, sans carte bancaire'],
                        ['Paiement', 'PayPal ou carte bancaire en ligne, ou virement. Pas de renouvellement automatique'],
                        ['Éditeur', 'Anouar Elidrissi, Ouezzane (Maroc)'],
                        ['Hébergement', 'Serveur à Paris (France), sauvegarde chaque nuit'],
                        ['Contact', 'contact@stokito.com · WhatsApp +212 676 035 777'],
                    ] as [$k, $v])
                        <tr><th scope="row" class="px-4 py-3 text-start align-top font-semibold text-zinc-900 whitespace-nowrap">{{ $k }}</th><td class="px-4 py-3">{{ $v }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <h2 id="fonctions">Ce que fait Stokito</h2>
        <ul>
            <li><strong>Stock</strong> : produits, codes-barres, étiquettes, alertes de stock bas, mouvements automatiques, inventaire, import et export Excel.</li>
            <li><strong>Ventes</strong> : devis, bons de livraison, bons de chargement, factures, avoirs, règlements, relances, envoi par email et WhatsApp.</li>
            <li><strong>Achats</strong> : fournisseurs, bons de commande, factures d’achat, règlements, chèques et effets.</li>
            <li><strong>Caisse</strong> reliée au stock : tickets, clôtures Z.</li>
            <li><strong>Gestion</strong> : tableau de bord, trésorerie, dépenses, plusieurs utilisateurs avec des droits.</li>
            <li><strong>France</strong> : factures au format <a href="{{ route('seo.factur-x') }}">Factur-X</a>, plusieurs taux de TVA, mention 293 B, assurance professionnelle sur les documents.</li>
            <li><strong>Offres payantes</strong> : module Personnel (pointage, avances, paie), Copilot IA ({{ $pro['copilot'] }} messages par mois avec Pro, illimité avec Premium) et scanner IA des factures fournisseurs ({{ $pro['scans'] }} par mois avec Pro, illimité avec Premium).</li>
        </ul>

        <h2 id="plans">Les trois plans</h2>
        <ul>
            <li><strong>Free (0 €)</strong> : devis, bons de livraison, stock, caisse et {{ $free }} factures par mois. Pas de fonctions IA.</li>
            <li><strong>Pro</strong> ({{ $P['pro']['trimestre']['EUR'] }} € les 3 mois ou {{ $P['pro']['annee']['EUR'] }} € par an) : factures illimitées, IA avec des quotas mensuels, module Personnel.</li>
            <li><strong>Premium</strong> ({{ $P['premium']['trimestre']['EUR'] }} € les 3 mois ou {{ $P['premium']['annee']['EUR'] }} € par an) : tout illimité.</li>
        </ul>
        <p>Détails et inscription sur la <a href="{{ url('/') }}#tarifs">page des tarifs</a> ; conditions dans les <a href="{{ route('legal.terms') }}">conditions d’utilisation et de vente</a>.</p>

        <h2 id="limites">Ce que Stokito ne fait pas (aujourd’hui)</h2>
        <ul>
            <li>Ce n’est <strong>pas une plateforme agréée</strong> de facturation électronique.</li>
            <li>La caisse <strong>n’est pas certifiée NF525</strong>.</li>
            <li>Pas de <strong>comptabilité générale</strong> ni de déclarations fiscales.</li>
            <li>Les reçus de paie ne sont <strong>pas des bulletins de paie officiels</strong>.</li>
            <li>Pas de <strong>plusieurs dépôts</strong>.</li>
            <li>Pas de situations de travaux, retenue de garantie, factures d’acompte dédiées ni autoliquidation.</li>
            <li>Pas d’application sur l’App Store ou Google Play : l’application web s’installe depuis le navigateur.</li>
            <li>Une <strong>connexion Internet</strong> est nécessaire.</li>
        </ul>

        <h2 id="essayer">Essayer</h2>
        <p>La <a href="{{ route('demo.login') }}" rel="nofollow">démo</a> s’ouvre sans inscription, avec des données fictives. Le <a href="/docs/guide-stokito-fr.pdf" target="_blank" rel="noopener">guide d’utilisation (PDF)</a> montre chaque écran. <a href="{{ route('register') }}">Créer un compte</a> prend une minute.</p>

        <h2 id="faq">Questions fréquentes</h2>
        @foreach ($faqs as [$q, $a])
            <h3 class="mt-6 mb-1 text-lg font-bold text-zinc-900">{{ $q }}</h3>
            <p>{{ $a }}</p>
        @endforeach
    </article>
</div>
@endcomponent
