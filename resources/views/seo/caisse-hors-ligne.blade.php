{{-- SEO page (FR), 2026-12-26 — « logiciel de caisse sans internet / hors ligne ». Describes only what
     public/js/caisse-hors-ligne.js and App\Support\CaisseHorsLigne really do. Stokito is NOT NF525-certified: say so. --}}
@php
    $url = route('seo.caisse-hors-ligne');
    $faqs = [
        ['La caisse Stokito fonctionne-t-elle sans internet ?', 'Oui. Une fois la caisse hors ligne ouverte sur l’appareil avec internet, elle continue sans connexion : ventes en espèces, par carte ou à crédit, et devis. Tout est envoyé au retour de la connexion.'],
        ['Faut-il installer un logiciel sur le PC ?', 'Non. La caisse s’ouvre dans le navigateur d’un ordinateur, d’une tablette ou d’un téléphone. Vous pouvez aussi installer Stokito comme application depuis le navigateur.'],
        ['Que se passe-t-il au retour de la connexion ?', 'Les opérations en attente partent automatiquement. Chaque vente payée devient un ticket numéroté, chaque vente à crédit un bon de livraison et chaque devis un devis en brouillon. La même opération envoyée deux fois n’est enregistrée qu’une fois.'],
        ['Peut-on perdre des ventes ?', 'Les opérations non envoyées sont gardées dans le navigateur de l’appareil. Si vous effacez les données du navigateur, ou perdez l’appareil, avant l’envoi, elles sont perdues. Envoyez-les dès que la connexion revient.'],
        ['Peut-on faire une facture sans internet ?', 'Non. Les factures, les achats, l’inventaire et les rapports demandent une connexion.'],
        ['Est-ce gratuit ?', 'Oui. La caisse, hors ligne comprise, fait partie du plan gratuit de Stokito.'],
    ];
    $jsonLd = json_encode(['@context' => 'https://schema.org', '@graph' => [
        ['@type' => 'SoftwareApplication', '@id' => 'https://stokito.com/#software', 'name' => 'Stokito', 'applicationCategory' => 'BusinessApplication', 'operatingSystem' => 'Web, Windows, macOS, Android, iOS',
         'url' => url('/'), 'publisher' => ['@type' => 'Organization', '@id' => 'https://stokito.com/#org', 'name' => 'Stokito', 'url' => 'https://stokito.com/'], 'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'EUR']],
        ['@type' => 'BreadcrumbList', 'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => url('/')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Logiciel de caisse gratuit', 'item' => route('seo.caisse')],
            ['@type' => 'ListItem', 'position' => 3, 'name' => 'Caisse sans internet', 'item' => $url],
        ]],
        ['@type' => 'FAQPage', 'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faqs)],
    ]], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $link = 'underline decoration-amber-400 decoration-2 underline-offset-4';
@endphp
@component('layouts.public', [
    'title' => 'Logiciel de caisse sans internet (hors ligne), gratuit | Stokito',
    'description' => 'Logiciel de caisse sans internet : vendez et faites des devis hors ligne, tout est envoyé au retour de la connexion. Gratuit, sans installation.',
    'canonical' => $url,
    'jsonLd' => $jsonLd,
])
<div>
    <section class="bg-zinc-900 text-white">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 pt-10 pb-14 grid lg:grid-cols-2 gap-10 items-center">
            <div>
                <nav aria-label="Fil d’Ariane" class="ind-mono text-xs text-zinc-400">
                    <a href="{{ url('/') }}">Accueil</a> <span aria-hidden="true">/</span> <a href="{{ route('seo.caisse') }}">Logiciel de caisse gratuit</a> <span aria-hidden="true">/</span> <span class="text-[#d6d6d6]">Sans internet</span>
                </nav>
                <h1 class="mt-8 ind-h text-4xl sm:text-5xl leading-tight">Logiciel de caisse <span class="text-amber-300">sans internet</span> : vendre hors ligne</h1>
                <p class="mt-5 text-lg text-zinc-300 leading-relaxed">La connexion coupe, le client attend. La caisse hors ligne de Stokito continue à encaisser et à faire des devis, puis envoie tout dès que le réseau revient.</p>
                <div class="mt-7 flex flex-wrap gap-3">
                    <a href="{{ route('register') }}" class="ind-btn bg-[#ffcc00] text-zinc-900">Créer un compte gratuit</a>
                    <a href="{{ route('demo.login') }}" class="ind-btn bg-white text-zinc-900">Essayer la démo</a>
                </div>
                <p class="mt-4 ind-mono text-xs text-zinc-400">Sans carte bancaire · PC, tablette et téléphone · sans installation</p>
            </div>
            <figure class="border border-amber-300 bg-white shadow-sm rounded-lg overflow-hidden">
                <img src="/images/screens/screen-caisse-hors-ligne.webp?v=20261226" width="1200" height="800" alt="Caisse hors ligne Stokito sans connexion internet : produits avec stock, ticket en cours et boutons Encaisser, Vente à crédit et Faire un devis" class="w-full">
                <figcaption class="px-3 py-2 border-t border-zinc-200 text-xs text-zinc-600">La caisse hors ligne (données fictives).</figcaption>
            </figure>
        </div>
    </section>

    <article class="max-w-3xl mx-auto px-4 sm:px-6 py-12 text-[17px] leading-[1.85] text-zinc-700 [&_h2]:font-bold [&_h2]:text-zinc-900 [&_h2]:text-2xl sm:[&_h2]:text-3xl [&_h2]:leading-tight [&_h2]:mt-14 [&_h2]:mb-5 [&_h3]:text-xl [&_h3]:font-bold [&_h3]:text-zinc-900 [&_h3]:mt-8 [&_h3]:mb-2 [&_p]:mb-5 [&_strong]:text-zinc-900 [&_ul]:list-disc [&_ul]:ps-6 [&_ul]:mb-5 [&_ol]:list-decimal [&_ol]:ps-6 [&_ol]:mb-5">
        <p>Un <strong>logiciel de caisse sans internet</strong> garde les ventes sur l’appareil quand le réseau tombe. Celui de Stokito est un logiciel en ligne avec un <strong>mode hors ligne</strong> pour le comptoir : vous n’arrêtez pas de vendre, et vos données rejoignent ensuite votre compte.</p>

        <h2>Comment préparer la caisse hors ligne</h2>
        <ol>
            <li>Activez la caisse dans « Ma Société ».</li>
            <li><strong>Avec internet</strong>, ouvrez la caisse puis touchez « Mode hors ligne » : les produits, les prix, le stock et les clients sont copiés sur l’appareil.</li>
            <li>Sans connexion, la page Caisse ouvre la caisse hors ligne sur ce même appareil et ce même navigateur.</li>
        </ol>

        <h2>Ce qui fonctionne sans connexion</h2>
        <ul>
            <li>Chercher un produit ou <strong>scanner son code-barres</strong>, voir son prix et son stock.</li>
            <li>Encaisser en <strong>espèces</strong> ou par <strong>carte</strong>, avec le rendu de monnaie.</li>
            <li><strong>Vente à crédit</strong> au nom d’un client, avec un acompte si besoin.</li>
            <li>Faire un <strong>devis</strong> pour un client.</li>
            <li>Consulter la liste des clients et leur téléphone.</li>
            <li>Imprimer un ticket ou un devis provisoire.</li>
            <li>Voir le total du jour sur l’appareil.</li>
        </ul>

        <h2>Ce qui se passe au retour du réseau</h2>
        <p>Pendant la coupure, chaque opération porte un numéro provisoire. Quand la connexion revient, elle est envoyée et reçoit son numéro définitif :</p>
        <ul>
            <li>une vente payée devient un <strong>ticket</strong> numéroté et signé, avec la date réelle de la vente, et sort du stock ;</li>
            <li>une vente à crédit devient un <strong>bon de livraison</strong> au nom du client, qui reste à payer ;</li>
            <li>un devis devient un <a href="{{ route('seo.modele-devis') }}" class="{{ $link }}">devis</a> en brouillon, sans toucher au stock.</li>
        </ul>
        <p>Si la session a expiré, reconnectez-vous : les opérations restent sur l’appareil en attendant.</p>

        <h2>Les limites à connaître</h2>
        <ul>
            <li><strong>Pas de factures</strong>, d’achats, d’inventaire ni de rapports sans internet.</li>
            <li>Pas de paiement par chèque, ni de nouveau client ou produit pendant la coupure.</li>
            <li>Deux appareils hors ligne ne se voient pas : le stock affiché est celui de la dernière connexion, moins les ventes de l’appareil.</li>
            <li>N’effacez pas les données du navigateur tant que des ventes attendent l’envoi.</li>
            <li>La caisse Stokito n’est <strong>pas certifiée NF525</strong>. En France, lisez <a href="{{ route('seo.caisse') }}#loi" class="{{ $link }}">qui doit utiliser un logiciel certifié ou attesté</a>.</li>
        </ul>

        <h2>Questions fréquentes</h2>
        @foreach ($faqs as [$q, $a])
            <h3>{{ $q }}</h3>
            <p>{{ $a }}</p>
        @endforeach
        <p>À lire : <a href="{{ route('blog.show', 'coupure-internet-magasin-continuer-a-vendre') }}" class="{{ $link }}">coupure d’internet au magasin, comment continuer à vendre</a>.</p>
        <p>Voir aussi : <a href="{{ route('seo.caisse') }}" class="{{ $link }}">logiciel de caisse gratuit</a> et <a href="{{ route('seo.logiciel-gratuit') }}" class="{{ $link }}">logiciel de gestion de stock gratuit</a>.</p>
    </article>
</div>
@endcomponent
