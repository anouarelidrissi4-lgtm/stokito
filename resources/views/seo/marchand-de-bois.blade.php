{{-- SEO page (FR, Maroc), 2026-12-31 — « logiciel marchand de bois » / « gestion de stock bois » / « cubage bois ».
     Features checked in the code. Screenshots: fictitious data. No competitor names, no testimonial. --}}
@php
    $url = route('seo.marchand-bois');
    $free = \App\Support\Plans::FREE_INVOICES_PER_MONTH;
    $trial = \App\Support\Plans::TRIAL_DAYS;
    $pro = \App\Support\Plans::price('pro', 'annee', 'MAD');
    $premium = \App\Support\Plans::price('premium', 'annee', 'MAD');
    $cubage = [['4 × 11 cm', '4 m', '0,0176 m³', '56,8'], ['8 × 8 cm', '4 m', '0,0256 m³', '39,1'], ['5 × 15 cm', '4 m', '0,0300 m³', '33,3'], ['8 × 23 cm', '4 m', '0,0736 m³', '13,6'], ['2,7 × 20 cm', '4 m', '0,0216 m³', '46,3']];
    $faqs = [
        ['Comment calculer le cubage du bois ?', 'Volume en m³ = épaisseur × largeur × longueur, les trois en mètres. Un madrier de 8 × 23 cm long de 4 m fait 0,08 × 0,23 × 4 = 0,0736 m³, soit environ 13,6 pièces pour un mètre cube.'],
        ['Peut-on vendre le bois au mètre linéaire ?', 'Oui. Pour un article en mètre linéaire, saisissez le nombre de pièces et la longueur : Stokito calcule la quantité et imprime le détail, par exemple 10 × 4 m = 40 ml.'],
        ['Peut-on vendre les panneaux au m² ?', 'Oui. Pour un article en mètre carré, saisissez le nombre, la longueur et la largeur. Un panneau de 2,50 × 1,22 m fait 3,05 m².'],
        ['Le crédit du menuisier apparaît-il sur le bon de livraison ?', 'Oui, avec l’option « Afficher le crédit du client » de Ma Société : ancien crédit, montant du bon, versement et nouveau crédit sont imprimés sur chaque bon dont les prix sont affichés.'],
        ['Stokito est-il gratuit ?', 'Le plan gratuit comprend les devis, les bons de livraison, le stock, la caisse et '.$free.' factures par mois, sans carte bancaire. Le plan Pro (factures illimitées) coûte '.$pro.' par an et le plan Premium '.$premium.' par an. L’inscription ouvre '.$trial.' jours d’essai Premium.'],
        ['Combien de m² de panneau dans un mètre cube ?', 'Divisez 1 par l’épaisseur en mètres. En 18 mm, 1 m³ donne environ 55,6 m². En 22 mm, environ 45,5 m².'],
        ['Comment passer d’un prix au m³ à un prix au mètre linéaire ?', 'Multipliez la section en mètres par le prix du m³. Une section de 8 × 8 cm à 4 000 DH le m³ revient à 25,60 DH le mètre, avant pertes et transport.'],
        ['Peut-on limiter le crédit d’un menuisier ?', 'Vous pouvez fixer un plafond par client et suivre qui l’approche ou le dépasse. Le logiciel le signale mais ne bloque pas la vente.'],
    ];
    $jsonLd = json_encode(['@context' => 'https://schema.org', '@graph' => [
        ['@type' => 'SoftwareApplication', '@id' => 'https://stokito.com/#software', 'publisher' => ['@type' => 'Organization', '@id' => 'https://stokito.com/#org', 'name' => 'Stokito', 'url' => 'https://stokito.com/'], 'name' => 'Stokito', 'applicationCategory' => 'BusinessApplication', 'operatingSystem' => 'Web, Windows, macOS, Android, iOS',
         'url' => url('/'), 'description' => 'Logiciel pour marchand de bois : stock au mètre et au m², bons de livraison avec crédit client, devis et factures.',
         'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'MAD']],
        ['@type' => 'BreadcrumbList', 'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => url('/')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Logiciel marchand de bois', 'item' => $url],
        ]],
        ['@type' => 'FAQPage', 'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faqs)],
        ['@type' => 'WebPage', '@id' => $url.'#page', 'url' => $url, 'inLanguage' => 'fr-MA', 'dateModified' => '2027-01-01',
         'about' => ['@type' => 'Thing', 'name' => 'Logiciel de gestion de stock pour marchand de bois'],
         'primaryImageOfPage' => ['@type' => 'ImageObject', 'url' => 'https://stokito.com/images/bois/bon-de-livraison-marchand-de-bois.webp', 'caption' => 'Bon de livraison d’un marchand de bois : madriers au mètre linéaire, panneaux au m² et crédit du client']],
    ]], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
@endphp
@component('layouts.public', [
    'title' => 'Logiciel marchand de bois au Maroc : stock, m², ml | Stokito',
    'description' => 'Logiciel marchand de bois au Maroc : stock au mètre linéaire et au m², devis, bons de livraison avec le crédit des menuisiers. Essai gratuit.',
    'canonical' => $url,
    'ogImageAlt' => 'Bon de livraison d’un marchand de bois : madriers au mètre linéaire, panneaux au m² et crédit du client',
    'jsonLd' => $jsonLd,
    'ogImage' => 'https://stokito.com/images/bois/bon-de-livraison-marchand-de-bois.webp',
])
<div>
    <section class="bg-zinc-900 text-white">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 pt-10 pb-14 grid lg:grid-cols-2 gap-10 items-center">
            <div>
                <nav aria-label="Fil d’Ariane" class="ind-mono text-xs text-zinc-400">
                    <a href="{{ url('/') }}" class="hover:text-zinc-900">Accueil</a> <span aria-hidden="true">/</span> <span class="text-[#d6d6d6]">Logiciel marchand de bois</span>
                </nav>
                <p class="mt-8 ind-mono text-xs text-amber-300">MAROC · MIS À JOUR {{ \Illuminate\Support\Str::upper(now()->translatedFormat('F Y')) }}</p>
                <h1 class="mt-3 ind-h text-5xl sm:text-6xl leading-[0.92]">Logiciel pour <span class="text-amber-300">marchand de bois</span> au Maroc</h1>
                <p class="mt-5 text-lg text-zinc-300 leading-relaxed">Des madriers au mètre, des panneaux au m², des menuisiers qui prennent à crédit. Stokito calcule les quantités, tient le stock et imprime le crédit sur le bon de livraison.</p>
                <div class="mt-7 flex flex-wrap gap-3">
                    <a href="{{ route('register') }}" class="ind-btn bg-[#ffcc00] text-zinc-900">Créer un compte gratuit</a>
                    <a href="{{ route('demo.login') }}" rel="nofollow" class="ind-btn bg-white text-zinc-900">Essayer la démo</a>
                </div>
                <p class="mt-4 ind-mono text-xs text-zinc-400">Sans carte bancaire · PC, tablette et téléphone · sans installation</p>
            </div>
            <figure class="border border-amber-300 bg-white shadow-sm rounded-lg">
                <div class="h-8 flex items-center px-3 border-b border-zinc-200 bg-zinc-50 ind-mono text-[11px] text-zinc-500">bon de livraison (PDF)</div>
                <img src="/images/bois/bon-de-livraison-marchand-de-bois.webp" width="1075" height="965" alt="Bon de livraison d’un marchand de bois : madriers au mètre linéaire, panneaux au m² et crédit du client" class="w-full">
                <figcaption class="px-3 py-2 border-t border-zinc-200 text-xs text-zinc-600">Bon de livraison d’un marchand de bois : dimensions et crédit du client (données fictives).</figcaption>
            </figure>
        </div>
    </section>

    <article class="max-w-3xl mx-auto px-4 sm:px-6 py-12 text-[17px] leading-[1.85] text-zinc-700 [&_h2]:font-['Inter','Tajawal',sans-serif] [&_h2]:font-bold ]:tracking-tight [&_h2]:text-zinc-900 [&_h2]:text-2xl sm:[&_h2]:text-3xl [&_h2]:leading-tight [&_h2]:mt-16 [&_h2]:mb-5 [&_h2]:pt-4 [&_h2]:border-t [&_h2]:border-zinc-200 [&_h2]:scroll-mt-24 [&_h3]:text-xl [&_h3]:font-bold [&_h3]:text-zinc-900 [&_h3]:mt-8 [&_h3]:mb-2 [&_p]:mb-5 [&_strong]:text-zinc-900 [&_ul]:list-disc [&_ul]:ps-6 [&_ul]:mb-6 [&_ul]:space-y-2 [&_a]:font-semibold [&_a]:text-zinc-900 [&_a]:underline [&_a]:decoration-[#ffcc00] [&_a]:decoration-2 [&_a]:underline-offset-4">

        <p>Un <strong>logiciel pour marchand de bois</strong> doit parler en mètres et en mètres carrés, pas seulement en pièces, et suivre le <strong>crédit des menuisiers</strong> et des chantiers. Stokito est un logiciel en ligne, en dirhams, qui réunit achats, stock, devis, bons de livraison, factures et caisse.</p>

        <h2 id="mesures">Vendre au mètre linéaire et au m²</h2>
        <p>Choisissez l’unité sur la fiche produit. Pour un article au <strong>mètre linéaire</strong> (madrier, chevron, baguette), saisissez le nombre et la longueur. Pour un article au <strong>mètre carré</strong> (panneau coupé, parquet), saisissez aussi la largeur. La quantité se calcule et le détail est imprimé sur le bon : le client vérifie d’un coup d’œil.</p>

        <h3>Cubage : combien de pièces dans un mètre cube ?</h3>
        <div class="my-6 bg-white border border-zinc-200 rounded-lg overflow-x-auto">
            <table class="w-full text-[15px] leading-relaxed">
                <thead><tr class="border-b-2 border-zinc-200 text-zinc-900"><th class="px-5 py-3 text-left">Section</th><th class="px-5 py-3 text-right">Longueur</th><th class="px-5 py-3 text-right">Volume d’une pièce</th><th class="px-5 py-3 text-right">Pièces pour 1 m³</th></tr></thead>
                <tbody>
                    @foreach ($cubage as $r)
                        <tr class="{{ $loop->last ? '' : 'border-b border-zinc-200' }}"><td class="px-5 py-2 font-bold text-zinc-900">{{ $r[0] }}</td><td class="px-5 py-2 text-right">{{ $r[1] }}</td><td class="px-5 py-2 text-right">{{ $r[2] }}</td><td class="px-5 py-2 text-right">{{ $r[3] }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="text-sm text-zinc-500">Calcul : épaisseur × largeur × longueur. Stokito propose l’unité « Mètre Cube », mais vous saisissez le volume : il ne le calcule pas à partir des dimensions.</p>

        <h2 id="credit">Le menuisier prend à crédit</h2>
        <p>Entrez d’abord ce que chaque client vous doit déjà dans le champ <strong>« Solde d’ouverture »</strong> de sa fiche. Ensuite, avec l’option « Afficher le crédit du client », chaque bon de livraison imprime l’<strong>ancien crédit</strong>, le montant du bon, le versement et le <strong>nouveau crédit</strong>. Vous pouvez aussi donner un <strong>prix de gros</strong> aux ateliers, et préparer le <strong>bon de chargement</strong> pour le magasinier.</p>

        <h2 id="stock">Gestion de stock bois et fournisseurs</h2>
        <ul>
            <li>importer le catalogue depuis <strong>Excel</strong> ;</li>
            <li>voir les articles en <strong>stock bas</strong> et faire l’<a href="{{ route('seo.inventaire') }}">inventaire</a> ;</li>
            <li>suivre les bons de commande, les réceptions et ce que vous devez à chaque <strong>fournisseur</strong> ;</li>
            <li>plusieurs <strong>magasins ou dépôts</strong> avec un stock séparé (plans Pro et Premium) ;</li>
            <li>la <a href="{{ route('seo.caisse') }}">caisse</a> pour la vente au comptoir.</li>
        </ul>
        <figure class="my-6 border border-zinc-200 bg-white shadow-xl shadow-zinc-900/10 rounded-xl">
            <img src="/images/bois/gestion-de-stock-bois.webp" width="1200" height="515" loading="lazy" alt="Gestion de stock bois : contreplaqué, MDF et madriers avec prix de vente et quantités" class="w-full">
            <figcaption class="px-3 py-2 border-t border-zinc-200 text-xs text-zinc-600">Gestion de stock bois : panneaux et bois massif (données fictives).</figcaption>
        </figure>

        <h2 id="surface">Du mètre cube au mètre carré et au mètre linéaire</h2>
        <p>Le bois s’achète souvent au mètre cube et se vend au mètre ou au mètre carré. Deux calculs en <a href="https://fr.wikipedia.org/wiki/M%C3%A8tre_cube" target="_blank" rel="noopener">mètre cube</a> suffisent pour ne pas vendre à perte.</p>
        <h3>Surface obtenue avec 1 m³, selon l’épaisseur</h3>
        <div class="my-6 bg-white border border-zinc-200 rounded-lg overflow-x-auto">
            <table class="w-full text-[15px] leading-relaxed">
                <thead><tr class="border-b-2 border-zinc-200 text-zinc-900"><th class="px-5 py-3 text-left">Épaisseur</th><th class="px-5 py-3 text-right">Surface pour 1 m³</th></tr></thead>
                <tbody>
                    <tr class="border-b border-zinc-200"><td class="px-5 py-2 font-bold text-zinc-900">16 mm</td><td class="px-5 py-2 text-right">62,5 m²</td></tr>
                    <tr class="border-b border-zinc-200"><td class="px-5 py-2 font-bold text-zinc-900">18 mm</td><td class="px-5 py-2 text-right">55,6 m²</td></tr>
                    <tr class="border-b border-zinc-200"><td class="px-5 py-2 font-bold text-zinc-900">22 mm</td><td class="px-5 py-2 text-right">45,5 m²</td></tr>
                    <tr class="border-b border-zinc-200"><td class="px-5 py-2 font-bold text-zinc-900">27 mm</td><td class="px-5 py-2 text-right">37,0 m²</td></tr>
                    <tr><td class="px-5 py-2 font-bold text-zinc-900">50 mm</td><td class="px-5 py-2 text-right">20,0 m²</td></tr>
                </tbody>
            </table>
        </div>
        <h3>Coût d’un mètre linéaire à partir du prix au m³</h3>
        <p>Multipliez la section (en mètres) par le prix du mètre cube. Exemple avec un bois acheté 4 000 DH le m³, sans les pertes ni le transport :</p>
        <div class="my-6 bg-white border border-zinc-200 rounded-lg overflow-x-auto">
            <table class="w-full text-[15px] leading-relaxed">
                <thead><tr class="border-b-2 border-zinc-200 text-zinc-900"><th class="px-5 py-3 text-left">Section</th><th class="px-5 py-3 text-right">Volume d’un mètre</th><th class="px-5 py-3 text-right">Coût du mètre</th></tr></thead>
                <tbody>
                    <tr class="border-b border-zinc-200"><td class="px-5 py-2 font-bold text-zinc-900">8 × 8 cm</td><td class="px-5 py-2 text-right">0,0064 m³</td><td class="px-5 py-2 text-right">25,60 DH</td></tr>
                    <tr class="border-b border-zinc-200"><td class="px-5 py-2 font-bold text-zinc-900">4 × 11 cm</td><td class="px-5 py-2 text-right">0,0044 m³</td><td class="px-5 py-2 text-right">17,60 DH</td></tr>
                    <tr class="border-b border-zinc-200"><td class="px-5 py-2 font-bold text-zinc-900">5 × 15 cm</td><td class="px-5 py-2 text-right">0,0075 m³</td><td class="px-5 py-2 text-right">30,00 DH</td></tr>
                    <tr><td class="px-5 py-2 font-bold text-zinc-900">8 × 23 cm</td><td class="px-5 py-2 text-right">0,0184 m³</td><td class="px-5 py-2 text-right">73,60 DH</td></tr>
                </tbody>
            </table>
        </div>
        <p>Saisissez ensuite ce coût comme prix d’achat du produit vendu au mètre, et ajoutez votre marge. La page <a href="{{ route('seo.prix-revient') }}">prix de revient</a> aide à compter le transport et la coupe.</p>
        <h3>Surface des panneaux courants</h3>
        <div class="my-6 bg-white border border-zinc-200 rounded-lg overflow-x-auto">
            <table class="w-full text-[15px] leading-relaxed">
                <thead><tr class="border-b-2 border-zinc-200 text-zinc-900"><th class="px-5 py-3 text-left">Format du panneau</th><th class="px-5 py-3 text-right">Surface</th></tr></thead>
                <tbody>
                    <tr class="border-b border-zinc-200"><td class="px-5 py-2 font-bold text-zinc-900">2,44 × 1,22 m</td><td class="px-5 py-2 text-right">2,98 m²</td></tr>
                    <tr class="border-b border-zinc-200"><td class="px-5 py-2 font-bold text-zinc-900">2,50 × 1,22 m</td><td class="px-5 py-2 text-right">3,05 m²</td></tr>
                    <tr><td class="px-5 py-2 font-bold text-zinc-900">2,80 × 2,07 m</td><td class="px-5 py-2 text-right">5,80 m²</td></tr>
                </tbody>
            </table>
        </div>
        <h2 id="vente">Du devis à la facture</h2>
        <p>Un atelier demande un prix pour une cuisine ou une charpente en <a href="https://fr.wikipedia.org/wiki/Bois_d%27%C5%93uvre" target="_blank" rel="noopener">bois d’œuvre</a> : faites un <strong>devis</strong> avec les mètres et les mètres carrés. S’il accepte, le devis devient <strong>bon de livraison</strong>, puis <strong>facture</strong>, sans ressaisir les lignes. Le stock sort à la livraison.</p>
        <p>Le menuisier rapporte deux panneaux ? Sur un bon livré et pas encore facturé, un <strong>bon de retour</strong> remet la marchandise en stock et réduit ce qu’il doit. Si le bon est déjà facturé, on fait un avoir sur la facture.</p>
        <h2 id="plafond">Savoir qui doit trop</h2>
        <p>Donnez à chaque atelier un <strong>plafond de crédit</strong> sur sa fiche. L’état des plafonds montre les factures échues, les chèques encore en portefeuille et ce qui reste disponible, et signale les clients qui approchent ou dépassent la limite. La vente n’est pas bloquée toute seule : c’est vous qui décidez. Le relevé d’un client s’envoie par WhatsApp.</p>
        <figure class="my-6 border border-zinc-200 bg-white shadow-xl shadow-zinc-900/10 rounded-xl">
            <img src="/images/bois/inventaire-stock-marchand-de-bois.webp" width="1000" height="756" loading="lazy" alt="Inventaire de stock d’un marchand de bois : stock système, quantité comptée et écart" class="w-full">
            <figcaption class="px-3 py-2 border-t border-zinc-200 text-xs text-zinc-600">Inventaire du stock de bois : ce que dit le logiciel et ce que vous comptez (données fictives).</figcaption>
        </figure>
        <h2 id="demarrer">Démarrer chez un marchand de bois</h2>
        <ol class="list-decimal ps-6 mb-6 space-y-2">
            <li>Créez un article par <strong>section</strong> ou par épaisseur : « Madrier sapin 8 × 23 cm », « MDF 18 mm ». Le prix au mètre ne change pas avec la longueur.</li>
            <li>Choisissez la bonne <strong>unité</strong> : mètre linéaire, mètre carré, mètre cube ou unité.</li>
            <li>Importez la liste depuis Excel, avec les prix d’achat et de vente.</li>
            <li>Saisissez le <strong>solde d’ouverture</strong> de chaque atelier.</li>
            <li>Comptez le dépôt une fois avec l’inventaire, puis travaillez normalement.</li>
        </ol>

        <h2 id="prix">Le prix</h2>
        <p>Le <strong>plan gratuit</strong> comprend les devis, les bons de livraison, le stock, la caisse et {{ $free }} factures par mois, sans carte bancaire. <strong>Pro</strong> : {{ $pro }} par an, factures illimitées. <strong>Premium</strong> : {{ $premium }} par an, avec en plus les outils IA et chèques. À l’inscription, vous avez <strong>{{ $trial }} jours d’essai Premium</strong>. Détail sur la page <a href="{{ route('seo.tarifs') }}">tarifs</a>.</p>

        <h2 id="limites">Ce que Stokito ne fait pas</h2>
        <ul>
            <li>il ne calcule pas le cubage à partir de l’épaisseur, de la largeur et de la longueur ;</li>
            <li>il ne fait pas de plan de découpe ni de calcul des chutes ;</li>
            <li>il ne suit pas les colis de bois, les lots ou le taux d’humidité ;</li>
            <li>la quantité en stock d’un produit se compte en nombres entiers.</li>
        </ul>
        <p>Vous vendez aussi du fer ? Voir le <a href="{{ route('seo.marchand-fer') }}">logiciel marchand de fer</a>.</p>

        <div class="my-12 bg-zinc-900 text-white shadow-sm">
            <div class="p-7">
                <p class="!mb-2 ind-h text-xl leading-none text-white">Essayez avant de créer un compte</p>
                <p class="!mb-5 text-zinc-300">La démo contient des articles fictifs : faites un devis, livrez, facturez.</p>
                <div class="flex flex-wrap gap-3">
                    <a href="{{ route('demo.login') }}" rel="nofollow" class="ind-btn bg-[#ffcc00] !text-[#111] !no-underline">Ouvrir la démo</a>
                    <a href="{{ route('register') }}" class="ind-btn bg-white !text-[#111] !no-underline">Créer un compte gratuit</a>
                </div>
            </div>
        </div>

        <x-liens-metiers sauf="seo.marchand-bois" />

        <h2 id="faq">Questions fréquentes</h2>
        @foreach ($faqs as [$q, $a])
            <h3>{{ $q }}</h3>
            <p>{{ $a }}</p>
        @endforeach
    </article>
</div>
@endcomponent
