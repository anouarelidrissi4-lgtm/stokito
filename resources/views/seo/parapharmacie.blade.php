{{-- SEO page (FR, Maroc), 2026-12-31 — « logiciel parapharmacie » / « caisse parapharmacie maroc » / « gestion de stock parapharmacie ».
     Features checked in the code. Screenshots: fictitious data. No competitor names, no testimonial. --}}
@php
    $url = route('seo.parapharmacie');
    $free = \App\Support\Plans::FREE_INVOICES_PER_MONTH;
    $trial = \App\Support\Plans::TRIAL_DAYS;
    $pro = \App\Support\Plans::price('pro', 'annee', 'MAD');
    $premium = \App\Support\Plans::price('premium', 'annee', 'MAD');
    $marges = [['60 DH', '78 DH', '18 DH', '23,1 %', '30 %'], ['60 DH', '84 DH', '24 DH', '28,6 %', '40 %'], ['60 DH', '90 DH', '30 DH', '33,3 %', '50 %'], ['60 DH', '96 DH', '36 DH', '37,5 %', '60 %']];
    $faqs = [
        ['Quel matériel faut-il pour une caisse de parapharmacie ?', 'Un PC, une tablette ou un téléphone avec internet, un lecteur de codes-barres USB ou Bluetooth, et une imprimante ticket 80 mm (ou 58 mm en Bluetooth sur Android) si vous imprimez les reçus.'],
        ['Peut-on imprimer des étiquettes code-barres ?', 'Oui. Stokito prépare des planches d’étiquettes A4 avec les codes-barres de vos produits.'],
        ['Stokito suit-il les dates de péremption ?', 'Non. Stokito ne gère ni les dates de péremption ni les numéros de lot.'],
        ['Est-ce un logiciel de pharmacie ?', 'Non. Il convient à une parapharmacie. Il ne gère pas les ordonnances, les mutuelles ni l’AMO d’une officine.'],
        ['Stokito est-il gratuit ?', 'Le plan gratuit comprend les devis, les bons de livraison, le stock, la caisse et '.$free.' factures par mois, sans carte bancaire. Le plan Pro (factures illimitées) coûte '.$pro.' par an et le plan Premium '.$premium.' par an. L’inscription ouvre '.$trial.' jours d’essai Premium.'],
        ['Peut-on importer un catalogue depuis Excel ?', 'Oui : référence, code-barres, désignation, catégorie, marque, fournisseur, prix d’achat, prix de vente, stock et seuil d’alerte. Les fichiers .xlsx, .ods et .csv sont acceptés.'],
        ['Comment fixer le seuil d’alerte d’un produit ?', 'Comptez ce que vous vendez pendant le délai de livraison du fournisseur et ajoutez une petite réserve. Le produit apparaît en stock bas quand il atteint ce seuil.'],
        ['Que faire d’un article sans code-barres ?', 'Retrouvez-le par son nom ou sa référence à la caisse, ou imprimez vos propres étiquettes sur une planche A4.'],
    ];
    $jsonLd = json_encode(['@context' => 'https://schema.org', '@graph' => [
        ['@type' => 'SoftwareApplication', '@id' => 'https://stokito.com/#software', 'publisher' => ['@type' => 'Organization', '@id' => 'https://stokito.com/#org', 'name' => 'Stokito', 'url' => 'https://stokito.com/'], 'name' => 'Stokito', 'applicationCategory' => 'BusinessApplication', 'operatingSystem' => 'Web, Windows, macOS, Android, iOS',
         'url' => url('/'), 'description' => 'Logiciel de caisse et de stock pour parapharmacie : code-barres, marques, alertes de stock, fournisseurs et factures.',
         'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'MAD']],
        ['@type' => 'BreadcrumbList', 'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => url('/')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Logiciel parapharmacie', 'item' => $url],
        ]],
        ['@type' => 'FAQPage', 'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faqs)],
        ['@type' => 'WebPage', '@id' => $url.'#page', 'url' => $url, 'inLanguage' => 'fr-MA', 'dateModified' => '2027-01-01',
         'about' => ['@type' => 'Thing', 'name' => 'Logiciel de caisse et de stock pour parapharmacie'],
         'primaryImageOfPage' => ['@type' => 'ImageObject', 'url' => 'https://stokito.com/images/para/logiciel-caisse-parapharmacie-maroc.webp', 'caption' => 'Logiciel parapharmacie au Maroc : caisse avec produits de soin et ticket en dirhams']],
    ]], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
@endphp
@component('layouts.public', [
    'title' => 'Logiciel parapharmacie au Maroc : caisse et stock | Stokito',
    'description' => 'Logiciel parapharmacie au Maroc : caisse code-barres, stock par marque, étiquettes, alertes de réassort, fournisseurs et factures. Essai gratuit.',
    'canonical' => $url,
    'ogImageAlt' => 'Logiciel parapharmacie au Maroc : caisse avec produits de soin et ticket en dirhams',
    'jsonLd' => $jsonLd,
    'ogImage' => 'https://stokito.com/images/para/logiciel-caisse-parapharmacie-maroc.webp',
])
<div>
    <section class="bg-zinc-900 text-white">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 pt-10 pb-14 grid lg:grid-cols-2 gap-10 items-center">
            <div>
                <nav aria-label="Fil d’Ariane" class="ind-mono text-xs text-zinc-400">
                    <a href="{{ url('/') }}" class="hover:text-zinc-900">Accueil</a> <span aria-hidden="true">/</span> <span class="text-[#d6d6d6]">Logiciel parapharmacie</span>
                </nav>
                <p class="mt-8 ind-mono text-xs text-amber-300">MAROC · MIS À JOUR {{ \Illuminate\Support\Str::upper(now()->translatedFormat('F Y')) }}</p>
                <h1 class="mt-3 ind-h text-5xl sm:text-6xl leading-[0.92]">Logiciel pour <span class="text-amber-300">parapharmacie</span> au Maroc</h1>
                <p class="mt-5 text-lg text-zinc-300 leading-relaxed">Des centaines de références, des marques, des petits prix qui changent. Stokito encaisse au code-barres, tient le stock et vous montre ce qu’il faut recommander.</p>
                <div class="mt-7 flex flex-wrap gap-3">
                    <a href="{{ route('register') }}" class="ind-btn bg-[#ffcc00] text-zinc-900">Créer un compte gratuit</a>
                    <a href="{{ route('demo.login') }}" rel="nofollow" class="ind-btn bg-white text-zinc-900">Essayer la démo</a>
                </div>
                <p class="mt-4 ind-mono text-xs text-zinc-400">Sans carte bancaire · PC, tablette et téléphone · sans installation</p>
            </div>
            <figure class="border border-amber-300 bg-white shadow-sm rounded-lg">
                <div class="h-8 flex items-center px-3 border-b border-zinc-200 bg-zinc-50 ind-mono text-[11px] text-zinc-500">stokito.com/caisse</div>
                <img src="/images/para/logiciel-caisse-parapharmacie-maroc.webp" width="1000" height="825" alt="Logiciel parapharmacie au Maroc : caisse avec produits de soin et ticket en dirhams" class="w-full">
                <figcaption class="px-3 py-2 border-t border-zinc-200 text-xs text-zinc-600">Logiciel parapharmacie : la caisse et le ticket en cours (données fictives).</figcaption>
            </figure>
        </div>
    </section>

    <article class="max-w-3xl mx-auto px-4 sm:px-6 py-12 text-[17px] leading-[1.85] text-zinc-700 [&_h2]:font-['Inter','Tajawal',sans-serif] [&_h2]:font-bold ]:tracking-tight [&_h2]:text-zinc-900 [&_h2]:text-2xl sm:[&_h2]:text-3xl [&_h2]:leading-tight [&_h2]:mt-16 [&_h2]:mb-5 [&_h2]:pt-4 [&_h2]:border-t [&_h2]:border-zinc-200 [&_h2]:scroll-mt-24 [&_h3]:text-xl [&_h3]:font-bold [&_h3]:text-zinc-900 [&_h3]:mt-8 [&_h3]:mb-2 [&_p]:mb-5 [&_strong]:text-zinc-900 [&_ul]:list-disc [&_ul]:ps-6 [&_ul]:mb-6 [&_ul]:space-y-2 [&_a]:font-semibold [&_a]:text-zinc-900 [&_a]:underline [&_a]:decoration-[#ffcc00] [&_a]:decoration-2 [&_a]:underline-offset-4">

        <p>Un <strong>logiciel pour parapharmacie</strong> doit aller vite au comptoir et dire chaque matin <strong>quoi recommander</strong>. Stokito est un logiciel en ligne, en dirhams, qui réunit la caisse, le stock, les achats et les factures.</p>

        <h2 id="caisse">La caisse code-barres de la parapharmacie</h2>
        <ul>
            <li>lecteur de codes-barres <strong>USB ou Bluetooth</strong>, ou la caméra de l’appareil ;</li>
            <li><strong>Vérifier un prix</strong> sans commencer une vente ;</li>
            <li>mettre une vente <strong>en attente</strong> et servir le client suivant ;</li>
            <li>remise en %, espèces, carte ou chèque, rendu de monnaie calculé ;</li>
            <li>ticket 80 mm (ou 58 mm en Bluetooth sur Android), et <a href="{{ route('seo.caisse-hors-ligne') }}">vente sans internet</a> si la connexion coupe ;</li>
            <li>clôture de caisse (Z) en fin de journée.</li>
        </ul>

        <h2 id="stock">Gestion de stock par marque et par rayon</h2>
        <p>Chaque produit a son code-barres, sa marque, sa catégorie, sa photo et son <strong>seuil d’alerte</strong>. Quand il descend sous le seuil, vous le voyez dans la liste des stocks bas. Vous pouvez <strong>importer le catalogue depuis Excel</strong>, imprimer des <a href="{{ route('seo.etiquette-code-barre') }}">étiquettes code-barres</a> et faire l’<a href="{{ route('seo.inventaire') }}">inventaire</a>.</p>
        <figure class="my-6 border border-zinc-200 bg-white shadow-xl shadow-zinc-900/10 rounded-xl">
            <img src="/images/para/gestion-de-stock-parapharmacie.webp" width="1200" height="515" loading="lazy" alt="Gestion de stock d’une parapharmacie : produits, marques, prix et quantités" class="w-full">
            <figcaption class="px-3 py-2 border-t border-zinc-200 text-xs text-zinc-600">Gestion de stock de la parapharmacie : produits, marques et quantités (données fictives).</figcaption>
        </figure>

        <h2 id="marge">Fixer le prix de vente</h2>
        <p>Pour un produit acheté 60 DH, voici ce que rapporte chaque prix de vente (montants hors taxes) :</p>
        <div class="my-6 bg-white border border-zinc-200 rounded-lg overflow-x-auto">
            <table class="w-full text-[15px] leading-relaxed">
                <thead><tr class="border-b-2 border-zinc-200 text-zinc-900"><th class="px-5 py-3 text-left">Achat</th><th class="px-5 py-3 text-right">Vente</th><th class="px-5 py-3 text-right">Marge</th><th class="px-5 py-3 text-right">Taux de marque</th><th class="px-5 py-3 text-right">Taux de marge</th></tr></thead>
                <tbody>
                    @foreach ($marges as $r)
                        <tr class="{{ $loop->last ? '' : 'border-b border-zinc-200' }}"><td class="px-5 py-2 font-bold text-zinc-900">{{ $r[0] }}</td><td class="px-5 py-2 text-right">{{ $r[1] }}</td><td class="px-5 py-2 text-right">{{ $r[2] }}</td><td class="px-5 py-2 text-right">{{ $r[3] }}</td><td class="px-5 py-2 text-right">{{ $r[4] }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p>Le <strong>taux de marque</strong> compare la marge au prix de vente, le <strong>taux de marge</strong> au prix d’achat. Pour vos propres prix, utilisez le <a href="{{ route('seo.calcul-marge') }}">calcul de marge</a>.</p>

        <h2 id="achats">Les fournisseurs</h2>
        <p>Préparez les bons de commande, enregistrez les bons de livraison reçus, et suivez ce que vous devez à chaque fournisseur, avec les échéances des chèques et des effets.</p>

        <h2 id="demarrer">Mettre son catalogue en place</h2>
        <p>Une parapharmacie vend beaucoup de références proches : même gamme, contenances différentes. Un catalogue propre dès le départ évite les erreurs au comptoir.</p>
        <h3>Un fichier Excel, une ligne par article</h3>
        <div class="my-6 bg-white border border-zinc-200 rounded-lg overflow-x-auto">
            <table class="w-full text-[15px] leading-relaxed">
                <thead><tr class="border-b-2 border-zinc-200 text-zinc-900"><th class="px-5 py-3 text-left">Colonne</th><th class="px-5 py-3 text-left">Exemple</th><th class="px-5 py-3 text-left">Utile pour</th></tr></thead>
                <tbody>
                    <tr class="border-b border-zinc-200"><td class="px-5 py-2 font-bold text-zinc-900">Référence</td><td class="px-5 py-2">SOL-50</td><td class="px-5 py-2">Retrouver l’article et le mettre à jour</td></tr>
                    <tr class="border-b border-zinc-200"><td class="px-5 py-2 font-bold text-zinc-900">Code-barres</td><td class="px-5 py-2">celui de l’emballage</td><td class="px-5 py-2">Scanner à la caisse</td></tr>
                    <tr class="border-b border-zinc-200"><td class="px-5 py-2 font-bold text-zinc-900">Désignation</td><td class="px-5 py-2">Écran solaire SPF 50+ 50 ml</td><td class="px-5 py-2">Distinguer les contenances</td></tr>
                    <tr class="border-b border-zinc-200"><td class="px-5 py-2 font-bold text-zinc-900">Marque et Catégorie</td><td class="px-5 py-2">Marque A, Solaire</td><td class="px-5 py-2">Filtrer le stock et l’inventaire</td></tr>
                    <tr class="border-b border-zinc-200"><td class="px-5 py-2 font-bold text-zinc-900">Fournisseur</td><td class="px-5 py-2">Votre grossiste</td><td class="px-5 py-2">Préparer les commandes</td></tr>
                    <tr class="border-b border-zinc-200"><td class="px-5 py-2 font-bold text-zinc-900">Prix d’achat, Prix de vente TTC</td><td class="px-5 py-2">92 et 139</td><td class="px-5 py-2">Suivre ce que rapporte chaque article</td></tr>
                    <tr><td class="px-5 py-2 font-bold text-zinc-900">Stock et Seuil d’alerte</td><td class="px-5 py-2">34 et 10</td><td class="px-5 py-2">Savoir quand recommander</td></tr>
                </tbody>
            </table>
        </div>
        <p>Si le fournisseur vous envoie un nouveau tarif, réimportez le fichier : les articles qui ont la <strong>même référence</strong> sont mis à jour au lieu d’être créés deux fois.</p>
        <h3>Une bonne habitude pour les désignations</h3>
        <p>Écrivez toujours dans le même ordre : type de produit, usage, contenance. « Shampooing antichute 200 ml » se cherche plus vite que « antichute grand modèle ».</p>
        <h2 id="etiquettes">Les étiquettes code-barres</h2>
        <p>La plupart des produits portent un <a href="https://fr.wikipedia.org/wiki/Code_EAN" target="_blank" rel="noopener">code EAN</a> que le lecteur lit directement. Certains articles arrivent pourtant sans code lisible, ou vous préférez étiqueter vos coffrets. Choisissez les produits, le nombre d’étiquettes de chacun, puis imprimez une <strong>planche A4</strong>. Plusieurs formats courants sont proposés, de 14 à 65 étiquettes par feuille, et vous pouvez reprendre une planche déjà entamée à la bonne case.</p>
        <figure class="my-6 border border-zinc-200 bg-white shadow-xl shadow-zinc-900/10 rounded-xl">
            <img src="/images/para/etiquettes-code-barres-parapharmacie.webp" width="1000" height="756" loading="lazy" alt="Étiquettes code-barres pour parapharmacie : planche A4 des produits de soin" class="w-full">
            <figcaption class="px-3 py-2 border-t border-zinc-200 text-xs text-zinc-600">Les étiquettes code-barres de la parapharmacie avant impression (données fictives).</figcaption>
        </figure>
        <h2 id="reassort">Recommander au bon moment</h2>
        <p>Le <strong>seuil d’alerte</strong> est la quantité en dessous de laquelle il faut recommander. Pour le fixer, regardez ce que vous vendez pendant le délai de livraison, puis ajoutez une petite réserve. Exemple : 3 flacons vendus par semaine et une livraison en 2 semaines donnent un seuil d’environ 8. La page <a href="{{ route('seo.stock-securite') }}">stock de sécurité</a> détaille le calcul.</p>
        <p>En saison, remontez les seuils avant la demande, par exemple les écrans solaires au printemps, et baissez-les à la fin pour ne pas garder du stock qui dort.</p>
        <h2 id="inventaire">L’inventaire par rayon</h2>
        <p>Comptez un rayon à la fois : filtrez par catégorie, saisissez les quantités trouvées et vérifiez les écarts avant de valider. Les produits non comptés ne changent pas, et la saisie reste en brouillon si un client vous interrompt. La valeur de l’écart montre tout de suite si le problème vaut la peine d’être cherché.</p>
        <h2 id="tarifs">Quand les prix changent</h2>
        <p>Les tarifs des fournisseurs changent souvent. Modifiez le prix sur la fiche produit, ou réimportez le fichier Excel du nouveau tarif : la caisse applique aussitôt le nouveau prix. Pensez à remplacer les étiquettes en rayon, pour que le prix affiché et le prix encaissé restent les mêmes. Au comptoir, « Vérifier un prix » tranche en quelques secondes quand un client a un doute, et une remise en % reste possible sur la vente.</p>
        <h2 id="comptoir">Au comptoir avec une équipe</h2>
        <p>Chaque vendeuse ou vendeur a son compte, avec les droits que vous choisissez : encaisser, annuler un ticket, clôturer, voir les prix d’achat. Le soir, la <strong>clôture Z</strong> donne les ventes, la TVA par taux et le total par mode de paiement.</p>

        <h2 id="prix">Le prix</h2>
        <p>Le <strong>plan gratuit</strong> comprend les devis, les bons de livraison, le stock, la caisse et {{ $free }} factures par mois, sans carte bancaire. <strong>Pro</strong> : {{ $pro }} par an, factures illimitées. <strong>Premium</strong> : {{ $premium }} par an, avec en plus les outils IA et chèques. À l’inscription, vous avez <strong>{{ $trial }} jours d’essai Premium</strong>. Détail sur la page <a href="{{ route('seo.tarifs') }}">tarifs</a>.</p>

        <h2 id="limites">Ce que Stokito ne fait pas</h2>
        <ul>
            <li>il ne suit pas les dates de péremption ni les numéros de lot ;</li>
            <li>ce n’est pas un logiciel d’officine : ni ordonnances, ni mutuelles, ni AMO ;</li>
            <li>il n’a pas de carte de fidélité.</li>
        </ul>
        <p>Pour la réglementation des médicaments et des produits de santé au Maroc, la référence est l’<a href="https://ammps.sante.gov.ma" target="_blank" rel="noopener">AMMPS</a>.</p>
        <p>Vous tenez une supérette ? Voir la <a href="{{ route('seo.superette') }}">caisse pour supérette</a>.</p>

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

        <x-liens-metiers sauf="seo.parapharmacie" />

        <h2 id="faq">Questions fréquentes</h2>
        @foreach ($faqs as [$q, $a])
            <h3>{{ $q }}</h3>
            <p>{{ $a }}</p>
        @endforeach
    </article>
</div>
@endcomponent
