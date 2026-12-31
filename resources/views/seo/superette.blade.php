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
    ]], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
@endphp
@component('layouts.public', [
    'title' => 'Logiciel de caisse supérette au Maroc : stock, crédit | Stokito',
    'description' => 'Logiciel de caisse pour supérette au Maroc : code-barres, vente à crédit à la place du carnet, stock, clôture de caisse. Essai gratuit.',
    'canonical' => $url,
    'jsonLd' => $jsonLd,
    'ogImage' => 'https://stokito.com/images/superette/caisse-superette.webp',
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
                <img src="/images/superette/caisse-superette.webp" width="1000" height="825" alt="Caisse de supérette dans Stokito : produits d’alimentation et ticket en cours avec total en dirhams" class="w-full">
                <figcaption class="px-3 py-2 border-t border-zinc-200 text-xs text-zinc-600">La caisse d’une supérette (données fictives).</figcaption>
            </figure>
        </div>
    </section>

    <article class="max-w-3xl mx-auto px-4 sm:px-6 py-12 text-[17px] leading-[1.85] text-zinc-700 [&_h2]:font-['Inter','Tajawal',sans-serif] [&_h2]:font-bold ]:tracking-tight [&_h2]:text-zinc-900 [&_h2]:text-2xl sm:[&_h2]:text-3xl [&_h2]:leading-tight [&_h2]:mt-16 [&_h2]:mb-5 [&_h2]:pt-4 [&_h2]:border-t [&_h2]:border-zinc-200 [&_h2]:scroll-mt-24 [&_h3]:text-xl [&_h3]:font-bold [&_h3]:text-zinc-900 [&_h3]:mt-8 [&_h3]:mb-2 [&_p]:mb-5 [&_strong]:text-zinc-900 [&_ul]:list-disc [&_ul]:ps-6 [&_ul]:mb-6 [&_ul]:space-y-2 [&_a]:font-semibold [&_a]:text-zinc-900 [&_a]:underline [&_a]:decoration-[#ffcc00] [&_a]:decoration-2 [&_a]:underline-offset-4">

        <p>Un <strong>logiciel de caisse pour supérette</strong> ou épicerie doit encaisser en quelques secondes et ne rien oublier : ni un crédit, ni un produit qui manque. Stokito est un logiciel en ligne, en dirhams, sans installation.</p>

        <h2 id="caisse">Encaisser vite</h2>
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
            <img src="/images/superette/vente-a-credit.webp" width="1000" height="540" loading="lazy" alt="Vente à crédit à la caisse de Stokito : choix du client et montant qu’il doit" class="w-full">
            <figcaption class="px-3 py-2 border-t border-zinc-200 text-xs text-zinc-600">La vente à crédit, à la place du carnet (données fictives).</figcaption>
        </figure>

        <h2 id="stock">Le stock et l’équipe</h2>
        <ul>
            <li>importer les produits depuis <strong>Excel</strong>, avec leurs codes-barres ;</li>
            <li>liste des produits en <strong>stock bas</strong> et <a href="{{ route('seo.inventaire') }}">inventaire</a> ;</li>
            <li>bons de commande et suivi de ce que vous devez aux <strong>fournisseurs</strong> ;</li>
            <li>un compte par <strong>caissier</strong>, avec ses droits ;</li>
            <li>plusieurs <strong>magasins</strong> avec un stock séparé (plans Pro et Premium).</li>
        </ul>

        <h2 id="prix">Le prix</h2>
        <p>Le <strong>plan gratuit</strong> comprend les devis, les bons de livraison, le stock, la caisse et {{ $free }} factures par mois, sans carte bancaire. <strong>Pro</strong> : {{ $pro }} par an, factures illimitées. <strong>Premium</strong> : {{ $premium }} par an, avec en plus les outils IA et chèques. À l’inscription, vous avez <strong>{{ $trial }} jours d’essai Premium</strong>. Détail sur la page <a href="{{ route('seo.tarifs') }}">tarifs</a>.</p>

        <h2 id="limites">Ce que Stokito ne fait pas</h2>
        <ul>
            <li>il ne se connecte pas à une balance et ne lit pas les étiquettes-poids ;</li>
            <li>il n’a pas de carte de fidélité ni de promotions automatiques (3 pour 2) ;</li>
            <li>il ne suit pas les dates de péremption.</li>
        </ul>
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

        <h2 id="faq">Questions fréquentes</h2>
        @foreach ($faqs as [$q, $a])
            <h3>{{ $q }}</h3>
            <p>{{ $a }}</p>
        @endforeach
    </article>
</div>
@endcomponent
