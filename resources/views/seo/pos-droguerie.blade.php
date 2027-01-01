{{-- SEO page (FR, Maroc), 2026-12-31 — « POS droguerie » (a droguerie owner found Stokito with these words), « logiciel droguerie »,
     « caisse quincaillerie ». Every feature below was checked in the code. No competitor names, no invented figures, no testimonial. --}}
@php
    $url = route('seo.pos-droguerie');
    $free = \App\Support\Plans::FREE_INVOICES_PER_MONTH;
    $trial = \App\Support\Plans::TRIAL_DAYS;
    $pro = \App\Support\Plans::price('pro', 'annee', 'MAD');
    $premium = \App\Support\Plans::price('premium', 'annee', 'MAD');
    $faqs = [
        ['Quel POS choisir pour une droguerie au Maroc ?', 'Choisissez un POS qui fait trois choses : scanner les articles au comptoir, garder le crédit de chaque client à jour et sortir le stock à chaque vente. Stokito le fait dans le navigateur, sur ordinateur, tablette ou téléphone, en dirhams, avec une interface en français ou en arabe.'],
        ['Le POS droguerie de Stokito est-il gratuit ?', 'La caisse est comprise dans le plan gratuit, limité à '.$free.' factures par mois, sans carte bancaire. Le plan Pro (factures illimitées) coûte '.$pro.' par an et le plan Premium '.$premium.' par an. L’inscription ouvre '.$trial.' jours d’essai Premium.'],
        ['Puis-je reprendre le crédit déjà noté dans mon carnet ?', 'Oui. Sur la fiche de chaque client, le champ « Solde d’ouverture » reçoit ce qu’il vous devait avant Stokito. Pour beaucoup de clients, importez un fichier Excel avec la colonne « Solde de départ ».'],
        ['Peut-on vendre au mètre ou au mètre carré ?', 'Oui. Donnez au produit l’unité « mètre linéaire » ou « mètre carré » : à la caisse, vous saisissez le nombre de pièces et les dimensions, et la quantité se calcule.'],
        ['La caisse fonctionne-t-elle si internet coupe ?', 'Oui, après l’avoir ouverte une première fois avec internet : ventes en espèces, par carte ou à crédit, et devis. Elles sont envoyées dès que la connexion revient. Les factures et les achats demandent une connexion.'],
        ['Faut-il un matériel spécial ?', 'Non. Un ordinateur, une tablette ou un téléphone suffit. Un lecteur de codes-barres USB ou Bluetooth et une imprimante de tickets 80 mm sont pratiques mais facultatifs ; la caméra du téléphone peut aussi scanner.'],
        ['Comment gérer des articles coupés ou vendus au poids ?', 'Choisissez l’unité sur la fiche produit : mètre linéaire ou mètre carré pour les articles coupés, avec saisie des dimensions, et kilogramme pour le vrac.'],
        ['Un vendeur peut-il encaisser sans voir les prix d’achat ?', 'Oui. Chaque compte a ses droits : encaisser, annuler un ticket, clôturer et voir les prix d’achat se cochent séparément.'],
    ];
    $jsonLd = json_encode(['@context' => 'https://schema.org', '@graph' => [
        ['@type' => 'SoftwareApplication', '@id' => 'https://stokito.com/#software', 'publisher' => ['@type' => 'Organization', '@id' => 'https://stokito.com/#org', 'name' => 'Stokito', 'url' => 'https://stokito.com/'], 'name' => 'Stokito', 'applicationCategory' => 'BusinessApplication', 'operatingSystem' => 'Web, Windows, macOS, Android, iOS',
         'url' => url('/'), 'description' => 'POS pour droguerie et quincaillerie : caisse reliée au stock, crédit clients, bons de livraison et factures.',
         'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'MAD']],
        ['@type' => 'BreadcrumbList', 'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => url('/')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'POS droguerie et quincaillerie', 'item' => $url],
        ]],
        ['@type' => 'FAQPage', 'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faqs)],
        ['@type' => 'WebPage', '@id' => $url.'#page', 'url' => $url, 'inLanguage' => 'fr-MA', 'dateModified' => '2027-01-01',
         'about' => ['@type' => 'Thing', 'name' => 'POS pour droguerie et quincaillerie'],
         'primaryImageOfPage' => ['@type' => 'ImageObject', 'url' => 'https://stokito.com/images/droguerie/pos-droguerie-caisse-maroc.webp', 'caption' => 'POS droguerie au Maroc : électrodes, diluant et fer à béton à la caisse, ticket en dirhams']],
    ]], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
@endphp
@component('layouts.public', [
    'title' => 'POS droguerie au Maroc : caisse quincaillerie | Stokito',
    'description' => 'POS droguerie et quincaillerie au Maroc : caisse code-barres, vente au mètre, crédit clients, stock à jour et factures en dirhams. Essai gratuit.',
    'canonical' => $url,
    'ogImageAlt' => 'POS droguerie au Maroc : électrodes, diluant et fer à béton à la caisse, ticket en dirhams',
    'jsonLd' => $jsonLd,
    'ogImage' => 'https://stokito.com/images/droguerie/pos-droguerie-caisse-maroc.webp',
])
<div>
    <section class="bg-zinc-900 text-white">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 pt-10 pb-14 grid lg:grid-cols-2 gap-10 items-center">
            <div>
                <nav aria-label="Fil d’Ariane" class="ind-mono text-xs text-zinc-400">
                    <a href="{{ url('/') }}" class="hover:text-zinc-900">Accueil</a> <span aria-hidden="true">/</span> <span class="text-[#d6d6d6]">POS droguerie et quincaillerie</span>
                </nav>
                <p class="mt-8 ind-mono text-xs text-amber-300">MAROC · MIS À JOUR {{ \Illuminate\Support\Str::upper(now()->translatedFormat('F Y')) }}</p>
                <h1 class="mt-3 ind-h text-5xl sm:text-6xl leading-[0.92]"><span class="text-amber-300">POS droguerie</span> et quincaillerie au Maroc</h1>
                <p class="mt-5 text-lg text-zinc-300 leading-relaxed">Des centaines de références, des prix qui changent, des clients à crédit : la caisse Stokito vend, note qui doit quoi et sort le stock en même temps.</p>
                <div class="mt-7 flex flex-wrap gap-3">
                    <a href="{{ route('register') }}" class="ind-btn bg-[#ffcc00] text-zinc-900">Créer un compte gratuit</a>
                    <a href="{{ route('demo.login') }}" rel="nofollow" class="ind-btn bg-white text-zinc-900">Essayer la démo</a>
                </div>
                <p class="mt-4 ind-mono text-xs text-zinc-400">Sans carte bancaire · PC, tablette et téléphone · sans installation</p>
            </div>
            <figure class="border border-amber-300 bg-white shadow-sm rounded-lg">
                <div class="h-8 flex items-center px-3 border-b border-zinc-200 bg-zinc-50 ind-mono text-[11px] text-zinc-500">stokito.com/caisse</div>
                <img src="/images/droguerie/pos-droguerie-caisse-maroc.webp" width="1440" height="900" alt="POS droguerie au Maroc : électrodes, diluant et fer à béton à la caisse, ticket en dirhams" class="w-full">
                <figcaption class="px-3 py-2 border-t border-zinc-200 text-xs text-zinc-600">POS droguerie : l’écran de caisse et le ticket en cours (démo, données fictives).</figcaption>
            </figure>
        </div>
    </section>

    <article class="max-w-3xl mx-auto px-4 sm:px-6 py-12 text-[17px] leading-[1.85] text-zinc-700 [&_h2]:font-['Inter','Tajawal',sans-serif] [&_h2]:font-bold ]:tracking-tight [&_h2]:text-zinc-900 [&_h2]:text-2xl sm:[&_h2]:text-3xl [&_h2]:leading-tight [&_h2]:mt-16 [&_h2]:mb-5 [&_h2]:pt-4 [&_h2]:border-t [&_h2]:border-zinc-200 [&_h2]:scroll-mt-24 [&_h3]:text-xl [&_h3]:font-bold [&_h3]:text-zinc-900 [&_h3]:mt-8 [&_h3]:mb-2 [&_p]:mb-5 [&_strong]:text-zinc-900 [&_ul]:list-disc [&_ul]:ps-6 [&_ul]:mb-6 [&_ul]:space-y-2 [&_a]:font-semibold [&_a]:text-zinc-900 [&_a]:underline [&_a]:decoration-[#ffcc00] [&_a]:decoration-2 [&_a]:underline-offset-4">

        <p>Un <strong>POS droguerie</strong> est un logiciel de caisse fait pour le comptoir d’une droguerie ou d’une <a href="https://fr.wikipedia.org/wiki/Quincaillerie" target="_blank" rel="noopener">quincaillerie</a> : il retrouve l’article (par code-barres, référence ou nom), affiche le prix, encaisse ou note le crédit, puis retire la quantité vendue du stock. Stokito est un POS en ligne, en dirhams, relié aux bons de livraison, aux factures et aux achats.</p>

        <h2 id="problemes">Ce qui bloque au comptoir d’une droguerie</h2>
        <div class="my-6 bg-white border border-zinc-200 rounded-lg">
            @foreach ([
                ['Le prix', '« Bch7al hada ? » : scannez ou tapez le nom, et « Vérifier un prix » le montre sans créer de vente.'],
                ['Le carnet', 'Le client prend à crédit : le bouton « Vente à crédit » l’inscrit sur son compte, avec l’acompte s’il en donne un.'],
                ['Le stock', 'Chaque article vendu sort du stock. Le tableau de bord signale les produits en stock bas.'],
                ['La file', 'Un client hésite : « Suspendre » garde son ticket, servez le suivant, puis reprenez.'],
            ] as [$t, $d])
                <div class="grid sm:grid-cols-[150px_1fr] gap-1 sm:gap-4 px-5 py-4 {{ $loop->last ? '' : 'border-b-2 border-zinc-200' }}">
                    <div class="ind-h text-xl text-zinc-900">{{ $t }}</div>
                    <div class="text-[15px] leading-relaxed">{{ $d }}</div>
                </div>
            @endforeach
        </div>

        <h2 id="caisse">La caisse de la droguerie au quotidien</h2>
        <ul>
            <li><strong>Scanner</strong> avec un lecteur USB ou Bluetooth, ou avec la caméra du téléphone ;</li>
            <li>changer le <strong>prix</strong> ou faire une <strong>remise</strong> sur la ligne ;</li>
            <li>encaisser en <strong>espèces, carte, chèque</strong> ou un mélange, avec la monnaie à rendre ;</li>
            <li>imprimer un <strong>ticket 80 mm</strong> et faire la <strong>clôture Z</strong> le soir ;</li>
            <li>continuer à vendre <a href="{{ route('seo.caisse-hors-ligne') }}">quand internet coupe</a>.</li>
        </ul>
        <h3>Vente au mètre et au mètre carré</h3>
        <p>Tube, câble, cornière ou verre coupé à la demande : avec l’unité « mètre linéaire » ou « mètre carré », vous saisissez le nombre de pièces et les dimensions. La quantité et le montant se calculent tout seuls.</p>

        <h2 id="credit">Le crédit des clients, sans carnet</h2>
        <p>Entrez d’abord ce que chaque client vous doit déjà, dans le champ <strong>« Solde d’ouverture »</strong> de sa fiche. Les ventes à crédit et les règlements s’ajoutent ensuite, et le <strong>relevé du client</strong> montre le détail, à envoyer par WhatsApp.</p>
        <p>Pour les livraisons, une option de « Ma Société » imprime sur chaque <strong>bon de livraison</strong> l’ancien crédit, le montant du bon, le versement et le nouveau crédit. Les chèques des clients sont suivis par échéance.</p>

        <h2 id="stock">Gestion de stock quincaillerie, achats et fournisseurs</h2>
        <figure class="my-6 border border-zinc-200 bg-white shadow-xl shadow-zinc-900/10 rounded-xl">
            <img src="/images/droguerie/logiciel-quincaillerie-tableau-de-bord.webp" width="1440" height="900" loading="lazy" alt="Logiciel quincaillerie : tableau de bord avec ventes, impayés et produits en stock bas" class="w-full">
            <figcaption class="px-3 py-2 border-t border-zinc-200 text-xs text-zinc-600">Logiciel quincaillerie : ventes, impayés et stock bas sur un écran (données fictives).</figcaption>
        </figure>
        <ul>
            <li>importer votre catalogue depuis <strong>Excel</strong>, avec référence, code-barres, conditionnement et prix d’achat ;</li>
            <li>enregistrer le <strong>bon de commande</strong> ou le <strong>bon de livraison fournisseur</strong> : le stock et le prix d’achat se mettent à jour ;</li>
            <li>suivre ce que vous devez à chaque <strong>fournisseur</strong> ;</li>
            <li>faire l’<a href="{{ route('seo.inventaire') }}">inventaire</a> et voir les écarts par produit ;</li>
            <li>imprimer vos propres <a href="{{ route('seo.etiquette-code-barre') }}">étiquettes code-barres</a> pour les articles sans <a href="https://fr.wikipedia.org/wiki/Code_EAN" target="_blank" rel="noopener">code EAN</a> ;</li>
            <li>vendre aux revendeurs au <strong>prix de gros</strong> sur les bons de livraison et les factures.</li>
        </ul>

        <h2 id="demarrer">Démarrer en 5 étapes</h2>
        <ol class="list-decimal ps-6 mb-6 space-y-2">
            <li>Créez le compte et remplissez « Ma Société » (ICE, IF, RC, logo). Activez la caisse si elle n’apparaît pas.</li>
            <li>Importez vos produits depuis Excel, ou ajoutez d’abord les plus vendus.</li>
            <li>Entrez vos clients à crédit avec leur solde d’ouverture.</li>
            <li>Ouvrez la caisse et vendez : le stock suit.</li>
            <li>Le soir, faites la clôture et regardez qui doit encore payer.</li>
        </ol>

        <h2 id="references">Organiser des centaines de références</h2>
        <p>Vis, raccords, peintures, électricité : la difficulté d’une droguerie n’est pas de vendre, c’est de retrouver l’article et son prix. Quelques règles simples font gagner du temps chaque jour.</p>
        <div class="my-6 bg-white border border-zinc-200 rounded-lg overflow-x-auto">
            <table class="w-full text-[15px] leading-relaxed">
                <thead><tr class="border-b-2 border-zinc-200 text-zinc-900"><th class="px-5 py-3 text-left">Type d’article</th><th class="px-5 py-3 text-right">Unité à choisir</th><th class="px-5 py-3 text-left">Exemple de désignation</th></tr></thead>
                <tbody>
                    <tr class="border-b border-zinc-200"><td class="px-5 py-2 font-bold text-zinc-900">Pièces</td><td class="px-5 py-2 text-right">Unité</td><td class="px-5 py-2">Robinet d’arrêt 1/2 pouce</td></tr>
                    <tr class="border-b border-zinc-200"><td class="px-5 py-2 font-bold text-zinc-900">Vrac pesé</td><td class="px-5 py-2 text-right">Kilogramme</td><td class="px-5 py-2">Pointes 70 mm</td></tr>
                    <tr class="border-b border-zinc-200"><td class="px-5 py-2 font-bold text-zinc-900">Liquides</td><td class="px-5 py-2 text-right">Litre ou Unité</td><td class="px-5 py-2">Diluant cellulosique 1 L</td></tr>
                    <tr class="border-b border-zinc-200"><td class="px-5 py-2 font-bold text-zinc-900">Coupé à la demande</td><td class="px-5 py-2 text-right">Mètre Linéaire</td><td class="px-5 py-2">Câble 2 × 2,5 mm²</td></tr>
                    <tr class="border-b border-zinc-200"><td class="px-5 py-2 font-bold text-zinc-900">Surfaces</td><td class="px-5 py-2 text-right">Mètre Carré</td><td class="px-5 py-2">Verre clair 4 mm</td></tr>
                    <tr><td class="px-5 py-2 font-bold text-zinc-900">En rouleau</td><td class="px-5 py-2 text-right">Rouleau</td><td class="px-5 py-2">Grillage 1 m × 25 m</td></tr>
                </tbody>
            </table>
        </div>
        <ul>
            <li>Écrivez la désignation dans le même ordre : <strong>article, matière, taille</strong>. « Coude PVC 40 mm » se trouve en trois lettres.</li>
            <li>Donnez une <strong>référence</strong> courte par famille : PL pour la plomberie, EL pour l’électricité, PE pour la peinture.</li>
            <li>Notez le <strong>conditionnement</strong> (boîte de 100, carton de 12) pour commander juste.</li>
            <li>Fixez un <strong>seuil d’alerte</strong> sur les articles que le client n’accepte pas de ne pas trouver.</li>
        </ul>
        <h2 id="retours">Retours, prix de gros et gros clients</h2>
        <p>Un client rapporte un raccord de trop ou un pot non ouvert : sur un bon livré et pas encore facturé, le <strong>bon de retour</strong> remet l’article en stock et réduit ce qu’il doit. Pour les plombiers et les revendeurs, renseignez un <strong>prix de gros</strong> sur les produits, et fixez à ceux qui achètent à crédit un <strong>plafond</strong> : l’état des plafonds signale qui le dépasse.</p>
        <figure class="my-6 border border-zinc-200 bg-white shadow-xl shadow-zinc-900/10 rounded-xl">
            <img src="/images/droguerie/inventaire-stock-quincaillerie.webp" width="1000" height="756" loading="lazy" alt="Inventaire de stock d’une droguerie quincaillerie : quantité comptée et écart par article" class="w-full">
            <figcaption class="px-3 py-2 border-t border-zinc-200 text-xs text-zinc-600">Inventaire de stock en quincaillerie : compter un rayon et voir les écarts (données fictives).</figcaption>
        </figure>
        <h2 id="inventaire">Compter le magasin rayon par rayon</h2>
        <p>Personne ne ferme une droguerie pour compter. Choisissez une catégorie par jour, saisissez les quantités trouvées et validez : les produits non comptés ne changent pas. En quelques semaines, tout le stock a été vérifié, et la valeur des écarts montre où regarder : casse, erreur de saisie ou article servi sans être noté.</p>
        <h2 id="equipe">Laisser un vendeur au comptoir</h2>
        <p>Donnez-lui son propre compte et cochez ce qu’il peut faire : encaisser, annuler un ticket, clôturer, voir les prix d’achat. Vous gardez la marge pour vous et savez qui a fait chaque clôture.</p>

        <h2 id="prix">Le prix</h2>
        <p>La caisse est comprise dans le <strong>plan gratuit</strong> ({{ $free }} factures par mois, sans carte bancaire). <strong>Pro</strong> : {{ $pro }} par an, factures illimitées. <strong>Premium</strong> : {{ $premium }} par an, avec en plus les outils IA et chèques. À l’inscription, vous avez <strong>{{ $trial }} jours d’essai Premium</strong>. Détail sur la page <a href="{{ route('seo.tarifs') }}">tarifs</a>.</p>

        <h2 id="limites">Ce que la caisse ne fait pas</h2>
        <ul>
            <li>elle n’est pas reliée au terminal de paiement : le paiement par carte se saisit à l’écran ;</li>
            <li>elle ne commande pas l’ouverture d’un tiroir-caisse ;</li>
            <li>hors connexion, elle ne prend pas les chèques.</li>
        </ul>
        <p>Pour aller plus loin : <a href="{{ url('/blog/gestion-de-stock-quincaillerie-btp') }}">les règles d’un stock de quincaillerie bien tenu</a> et la page <a href="{{ route('seo.caisse') }}">logiciel de caisse gratuit</a>. Vous vendez surtout du fer ? Voir le <a href="{{ route('seo.marchand-fer') }}">logiciel marchand de fer</a>.</p>

        <div class="my-12 bg-zinc-900 text-white shadow-sm">
            <div class="p-7">
                <p class="!mb-2 ind-h text-xl leading-none text-white">Essayez avant de créer un compte</p>
                <p class="!mb-5 text-zinc-300">La démo contient des produits de droguerie fictifs : scannez, vendez, imprimez le ticket.</p>
                <div class="flex flex-wrap gap-3">
                    <a href="{{ route('demo.login') }}" rel="nofollow" class="ind-btn bg-[#ffcc00] !text-[#111] !no-underline">Ouvrir la démo</a>
                    <a href="{{ route('register') }}" class="ind-btn bg-white !text-[#111] !no-underline">Créer un compte gratuit</a>
                </div>
            </div>
        </div>

        <x-liens-metiers sauf="seo.pos-droguerie" />

        <h2 id="faq">Questions fréquentes</h2>
        @foreach ($faqs as [$q, $a])
            <h3>{{ $q }}</h3>
            <p>{{ $a }}</p>
        @endforeach
    </article>
</div>
@endcomponent
