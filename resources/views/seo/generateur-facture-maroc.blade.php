{{-- SEO tool page (FR, Maroc) « modèle / générateur de facture Maroc PDF » (2026-12-03). Tool: seo/_facture-form + public/js/facture-pdf.js.
     Facts from the official CGI 2026 (finances.gov.ma/Publication/dgi/2025/CGI-2026-FR.pdf, read 2026-12-03): art. 145-III (8 mentions, ticket de caisse),
     145-VIII (ICE), 145-IX (système informatique de facturation, modalités par voie réglementaire), 145-XI (CPU et auto-entrepreneur), art. 99 (TVA 20 % et 10 %). --}}
@php
    $url = route('seo.generateur-facture-maroc');
    $free = \App\Support\Plans::FREE_INVOICES_PER_MONTH;
    $price = \App\Support\Plans::PRICES['pro']['annee']['MAD'];
    $cgi = 'https://www.finances.gov.ma/Publication/dgi/2025/CGI-2026-FR.pdf';
    $faqs = [
        ['Comment faire une facture au Maroc gratuitement ?', 'Remplissez le formulaire en haut de cette page (votre ICE, IF et taxe professionnelle, le client et son ICE, les lignes, le mode de paiement), puis cliquez sur « Télécharger le PDF ». C’est gratuit et sans inscription.'],
        ['Quelles sont les mentions obligatoires d’une facture au Maroc ?', 'L’article 145 du Code général des impôts demande notamment : l’identité du vendeur, son identifiant fiscal et son numéro de taxe professionnelle, la date de l’opération, le nom et l’adresse du client avec son ICE, les prix, quantités et nature des biens ou services, la TVA de manière distincte, les références et le mode de paiement. L’ICE du vendeur est également obligatoire.'],
        ['Quels taux de TVA mettre sur la facture ?', 'L’article 99 du Code général des impôts 2026 fixe deux taux : 20 % et 10 % (restauration et hébergement, par exemple). Certaines opérations sont exonérées : la facture indique alors l’exonération à la place de la taxe.'],
        ['Un auto-entrepreneur doit-il respecter ces mentions ?', 'L’article 145 précise qu’il ne s’applique pas aux personnes physiques sous le régime de la contribution professionnelle unique ou de l’auto-entrepreneur. Votre client professionnel peut tout de même vous demander un document complet : renseignez-vous auprès de votre centre des impôts.'],
        ['Comment mettre mon logo sur la facture ?', 'Le logo et la couleur sont réservés aux abonnés : créez un compte, passez à une offre payante, puis revenez sur cette page et ajoutez-les. Le plan Pro coûte ' . $price . ' DH par an.'],
        ['Mes données sont-elles envoyées à Stokito ?', 'Non. Le PDF est fabriqué dans votre navigateur : ce que vous saisissez n’est pas envoyé à notre serveur.'],
    ];
    $jsonLd = json_encode(['@context' => 'https://schema.org', '@graph' => [
        ['@type' => 'WebApplication', 'name' => 'Générateur de facture Maroc (PDF)', 'url' => $url, 'applicationCategory' => 'BusinessApplication', 'operatingSystem' => 'Tous (navigateur web)', 'inLanguage' => 'fr-MA', 'isAccessibleForFree' => true,
            'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'MAD'], 'featureList' => 'Facture, devis et pro forma en PDF, dirhams, ICE, IF, RC, taxe professionnelle, TVA 20 % et 10 %, montant en toutes lettres', 'publisher' => ['@type' => 'Organization', '@id' => 'https://stokito.com/#org', 'name' => 'Stokito', 'url' => url('/')]],
        ['@type' => 'BreadcrumbList', 'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => url('/')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Facture Maroc PDF', 'item' => $url],
        ]],
        ['@type' => 'FAQPage', 'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faqs)],
    ]], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
@endphp
@component('layouts.public', [
    'title' => 'Facture Maroc PDF : créer une facture gratuite avec ICE | Stokito',
    'description' => 'Créez une facture au Maroc en PDF, gratuitement : ICE, IF, taxe professionnelle, TVA 20 % ou 10 %, mode de paiement et montant en lettres en dirhams. Sans inscription.',
    'canonical' => $url,
    'alternates' => ['fr-MA' => $url, 'ar-MA' => route('seo.generateur-facture-maroc-ar')],
    'jsonLd' => $jsonLd,
])
<div>
    <section class="bg-zinc-900 text-white">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 pt-10 pb-14">
            <nav aria-label="Fil d’Ariane" class="text-xs text-zinc-400"><a href="{{ url('/') }}" class="hover:text-white">Accueil</a> <span aria-hidden="true">/</span> <span class="text-zinc-300">Facture Maroc PDF</span></nav>
            <p class="mt-8 text-sm font-semibold text-amber-300">Maroc · en dirhams · gratuit · sans inscription · <a href="{{ route('seo.generateur-facture-maroc-ar') }}" hreflang="ar" lang="ar" class="underline">النسخة العربية</a></p>
            <h1 class="mt-3 text-4xl sm:text-5xl font-extrabold tracking-tight leading-[1.05]">Créer une facture au <span class="text-amber-300">Maroc</span> en PDF</h1>
            <p class="mt-5 mb-8 max-w-3xl text-lg text-zinc-300 leading-relaxed">ICE, identifiant fiscal, taxe professionnelle, TVA, mode de paiement et montant arrêté en toutes lettres en dirhams : remplissez et téléchargez votre facture. Fonctionne aussi pour un devis ou une pro forma.</p>
            @include('seo._facture-form', ['country' => 'MA'])
        </div>
    </section>

    <article class="max-w-3xl mx-auto px-4 sm:px-6 py-12 text-[17px] leading-[1.85] text-zinc-700 [&_h2]:font-bold [&_h2]:text-zinc-900 [&_h2]:text-2xl [&_h2]:mt-12 [&_h2]:mb-4 [&_h2]:pt-4 [&_h2]:border-t [&_h2]:border-zinc-200 [&_h3]:text-xl [&_h3]:font-bold [&_h3]:text-zinc-900 [&_h3]:mt-8 [&_h3]:mb-2 [&_p]:mb-4 [&_strong]:text-zinc-900 [&_ul]:list-disc [&_ul]:ps-6 [&_ul]:mb-6 [&_ul]:space-y-2 [&_ol]:list-decimal [&_ol]:ps-6 [&_ol]:mb-6 [&_ol]:space-y-2 [&_a]:font-semibold [&_a]:text-zinc-900 [&_a]:underline [&_a]:decoration-[#ffcc00] [&_a]:decoration-2 [&_a]:underline-offset-4">

        <h2 id="mentions" class="!mt-0 !border-0 !pt-0">Mentions obligatoires d’une facture au Maroc</h2>
        <p>L’<strong>article 145-III</strong> du <a href="{{ $cgi }}" target="_blank" rel="noopener">Code général des impôts 2026</a> demande des factures <strong>pré-numérotées et tirées d’une série continue</strong> (ou éditées par un système informatique selon une série continue), avec en plus des indications commerciales habituelles :</p>
        <ol>
            <li>l’identité du vendeur ;</li>
            <li>son identifiant fiscal (IF) et son numéro de taxe professionnelle ;</li>
            <li>la date de l’opération ;</li>
            <li>le nom ou la raison sociale et l’adresse du client, avec son <strong>ICE</strong> ;</li>
            <li>les prix, la quantité et la nature des marchandises, travaux ou services ;</li>
            <li>le montant de la TVA, de manière distincte (ou la mention de l’exonération ou du régime suspensif) ;</li>
            <li>les références et le <strong>mode de paiement</strong> ;</li>
            <li>tout autre renseignement prescrit par la loi.</li>
        </ol>
        <p>L’<strong>article 145-VIII</strong> ajoute l’obligation d’indiquer <strong>votre ICE</strong> sur les factures et les documents qui en tiennent lieu. Pour une vente à un particulier, le ticket de caisse peut tenir lieu de facture.</p>

        <h2 id="tva">TVA : 20 % ou 10 %</h2>
        <p>L’article 99 du Code général des impôts 2026 fixe le taux à <strong>20 %</strong>, ou <strong>10 %</strong> pour les opérations qu’il énumère (hébergement et restauration, par exemple). Vérifiez le taux de votre activité avant de facturer. Pour une opération exonérée, cochez « Facture sans TVA » et indiquez le motif dans les notes.</p>

        <h2 id="informatique">Facturation informatisée : ce que dit le code</h2>
        <p>L’article 145-IX prévoit que les entreprises concernées se dotent d’un <strong>système informatique de facturation</strong> répondant à des critères techniques fixés par l’administration ; les modalités d’application sont fixées par voie réglementaire selon les activités de chaque secteur. Ce générateur n’est pas présenté comme conforme à ces critères : suivez les annonces de la DGI.</p>

        <h2 id="logiciel">Vous facturez souvent ?</h2>
        <p>Ce générateur fait un document à la fois : il ne tient ni la série des numéros, ni les règlements, ni les crédits clients. Le plan gratuit de Stokito comprend les devis, les bons de livraison, le stock et {{ $free }} factures par mois, avec les chèques et les effets ; le plan Pro ({{ $price }} DH par an) rend les factures illimitées.</p>
        <div class="my-8 flex flex-wrap gap-3">
            <a href="{{ route('register') }}" class="ind-btn bg-[#ffcc00] !text-[#111] !no-underline">Créer un compte gratuit</a>
            <a href="https://wa.me/212676035777" target="_blank" rel="noopener" class="ind-btn bg-zinc-900 !text-white !no-underline">Nous écrire sur WhatsApp</a>
        </div>

        <p>Pour comprendre les identifiants à indiquer, lisez notre guide <a href="{{ route('blog.show', 'ice-if-rc-facturation-electronique-dgi-2026-maroc') }}">ICE, IF, RC et facturation électronique DGI</a>. Pour écrire un montant seul : <a href="{{ route('seo.chiffre-lettre') }}">chiffre en lettre en dirhams</a>.</p>

        <h2 id="faq">Questions fréquentes</h2>
        @foreach ($faqs as [$q, $a])
            <h3>{{ $q }}</h3>
            <p>{{ $a }}</p>
        @endforeach
        <p>Vous êtes en France ? Utilisez le <a href="{{ route('seo.generateur-facture') }}">générateur de facture France</a> (€, SIRET, franchise de TVA).</p>
        <p class="text-sm text-zinc-500">Source : <a href="{{ $cgi }}" target="_blank" rel="noopener">Code général des impôts 2026 (finances.gov.ma)</a>, articles 99 et 145, consulté le 3 décembre 2026. Ce générateur aide à mettre en forme votre document ; vous restez responsable de son contenu. Il ne remplace pas l’avis d’un comptable.</p>
    </article>
</div>
@endcomponent
