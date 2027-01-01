{{-- SEO product page (FR), 2027-01-01 — Semrush FR « logiciel gestion commerciale » 1 900/mois, KD 31 (export du propriétaire).
     Only features that exist; limits stated. Prices come from Plans. --}}
@php
    $url = route('seo.gestion-commerciale');
    $img = 'https://stokito.com/images/gestion-commerciale/';
    $free = \App\Support\Plans::FREE_INVOICES_PER_MONTH;
    $pro = \App\Support\Plans::PRICES['pro']['annee']['EUR'];
    $premium = \App\Support\Plans::PRICES['premium']['annee']['EUR'];
    $essai = \App\Support\Plans::TRIAL_DAYS;
    $faqs = [
        ['Qu’est-ce qu’un logiciel de gestion commerciale ?', 'C’est le logiciel qui suit vos ventes et vos achats de bout en bout : clients, devis, commandes, bons de livraison, factures, règlements, fournisseurs et stock. Une information saisie une fois est reprise sur le document suivant.'],
        ['Existe-t-il un logiciel de gestion commerciale gratuit ?', 'Oui. Le plan Free de Stokito est gratuit sans carte bancaire, avec devis, bons de livraison, stock et '.$free.' factures par mois. Au-delà, le plan Pro coûte '.$pro.' € par an.'],
        ['Quelle différence avec un logiciel de comptabilité ?', 'La gestion commerciale produit les documents et suit qui doit quoi. La comptabilité enregistre les écritures, la TVA déclarée et le bilan. Stokito n’est pas un logiciel de comptabilité : vous transmettez vos factures et dépenses à votre comptable.'],
        ['Puis-je importer mes clients et mes produits depuis Excel ?', 'Oui, vos listes de produits et de clients s’importent depuis un fichier, ce qui évite de tout ressaisir.'],
        ['Est-ce que cela fonctionne sur téléphone ?', 'Oui, Stokito s’utilise dans le navigateur sur ordinateur, tablette et téléphone, avec le même compte.'],
        ['Stokito est-il une plateforme agréée pour la facture électronique ?', 'Non. Stokito produit des fichiers Factur-X, mais la transmission officielle passe par une plateforme agréée.'],
    ];
    $jsonLd = json_encode(['@context' => 'https://schema.org', '@graph' => [
        ['@type' => 'WebPage', '@id' => $url.'#page', 'url' => $url, 'name' => 'Logiciel de gestion commerciale en ligne', 'inLanguage' => 'fr', 'dateModified' => '2027-01-01',
            'about' => 'Logiciel de gestion commerciale', 'primaryImageOfPage' => $img.'logiciel-gestion-commerciale-tableau-de-bord.webp'],
        ['@type' => 'BreadcrumbList', 'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => url('/')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Logiciel de gestion commerciale', 'item' => $url],
        ]],
        ['@type' => 'SoftwareApplication', '@id' => 'https://stokito.com/#software', 'name' => 'Stokito', 'applicationCategory' => 'BusinessApplication', 'operatingSystem' => 'Web, macOS, Windows, Android, iOS', 'url' => url('/'),
            'publisher' => ['@type' => 'Organization', '@id' => 'https://stokito.com/#org', 'name' => 'Stokito', 'url' => url('/')],
            'featureList' => 'Devis, commandes clients, bons de livraison, factures, avoirs, règlements, relances, commandes fournisseurs, factures d’achat, stock, multi-magasins',
            'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'EUR']],
        ['@type' => 'FAQPage', 'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faqs)],
    ]], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $a = 'font-semibold text-zinc-900 underline decoration-amber-400 decoration-2 underline-offset-4';
    $h2 = 'mt-16 mb-5 pt-4 border-t border-zinc-200 text-2xl sm:text-3xl font-bold tracking-tight leading-tight text-zinc-900 scroll-mt-24';
    $h3 = 'mt-8 mb-2 text-xl font-bold text-zinc-900';
    $wrap = 'mb-6 overflow-x-auto rounded-xl border border-zinc-200';
    $fig = 'my-8 overflow-hidden rounded-xl border border-zinc-200 bg-white';
    $cap = 'border-t border-zinc-200 px-3 py-2 text-xs text-zinc-600';
    $btn1 = 'inline-flex items-center h-11 px-5 rounded-lg bg-[#ffcc00] text-zinc-900 font-semibold';
    $btn2 = 'inline-flex items-center h-11 px-5 rounded-lg border border-white/25 font-semibold text-white hover:bg-white/10';
@endphp
@component('layouts.public', [
    'title' => 'Logiciel gestion commerciale en ligne, gratuit | Stokito',
    'description' => 'Logiciel gestion commerciale en ligne : devis, commandes, livraisons, factures, stock, achats et crédit clients. Plan gratuit avec '.$free.' factures par mois.',
    'canonical' => $url,
    'jsonLd' => $jsonLd,
    'ogImage' => $img.'logiciel-gestion-commerciale-tableau-de-bord.webp',
    'ogImageAlt' => 'Tableau de bord du logiciel de gestion commerciale Stokito',
])
<div>
    <section class="bg-zinc-900 text-white">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 pt-10 pb-14">
            <nav aria-label="Fil d’Ariane" class="text-xs text-zinc-400">
                <a href="{{ url('/') }}" class="hover:text-white">Accueil</a> <span aria-hidden="true">/</span> <span class="text-zinc-300">Logiciel de gestion commerciale</span>
            </nav>
            <p class="mt-8 text-sm font-semibold text-amber-300">TPE et PME · commerce, négoce, artisans</p>
            <h1 class="mt-3 text-4xl sm:text-5xl font-extrabold tracking-tight leading-[1.05]">Logiciel gestion commerciale : <span class="text-amber-300">devis, stock et factures</span></h1>
            <p class="mt-5 text-lg text-zinc-300 leading-relaxed">Un logiciel gestion commerciale sert à <strong class="text-white">vendre sans rien ressaisir</strong> : le devis devient bon de livraison puis facture, le stock bouge tout seul et vous voyez qui vous doit encore de l’argent.</p>
            <div class="mt-7 flex flex-wrap gap-3">
                <a href="{{ route('register') }}" class="{{ $btn1 }}">Créer un compte gratuit</a>
                <a href="{{ route('demo.login') }}" class="{{ $btn2 }}">Tester la démo</a>
            </div>
            <p class="mt-4 text-xs text-zinc-400">Sans carte bancaire · plan gratuit : {{ $free }} factures par mois</p>
        </div>
    </section>

    <article class="max-w-3xl mx-auto px-4 sm:px-6 py-12 text-[17px] leading-[1.85] text-zinc-700">

        <figure class="mb-10 overflow-hidden rounded-xl border border-zinc-200 bg-white">
            <img src="/images/gestion-commerciale/logiciel-gestion-commerciale-tableau-de-bord.webp" width="1200" height="800" alt="Logiciel gestion commerciale Stokito : tableau de bord avec les ventes, les impayés et le stock" class="w-full">
            <figcaption class="{{ $cap }}">Le tableau de bord d’une entreprise de démonstration (données fictives).</figcaption>
        </figure>

        <h2 id="definition" class="mt-4 mb-5 text-2xl sm:text-3xl font-bold tracking-tight leading-tight text-zinc-900 scroll-mt-24">Qu’est-ce qu’un logiciel de gestion commerciale ?</h2>
        <p class="mb-5">Un logiciel gestion commerciale relie les trois choses qu’une petite entreprise suit souvent dans des fichiers séparés : <strong class="text-zinc-900">ce qu’elle vend, ce qu’elle a en stock et ce qu’on lui doit</strong>. Quand ces trois listes sont liées, une livraison retire la marchandise du stock, la facture reprend la livraison, et le règlement solde la facture.</p>
        <p class="mb-5">Sans ce lien, on découvre la rupture de stock devant le client, on oublie de facturer une livraison, ou l’on relance quelqu’un qui a déjà payé.</p>

        <h2 id="fonctions" class="{{ $h2 }}">Ce qu’un bon logiciel de gestion commerciale doit faire</h2>
        <div class="{{ $wrap }}">
            <table class="w-full text-left text-[13px] leading-snug sm:text-[15px]">
                <thead class="bg-[#ffcc00] text-zinc-900"><tr><th class="px-2 sm:px-4 py-3">Besoin</th><th class="px-2 sm:px-4 py-3">Question à poser</th><th class="px-2 sm:px-4 py-3">Dans Stokito</th></tr></thead>
                <tbody class="divide-y divide-zinc-200 bg-white">
                    <tr><td class="px-2 sm:px-4 py-3 font-semibold text-zinc-900">Devis</td><td class="px-2 sm:px-4 py-3">Devient-il facture sans ressaisie ?</td><td class="px-2 sm:px-4 py-3">Oui</td></tr>
                    <tr><td class="px-2 sm:px-4 py-3 font-semibold text-zinc-900">Commandes et livraisons</td><td class="px-2 sm:px-4 py-3">Puis-je livrer une commande ?</td><td class="px-2 sm:px-4 py-3">Oui, commandes et bons de livraison</td></tr>
                    <tr><td class="px-2 sm:px-4 py-3 font-semibold text-zinc-900">Factures et avoirs</td><td class="px-2 sm:px-4 py-3">Numérotation et mentions en règle ?</td><td class="px-2 sm:px-4 py-3">Oui, avec Factur-X</td></tr>
                    <tr><td class="px-2 sm:px-4 py-3 font-semibold text-zinc-900">Règlements</td><td class="px-2 sm:px-4 py-3">Paiement partiel, chèque, relance ?</td><td class="px-2 sm:px-4 py-3">Oui</td></tr>
                    <tr><td class="px-2 sm:px-4 py-3 font-semibold text-zinc-900">Achats</td><td class="px-2 sm:px-4 py-3">Commande et facture fournisseur ?</td><td class="px-2 sm:px-4 py-3">Oui</td></tr>
                    <tr><td class="px-2 sm:px-4 py-3 font-semibold text-zinc-900">Stock</td><td class="px-2 sm:px-4 py-3">Alerte, inventaire, plusieurs dépôts ?</td><td class="px-2 sm:px-4 py-3">Oui</td></tr>
                    <tr><td class="px-2 sm:px-4 py-3 font-semibold text-zinc-900">Équipe</td><td class="px-2 sm:px-4 py-3">Droits différents par personne ?</td><td class="px-2 sm:px-4 py-3">Oui</td></tr>
                    <tr><td class="px-2 sm:px-4 py-3 font-semibold text-zinc-900">Comptabilité</td><td class="px-2 sm:px-4 py-3">Bilan et déclaration de TVA ?</td><td class="px-2 sm:px-4 py-3">Non</td></tr>
                </tbody>
            </table>
        </div>

        <h2 id="parcours" class="{{ $h2 }}">Le parcours d’une vente, du devis au paiement</h2>
        <ol class="mb-6 list-decimal ps-6 space-y-2">
            <li><strong class="text-zinc-900">Le devis.</strong> Choisissez le client et les produits ; les prix, la TVA et le stock disponible s’affichent.</li>
            <li><strong class="text-zinc-900">L’accord.</strong> Le devis accepté devient bon de livraison ou facture. Voyez <a href="{{ route('blog.show', 'transformer-devis-en-facture') }}" class="{{ $a }}">transformer un devis en facture</a>.</li>
            <li><strong class="text-zinc-900">La livraison.</strong> Le <a href="{{ route('seo.bon-de-livraison') }}" class="{{ $a }}">bon de livraison</a> sort la marchandise du stock.</li>
            <li><strong class="text-zinc-900">La facture.</strong> Elle reprend la livraison, sans double sortie de stock.</li>
            <li><strong class="text-zinc-900">Le règlement.</strong> Total ou partiel ; le reste dû reste visible jusqu’à zéro.</li>
        </ol>
        <figure class="{{ $fig }}">
            <img src="/images/gestion-commerciale/logiciel-gestion-commerciale-devis.webp" width="1200" height="800" loading="lazy" alt="Saisie d’un devis dans le logiciel de gestion commerciale, avec produits, quantités et TVA" class="w-full">
            <figcaption class="{{ $cap }}">La saisie d’un devis : les produits viennent du catalogue, avec leur prix (données fictives).</figcaption>
        </figure>

        <h2 id="stock" class="{{ $h2 }}">Stock et achats : l’autre moitié de la gestion commerciale</h2>
        <p class="mb-5">Vendre vite ne sert à rien si le produit manque. Chaque article porte un prix d’achat, un prix de vente et un <strong class="text-zinc-900">seuil d’alerte</strong>. Quand le stock passe sous le seuil, préparez la commande au fournisseur ; à la réception, le stock remonte.</p>
        <p class="mb-5">Comptez régulièrement : un inventaire compare le stock théorique au stock réel et corrige les écarts. Pour la méthode, voyez <a href="{{ route('seo.inventaire') }}" class="{{ $a }}">l’inventaire de stock</a> et le <a href="{{ route('seo.cump') }}" class="{{ $a }}">calcul du CUMP</a>. Les commerces avec caisse peuvent vendre au comptoir avec le <a href="{{ route('seo.caisse') }}" class="{{ $a }}">logiciel de caisse</a> relié au même stock (cette caisse n’est pas certifiée NF525 : lisez la page avant de l’utiliser en France).</p>

        <h2 id="credit" class="{{ $h2 }}">Savoir qui vous doit de l’argent</h2>
        <p class="mb-5">C’est souvent la raison pour laquelle on abandonne le tableur. Chaque client a son solde : factures ouvertes, règlements reçus, avoirs. Un plafond de crédit signale le client qui dépasse, et les factures en retard se relancent depuis le logiciel. Le modèle de <a href="{{ route('seo.relance') }}" class="{{ $a }}">relance de facture impayée</a> donne le ton à employer.</p>
        <figure class="{{ $fig }}">
            <img src="/images/gestion-commerciale/logiciel-gestion-commerciale-credit-clients.webp" width="1200" height="800" loading="lazy" alt="Liste des soldes clients dans Stokito : ce que chaque client doit encore" class="w-full">
            <figcaption class="{{ $cap }}">Les soldes clients : un coup d’œil sur ce qui reste à encaisser (données fictives).</figcaption>
        </figure>
        <p class="mb-5">Les factures doivent porter des <a href="https://entreprendre.service-public.fr/vosdroits/F31808" target="_blank" rel="noopener" class="{{ $a }}">mentions obligatoires</a> précises ; le site officiel Entreprendre détaille aussi les <a href="https://entreprendre.service-public.fr/vosdroits/F23208" target="_blank" rel="noopener" class="{{ $a }}">règles de facturation</a>.</p>

        <h2 id="excel" class="{{ $h2 }}">Gestion commerciale sur Excel ou avec un logiciel ?</h2>
        <p class="mb-5">Un tableur suffit pour démarrer avec quelques clients. Il atteint vite ses limites quand plusieurs personnes vendent, ou quand le stock bouge tous les jours.</p>
        <div class="{{ $wrap }}">
            <table class="w-full text-left text-[13px] leading-snug sm:text-[15px]">
                <thead class="bg-[#ffcc00] text-zinc-900"><tr><th class="px-2 sm:px-4 py-3">Situation</th><th class="px-2 sm:px-4 py-3">Tableur</th><th class="px-2 sm:px-4 py-3">Logiciel de gestion commerciale</th></tr></thead>
                <tbody class="divide-y divide-zinc-200 bg-white">
                    <tr><td class="px-2 sm:px-4 py-3 font-semibold text-zinc-900">Numéros de facture</td><td class="px-2 sm:px-4 py-3">Saisis à la main, doublons possibles</td><td class="px-2 sm:px-4 py-3">Suite automatique</td></tr>
                    <tr><td class="px-2 sm:px-4 py-3 font-semibold text-zinc-900">Stock après une vente</td><td class="px-2 sm:px-4 py-3">À retirer soi-même</td><td class="px-2 sm:px-4 py-3">Retiré par le document</td></tr>
                    <tr><td class="px-2 sm:px-4 py-3 font-semibold text-zinc-900">Deux personnes en même temps</td><td class="px-2 sm:px-4 py-3">Fichiers qui divergent</td><td class="px-2 sm:px-4 py-3">Un compte par personne</td></tr>
                    <tr><td class="px-2 sm:px-4 py-3 font-semibold text-zinc-900">Solde d’un client</td><td class="px-2 sm:px-4 py-3">Formules à entretenir</td><td class="px-2 sm:px-4 py-3">Calculé à chaque règlement</td></tr>
                </tbody>
            </table>
        </div>
        <p class="mb-5">Si le tableur vous convient encore, partez d’un modèle propre : notre <a href="{{ route('seo.stock-excel') }}" class="{{ $a }}">modèle de gestion de stock Excel</a> est gratuit.</p>

        <h2 id="metiers" class="{{ $h2 }}">Pour quels métiers</h2>
        <h3 class="{{ $h3 }}">Négoce de matériaux et quincaillerie</h3>
        <p class="mb-5">Beaucoup de références, des ventes à la pièce, au mètre ou au m², des clients professionnels qui paient plus tard. Il faut des lignes avec longueur et largeur, un plafond de crédit et des bons de livraison chiffrés. Voyez aussi notre guide sur la <a href="{{ route('blog.show', 'gestion-de-stock-quincaillerie-btp') }}" class="{{ $a }}">gestion de stock d’un négoce BTP</a>.</p>
        <h3 class="{{ $h3 }}">Artisans du bâtiment</h3>
        <p class="mb-5">Le devis est le document central, puis l’acompte et la facture. Le module Chantiers rapproche ce que chaque chantier rapporte de ce qu’il coûte ; pour préparer le prix, partez du <a href="{{ route('seo.debourse-sec') }}" class="{{ $a }}">déboursé sec</a>.</p>
        <h3 class="{{ $h3 }}">Grossistes et distributeurs</h3>
        <p class="mb-5">Commandes clients, livraisons en tournée, prix de gros et prix de détail sur le même article, plusieurs dépôts : la priorité est de livrer juste et d’encaisser.</p>
        <h3 class="{{ $h3 }}">Commerces avec comptoir</h3>
        <p class="mb-5">La vente rapide au code-barres et la facture à la demande doivent puiser dans le même stock que les devis.</p>

        <h2 id="difference" class="{{ $h2 }}">Gestion commerciale, comptabilité, ERP, caisse : les différences</h2>
        <div class="{{ $wrap }}">
            <table class="w-full text-left text-[13px] leading-snug sm:text-[15px]">
                <thead class="bg-[#ffcc00] text-zinc-900"><tr><th class="px-2 sm:px-4 py-3">Outil</th><th class="px-2 sm:px-4 py-3">Son rôle</th><th class="px-2 sm:px-4 py-3">Pour qui</th></tr></thead>
                <tbody class="divide-y divide-zinc-200 bg-white">
                    <tr><td class="px-2 sm:px-4 py-3 font-semibold text-zinc-900">Gestion commerciale</td><td class="px-2 sm:px-4 py-3">Ventes, achats, stock, encaissements</td><td class="px-2 sm:px-4 py-3">Commerces, négoces, artisans</td></tr>
                    <tr><td class="px-2 sm:px-4 py-3 font-semibold text-zinc-900">Comptabilité</td><td class="px-2 sm:px-4 py-3">Écritures, TVA, bilan</td><td class="px-2 sm:px-4 py-3">Comptable ou cabinet</td></tr>
                    <tr><td class="px-2 sm:px-4 py-3 font-semibold text-zinc-900"><a href="https://fr.wikipedia.org/wiki/Progiciel_de_gestion_int%C3%A9gr%C3%A9" target="_blank" rel="noopener" class="{{ $a }}">ERP</a></td><td class="px-2 sm:px-4 py-3">Tous les services dans un même système, production comprise</td><td class="px-2 sm:px-4 py-3">Entreprises plus grandes</td></tr>
                    <tr><td class="px-2 sm:px-4 py-3 font-semibold text-zinc-900">Caisse</td><td class="px-2 sm:px-4 py-3">Vente au comptoir et tickets</td><td class="px-2 sm:px-4 py-3">Magasins</td></tr>
                </tbody>
            </table>
        </div>

        <h2 id="choisir" class="{{ $h2 }}">6 critères pour choisir un logiciel de gestion commerciale</h2>
        <ol class="mb-6 list-decimal ps-6 space-y-2">
            <li><strong class="text-zinc-900">Vos documents</strong> : faites un devis, une livraison et une facture pendant l’essai.</li>
            <li><strong class="text-zinc-900">Votre unité de vente</strong> : pièce, mètre, m², kilo. Vérifiez avec vos vrais produits.</li>
            <li><strong class="text-zinc-900">La reprise de vos données</strong> : import des produits et des clients depuis un fichier.</li>
            <li><strong class="text-zinc-900">La sortie de vos données</strong> : pouvez-vous exporter et partir quand vous voulez ?</li>
            <li><strong class="text-zinc-900">Le prix complet</strong> : par an, par utilisateur, avec quelles limites ?</li>
            <li><strong class="text-zinc-900">Les limites écrites</strong> : un éditeur honnête dit ce que son outil ne fait pas.</li>
        </ol>

        <h2 id="demarrer" class="{{ $h2 }}">Démarrer en une journée</h2>
        <h3 class="{{ $h3 }}">1. La société et les listes</h3>
        <p class="mb-5">Renseignez vos coordonnées, votre numéro d’identification, la TVA et le logo. Importez ensuite vos produits et vos clients.</p>
        <h3 class="{{ $h3 }}">2. Le stock de départ et les impayés</h3>
        <p class="mb-5">Saisissez les quantités comptées et le solde que chaque client vous devait avant l’arrivée du logiciel : les comptes sont justes dès le premier jour.</p>
        <h3 class="{{ $h3 }}">3. Les premières ventes</h3>
        <p class="mb-5">Faites vos documents dans le logiciel et arrêtez l’ancien fichier à une date précise, pour ne pas tenir deux comptes.</p>

        <h2 id="prix" class="{{ $h2 }}">Combien coûte Stokito</h2>
        <div class="{{ $wrap }}">
            <table class="w-full text-left text-[13px] leading-snug sm:text-[15px]">
                <thead class="bg-[#ffcc00] text-zinc-900"><tr><th class="px-2 sm:px-4 py-3">Plan</th><th class="px-2 sm:px-4 py-3">Prix</th><th class="px-2 sm:px-4 py-3">Pour qui</th></tr></thead>
                <tbody class="divide-y divide-zinc-200 bg-white">
                    <tr><td class="px-2 sm:px-4 py-3 font-semibold text-zinc-900">Free</td><td class="px-2 sm:px-4 py-3">0 €</td><td class="px-2 sm:px-4 py-3">Devis, livraisons, stock et {{ $free }} factures par mois</td></tr>
                    <tr><td class="px-2 sm:px-4 py-3 font-semibold text-zinc-900">Pro</td><td class="px-2 sm:px-4 py-3">{{ $pro }} € / an</td><td class="px-2 sm:px-4 py-3">Factures illimitées et module Personnel</td></tr>
                    <tr><td class="px-2 sm:px-4 py-3 font-semibold text-zinc-900">Premium</td><td class="px-2 sm:px-4 py-3">{{ $premium }} € / an</td><td class="px-2 sm:px-4 py-3">IA, scanner de factures fournisseurs, écriture des chèques</td></tr>
                </tbody>
            </table>
        </div>
        <p class="mb-5">Chaque nouveau compte commence par {{ $essai }} jours d’essai Premium, puis continue en Free si vous ne payez rien. Le détail est sur la page <a href="{{ route('seo.tarifs') }}" class="{{ $a }}">tarifs</a>.</p>

        <h2 id="limites" class="{{ $h2 }}">Ce que Stokito ne fait pas</h2>
        <ul class="mb-6 list-disc ps-6 space-y-2">
            <li>Pas de comptabilité générale : ni bilan, ni liasse, ni déclaration de TVA.</li>
            <li>Pas de plateforme agréée pour la facture électronique (les fichiers <a href="{{ route('seo.factur-x') }}" class="{{ $a }}">Factur-X</a> sont produits).</li>
            <li>Pas de caisse certifiée NF525.</li>
            <li>Pas de connexion à une boutique en ligne.</li>
        </ul>
        <div class="my-8 rounded-2xl bg-zinc-900 text-white p-6 sm:p-8">
            <p class="text-xl font-bold">Essayez avec vos propres produits</p>
            <p class="mt-2 text-zinc-300">Compte gratuit en quelques minutes, sans carte bancaire. La démo est déjà remplie de données fictives.</p>
            <div class="mt-5 flex flex-wrap gap-3">
                <a href="{{ route('register') }}" class="{{ $btn1 }}">Créer un compte gratuit</a>
                <a href="{{ route('demo.login') }}" class="{{ $btn2 }}">Tester la démo</a>
            </div>
        </div>
        <p class="mb-5">Selon votre métier, voyez aussi le <a href="{{ route('seo.logiciel-devis-facture') }}" class="{{ $a }}">logiciel devis facture gratuit</a>, le <a href="{{ route('seo.logiciel-gratuit') }}" class="{{ $a }}">logiciel de gestion de stock gratuit</a> et la <a href="{{ route('seo.facturation-btp') }}" class="{{ $a }}">facturation BTP</a>.</p>

        <h2 id="faq" class="{{ $h2 }}">Questions fréquentes sur le logiciel gestion commerciale</h2>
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
