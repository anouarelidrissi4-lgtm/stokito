{{-- SEO page (FR, Maroc), 2026-12-31 — « logiciel de caisse supérette » / « logiciel supermarché maroc » / « gestion épicerie ».
     Features checked in the code. Screenshots: fictitious data. No competitor names, no testimonial. --}}
@php
    $url = route('seo.superette');
    $free = \App\Support\Plans::FREE_INVOICES_PER_MONTH;
    $trial = \App\Support\Plans::TRIAL_DAYS;
    $pro = \App\Support\Plans::price('pro', 'annee', 'MAD');
    $premium = \App\Support\Plans::price('premium', 'annee', 'MAD');
    $faqs = [
        ['Quel matériel faut-il pour une caisse de supérette ?', 'Un PC, une tablette ou un téléphone avec internet, un lecteur de codes-barres USB ou Bluetooth, et une imprimante ticket 80 mm (ou 58 mm en Bluetooth sur Android) si vous imprimez les reçus.'],
        ['Peut-on remplacer le carnet de crédit ?', 'Oui. À la caisse, « Vente à crédit » enregistre la vente au nom du client. Vous voyez ce que chacun doit et vous enregistrez ses paiements. L’ancien montant du carnet se saisit dans « Solde d’ouverture ».'],
        ['La caisse marche-t-elle sans internet ?', 'Oui, Stokito a un mode caisse hors ligne : les ventes faites pendant la coupure sont envoyées quand la connexion revient.'],
        ['Peut-on brancher une balance ?', 'Non. Stokito ne se connecte pas à une balance et ne lit pas les étiquettes-poids.'],
        ['Stokito est-il gratuit ?', 'Le plan gratuit comprend les devis, les bons de livraison, le stock, la caisse et '.$free.' factures par mois, sans carte bancaire. Le plan Pro (factures illimitées) coûte '.$pro.' par an et le plan Premium '.$premium.' par an. L’inscription ouvre '.$trial.' jours d’essai Premium.'],
        ['Comment reprendre le carnet de crédit existant ?', 'Créez une fiche par client et saisissez dans « Solde d’ouverture » le montant qu’il doit déjà. Pour beaucoup de clients, importez un fichier Excel avec la colonne « Solde de départ ».'],
        ['Combien de temps faut-il pour démarrer ?', 'La caisse est utilisable dès que les premiers articles sont saisis ou importés. Commencez par les produits qui se vendent tous les jours et complétez au fil des livraisons.'],
        ['Un caissier peut-il voir mes prix d’achat ?', 'Seulement si vous cochez ce droit sur son compte. Les droits d’encaisser, d’annuler un ticket et de clôturer se règlent aussi un par un.'],
    ];
    $jsonLd = json_encode(['@context' => 'https://schema.org', '@graph' => [
        ['@type' => 'SoftwareApplication', '@id' => 'https://stokito.com/#software', 'publisher' => ['@type' => 'Organization', '@id' => 'https://stokito.com/#org', 'name' => 'Stokito', 'url' => 'https://stokito.com/'], 'name' => 'Stokito', 'applicationCategory' => 'BusinessApplication', 'operatingSystem' => 'Web, Windows, macOS, Android, iOS',
         'url' => url('/'), 'description' => 'Logiciel de caisse et de stock pour supérette : code-barres, vente à crédit, clôture de caisse, alertes de stock.',
         'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'MAD']],
        ['@type' => 'BreadcrumbList', 'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => url('/')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Logiciel de caisse supérette', 'item' => $url],
        ]],
        ['@type' => 'FAQPage', 'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faqs)],
        ['@type' => 'WebPage', '@id' => $url.'#page', 'url' => $url, 'inLanguage' => 'fr-MA', 'dateModified' => '2027-01-01',
         'about' => ['@type' => 'Thing', 'name' => 'Logiciel de caisse pour supérette'],
         'primaryImageOfPage' => ['@type' => 'ImageObject', 'url' => 'https://stokito.com/images/superette/logiciel-caisse-superette-maroc.webp', 'caption' => 'Logiciel de caisse supérette au Maroc : produits d’alimentation et ticket en dirhams dans Stokito']],
    ]], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
@endphp
@component('layouts.public', [
    'title' => 'Logiciel de caisse supérette Maroc : stock, crédit | Stokito',
    'description' => 'Logiciel de caisse supérette au Maroc : scan code-barres, carnet de crédit des clients, stock, inventaire et clôture de caisse. Essai gratuit.',
    'canonical' => $url,
    'ogImageAlt' => 'Logiciel de caisse supérette au Maroc : produits d’alimentation et ticket en dirhams dans Stokito',
    'jsonLd' => $jsonLd,
    'ogImage' => 'https://stokito.com/images/superette/logiciel-caisse-superette-maroc.webp',
])
<div>
    <section class="bg-zinc-900 text-white">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 pt-10 pb-14 grid lg:grid-cols-2 gap-10 items-center">
            <div>
                <nav aria-label="Fil d’Ariane" class="ind-mono text-xs text-zinc-400">
                    <a href="{{ url('/') }}" class="hover:text-zinc-900">Accueil</a> <span aria-hidden="true">/</span> <span class="text-[#d6d6d6]">Logiciel de caisse supérette</span>
                </nav>
                <p class="mt-8 ind-mono text-xs text-amber-300">MAROC · MIS À JOUR {{ \Illuminate\Support\Str::upper(now()->translatedFormat('F Y')) }}</p>
                <h1 class="mt-3 ind-h text-5xl sm:text-6xl leading-[0.92]">Logiciel de caisse pour <span class="text-amber-300">supérette</span> au Maroc</h1>
                <p class="mt-5 text-lg text-zinc-300 leading-relaxed">La file au comptoir, les voisins qui paient à la fin du mois, le rayon vide qu’on découvre trop tard. Stokito encaisse au code-barres, tient le carnet et le stock.</p>
                <div class="mt-7 flex flex-wrap gap-3">
                    <a href="{{ route('register') }}" class="ind-btn bg-[#ffcc00] text-zinc-900">Créer un compte gratuit</a>
                    <a href="{{ route('demo.login') }}" rel="nofollow" class="ind-btn bg-white text-zinc-900">Essayer la démo</a>
                </div>
                <p class="mt-4 ind-mono text-xs text-zinc-400">Sans carte bancaire · PC, tablette et téléphone · sans installation</p>
            </div>
            <figure class="border border-amber-300 bg-white shadow-sm rounded-lg">
                <div class="h-8 flex items-center px-3 border-b border-zinc-200 bg-zinc-50 ind-mono text-[11px] text-zinc-500">stokito.com/caisse</div>
                <img src="/images/superette/logiciel-caisse-superette-maroc.webp" width="1000" height="825" alt="Logiciel de caisse supérette au Maroc : produits d’alimentation et ticket en dirhams dans Stokito" class="w-full">
                <figcaption class="px-3 py-2 border-t border-zinc-200 text-xs text-zinc-600">Logiciel de caisse supérette : l’écran de vente (données fictives).</figcaption>
            </figure>
        </div>
    </section>

    <article class="max-w-3xl mx-auto px-4 sm:px-6 py-12 text-[17px] leading-[1.85] text-zinc-700 [&_h2]:font-['Inter','Tajawal',sans-serif] [&_h2]:font-bold ]:tracking-tight [&_h2]:text-zinc-900 [&_h2]:text-2xl sm:[&_h2]:text-3xl [&_h2]:leading-tight [&_h2]:mt-16 [&_h2]:mb-5 [&_h2]:pt-4 [&_h2]:border-t [&_h2]:border-zinc-200 [&_h2]:scroll-mt-24 [&_h3]:text-xl [&_h3]:font-bold [&_h3]:text-zinc-900 [&_h3]:mt-8 [&_h3]:mb-2 [&_p]:mb-5 [&_strong]:text-zinc-900 [&_ul]:list-disc [&_ul]:ps-6 [&_ul]:mb-6 [&_ul]:space-y-2 [&_a]:font-semibold [&_a]:text-zinc-900 [&_a]:underline [&_a]:decoration-[#ffcc00] [&_a]:decoration-2 [&_a]:underline-offset-4">

        <p>Un <strong>logiciel de caisse pour supérette</strong> ou épicerie doit encaisser en quelques secondes et ne rien oublier : ni un crédit, ni un produit qui manque. Stokito est un logiciel en ligne, en dirhams, sans installation.</p>

        <h2 id="caisse">Une caisse de supérette pour encaisser vite</h2>
        <ul>
            <li>le <strong>lecteur de codes-barres</strong> ou la caméra de l’appareil ajoute l’article au ticket ;</li>
            <li>boutons de billets et <strong>rendu de monnaie</strong> calculé ;</li>
            <li>un client a oublié quelque chose ? La vente passe <strong>en attente</strong> ;</li>
            <li><strong>Vérifier un prix</strong> sans ouvrir de vente ;</li>
            <li>ticket 80 mm (ou 58 mm en Bluetooth sur Android), et <a href="{{ route('seo.caisse-hors-ligne') }}">vente sans internet</a> ;</li>
            <li>le soir, la <strong>clôture de caisse (Z)</strong> donne le total par mode de paiement.</li>
        </ul>

        <h2 id="carnet">Le carnet de crédit, sans le cahier</h2>
        <p>À la caisse, « <strong>Vente à crédit</strong> » enregistre la vente au nom du client. Vous voyez ce que chacun doit, vous encaissez ses paiements, et rien ne se perd avec une page arrachée. Pour commencer, saisissez l’ancien montant du carnet dans le champ <strong>« Solde d’ouverture »</strong> de sa fiche.</p>
        <figure class="my-6 border border-zinc-200 bg-white shadow-xl shadow-zinc-900/10 rounded-xl">
            <img src="/images/superette/caisse-superette-vente-a-credit.webp" width="1000" height="540" loading="lazy" alt="Caisse de supérette : vente à crédit au nom du client, à la place du carnet" class="w-full">
            <figcaption class="px-3 py-2 border-t border-zinc-200 text-xs text-zinc-600">La vente à crédit à la caisse de la supérette, à la place du carnet (données fictives).</figcaption>
        </figure>

        <h2 id="stock">Gestion de stock et équipe</h2>
        <ul>
            <li>importer les produits depuis <strong>Excel</strong>, avec leurs codes-barres ;</li>
            <li>liste des produits en <strong>stock bas</strong> et <a href="{{ route('seo.inventaire') }}">inventaire</a> ;</li>
            <li>bons de commande et suivi de ce que vous devez aux <strong>fournisseurs</strong> ;</li>
            <li>un compte par <strong>caissier</strong>, avec ses droits ;</li>
            <li>plusieurs <strong>magasins</strong> avec un stock séparé (plans Pro et Premium).</li>
        </ul>

        <h2 id="materiel">Le matériel d’une caisse de supérette</h2>
        <p>Vous pouvez commencer avec ce que vous avez déjà. Le reste s’ajoute quand le besoin se fait sentir.</p>
        <div class="my-6 bg-white border border-zinc-200 rounded-lg overflow-x-auto">
            <table class="w-full text-[15px] leading-relaxed">
                <thead><tr class="border-b-2 border-zinc-200 text-zinc-900"><th class="px-5 py-3 text-left">Matériel</th><th class="px-5 py-3 text-left">À quoi il sert</th></tr></thead>
                <tbody>
                    <tr class="border-b border-zinc-200"><td class="px-5 py-2 font-bold text-zinc-900">Ordinateur, tablette ou téléphone (nécessaire)</td><td class="px-5 py-2">Ouvrir la caisse dans le navigateur</td></tr>
                    <tr class="border-b border-zinc-200"><td class="px-5 py-2 font-bold text-zinc-900">Lecteur de codes-barres USB ou Bluetooth (conseillé)</td><td class="px-5 py-2">Passer les articles sans les chercher</td></tr>
                    <tr class="border-b border-zinc-200"><td class="px-5 py-2 font-bold text-zinc-900">Imprimante ticket 80 mm (au choix)</td><td class="px-5 py-2">Remettre un reçu au client</td></tr>
                    <tr><td class="px-5 py-2 font-bold text-zinc-900">Imprimante 58 mm Bluetooth (au choix)</td><td class="px-5 py-2">Un reçu depuis une tablette ou un téléphone Android</td></tr>
                </tbody>
            </table>
        </div>
        <p>Le lecteur USB fonctionne comme un clavier : on le branche et on scanne le <a href="https://fr.wikipedia.org/wiki/Code_EAN" target="_blank" rel="noopener">code EAN</a> de l’emballage. Sur un téléphone, la <strong>caméra</strong> peut aussi lire le code-barres pour dépanner.</p>
        <h2 id="demarrer">Mettre sa supérette dans le logiciel</h2>
        <p>Le plus long, dans une supérette, ce sont les centaines de petits articles. Ne cherchez pas à tout saisir le premier jour.</p>
        <ol class="list-decimal ps-6 mb-6 space-y-2">
            <li><strong>Créez le compte</strong> et remplissez « Ma Société » : nom, adresse, identifiants. Ils s’impriment sur les tickets et les factures.</li>
            <li><strong>Préparez un fichier Excel</strong> avec les colonnes Référence, Code-barres, Désignation, Catégorie, Prix d’achat, Prix de vente TTC, Stock et Seuil d’alerte, puis importez-le.</li>
            <li><strong>Commencez par ce qui tourne</strong> : huile, sucre, thé, farine, lait, eau. Le reste s’ajoute au fil des livraisons.</li>
            <li><strong>Reprenez le carnet</strong> : un client par fiche, avec ce qu’il doit dans « Solde d’ouverture ».</li>
            <li><strong>Faites une première journée</strong> à côté de votre ancienne méthode et comparez le soir.</li>
        </ol>
        <p>Si vous importez à nouveau le fichier, les articles qui portent la <strong>même référence</strong> sont mis à jour au lieu d’être créés deux fois.</p>
        <h2 id="journee">Une journée de caisse</h2>
        <h3>Le matin : ce qu’il faut commander</h3>
        <p>La liste des <strong>stocks bas</strong> montre les articles passés sous leur seuil. Préparez un bon de commande par fournisseur. À la réception, le stock monte et le prix d’achat est mis à jour, ce qui permet de repérer une hausse avant de vendre à perte.</p>
        <h3>Dans la journée : servir sans bloquer la file</h3>
        <p>Un client part chercher sa monnaie ? Mettez son ticket en attente. Un voisin demande « c’est combien ? » : « Vérifier un prix » répond sans ouvrir de vente. Si la connexion tombe, la caisse continue en mode hors ligne, après avoir été ouverte une première fois avec internet, pour les ventes en espèces, par carte ou à crédit.</p>
        <h3>Le soir : la clôture</h3>
        <p>La <strong>clôture Z</strong> additionne les ventes du jour, les annulations, la TVA par taux et le total par mode de paiement. Comptez le tiroir et comparez avec le total en espèces : un écart se voit le jour même, pas à la fin du mois.</p>
        <h2 id="equipe">Quand un employé tient la caisse</h2>
        <p>Chaque personne a son compte, et vous cochez ce qu’elle a le droit de faire : encaisser, annuler un ticket, faire la clôture, voir les prix d’achat. Un caissier peut donc vendre toute la journée sans voir votre marge ni effacer une vente.</p>
        <figure class="my-6 border border-zinc-200 bg-white shadow-xl shadow-zinc-900/10 rounded-xl">
            <img src="/images/superette/inventaire-stock-superette.webp" width="1000" height="756" loading="lazy" alt="Inventaire de stock d’une supérette : stock système, quantité comptée et écart par produit" class="w-full">
            <figcaption class="px-3 py-2 border-t border-zinc-200 text-xs text-zinc-600">Inventaire de stock d’une supérette : le logiciel et le comptage côte à côte (données fictives).</figcaption>
        </figure>
        <h2 id="inventaire">Inventaire de stock sans fermer la supérette</h2>
        <p>Comptez un rayon à la fois : filtrez par catégorie et saisissez les quantités trouvées. Les produits laissés vides ne changent pas, et la saisie est gardée en brouillon si vous êtes interrompu. Avant de valider, vous voyez les écarts et leur valeur.</p>

        <h2 id="prix">Le prix</h2>
        <p>Le <strong>plan gratuit</strong> comprend les devis, les bons de livraison, le stock, la caisse et {{ $free }} factures par mois, sans carte bancaire. <strong>Pro</strong> : {{ $pro }} par an, factures illimitées. <strong>Premium</strong> : {{ $premium }} par an, avec en plus les outils IA et chèques. À l’inscription, vous avez <strong>{{ $trial }} jours d’essai Premium</strong>. Détail sur la page <a href="{{ route('seo.tarifs') }}">tarifs</a>.</p>

        <h2 id="limites">Ce que Stokito ne fait pas</h2>
        <ul>
            <li>il ne se connecte pas à une balance et ne lit pas les étiquettes-poids ;</li>
            <li>il n’a pas de carte de fidélité ni de promotions automatiques (3 pour 2) ;</li>
            <li>il ne suit pas les dates de péremption.</li>
        </ul>
        <p>Les règles sanitaires des produits alimentaires au Maroc sont publiées par l’<a href="https://www.onssa.gov.ma" target="_blank" rel="noopener">ONSSA</a>.</p>
        <p>Vous vendez aussi des produits de soin ? Voir le <a href="{{ route('seo.parapharmacie') }}">logiciel parapharmacie</a>.</p>

        <div class="my-12 bg-zinc-900 text-white shadow-sm">
            <div class="p-7">
                <p class="!mb-2 ind-h text-xl leading-none text-white">Essayez avant de créer un compte</p>
                <p class="!mb-5 text-zinc-300">La démo permet d’essayer la caisse, le stock et les factures avec des données fictives.</p>
                <div class="flex flex-wrap gap-3">
                    <a href="{{ route('demo.login') }}" rel="nofollow" class="ind-btn bg-[#ffcc00] !text-[#111] !no-underline">Ouvrir la démo</a>
                    <a href="{{ route('register') }}" class="ind-btn bg-white !text-[#111] !no-underline">Créer un compte gratuit</a>
                </div>
            </div>
        </div>

        <x-liens-metiers sauf="seo.superette" />

        <h2 id="faq">Questions fréquentes</h2>
        @foreach ($faqs as [$q, $a])
            <h3>{{ $q }}</h3>
            <p>{{ $a }}</p>
        @endforeach
    </article>
</div>
@endcomponent
