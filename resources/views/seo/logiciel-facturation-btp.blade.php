{{-- SEO page (FR) — cluster "logiciel facturation btp" (Keyword Planner FR 2026-11-29: 100-1k/mois, concurrence moyenne) (2026-11-29).
     Facts checked 2026-11-29: Code de l'artisanat (assurance professionnelle sur devis et factures : assureur/garant + couverture géographique), code des assurances L243-2 (attestation jointe),
     economie.gouv.fr / BOFiP (TVA 10 % et 5,5 %, logement achevé depuis plus de 2 ans, mention remplaçant l'attestation depuis le 1/3/2025, modèle BOI-LETTRE-000280),
     BOFiP BOI-RES-TVA-000269 (sous-traitance : mention « Autoliquidation »). Stokito limits are stated plainly. No competitor names, no invented prices or ratings. --}}
@php
    $url = route('seo.facturation-btp');
    $factur = route('seo.factur-x');
    $artisanat = 'https://www.legifrance.gouv.fr/codes/section_lc/LEGITEXT000006075116/LEGISCTA000047362286/';
    $assurances = 'https://www.legifrance.gouv.fr/codes/section_lc/LEGITEXT000006073984/LEGISCTA000006142820/';
    $tvaEco = 'https://www.economie.gouv.fr/particuliers/impots-et-fiscalite/gerer-mes-autres-impots-et-taxes/tva-taux-reduit-pour-quels-travaux';
    $tvaMention = 'https://bofip.impots.gouv.fr/bofip/14834-PGP.html/identifiant%3DBOI-LETTRE-000280-20260909';
    $autoliq = 'https://bofip.impots.gouv.fr/bofip/15082-PGP.html/identifiant=BOI-RES-TVA-000269-20260909';
    $faqs = [
        ['L’assurance décennale doit-elle figurer sur le devis et la facture ?', 'Oui pour les artisans et micro-entrepreneurs dont le métier rend cette assurance obligatoire : chaque devis et chaque facture indiquent l’assurance professionnelle, les coordonnées de l’assureur ou du garant et la couverture géographique du contrat. Dans Stokito, vous saisissez ce texte une fois dans « Ma Société » et il s’imprime sur vos devis et vos factures.'],
        ['Peut-on mettre plusieurs taux de TVA sur un même devis ?', 'Oui. Dans Stokito, chaque ligne a son taux (20 %, 10 %, 5,5 %…) et le PDF affiche le détail de la TVA par taux.'],
        ['Faut-il encore une attestation pour la TVA à taux réduit ?', 'Depuis le 1er mars 2025, l’attestation séparée n’est plus demandée : une mention du client sur le devis ou la facture suffit. Reprenez la formulation du modèle publié au BOFiP ; vous pouvez la coller dans le champ « Notes » du devis ou de la facture.'],
        ['Stokito gère-t-il les situations de travaux et la retenue de garantie ?', 'Pas pour le moment : Stokito fait la facture d’acompte à partir d’un devis, mais pas les situations de travaux ni la retenue de garantie. Les règlements partiels reçus sur une facture sont en revanche suivis, avec le reste à encaisser.'],
        ['Et l’autoliquidation de la TVA en sous-traitance ?', 'Stokito ne gère pas encore l’autoliquidation, notamment dans le fichier Factur-X. Pour une facture de sous-traitance avec autoliquidation, utilisez un autre moyen ou demandez conseil à votre expert-comptable.'],
        ['Stokito est-il gratuit pour un artisan du bâtiment ?', 'Le plan Free est gratuit : devis, bons de livraison, stock et ' . \App\Support\Plans::FREE_INVOICES_PER_MONTH . ' factures par mois. Au-delà de ' . \App\Support\Plans::FREE_INVOICES_PER_MONTH . ' factures par mois, il faut le plan Pro (99 € par an). Le module Personnel fait partie des offres payantes.'],
    ];
    $jsonLd = json_encode(['@context' => 'https://schema.org', '@graph' => [
        [
            '@type' => 'SoftwareApplication', '@id' => 'https://stokito.com/#software', 'publisher' => ['@type' => 'Organization', '@id' => 'https://stokito.com/#org', 'name' => 'Stokito', 'url' => 'https://stokito.com/'],
            'name' => 'Stokito',
            'applicationCategory' => 'BusinessApplication',
            'operatingSystem' => 'Web, macOS, Windows, Android, iOS',
            'url' => url('/'),
            'description' => 'Logiciel de devis et de facturation pour artisans du bâtiment : plusieurs taux de TVA, assurance professionnelle sur les documents, Factur-X.',
            'featureList' => 'Devis, bons de livraison, factures, TVA 20 / 10 / 5,5 % par ligne, assurance professionnelle sur devis et factures, règlements partiels, dépenses, achats, stock, Factur-X',
            'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'EUR'],
        ],
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => url('/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Facturation BTP', 'item' => $url],
            ],
        ],
        [
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faqs),
        ],
    ]], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
@endphp
@component('layouts.public', [
    'title' => 'Logiciel de facturation BTP : devis gratuits | Stokito',
    'description' => 'Devis et factures pour artisans du bâtiment : TVA 20, 10 et 5,5 % par ligne, assurance décennale imprimée, Factur-X. Offre gratuite (' . \App\Support\Plans::FREE_INVOICES_PER_MONTH . ' factures par mois).',
    'canonical' => $url,
    'jsonLd' => $jsonLd,
])
<div>
    {{-- HERO --}}
    <section class="bg-zinc-900 text-white">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 pt-10 pb-14 grid grid-cols-1 lg:grid-cols-2 gap-10 items-center">
            <div>
                <nav aria-label="Fil d’Ariane" class="ind-mono text-xs text-zinc-400">
                    <a href="{{ url('/') }}" class="hover:text-zinc-900">Accueil</a> <span aria-hidden="true">/</span> <span class="text-[#d6d6d6]">Facturation BTP</span>
                </nav>
                <p class="mt-8 ind-mono text-xs text-amber-300">ARTISANS DU BÂTIMENT</p>
                <h1 class="mt-3 ind-h text-5xl sm:text-6xl leading-[0.92]">Logiciel de facturation <span class="text-amber-300">BTP</span>&nbsp;: devis et factures gratuits</h1>
                <p class="mt-5 text-lg text-zinc-300 leading-relaxed">Faites vos devis de travaux avec plusieurs taux de TVA sur le même document, votre assurance décennale imprimée automatiquement et un « Bon pour accord » pour le client. Puis transformez le devis en facture, au format Factur-X.</p>
                <div class="mt-7 flex flex-wrap gap-3">
                    <a href="{{ route('register') }}" class="ind-btn bg-[#ffcc00] text-zinc-900">Créer un compte gratuit</a>
                    <a href="{{ route('demo.login') }}" class="ind-btn bg-white text-zinc-900">Tester la démo</a>
                </div>
                <p class="mt-4 ind-mono text-xs text-zinc-400">Sans carte bancaire · plan gratuit : {{ \App\Support\Plans::FREE_INVOICES_PER_MONTH }} factures par mois</p>
            </div>
            <figure class="border border-amber-300 bg-white shadow-sm rounded-lg">
                <img src="/images/screens/devis-btp-assurance-decennale.webp?v=20261129" width="1100" height="957" alt="Devis de travaux créé avec Stokito : TVA 20 %, 10 % et 5,5 % sur des lignes différentes, mention de l’assurance décennale et case Bon pour accord" class="w-full">
                <figcaption class="px-3 py-2 border-t border-zinc-200 text-xs text-zinc-600">Exemple de devis (entreprise, client et assureur fictifs) généré avec le modèle PDF de Stokito.</figcaption>
            </figure>
        </div>
    </section>

    {{-- SOMMAIRE --}}
    <div class="max-w-3xl mx-auto px-4 sm:px-6 pt-12">
        <div class="bg-white border border-zinc-200 shadow-lg shadow-zinc-900/5 p-5 rounded-xl">
            <p class="ind-mono text-xs text-zinc-500">SOMMAIRE</p>
            <ol class="mt-2 grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-1.5 text-[15px] list-decimal ps-5">
                <li><a href="#decennale" class="underline decoration-amber-400 decoration-2 underline-offset-4">Assurance décennale sur le devis</a></li>
                <li><a href="#tva" class="underline decoration-amber-400 decoration-2 underline-offset-4">TVA travaux : 20, 10 et 5,5 %</a></li>
                <li><a href="#stokito" class="underline decoration-amber-400 decoration-2 underline-offset-4">Ce que Stokito fait pour vous</a></li>
                <li><a href="#limites" class="underline decoration-amber-400 decoration-2 underline-offset-4">Ce que Stokito ne fait pas encore</a></li>
                <li><a href="#electronique" class="underline decoration-amber-400 decoration-2 underline-offset-4">Facture électronique</a></li>
                <li><a href="#faq" class="underline decoration-amber-400 decoration-2 underline-offset-4">Questions fréquentes</a></li>
            </ol>
        </div>
    </div>

    <article class="max-w-3xl mx-auto px-4 sm:px-6 py-12 text-[17px] leading-[1.85] text-zinc-700 [&_h2]:font-['Inter','Tajawal',sans-serif] [&_h2]:font-bold [&_h2]:tracking-tight [&_h2]:text-zinc-900 [&_h2]:text-2xl sm:[&_h2]:text-3xl [&_h2]:leading-tight [&_h2]:mt-16 [&_h2]:mb-5 [&_h2]:pt-4 [&_h2]:border-t [&_h2]:border-zinc-200 [&_h2]:scroll-mt-24 [&_h3]:text-xl [&_h3]:font-bold [&_h3]:text-zinc-900 [&_h3]:mt-8 [&_h3]:mb-2 [&_p]:mb-5 [&_strong]:text-zinc-900 [&_ul]:list-disc [&_ul]:ps-6 [&_ul]:mb-6 [&_ul]:space-y-2 [&_a]:font-semibold [&_a]:text-zinc-900 [&_a]:underline [&_a]:decoration-[#ffcc00] [&_a]:decoration-2 [&_a]:underline-offset-4">

        <h2 id="decennale">Assurance décennale : ce qu’il faut écrire sur le devis et la facture</h2>
        <p>Pour les artisans et micro-entrepreneurs dont le métier rend une assurance professionnelle obligatoire, le <a href="{{ $artisanat }}" target="_blank" rel="noopener">Code de l’artisanat</a> demande de l’indiquer <strong>sur chaque devis et chaque facture</strong>. Dans le bâtiment, il s’agit le plus souvent de la <strong>garantie décennale</strong>. Trois informations sont attendues :</p>
        <ul>
            <li>l’<strong>assurance</strong> souscrite au titre de votre activité ;</li>
            <li>les <strong>coordonnées de l’assureur</strong> ou du garant ;</li>
            <li>la <strong>couverture géographique</strong> du contrat ou de la garantie.</li>
        </ul>
        <p>Exemple de rédaction (à compléter avec les informations de votre contrat) : <strong>« Assurance décennale : [nom de l’assureur], [adresse], contrat n° [numéro] — couverture : France métropolitaine. »</strong> Le <a href="{{ $assurances }}" target="_blank" rel="noopener">Code des assurances</a> prévoit aussi que l’<strong>attestation d’assurance</strong> soit jointe aux devis et aux factures.</p>
        <p><strong>Dans Stokito</strong> : saisissez cette phrase dans « Ma Société », champ « Assurance professionnelle ». Elle s’imprime ensuite sur tous vos devis et toutes vos factures, et figure dans le fichier Factur-X.</p>

        <h2 id="tva">TVA des travaux : 20 %, 10 % ou 5,5 %</h2>
        <p>Pour des travaux dans un logement à usage d’habitation <strong>achevé depuis plus de deux ans</strong>, des taux réduits peuvent s’appliquer (<a href="{{ $tvaEco }}" target="_blank" rel="noopener">economie.gouv.fr</a>) :</p>
        <div class="my-6 grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white border border-zinc-200 shadow-sm p-4 rounded-xl">
                <div class="text-2xl font-bold text-zinc-900">10 %</div>
                <div class="text-[15px] leading-relaxed text-zinc-600">Amélioration, transformation, aménagement et entretien.</div>
            </div>
            <div class="bg-[#ffcc00] border border-zinc-200 shadow-sm p-4 rounded-xl">
                <div class="text-2xl font-bold text-zinc-900">5,5 %</div>
                <div class="text-[15px] leading-relaxed text-zinc-700">Rénovation énergétique (isolation, chauffage ou eau chaude renouvelables, ventilation…).</div>
            </div>
            <div class="bg-white border border-zinc-200 shadow-sm p-4 rounded-xl">
                <div class="text-2xl font-bold text-zinc-900">20 %</div>
                <div class="text-[15px] leading-relaxed text-zinc-600">Le taux normal, dans les autres cas.</div>
            </div>
        </div>
        <p>Les conditions et les exclusions sont précises : vérifiez votre cas avant d’appliquer un taux réduit. Depuis le 1er mars 2025, une <strong>mention du client sur le devis ou la facture</strong> remplace l’attestation séparée ; le <a href="{{ $tvaMention }}" target="_blank" rel="noopener">modèle officiel est publié au BOFiP</a>. Dans Stokito, choisissez le taux <strong>ligne par ligne</strong> et collez la mention dans le champ « Notes ». Si vous êtes en franchise en base de TVA, voyez notre page <a href="{{ route('seo.facturation-auto-entrepreneur') }}">facturation auto-entrepreneur</a>.</p>

        <h2 id="stokito">Ce que Stokito fait pour un artisan du bâtiment</h2>
        <div class="my-6 bg-white border border-zinc-200 rounded-lg">
            @foreach ([
                ['Devis', 'Plusieurs taux de TVA, remises par ligne, date de validité, objet des travaux et case « Bon pour accord » pour la signature du client.'],
                ['Facture', 'Le devis accepté devient bon de livraison ou facture sans ressaisie. Montant en toutes lettres, votre logo et vos couleurs.'],
                ['Encaissements', 'Règlements partiels, reste à encaisser, relances des impayés, envoi par email ou WhatsApp.'],
                ['Achats et dépenses', 'Fournisseurs, bons de commande, factures d’achat, dépenses avec la photo du reçu, et scanner IA des factures fournisseurs.'],
                ['Matériaux', 'Stock mis à jour à chaque livraison et réception, alertes de stock bas.'],
                ['Équipe', 'Pointage, avances et paie des ouvriers avec le module Personnel (offres payantes).'],
            ] as [$t, $d])
                <div class="grid grid-cols-1 sm:grid-cols-[170px_1fr] gap-1 sm:gap-4 px-5 py-4 {{ $loop->last ? '' : 'border-b-2 border-zinc-200' }}">
                    <div class="ind-h text-xl text-zinc-900">{{ $t }}</div>
                    <div class="text-[15px] leading-relaxed">{{ $d }}</div>
                </div>
            @endforeach
        </div>

        <h2 id="limites">Ce que Stokito ne fait pas encore</h2>
        <p>Pour éviter les mauvaises surprises :</p>
        <ul>
            <li>pas de <strong>situations de travaux</strong> ni de <strong>retenue de garantie</strong> ;</li>
            <li>pas de <strong>métrés</strong> ni de bibliothèque d’ouvrages avec déboursés ;</li>
            <li>l’<strong>autoliquidation</strong> en sous-traitance n’est pas gérée (la facture du sous-traitant doit porter la mention « Autoliquidation », voir le <a href="{{ $autoliq }}" target="_blank" rel="noopener">BOFiP</a>) ;</li>
            <li>l’attestation d’assurance n’est pas jointe automatiquement : envoyez-la avec votre devis.</li>
        </ul>
        <p>Si ces fonctions sont indispensables à votre activité, un logiciel spécialisé en gros œuvre sera plus adapté. Pour les travaux de rénovation, de dépannage et la vente avec pose, Stokito couvre le devis, la facture, les achats et le suivi des paiements.</p>

        <div class="my-12 bg-zinc-900 text-white shadow-sm">
            <div class="p-7">
                <p class="!mb-2 ind-h text-xl leading-none text-white">Votre prochain devis de travaux</p>
                <p class="!mb-5 text-zinc-300">Créez votre compte, renseignez votre assurance dans « Ma Société », puis faites votre devis avec le bon taux sur chaque ligne.</p>
                <div class="flex flex-wrap gap-3">
                    <a href="{{ route('register') }}" class="ind-btn bg-[#ffcc00] !text-[#111] !no-underline">Créer un compte gratuit</a>
                    <a href="{{ route('demo.login') }}" class="ind-btn bg-white !text-[#111] !no-underline">Tester la démo</a>
                </div>
            </div>
        </div>

        <h2 id="chiffrer">Chiffrer des travaux : déboursé sec et quantités</h2>
        <p>Avant le devis, calculez ce que l’ouvrage vous coûte : la page <a href="{{ route('seo.debourse-sec') }}">déboursé sec</a> donne la formule et un calculateur jusqu’au prix de vente. Pour la maçonnerie, le <a href="{{ route('seo.calcul-beton') }}">calcul béton</a> donne les sacs de ciment, le sable et le gravier à commander.</p>

        <h2 id="electronique">Artisans et facture électronique</h2>
        <p>Depuis le 1er septembre 2026, toutes les entreprises doivent pouvoir recevoir des factures électroniques ; à partir du 1er septembre 2027, les TPE, PME et micro-entreprises devront aussi émettre celles destinées aux professionnels, via une <strong>plateforme agréée</strong>. Stokito crée vos factures au format <a href="{{ $factur }}">Factur-X</a> mais n’est pas lui-même une plateforme agréée.</p>

        <p>Pour approfondir : <a href="{{ route('blog.show', 'gestion-de-stock-quincaillerie-btp') }}">gestion de stock d’une quincaillerie ou d’un négoce BTP</a>, <a href="{{ route('blog.show', 'retard-de-paiement-penalites-indemnite-40-euros') }}">retard de paiement : pénalités et indemnité de 40 €</a> et <a href="{{ route('blog.show', 'mentions-obligatoires-facture-2026') }}">mentions obligatoires sur une facture</a>. Voir aussi : <a href="{{ route('blog.show', 'duree-conservation-factures-documents-entreprise') }}">durée de conservation des factures</a>. À lire aussi : <a href="{{ route('blog.show', 'numerotation-des-factures-regles-exemples') }}">numérotation des factures</a>. Voir aussi : <a href="{{ route('blog.show', 'tva-travaux-renovation-taux-10-5-5-20-devis-facture') }}">TVA des travaux de rénovation</a>.</p>

        <p>À lire aussi : <a href="{{ route('blog.show', 'conditions-generales-de-vente-cgv-obligatoires-contenu') }}">CGV : obligations et contenu</a>.</p>

        <h2 id="faq">Questions fréquentes</h2>
        @foreach ($faqs as [$q, $a])
            <h3>{{ $q }}</h3>
            <p>{{ $a }}</p>
        @endforeach
        <p>À lire aussi : <a href="{{ route('seo.logiciel-devis-facture') }}">Logiciel devis facture gratuit</a> · <a href="{{ route('seo.facturation-auto-entrepreneur') }}">Facturation auto-entrepreneur</a> · <a href="{{ $factur }}">Facture électronique Factur-X</a> · <a href="{{ route('seo.logiciel-gratuit') }}">Logiciel de gestion de stock gratuit</a></p>
        <p class="text-sm text-zinc-500">Sources : <a href="{{ $artisanat }}" target="_blank" rel="noopener">Code de l’artisanat</a> ; <a href="{{ $assurances }}" target="_blank" rel="noopener">Code des assurances</a> ; <a href="{{ $tvaEco }}" target="_blank" rel="noopener">economie.gouv.fr, TVA à taux réduit</a> ; <a href="{{ $tvaMention }}" target="_blank" rel="noopener">BOFiP, modèle de mention</a>, consultées en novembre 2026. Ce guide ne remplace pas l’avis d’un expert-comptable ou d’un assureur.</p>
    </article>
</div>
    <x-liens-metiers bloc />
@endcomponent
