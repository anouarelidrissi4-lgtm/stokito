{{-- SEO/GEO page (FR) — « quel logiciel gratuit pour devis, bon de livraison et stock » (2026-12-02).
     Every competitor cell comes from the vendor's own pages, read on 2026-12-02 (links in $sources). A point the vendor pages
     do not state is written « Non précisé », never guessed and never turned into « Non ». Re-check all cells before changing the date.
     Stokito figures come from App\Support\Plans. --}}
@php
    $url = route('seo.devis-bl-stock');
    $free = \App\Support\Plans::FREE_INVOICES_PER_MONTH;
    $P = \App\Support\Plans::PRICES;
    $trial = \App\Support\Plans::TRIAL_MONTHS;
    $sources = [
        'Henrri, formules' => 'https://www.henrri.com/nos-formules/',
        'Henrri, facturation électronique' => 'https://www.henrri.com/mes-questions-dentrepreneurs/facturation-electronique-b2b/',
        'IABAKO (par Henrri)' => 'https://www.henrri.com/iabako-by-henrri/',
        'IABAKO, inscription' => 'https://app.iabako.com/henrriko#SignUp',
        'Odoo, plan gratuit' => 'https://www.odoo.com/fr_FR/pricing-plan',
        'Odoo, Inventaire' => 'https://www.odoo.com/fr_FR/app/inventory',
        'Dolibarr' => 'https://www.dolibarr.org/',
        'Dolibarr, expéditions' => 'https://www.dolibarr.org/presentation-shipments.php',
        'Dolibarr, stocks' => 'https://www.dolibarr.org/presentation-stock-management.php',
        'Nego Facturation (PMEtool)' => 'https://site.pmetool.com/nego-facturation',
    ];
    // [outil, ce qui est gratuit, devis, bon de livraison, stock, Factur-X, utilisation]
    $rows = [
        ['Stokito (notre logiciel)', 'Plan Free : ' . $free . ' factures par mois, sans carte bancaire', 'Oui', 'Oui', 'Oui, mis à jour à la livraison', 'Oui (entreprises en France). N’est pas une plateforme agréée', 'En ligne'],
        ['Henrri', 'Factures et devis illimités, avec une mention Henrri sur les factures', 'Oui', 'Non précisé', 'Non précisé (l’éditeur renvoie vers IABAKO)', 'Oui, via des plateformes agréées partenaires', 'En ligne'],
        ['IABAKO', 'Essai gratuit de 15 jours ; prix ensuite non précisé', 'Oui', 'Oui', 'Oui', 'Oui', 'En ligne'],
        ['Odoo (One App Free)', 'Une seule application (et celles dont elle dépend), utilisateurs illimités', 'Non précisé avec l’application Inventaire', 'Expéditions et réceptions', 'Oui (application Inventaire)', 'Non précisé', 'En ligne (Odoo Online)'],
        ['Dolibarr', 'Logiciel open source à télécharger ; l’hébergement est à votre charge', 'Oui (module Propositions)', 'Fiche d’expédition', 'Oui', 'Non précisé', 'À installer, ou chez un hébergeur'],
        ['Nego Facturation', 'Sans limite de durée, mais 3 lignes par devis ou facture, 10 articles, 10 clients', 'Oui', 'Annoncé (version gratuite : non précisé)', 'Annoncé (version gratuite : non précisé)', 'Pas dans la version gratuite', 'À installer'],
    ];
    $heads = ['Outil', 'Ce qui est gratuit', 'Devis', 'Bon de livraison', 'Stock', 'Factur-X', 'Utilisation'];
    $faqs = [
        ['Quel logiciel gratuit fait à la fois les devis, les bons de livraison et le stock ?', 'En ligne, le plan Free de Stokito réunit les devis, les bons de livraison et le stock, avec une limite de ' . $free . ' factures par mois. Dolibarr couvre aussi ces besoins en open source, à condition de l’installer ou de le faire héberger.'],
        ['Existe-t-il un logiciel gratuit avec factures illimitées ?', 'Henrri annonce des factures et des devis illimités gratuitement. Ses pages ne mentionnent pas les bons de livraison ni la gestion de stock dans cette formule. Le plan Free de Stokito est limité à ' . $free . ' factures par mois.'],
        ['Le stock se met-il à jour avec le bon de livraison ?', 'Dans Stokito, oui : quand le bon de livraison passe à « Livré », les quantités sortent du stock. La facture faite ensuite à partir de ce bon ne les retire pas une deuxième fois.'],
        ['Combien coûte Stokito au-delà du plan gratuit ?', 'Pro : ' . $P['pro']['trimestre']['EUR'] . ' € pour 3 mois ou ' . $P['pro']['annee']['EUR'] . ' € par an, avec des factures illimitées. Premium : ' . $P['premium']['annee']['EUR'] . ' € par an. Chaque nouveau compte reçoit ' . $trial . ' mois de Premium offerts, sans carte bancaire.'],
        ['Ces logiciels sont-ils conformes à la facture électronique ?', 'Créer un fichier Factur-X ne suffit pas : la transmission obligatoire passe par une plateforme agréée. Stokito crée des factures Factur-X mais n’est pas une plateforme agréée. Pour les autres outils, vérifiez la situation actuelle auprès de l’éditeur.'],
    ];
    $jsonLd = json_encode(['@context' => 'https://schema.org', '@graph' => [
        ['@type' => 'Article', 'headline' => 'Devis, bon de livraison et stock : quel logiciel gratuit ?', 'url' => $url, 'inLanguage' => 'fr', 'datePublished' => '2026-12-02', 'dateModified' => '2026-12-02', 'author' => ['@type' => 'Organization', '@id' => 'https://stokito.com/#org', 'name' => 'Stokito', 'url' => url('/')], 'publisher' => ['@type' => 'Organization', '@id' => 'https://stokito.com/#org', 'name' => 'Stokito', 'url' => url('/')]],
        ['@type' => 'BreadcrumbList', 'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => url('/')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Devis, bon de livraison et stock', 'item' => $url],
        ]],
        ['@type' => 'FAQPage', 'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faqs)],
    ]], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
@endphp
@component('layouts.public', [
    'title' => 'Devis, bon de livraison et stock : quel logiciel gratuit ?',
    'description' => 'Comparatif de 6 logiciels pour faire devis, bons de livraison et stock : ce qui est vraiment gratuit, les limites et les sources, vérifiés en décembre 2026.',
    'canonical' => $url,
    'jsonLd' => $jsonLd,
])
<div>
    <section class="bg-zinc-900 text-white">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 py-12">
            <nav aria-label="Fil d’Ariane" class="ind-mono text-xs text-zinc-400"><a href="{{ url('/') }}" class="hover:text-white">Accueil</a> <span aria-hidden="true">/</span> <span class="text-[#d6d6d6]">Devis, bon de livraison et stock</span></nav>
            <h1 class="mt-6 ind-h text-4xl sm:text-5xl leading-[0.95]">Devis, bon de livraison et stock&nbsp;: quel logiciel <span class="text-amber-300">gratuit</span>&nbsp;?</h1>
            <p class="mt-5 text-lg text-zinc-300 leading-relaxed"><strong class="text-white">Réponse courte :</strong> pour réunir les trois en ligne, le plan gratuit de Stokito convient si vous faites au plus {{ $free }} factures par mois. Si vous avez surtout besoin de factures illimitées sans stock, regardez Henrri. Si vous pouvez installer et administrer un logiciel, regardez Dolibarr.</p>
            <p class="mt-3 ind-mono text-xs text-zinc-400">Vérifié le 2 décembre 2026 · Stokito est notre logiciel</p>
        </div>
    </section>

    <section class="max-w-6xl mx-auto px-4 sm:px-6 pt-12">
        <h2 class="text-2xl sm:text-3xl font-bold text-zinc-900">Le comparatif en un tableau</h2>
        <div class="mt-5 overflow-x-auto rounded-xl border border-zinc-200 bg-white">
            <table class="min-w-full text-[14px] leading-snug text-zinc-700">
                <thead class="sp-band">
                    <tr>
                        @foreach ($heads as $h)
                            <th scope="col" class="px-3 py-3 text-start font-semibold text-zinc-900">{{ $h }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200">
                    @foreach ($rows as $r)
                        <tr>
                            <th scope="row" class="px-3 py-3 text-start align-top font-semibold text-zinc-900">{{ $r[0] }}</th>
                            @foreach (array_slice($r, 1) as $c)
                                <td class="px-3 py-3 align-top">{{ $c }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="mt-3 text-sm text-zinc-500">« Non précisé » : les pages de l’éditeur que nous avons lues ne le disent pas. Cela ne veut pas dire que la fonction n’existe pas. Les offres changent : vérifiez avant de choisir.</p>
    </section>

    <article class="max-w-3xl mx-auto px-4 sm:px-6 py-12 text-[17px] leading-[1.85] text-zinc-700 [&_h2]:font-bold [&_h2]:text-zinc-900 [&_h2]:text-2xl [&_h2]:mt-12 [&_h2]:mb-4 [&_h2]:pt-4 [&_h2]:border-t [&_h2]:border-zinc-200 [&_h3]:text-xl [&_h3]:font-bold [&_h3]:text-zinc-900 [&_h3]:mt-8 [&_h3]:mb-2 [&_p]:mb-4 [&_strong]:text-zinc-900 [&_ul]:list-disc [&_ul]:ps-6 [&_ul]:mb-6 [&_ul]:space-y-2 [&_a]:font-semibold [&_a]:text-zinc-900 [&_a]:underline [&_a]:decoration-[#ffcc00] [&_a]:decoration-2 [&_a]:underline-offset-4">

        <h2 id="choisir" class="!mt-0 !border-0 !pt-0">Lequel choisir selon votre cas ?</h2>
        <h3>Vous vendez des produits, avec peu de factures</h3>
        <p><strong>Stokito, plan Free.</strong> Vous faites le devis, vous le transformez en bon de livraison, le stock suit, puis vous facturez. La limite est de {{ $free }} factures par mois ; au-delà, le plan Pro coûte {{ $P['pro']['annee']['EUR'] }} € par an.</p>
        <h3>Vous facturez beaucoup, sans stock à suivre</h3>
        <p><strong>Henrri.</strong> L’éditeur annonce factures, devis et utilisateurs illimités gratuitement. Les factures portent une mention Henrri.</p>
        <h3>Vous voulez un outil complet et vous savez l’administrer</h3>
        <p><strong>Dolibarr.</strong> Open source, avec des modules à activer : propositions commerciales, expéditions, stocks, factures, caisse. Il faut l’installer, le sauvegarder et le mettre à jour, ou passer par un hébergeur.</p>
        <h3>Votre besoin principal est la gestion d’entrepôt</h3>
        <p><strong>Odoo, application Inventaire.</strong> Numéros de série, lots et conditionnements sont annoncés. La formule gratuite couvre une seule application : les autres peuvent vous faire passer à une offre payante.</p>
        <h3>Vous préférez un logiciel installé sur votre ordinateur</h3>
        <p><strong>Nego Facturation</strong> pour un très petit catalogue en version gratuite. L’éditeur indique aussi que, sans sa fonction de paiement, ce n’est pas un logiciel de caisse au sens de la loi française.</p>

        <h2 id="criteres">4 questions à poser avant de choisir</h2>
        <ul>
            <li><strong>Que limite la gratuité ?</strong> Le nombre de factures, de lignes, de produits, de clients, ou la durée.</li>
            <li><strong>Le bon de livraison met-il le stock à jour ?</strong> Sinon vous saisissez chaque sortie deux fois.</li>
            <li><strong>Comment passent les factures électroniques ?</strong> Depuis le 1er septembre 2026, toute entreprise doit pouvoir les recevoir ; les TPE et PME devront en émettre au 1er septembre 2027, via une plateforme agréée.</li>
            <li><strong>Pouvez-vous récupérer vos données ?</strong> Vérifiez que vous pouvez exporter vos produits (Excel ou CSV) et vos documents (PDF).</li>
        </ul>

        <h2 id="stokito">Ce que Stokito fait, et ce qu’il ne fait pas</h2>
        <p><strong>Il fait :</strong> devis, bons de livraison, bons de chargement, factures, avoirs, règlements, stock avec alertes et inventaire, achats fournisseurs, caisse reliée au stock, import et export Excel.</p>
        <p><strong>Il ne fait pas :</strong> ce n’est pas une plateforme agréée, la caisse n’est pas certifiée NF525, il n’y a ni comptabilité générale ni plusieurs dépôts, et une connexion Internet est nécessaire. La liste complète est sur la page <a href="{{ route('seo.a-propos') }}">À propos</a>.</p>

        <div class="my-10 bg-zinc-900 text-white rounded-xl">
            <div class="p-7">
                <p class="!mb-2 ind-h text-xl leading-none text-white">Essayez avant de décider</p>
                <p class="!mb-5 text-zinc-300">La démo s’ouvre sans inscription, avec des données fictives.</p>
                <div class="flex flex-wrap gap-3">
                    <a href="{{ route('register') }}" class="ind-btn bg-[#ffcc00] !text-[#111] !no-underline">Créer un compte gratuit</a>
                    <a href="{{ route('demo.login') }}" rel="nofollow" class="ind-btn bg-white !text-[#111] !no-underline">Tester la démo</a>
                </div>
            </div>
        </div>

        <h2 id="faq">Questions fréquentes</h2>
        @foreach ($faqs as [$q, $a])
            <h3>{{ $q }}</h3>
            <p>{{ $a }}</p>
        @endforeach

        <h2 id="methode">Méthode et sources</h2>
        <p>Nous éditons Stokito : ce comparatif n’est donc pas indépendant. Pour les autres outils, nous reprenons uniquement ce que disent les pages de leurs éditeurs, consultées le 2 décembre 2026. Nous ne les avons pas testés. Les marques citées appartiennent à leurs propriétaires. Une erreur ? Écrivez à <a href="mailto:contact@stokito.com">contact@stokito.com</a>, nous corrigeons.</p>
        <ul class="text-[15px]">
            @foreach ($sources as $name => $href)
                <li><a href="{{ $href }}" target="_blank" rel="nofollow noopener">{{ $name }}</a></li>
            @endforeach
        </ul>
        <p>À lire aussi : <a href="{{ route('seo.bon-de-livraison') }}">Modèle de bon de livraison</a> · <a href="{{ route('seo.logiciel-gratuit') }}">Logiciel de gestion de stock gratuit</a> · <a href="{{ route('seo.logiciel-devis-facture') }}">Logiciel devis facture gratuit</a> · <a href="{{ route('seo.factur-x') }}">Facture électronique Factur-X</a></p>
    </article>
</div>
@endcomponent
