{{-- SEO tool page (FR, France) « générateur de facture PDF » (2026-12-03). Tool: seo/_facture-form + public/js/facture-pdf.js.
     Facts reused from the auto-entrepreneur page (checked 2026-11-29: economie.gouv.fr mentions obligatoires, modèle Urssaf, impots.gouv.fr facturation électronique). --}}
@php
    $url = route('seo.generateur-facture');
    $free = \App\Support\Plans::FREE_INVOICES_PER_MONTH;
    $price = \App\Support\Plans::PRICES['pro']['annee']['EUR'];
    $eco = 'https://www.economie.gouv.fr/entreprises/gerer-son-entreprise-au-quotidien/gerer-sa-comptabilite-et-ses-demarches/mentions-obligatoires-dune-facture-tout-savoir';
    $urssaf = 'https://www.autoentrepreneur.urssaf.fr/portail/accueil/une-question/toutes-les-fiches-pratiques/rediger-une-facture.html';
    $dgfip = 'https://www.impots.gouv.fr/professionnel/je-decouvre-la-facturation-electronique';
    $faqs = [
        ['Ce générateur de facture est-il gratuit ?', 'Oui : vous remplissez le formulaire et téléchargez le PDF sans inscription et sans limite de nombre. Le PDF gratuit porte une petite mention « Créée avec Stokito » en bas de page. Le logo et la couleur personnalisés sont réservés aux abonnés.'],
        ['Mes données sont-elles envoyées à Stokito ?', 'Non. Le PDF est fabriqué dans votre navigateur : ce que vous saisissez n’est pas envoyé à notre serveur. La saisie est seulement gardée dans ce navigateur pour la retrouver ; le bouton « Tout effacer » la supprime.'],
        ['Comment mettre mon logo sur la facture ?', 'Avec un abonnement : créez un compte, passez au plan Pro, puis revenez sur cette page et ajoutez votre logo et votre couleur. Le plan Pro coûte ' . $price . ' € par an.'],
        ['Puis-je faire une facture en tant qu’auto-entrepreneur ?', 'Oui. Cochez « Franchise en base de TVA » : la TVA disparaît du document et la mention « TVA non applicable, article L. 223-3 du Code des impositions sur les biens et services (CIBS) » est ajoutée.'],
        ['Cette facture PDF est-elle une facture électronique ?', 'Non. Un PDF simple n’est pas une facture électronique au sens de la réforme. À partir du 1er septembre 2027, les TPE, PME et micro-entreprises devront émettre leurs factures entre professionnels dans un format structuré, via une plateforme agréée.'],
        ['Comment numéroter mes factures ?', 'Utilisez une série unique, chronologique et sans trou, par exemple F-2026-001, F-2026-002. Ce générateur ne tient pas le compte à votre place : un logiciel de facturation le fait automatiquement.'],
    ];
    $jsonLd = json_encode(['@context' => 'https://schema.org', '@graph' => [
        ['@type' => 'WebApplication', 'name' => 'Générateur de facture PDF', 'url' => $url, 'applicationCategory' => 'BusinessApplication', 'operatingSystem' => 'Tous (navigateur web)', 'inLanguage' => 'fr-FR', 'isAccessibleForFree' => true,
            'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'EUR'], 'featureList' => 'Facture, devis et pro forma en PDF, TVA par ligne, remises, franchise en base de TVA, montant en toutes lettres, sans inscription', 'publisher' => ['@type' => 'Organization', '@id' => 'https://stokito.com/#org', 'name' => 'Stokito', 'url' => url('/')]],
        ['@type' => 'BreadcrumbList', 'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => url('/')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Générateur de facture PDF', 'item' => $url],
        ]],
        ['@type' => 'FAQPage', 'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faqs)],
    ]], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
@endphp
@component('layouts.public', [
    'title' => 'Créer une facture PDF gratuite en ligne, sans inscription | Stokito',
    'description' => 'Générateur de facture PDF gratuit : remplissez, téléchargez. TVA, remises, franchise de TVA, montant en lettres. Devis et pro forma inclus. Vos données restent dans votre navigateur.',
    'canonical' => $url,
    'jsonLd' => $jsonLd,
])
<div>
    <section class="bg-zinc-900 text-white">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 pt-10 pb-14">
            <nav aria-label="Fil d’Ariane" class="text-xs text-zinc-400"><a href="{{ url('/') }}" class="hover:text-white">Accueil</a> <span aria-hidden="true">/</span> <span class="text-zinc-300">Générateur de facture PDF</span></nav>
            <p class="mt-8 text-sm font-semibold text-amber-300">France · gratuit · sans inscription</p>
            <h1 class="mt-3 text-4xl sm:text-5xl font-extrabold tracking-tight leading-[1.05]">Créer une facture PDF <span class="text-amber-300">gratuitement</span></h1>
            <p class="mt-5 mb-8 max-w-3xl text-lg text-zinc-300 leading-relaxed">Remplissez vos informations, celles du client et vos lignes, puis téléchargez la facture en PDF. TVA par ligne, remises, franchise en base, montant en toutes lettres. Fonctionne aussi pour un devis ou une pro forma.</p>
            @include('seo._facture-form', ['country' => 'FR'])
        </div>
    </section>

    <article class="max-w-3xl mx-auto px-4 sm:px-6 py-12 text-[17px] leading-[1.85] text-zinc-700 [&_h2]:font-bold [&_h2]:text-zinc-900 [&_h2]:text-2xl [&_h2]:mt-12 [&_h2]:mb-4 [&_h2]:pt-4 [&_h2]:border-t [&_h2]:border-zinc-200 [&_h3]:text-xl [&_h3]:font-bold [&_h3]:text-zinc-900 [&_h3]:mt-8 [&_h3]:mb-2 [&_p]:mb-4 [&_strong]:text-zinc-900 [&_ul]:list-disc [&_ul]:ps-6 [&_ul]:mb-6 [&_ul]:space-y-2 [&_ol]:list-decimal [&_ol]:ps-6 [&_ol]:mb-6 [&_ol]:space-y-2 [&_a]:font-semibold [&_a]:text-zinc-900 [&_a]:underline [&_a]:decoration-[#ffcc00] [&_a]:decoration-2 [&_a]:underline-offset-4">

        <h2 id="comment" class="!mt-0 !border-0 !pt-0">Comment créer une facture en PDF ?</h2>
        <ol>
            <li>Choisissez le type de document, le numéro et les dates.</li>
            <li>Saisissez vos coordonnées avec votre SIRET, puis celles du client.</li>
            <li>Ajoutez vos lignes : désignation, quantité, prix unitaire hors taxe, TVA et remise éventuelle.</li>
            <li>Vérifiez les conditions de paiement et les mentions.</li>
            <li>Cliquez sur « Télécharger le PDF ».</li>
        </ol>

        <h2 id="mentions">Les mentions d’une facture en France</h2>
        <p>D’après l’<a href="{{ $eco }}" target="_blank" rel="noopener">administration</a> et le <a href="{{ $urssaf }}" target="_blank" rel="noopener">modèle de l’Urssaf</a>, une facture comporte notamment :</p>
        <ul>
            <li>votre nom ou raison sociale, votre adresse et votre numéro SIRET ;</li>
            <li>le nom et l’adresse du client ;</li>
            <li>un numéro unique dans une série chronologique, et la date d’émission ;</li>
            <li>la date de la vente ou de la prestation ;</li>
            <li>la désignation, la quantité et le prix unitaire hors taxe de chaque produit ou service ;</li>
            <li>le taux et le montant de la TVA, ou la mention « TVA non applicable, article L. 223-3 du Code des impositions sur les biens et services (CIBS) » (ancienne référence : art. 293 B du CGI) ;</li>
            <li>la date d’échéance, le taux des pénalités de retard et, pour les clients professionnels, l’indemnité forfaitaire de 40 € ;</li>
            <li>votre assurance professionnelle quand elle est obligatoire (par exemple la décennale).</li>
        </ul>
        <p>La liste dépend de votre statut et de votre activité (forme juridique, capital, mentions de la réforme) : le générateur ne vérifie pas votre cas. En cas de doute, demandez à votre expert-comptable.</p>

        <h2 id="electronique">PDF et facture électronique : la différence</h2>
        <p>Depuis le 1er septembre 2026, toutes les entreprises doivent pouvoir recevoir des factures électroniques ; à partir du <strong>1er septembre 2027</strong>, les TPE, PME et micro-entreprises devront aussi en émettre pour leurs clients professionnels, via une <strong>plateforme agréée</strong> (<a href="{{ $dgfip }}" target="_blank" rel="noopener">impots.gouv.fr</a>). Le PDF créé ici est un PDF simple. Dans l’application Stokito, les factures sont au format <a href="{{ route('seo.factur-x') }}">Factur-X</a> ; Stokito n’est pas lui-même une plateforme agréée.</p>

        <h2 id="logiciel">Quand passer à un logiciel de facturation ?</h2>
        <p>Ce générateur fait un document à la fois : il ne garde pas la liste de vos factures, ne suit pas les paiements et ne numérote pas à votre place. Dès que vous facturez régulièrement, un logiciel vous évite les trous de numérotation et les impayés oubliés. Le plan gratuit de Stokito comprend les devis, les bons de livraison, le stock et {{ $free }} factures par mois ; le plan Pro ({{ $price }} € par an) rend les factures illimitées.</p>
        <div class="my-8 flex flex-wrap gap-3">
            <a href="{{ route('register') }}" class="ind-btn bg-[#ffcc00] !text-[#111] !no-underline">Créer un compte gratuit</a>
            <a href="{{ route('demo.login') }}" rel="nofollow" class="ind-btn bg-zinc-900 !text-white !no-underline">Tester la démo</a>
        </div>

        <p>Pour approfondir : <a href="{{ route('blog.show', 'mentions-obligatoires-facture-2026') }}">mentions obligatoires sur une facture</a> et <a href="{{ route('blog.show', 'facture-acompte-avoir-pro-forma-difference') }}">acompte, avoir ou pro forma : quel document choisir</a>. Voir aussi : <a href="{{ route('blog.show', 'duree-conservation-factures-documents-entreprise') }}">durée de conservation des factures</a>. À lire aussi : <a href="{{ route('blog.show', 'numerotation-des-factures-regles-exemples') }}">numérotation des factures</a>.</p>

        <p>À lire aussi : <a href="{{ route('blog.show', 'remise-rabais-ristourne-escompte-difference-facture') }}">remise, rabais, ristourne et escompte : les différences</a> et <a href="{{ route('blog.show', 'conditions-generales-de-vente-cgv-obligatoires-contenu') }}">CGV : obligations et contenu</a>.</p>

        <p>À lire aussi : <a href="{{ route('blog.show', 'devis-obligatoire-mentions-validite-valeur-juridique') }}">devis obligatoire : mentions, validité et valeur juridique</a>.</p>

        <h2 id="faq">Questions fréquentes</h2>
        @foreach ($faqs as [$q, $a])
            <h3>{{ $q }}</h3>
            <p>{{ $a }}</p>
        @endforeach
        <p>Vous êtes au Maroc ? Utilisez le <a href="{{ route('seo.generateur-facture-maroc') }}">générateur de facture Maroc</a> (DH, ICE, IF).</p>
        <p>À lire aussi : <a href="{{ route('seo.modele-devis') }}">Modèle de devis</a> · <a href="{{ route('seo.relance') }}">Relance facture impayée</a> · <a href="{{ route('seo.quittance') }}">Quittance de loyer</a> · <a href="{{ route('seo.facturation-auto-entrepreneur') }}">Facturation auto-entrepreneur</a> · <a href="{{ route('seo.facture-acompte') }}">Facture d’acompte</a> · <a href="{{ route('seo.facture-avoir') }}">Facture d’avoir</a> · <a href="{{ route('seo.pro-forma') }}">Facture pro forma</a> · <a href="{{ route('seo.calcul-ht-ttc') }}">Calcul HT TTC</a> · <a href="{{ route('seo.chiffre-lettre') }}">Chiffre en lettre</a> · <a href="{{ route('seo.logiciel-devis-facture') }}">Logiciel devis facture</a> · <a href="{{ route('seo.devis-bl-stock') }}">Devis, bon de livraison et stock</a></p>
        <p class="text-sm text-zinc-500">Ce générateur aide à mettre en forme votre document ; vous restez responsable de son contenu. Il ne remplace pas l’avis d’un expert-comptable.</p>
    </article>
</div>
@endcomponent
