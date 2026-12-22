{{-- SEO page (FR) — cluster "logiciel facturation auto-entrepreneur" (Keyword Planner FR 2026-11-29: 1k-10k/mois, concurrence moyenne) (2026-11-29).
     Facts checked 2026-11-29 on official sources: economie.gouv.fr "Mentions obligatoires d'une facture", modèle de facture Urssaf (SIRET, 293 B, pénalités, 40 €),
     impots.gouv.fr / BOFiP BOI-TVA-DECLA-40-10-10 (seuils franchise en base 2026: 85 000 / 93 500 € ventes, 37 500 / 41 250 € services),
     impots.gouv.fr fiches facturation électronique (réception 1/9/2026, émission + e-reporting micro-entreprises 1/9/2027, plateforme agréée).
     Stokito facts: franchise en base in Ma Société (293 B on PDF + XML), devis -> BL -> facture, email/WhatsApp, relances, Factur-X on every plan. No competitor names, no invented prices or ratings. --}}
@php
    $url = route('seo.facturation-auto-entrepreneur');
    $factur = route('seo.factur-x');
    $blog = route('blog.show', 'facture-electronique-obligatoire-2026-2027');
    $eco = 'https://www.economie.gouv.fr/entreprises/gerer-son-entreprise-au-quotidien/gerer-sa-comptabilite-et-ses-demarches/mentions-obligatoires-dune-facture-tout-savoir';
    $urssaf = 'https://www.autoentrepreneur.urssaf.fr/portail/accueil/une-question/toutes-les-fiches-pratiques/rediger-une-facture.html';
    $tva = 'https://www.economie.gouv.fr/entreprises/gerer-sa-fiscalite-et-ses-impots/autres-impots-et-taxes/entreprises-pouvez-vous-beneficier-de-la-franchise-de-tva';
    $bofip = 'https://bofip.impots.gouv.fr/bofip/849-PGP.html/identifiant%3DBOI-TVA-DECLA-40-10-10-20260701';
    $dgfip = 'https://www.impots.gouv.fr/professionnel/je-decouvre-la-facturation-electronique';
    $faqs = [
        ['Un auto-entrepreneur doit-il faire une facture ?', 'Entre professionnels, oui, systématiquement. Pour un particulier, la facture est remise à sa demande (et elle est obligatoire pour certaines prestations de services) : le plus simple est d’en faire une à chaque vente. Avec Stokito, elle se crée en quelques clics à partir d’un devis ou d’un bon de livraison.'],
        ['Dois-je ajouter la TVA sur mes factures ?', 'Non, tant que vous bénéficiez de la franchise en base de TVA : vous n’ajoutez pas de TVA et vous écrivez sur la facture « TVA non applicable, article L. 223-3 du Code des impositions sur les biens et services (CIBS) » (ancienne référence : art. 293 B du CGI). Si votre chiffre d’affaires dépasse le seuil de la franchise, la TVA s’applique : dans Stokito, vous décochez la franchise en base dans « Ma Société » et choisissez votre taux.'],
        ['Quels sont les seuils de la franchise en base de TVA en 2026 ?', 'Pour 2026, la franchise en base de TVA s’applique jusqu’à 85 000 € de chiffre d’affaires pour la vente de marchandises (seuil majoré : 93 500 €) et jusqu’à 37 500 € pour les prestations de services (seuil majoré : 41 250 €). Vérifiez toujours les montants à jour sur impots.gouv.fr avant de décider.'],
        ['Stokito est-il vraiment gratuit ?', 'Le plan Free est gratuit : devis, bons de livraison, stock et ' . \App\Support\Plans::FREE_INVOICES_PER_MONTH . ' factures par mois, avec Factur-X. Au-delà de ' . \App\Support\Plans::FREE_INVOICES_PER_MONTH . ' factures par mois, il faut passer au plan Pro (99 € par an).'],
        ['Puis-je envoyer mes factures par email ou WhatsApp ?', 'Oui. Depuis la liste des factures, vous envoyez le PDF par email au client ou un lien par WhatsApp. Stokito peut aussi relancer automatiquement les factures impayées à J+7 et J+30 (option à activer dans « Ma Société »).'],
        ['Stokito est-il prêt pour la facture électronique ?', 'Chaque facture est créée au format Factur-X (PDF avec fichier XML EN 16931 joint) pour les entreprises établies en France. Pour émettre vos factures entre entreprises à partir du 1er septembre 2027, la réforme impose de passer par une plateforme agréée de votre choix : Stokito n’est pas lui-même une plateforme agréée, et la connexion à une plateforme agréée est à l’étude.'],
    ];
    $jsonLd = json_encode(['@context' => 'https://schema.org', '@graph' => [
        [
            '@type' => 'SoftwareApplication', '@id' => 'https://stokito.com/#software', 'publisher' => ['@type' => 'Organization', '@id' => 'https://stokito.com/#org', 'name' => 'Stokito', 'url' => 'https://stokito.com/'],
            'name' => 'Stokito',
            'applicationCategory' => 'BusinessApplication',
            'operatingSystem' => 'Web, macOS, Windows, Android, iOS',
            'url' => url('/'),
            'description' => 'Logiciel de facturation gratuit pour auto-entrepreneurs et micro-entreprises : devis, factures avec mention TVA non applicable (art. L. 223-3 du CIBS, ex-293 B), relances, envoi par email et WhatsApp, Factur-X.',
            'featureList' => 'Devis, factures, bons de livraison, mention de franchise de TVA, franchise en base, relances automatiques, email et WhatsApp, Factur-X EN 16931, gestion de stock',
            'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'EUR'],
        ],
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => url('/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Facturation auto-entrepreneur', 'item' => $url],
            ],
        ],
        [
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faqs),
        ],
    ]], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
@endphp
@component('layouts.public', [
    'title' => 'Logiciel de facturation auto-entrepreneur gratuit | Stokito',
    'description' => 'Facturation auto-entrepreneur : mention TVA non applicable automatique, relances, email et WhatsApp, Factur-X. Offre gratuite (' . \App\Support\Plans::FREE_INVOICES_PER_MONTH . ' factures par mois).',
    'canonical' => $url,
    'jsonLd' => $jsonLd,
])
<div>
    {{-- HERO --}}
    <section class="bg-zinc-900 text-white">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 pt-10 pb-14 grid grid-cols-1 lg:grid-cols-2 gap-10 items-center">
            <div>
                <nav aria-label="Fil d’Ariane" class="ind-mono text-xs text-zinc-400">
                    <a href="{{ url('/') }}" class="hover:text-zinc-900">Accueil</a> <span aria-hidden="true">/</span> <span class="text-[#d6d6d6]">Facturation auto-entrepreneur</span>
                </nav>
                <p class="mt-8 ind-mono text-xs text-amber-300">AUTO-ENTREPRENEURS · MICRO-ENTREPRISES</p>
                <h1 class="mt-3 ind-h text-5xl sm:text-6xl leading-[0.92]">Logiciel de facturation <span class="text-amber-300">auto-entrepreneur</span> gratuit</h1>
                <p class="mt-5 text-lg text-zinc-300 leading-relaxed">Faites vos devis et vos factures en quelques clics, avec la mention « TVA non applicable » (art. L. 223-3 du CIBS, ex-293 B) ajoutée toute seule si vous êtes en franchise en base. Envoi par email ou WhatsApp, relances des impayés, et factures au format Factur-X.</p>
                <div class="mt-7 flex flex-wrap gap-3">
                    <a href="{{ route('register') }}" class="ind-btn bg-[#ffcc00] text-zinc-900">Créer un compte gratuit</a>
                    <a href="{{ route('demo.login') }}" class="ind-btn bg-white text-zinc-900">Tester la démo</a>
                </div>
                <p class="mt-4 ind-mono text-xs text-zinc-400">Sans carte bancaire · plan gratuit : {{ \App\Support\Plans::FREE_INVOICES_PER_MONTH }} factures par mois</p>
            </div>
            <figure class="border border-amber-300 bg-white shadow-sm rounded-lg">
                <img src="/images/screens/facture-electronique-factur-x.webp?v=20261128" width="1400" height="900" alt="Facture créée avec Stokito : logo, identifiants du vendeur, lignes, totaux et mentions légales, prête à envoyer au client" class="w-full">
                <figcaption class="px-3 py-2 border-t border-zinc-200 text-xs text-zinc-600">Une facture de la démo Stokito (données fictives).</figcaption>
            </figure>
        </div>
    </section>

    {{-- SOMMAIRE --}}
    <div class="max-w-3xl mx-auto px-4 sm:px-6 pt-12">
        <div class="bg-white border border-zinc-200 shadow-lg shadow-zinc-900/5 p-5 rounded-xl">
            <p class="ind-mono text-xs text-zinc-500">SOMMAIRE</p>
            <ol class="mt-2 grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-1.5 text-[15px] list-decimal ps-5">
                <li><a href="#mentions" class="underline decoration-amber-400 decoration-2 underline-offset-4">Les mentions d’une facture</a></li>
                <li><a href="#tva" class="underline decoration-amber-400 decoration-2 underline-offset-4">TVA et franchise en base</a></li>
                <li><a href="#stokito" class="underline decoration-amber-400 decoration-2 underline-offset-4">Ce que Stokito fait pour vous</a></li>
                <li><a href="#etapes" class="underline decoration-amber-400 decoration-2 underline-offset-4">Votre première facture</a></li>
                <li><a href="#electronique" class="underline decoration-amber-400 decoration-2 underline-offset-4">Facture électronique 2026-2027</a></li>
                <li><a href="#faq" class="underline decoration-amber-400 decoration-2 underline-offset-4">Questions fréquentes</a></li>
            </ol>
        </div>
    </div>

    <article class="max-w-3xl mx-auto px-4 sm:px-6 py-12 text-[17px] leading-[1.85] text-zinc-700 [&_h2]:font-['Inter','Tajawal',sans-serif] [&_h2]:font-bold [&_h2]:tracking-tight [&_h2]:text-zinc-900 [&_h2]:text-2xl sm:[&_h2]:text-3xl [&_h2]:leading-tight [&_h2]:mt-16 [&_h2]:mb-5 [&_h2]:pt-4 [&_h2]:border-t [&_h2]:border-zinc-200 [&_h2]:scroll-mt-24 [&_h3]:text-xl [&_h3]:font-bold [&_h3]:text-zinc-900 [&_h3]:mt-8 [&_h3]:mb-2 [&_p]:mb-5 [&_strong]:text-zinc-900 [&_ul]:list-disc [&_ul]:ps-6 [&_ul]:mb-6 [&_ul]:space-y-2 [&_a]:font-semibold [&_a]:text-zinc-900 [&_a]:underline [&_a]:decoration-[#ffcc00] [&_a]:decoration-2 [&_a]:underline-offset-4">

        <h2 id="mentions">Que doit contenir une facture d’auto-entrepreneur ?</h2>
        <p>Une facture d’auto-entrepreneur (ou de micro-entrepreneur) suit les mêmes règles que celle de toute entreprise, avec quelques particularités. D’après l’<a href="{{ $eco }}" target="_blank" rel="noopener">administration</a> et le <a href="{{ $urssaf }}" target="_blank" rel="noopener">modèle de l’Urssaf</a>, on y retrouve :</p>
        <ul>
            <li>votre <strong>nom, votre adresse et votre numéro SIRET</strong> ;</li>
            <li>le <strong>nom et l’adresse du client</strong> ;</li>
            <li>un <strong>numéro de facture</strong> unique, dans l’ordre chronologique ;</li>
            <li>la <strong>date d’émission</strong> et la date de la vente ou de la prestation ;</li>
            <li>la <strong>désignation</strong> de chaque produit ou service, la quantité et le <strong>prix unitaire hors taxe</strong> ;</li>
            <li>la mention <strong>« TVA non applicable, article L. 223-3 du Code des impositions sur les biens et services (CIBS) »</strong> si vous êtes en franchise en base de TVA (l’ancienne, « art. 293 B du CGI », reste acceptée jusqu’au 31 décembre 2027) ;</li>
            <li>les <strong>conditions de paiement</strong> : date d’échéance, <strong>taux des pénalités de retard</strong> et <strong>indemnité forfaitaire de 40 € pour frais de recouvrement</strong> (pour les clients professionnels) ;</li>
            <li>le cas échéant, votre <strong>assurance professionnelle</strong> (par exemple la garantie décennale dans le bâtiment).</li>
        </ul>
        <p>Dans Stokito, vos informations (identité, SIRET, conditions de paiement, assurance professionnelle) se saisissent <strong>une seule fois</strong> dans « Ma Société » et s’impriment ensuite sur vos documents, avec votre logo ; celles du client viennent de sa fiche.</p>

        <h2 id="tva">TVA et franchise en base : les seuils 2026</h2>
        <p>Tant que votre chiffre d’affaires reste sous les seuils de la <strong>franchise en base de TVA</strong>, vous ne facturez pas de TVA et vous ne la récupérez pas non plus sur vos achats. Pour 2026, les seuils sont les suivants (<a href="{{ $tva }}" target="_blank" rel="noopener">economie.gouv.fr</a>, <a href="{{ $bofip }}" target="_blank" rel="noopener">BOFiP</a>) :</p>
        <div class="my-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="bg-white border border-zinc-200 shadow-sm p-4 rounded-xl">
                <div class="ind-mono text-[11px] text-zinc-500">VENTE DE MARCHANDISES</div>
                <div class="mt-1 text-2xl font-bold text-zinc-900">85 000 €</div>
                <div class="text-[15px] leading-relaxed text-zinc-600">Seuil majoré : 93 500 €</div>
            </div>
            <div class="bg-[#ffcc00] border border-zinc-200 shadow-sm p-4 rounded-xl">
                <div class="ind-mono text-[11px] text-zinc-700">PRESTATIONS DE SERVICES</div>
                <div class="mt-1 text-2xl font-bold text-zinc-900">37 500 €</div>
                <div class="text-[15px] leading-relaxed text-zinc-700">Seuil majoré : 41 250 €</div>
            </div>
        </div>
        <p>Si vous cumulez les deux activités, le chiffre d’affaires global ne doit pas dépasser 85 000 € et la part de services ne doit pas dépasser 37 500 €. Ces plafonds sont à vérifier chaque année sur <a href="https://www.impots.gouv.fr/professionnel/questions/en-tant-que-micro-entrepreneur-puis-je-etre-redevable-de-la-tva" target="_blank" rel="noopener">impots.gouv.fr</a> : ce guide ne remplace pas l’avis d’un expert-comptable.</p>
        <p><strong>Dans Stokito</strong> : cochez « Franchise en base de TVA » dans « Ma Société ». Vos factures n’ajoutent plus de TVA, la mention « TVA non applicable, article L. 223-3 du Code des impositions sur les biens et services (CIBS) » s’imprime sur le PDF et elle est reprise dans le fichier Factur-X. Quand vous dépassez le seuil, vous décochez et choisissez votre taux de TVA.</p>

        <h2 id="stokito">Ce que Stokito fait pour vous</h2>
        <div class="my-6 bg-white border border-zinc-200 rounded-lg">
            @foreach ([
                ['Devis → facture', 'Faites un devis, puis transformez-le en facture en un clic : les lignes, les remises et les prix sont repris, vous ne retapez rien.'],
                ['Mentions légales', 'SIRET, franchise de TVA, pénalités de retard, indemnité de 40 €, escompte, conditions de paiement, nature de l’opération : saisis une fois, imprimés sur chaque facture.'],
                ['PDF à votre image', 'Votre logo, vos couleurs, le montant arrêté en toutes lettres : un PDF propre à envoyer à vos clients.'],
                ['Email et WhatsApp', 'Envoyez la facture par email, ou un lien par WhatsApp, depuis la liste des factures.'],
                ['Suivi des impayés', 'Règlements partiels, reste à encaisser, relances à J+7 et J+30 (option) : vous voyez qui vous doit quoi.'],
                ['Clients et stock', 'Fiche client avec code, solde et historique. Si vous vendez des produits, le stock se met à jour à chaque vente.'],
            ] as [$t, $d])
                <div class="grid grid-cols-1 sm:grid-cols-[170px_1fr] gap-1 sm:gap-4 px-5 py-4 {{ $loop->last ? '' : 'border-b-2 border-zinc-200' }}">
                    <div class="ind-h text-xl text-zinc-900">{{ $t }}</div>
                    <div class="text-[15px] leading-relaxed">{{ $d }}</div>
                </div>
            @endforeach
        </div>
        <p>Pour aller plus loin sur les devis et les factures, voir notre page <a href="{{ route('seo.logiciel-devis-facture') }}">logiciel devis facture gratuit</a>.</p>

        <p>Une seule facture à faire aujourd’hui ? Le <a href="{{ route('seo.generateur-facture') }}">générateur de facture PDF</a> la crée sans compte.</p>

        <h2 id="etapes">Votre première facture en 4 étapes</h2>
        <ul>
            <li><strong>1. Créez votre compte</strong> gratuit, sans carte bancaire (le plan Free comprend {{ \App\Support\Plans::FREE_INVOICES_PER_MONTH }} factures par mois).</li>
            <li><strong>2. Remplissez « Ma Société »</strong> : nom, adresse, SIRET, logo, et cochez la franchise en base de TVA si c’est votre cas.</li>
            <li><strong>3. Ajoutez un client</strong> et, si besoin, vos produits ou prestations.</li>
            <li><strong>4. Créez la facture</strong>, vérifiez l’aperçu PDF, puis envoyez-la par email ou WhatsApp.</li>
        </ul>

        <div class="my-12 bg-zinc-900 text-white shadow-sm">
            <div class="p-7">
                <p class="!mb-2 ind-h text-xl leading-none text-white">Votre première facture d’auto-entrepreneur</p>
                <p class="!mb-5 text-zinc-300">Créez votre compte, renseignez votre SIRET dans Ma Société, puis faites votre facture : la mention de franchise de TVA s’imprime toute seule.</p>
                <div class="flex flex-wrap gap-3">
                    <a href="{{ route('register') }}" class="ind-btn bg-[#ffcc00] !text-[#111] !no-underline">Créer un compte gratuit</a>
                    <a href="{{ route('demo.login') }}" class="ind-btn bg-white !text-[#111] !no-underline">Tester la démo</a>
                </div>
            </div>
        </div>

        <h2 id="electronique">Micro-entrepreneur et facture électronique : les dates</h2>
        <p>La facturation électronique entre entreprises concerne aussi les micro-entrepreneurs. D’après les documents de l’administration (<a href="{{ $dgfip }}" target="_blank" rel="noopener">impots.gouv.fr</a>) :</p>
        <ul>
            <li>depuis le <strong>1er septembre 2026</strong>, toutes les entreprises doivent pouvoir <strong>recevoir</strong> des factures électroniques via une plateforme agréée ;</li>
            <li>à partir du <strong>1er septembre 2027</strong>, les micro-entreprises devront aussi <strong>émettre</strong> leurs factures entre entreprises sous forme électronique et transmettre les données de leurs ventes aux particuliers (e-reporting) ;</li>
            <li>l’émission passe par une <strong>plateforme agréée</strong>, que vous choisissez librement ; c’est elle qui vous fait figurer dans l’<a href="{{ route('seo.annuaire-efacture') }}">annuaire de la facturation électronique</a>.</li>
        </ul>
        <p>Stokito crée chaque facture au format <a href="{{ $factur }}">Factur-X</a> (PDF lisible avec le fichier XML EN 16931 à l’intérieur), l’un des trois formats retenus. Stokito <strong>n’est pas une plateforme agréée</strong> : pour transmettre vos factures en 2027, vous passerez par la plateforme agréée de votre choix. Le calendrier détaillé est dans notre guide <a href="{{ $blog }}">facture électronique obligatoire 2026-2027</a>, et vos démarches dans la page <a href="{{ route('seo.efacture-micro') }}">facturation électronique en micro-entreprise</a>.</p>

        <p>Pour approfondir : <a href="{{ route('blog.show', 'mentions-obligatoires-facture-2026') }}">mentions obligatoires sur une facture</a> et <a href="{{ route('blog.show', 'retard-de-paiement-penalites-indemnite-40-euros') }}">retard de paiement : pénalités et indemnité de 40 €</a>. Voir aussi : <a href="{{ route('blog.show', 'duree-conservation-factures-documents-entreprise') }}">durée de conservation des factures</a>. À lire aussi : <a href="{{ route('blog.show', 'numerotation-des-factures-regles-exemples') }}">numérotation des factures</a>.</p>

        <p>À lire aussi : <a href="{{ route('blog.show', 'conditions-generales-de-vente-cgv-obligatoires-contenu') }}">CGV : obligations et contenu</a>.</p>

        <h2 id="faq">Questions fréquentes</h2>
        @foreach ($faqs as [$q, $a])
            <h3>{{ $q }}</h3>
            <p>{{ $a }}</p>
        @endforeach
        <p>À lire aussi : <a href="{{ route('seo.facturation-btp') }}">Facturation BTP</a> · <a href="{{ route('seo.logiciel-devis-facture') }}">Logiciel devis facture gratuit</a> · <a href="{{ $factur }}">Facture électronique Factur-X</a> · <a href="{{ route('seo.logiciel-gratuit') }}">Logiciel de gestion de stock gratuit</a> · <a href="{{ route('seo.bon-de-commande') }}">Modèle de bon de commande</a></p>
        <p class="text-sm text-zinc-500">Sources : <a href="{{ $eco }}" target="_blank" rel="noopener">economie.gouv.fr, mentions obligatoires d’une facture</a> ; <a href="{{ $urssaf }}" target="_blank" rel="noopener">Urssaf, modèle de facture</a> ; <a href="{{ $tva }}" target="_blank" rel="noopener">economie.gouv.fr, franchise de TVA</a> ; <a href="{{ $dgfip }}" target="_blank" rel="noopener">impots.gouv.fr, facturation électronique</a>, consultées en novembre 2026. Ce guide ne remplace pas l’avis d’un expert-comptable.</p>
    </article>
</div>
@endcomponent
