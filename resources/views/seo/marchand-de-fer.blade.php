{{-- SEO page (FR, Maroc), 2026-12-31 — « logiciel marchand de fer » / « gestion de stock fer » / « poids fer à béton ».
     Features checked in the code (weight × price per kilo on purchase orders, lengths, credit on delivery notes, loading slips).
     Bar weights: nominal masses of EN 10080. Screenshots: fictitious data. No competitor names, no testimonial. --}}
@php
    $url = route('seo.marchand-fer');
    $free = \App\Support\Plans::FREE_INVOICES_PER_MONTH;
    $trial = \App\Support\Plans::TRIAL_DAYS;
    $pro = \App\Support\Plans::price('pro', 'annee', 'MAD');
    $premium = \App\Support\Plans::price('premium', 'annee', 'MAD');
    $barres = [['Ø6', '0,222', '2,66'], ['Ø8', '0,395', '4,74'], ['Ø10', '0,617', '7,40'], ['Ø12', '0,888', '10,66'], ['Ø14', '1,21', '14,52'], ['Ø16', '1,58', '18,96'], ['Ø20', '2,47', '29,64']];
    $faqs = [
        ['Comment calculer le poids d’un fer à béton ?', 'Le poids au mètre, en kg, vaut à peu près le diamètre en millimètres au carré divisé par 162. Un fer Ø12 pèse environ 0,888 kg par mètre, soit 10,66 kg la barre de 12 m. Le poids réel peut varier légèrement selon l’aciérie.'],
        ['Peut-on acheter le fer au kilo et le vendre à la barre ?', 'Oui. Sur le bon de commande, saisissez le poids d’une barre et le prix d’achat au kilo : Stokito calcule le prix de la barre et le poids total commandé. Vous vendez ensuite à la barre, à votre prix.'],
        ['Peut-on vendre au kilo ?', 'Oui, pour un produit tenu en kilogrammes : la quantité accepte les décimales. Stokito ne convertit pas automatiquement des kilos en barres au moment de la vente.'],
        ['Le crédit du client apparaît-il sur le bon de livraison ?', 'Oui, avec l’option « Afficher le crédit du client » de Ma Société : ancien crédit, montant du bon, versement et nouveau crédit sont imprimés sur chaque bon dont les prix sont affichés.'],
        ['Stokito est-il gratuit ?', 'Le plan gratuit comprend les devis, les bons de livraison, le stock, la caisse et '.$free.' factures par mois, sans carte bancaire. Le plan Pro (factures illimitées) coûte '.$pro.' par an et le plan Premium '.$premium.' par an. L’inscription ouvre '.$trial.' jours d’essai Premium.'],
        ['Comment calculer le poids d’une tôle ?', 'Multipliez la surface en m² par l’épaisseur en mm et par 7,85. Une tôle de 2 × 1 m en 2 mm pèse environ 31,4 kg.'],
        ['Comment calculer le poids d’une cornière ?', 'Pour des ailes égales, poids au mètre ≈ (2 × aile − épaisseur) × épaisseur × 0,00785, les mesures en millimètres. Une cornière 40 × 40 × 4 fait environ 2,39 kg par mètre.'],
    ];
    $jsonLd = json_encode(['@context' => 'https://schema.org', '@graph' => [
        ['@type' => 'SoftwareApplication', '@id' => 'https://stokito.com/#software', 'publisher' => ['@type' => 'Organization', '@id' => 'https://stokito.com/#org', 'name' => 'Stokito', 'url' => 'https://stokito.com/'], 'name' => 'Stokito', 'applicationCategory' => 'BusinessApplication', 'operatingSystem' => 'Web, Windows, macOS, Android, iOS',
         'url' => url('/'), 'description' => 'Logiciel pour marchand de fer et négoce de métaux : achat au kilo, stock, bons de livraison avec crédit client et factures.',
         'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'MAD']],
        ['@type' => 'BreadcrumbList', 'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => url('/')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Logiciel marchand de fer', 'item' => $url],
        ]],
        ['@type' => 'FAQPage', 'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faqs)],
        ['@type' => 'WebPage', '@id' => $url.'#page', 'url' => $url, 'inLanguage' => 'fr-MA', 'dateModified' => '2027-01-01',
         'about' => ['@type' => 'Thing', 'name' => 'Logiciel de gestion pour marchand de fer'],
         'primaryImageOfPage' => ['@type' => 'ImageObject', 'url' => 'https://stokito.com/images/fer/logiciel-marchand-de-fer-commande-au-kilo.webp', 'caption' => 'Logiciel marchand de fer : commande de fer à béton avec poids de la barre et prix au kilo']],
    ]], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
@endphp
@component('layouts.public', [
    'title' => 'Logiciel marchand de fer au Maroc : stock, crédit | Stokito',
    'description' => 'Logiciel marchand de fer au Maroc : achat au kilo, stock à la barre, poids des aciers, bons de livraison et crédit des clients. Essai gratuit.',
    'canonical' => $url,
    'ogImageAlt' => 'Logiciel marchand de fer : commande de fer à béton avec poids de la barre et prix au kilo',
    'jsonLd' => $jsonLd,
    'ogImage' => 'https://stokito.com/images/fer/logiciel-marchand-de-fer-commande-au-kilo.webp',
])
<div>
    <section class="bg-zinc-900 text-white">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 pt-10 pb-14 grid lg:grid-cols-2 gap-10 items-center">
            <div>
                <nav aria-label="Fil d’Ariane" class="ind-mono text-xs text-zinc-400">
                    <a href="{{ url('/') }}" class="hover:text-zinc-900">Accueil</a> <span aria-hidden="true">/</span> <span class="text-[#d6d6d6]">Logiciel marchand de fer</span>
                </nav>
                <p class="mt-8 ind-mono text-xs text-amber-300">MAROC · MIS À JOUR {{ \Illuminate\Support\Str::upper(now()->translatedFormat('F Y')) }}</p>
                <h1 class="mt-3 ind-h text-5xl sm:text-6xl leading-[0.92]">Logiciel pour <span class="text-amber-300">marchand de fer</span> au Maroc</h1>
                <p class="mt-5 text-lg text-zinc-300 leading-relaxed">Vous achetez au kilo, vous vendez à la barre, et le client prend à crédit. Stokito calcule le prix de la barre, tient le stock et imprime le crédit sur le bon de livraison.</p>
                <div class="mt-7 flex flex-wrap gap-3">
                    <a href="{{ route('register') }}" class="ind-btn bg-[#ffcc00] text-zinc-900">Créer un compte gratuit</a>
                    <a href="{{ route('demo.login') }}" rel="nofollow" class="ind-btn bg-white text-zinc-900">Essayer la démo</a>
                </div>
                <p class="mt-4 ind-mono text-xs text-zinc-400">Sans carte bancaire · PC, tablette et téléphone · sans installation</p>
            </div>
            <figure class="border border-amber-300 bg-white shadow-sm rounded-lg">
                <div class="h-8 flex items-center px-3 border-b border-zinc-200 bg-zinc-50 ind-mono text-[11px] text-zinc-500">stokito.com/commande-fournisseurs</div>
                <img src="/images/fer/logiciel-marchand-de-fer-commande-au-kilo.webp" width="1124" height="752" alt="Logiciel marchand de fer : commande de fer à béton avec poids de la barre et prix au kilo" class="w-full">
                <figcaption class="px-3 py-2 border-t border-zinc-200 text-xs text-zinc-600">Logiciel marchand de fer : le prix de la barre calculé depuis le kilo (données fictives).</figcaption>
            </figure>
        </div>
    </section>

    <article class="max-w-3xl mx-auto px-4 sm:px-6 py-12 text-[17px] leading-[1.85] text-zinc-700 [&_h2]:font-['Inter','Tajawal',sans-serif] [&_h2]:font-bold ]:tracking-tight [&_h2]:text-zinc-900 [&_h2]:text-2xl sm:[&_h2]:text-3xl [&_h2]:leading-tight [&_h2]:mt-16 [&_h2]:mb-5 [&_h2]:pt-4 [&_h2]:border-t [&_h2]:border-zinc-200 [&_h2]:scroll-mt-24 [&_h3]:text-xl [&_h3]:font-bold [&_h3]:text-zinc-900 [&_h3]:mt-8 [&_h3]:mb-2 [&_p]:mb-5 [&_strong]:text-zinc-900 [&_ul]:list-disc [&_ul]:ps-6 [&_ul]:mb-6 [&_ul]:space-y-2 [&_a]:font-semibold [&_a]:text-zinc-900 [&_a]:underline [&_a]:decoration-[#ffcc00] [&_a]:decoration-2 [&_a]:underline-offset-4">

        <p>Un <strong>logiciel pour marchand de fer</strong> doit suivre trois choses que les logiciels de magasin oublient souvent : le <strong>prix au kilo</strong> à l’achat, les <strong>longueurs</strong>, et le <strong>crédit des chantiers</strong>. Stokito est un logiciel en ligne, en dirhams, qui réunit achats, stock, devis, bons de livraison, factures et caisse.</p>

        <h2 id="kilo">Acheter le fer au kilo, vendre à la barre</h2>
        <p>Indiquez le <strong>poids</strong> d’une barre (ou d’un mètre) sur la fiche produit : le bon de commande et le bon de livraison fournisseur affichent alors le poids et le <strong>prix d’achat au kilo</strong> sur chaque ligne. Stokito en déduit le prix unitaire et affiche le poids total : 300 barres de 4,74 kg font 1 422 kg. Il rappelle aussi le dernier prix payé, chez quel fournisseur et à quelle date. Quand la commande est reçue, le stock et le prix d’achat se mettent à jour.</p>

        <h3>Poids du fer à béton par diamètre</h3>
        <div class="my-6 bg-white border border-zinc-200 rounded-lg overflow-x-auto">
            <table class="w-full text-[15px] leading-relaxed">
                <thead><tr class="border-b-2 border-zinc-200 text-zinc-900"><th class="px-5 py-3 text-left">Diamètre</th><th class="px-5 py-3 text-right">kg par mètre</th><th class="px-5 py-3 text-right">kg la barre de 12 m</th></tr></thead>
                <tbody>
                    @foreach ($barres as [$d, $m, $b])
                        <tr class="{{ $loop->last ? '' : 'border-b border-zinc-200' }}"><td class="px-5 py-2 font-bold text-zinc-900">{{ $d }}</td><td class="px-5 py-2 text-right">{{ $m }}</td><td class="px-5 py-2 text-right">{{ $b }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="text-sm text-zinc-500">Poids théoriques du <a href="https://fr.wikipedia.org/wiki/Fer_%C3%A0_b%C3%A9ton" target="_blank" rel="noopener">fer à béton</a> (masses nominales de la norme EN 10080) ; le poids réel peut varier légèrement.</p>

        <h2 id="credit">Le bon de livraison dit ce que le client doit</h2>
        <p>Entrez d’abord ce que chaque client vous doit déjà dans le champ <strong>« Solde d’ouverture »</strong> de sa fiche. Ensuite, avec l’option « Afficher le crédit du client », chaque bon de livraison imprime l’<strong>ancien crédit</strong>, le montant du bon, le versement et le <strong>nouveau crédit</strong>. Le chauffeur et le client lisent la même feuille.</p>
        <figure class="my-6 border border-zinc-200 bg-white shadow-xl shadow-zinc-900/10 rounded-xl">
            <img src="/images/fer/bon-de-livraison-marchand-de-fer.webp" width="1075" height="960" loading="lazy" alt="Bon de livraison d’un marchand de fer : barres, cornière, poutrelle et crédit du client" class="w-full">
            <figcaption class="px-3 py-2 border-t border-zinc-200 text-xs text-zinc-600">Bon de livraison d’un marchand de fer avec le crédit du client (données fictives).</figcaption>
        </figure>

        <h2 id="vente">Vendre : devis, livraison, facture</h2>
        <ul>
            <li>le <strong>devis</strong> devient bon de livraison puis facture, sans ressaisie ; le stock sort à la livraison ;</li>
            <li>chaque bon de livraison a son <strong>bon de chargement</strong> pour le magasinier ou le chauffeur ;</li>
            <li>un <strong>prix de gros</strong> pour les revendeurs sur les bons de livraison et les factures ;</li>
            <li>les articles au <strong>mètre linéaire</strong> ou au <strong>mètre carré</strong> (tube coupé, tôle) : saisissez le nombre et les dimensions, la quantité se calcule ;</li>
            <li>la <a href="{{ route('seo.caisse') }}">caisse</a> pour la vente au comptoir, même <a href="{{ route('seo.caisse-hors-ligne') }}">sans internet</a> ;</li>
            <li>les <strong>chèques et effets</strong> des clients suivis par échéance.</li>
        </ul>

        <h2 id="stock">Gestion de stock du fer et fournisseurs</h2>
        <ul>
            <li>importer le catalogue depuis <strong>Excel</strong> avec références, poids et prix d’achat ;</li>
            <li>voir les produits en <strong>stock bas</strong> et faire l’<a href="{{ route('seo.inventaire') }}">inventaire</a> ;</li>
            <li>suivre ce que vous devez à chaque <strong>fournisseur</strong> ;</li>
            <li>plusieurs <strong>magasins ou dépôts</strong> avec un stock séparé (plans Pro et Premium) ;</li>
            <li>calculer votre <a href="{{ route('seo.prix-revient') }}">prix de revient</a> et votre <a href="{{ route('seo.calcul-marge') }}">marge</a>.</li>
        </ul>

        <h2 id="poids">Poids des tubes, plats, cornières et tôles</h2>
        <p>L’<a href="https://fr.wikipedia.org/wiki/Acier" target="_blank" rel="noopener">acier</a> pèse environ <strong>7,85 kg par décimètre cube</strong>. Les formules ci-dessous donnent un poids théorique, pratique pour vérifier une commande ou un devis. Les cornières et les tubes réels ont des angles arrondis et des tolérances : pesez en cas de doute.</p>
        <h3>Fer plat : largeur × épaisseur × 0,00785</h3>
        <div class="my-6 bg-white border border-zinc-200 rounded-lg overflow-x-auto">
            <table class="w-full text-[15px] leading-relaxed">
                <thead><tr class="border-b-2 border-zinc-200 text-zinc-900"><th class="px-5 py-3 text-left">Section (mm)</th><th class="px-5 py-3 text-right">kg par mètre</th><th class="px-5 py-3 text-right">kg la barre de 6 m</th></tr></thead>
                <tbody>
                    <tr class="border-b border-zinc-200"><td class="px-5 py-2 font-bold text-zinc-900">30 × 3</td><td class="px-5 py-2 text-right">0,71</td><td class="px-5 py-2 text-right">4,24</td></tr>
                    <tr class="border-b border-zinc-200"><td class="px-5 py-2 font-bold text-zinc-900">40 × 4</td><td class="px-5 py-2 text-right">1,26</td><td class="px-5 py-2 text-right">7,54</td></tr>
                    <tr class="border-b border-zinc-200"><td class="px-5 py-2 font-bold text-zinc-900">50 × 5</td><td class="px-5 py-2 text-right">1,96</td><td class="px-5 py-2 text-right">11,78</td></tr>
                    <tr><td class="px-5 py-2 font-bold text-zinc-900">60 × 6</td><td class="px-5 py-2 text-right">2,83</td><td class="px-5 py-2 text-right">16,96</td></tr>
                </tbody>
            </table>
        </div>
        <h3>Cornière à ailes égales : (2 × aile − épaisseur) × épaisseur × 0,00785</h3>
        <div class="my-6 bg-white border border-zinc-200 rounded-lg overflow-x-auto">
            <table class="w-full text-[15px] leading-relaxed">
                <thead><tr class="border-b-2 border-zinc-200 text-zinc-900"><th class="px-5 py-3 text-left">Cornière (mm)</th><th class="px-5 py-3 text-right">kg par mètre</th><th class="px-5 py-3 text-right">kg la barre de 6 m</th></tr></thead>
                <tbody>
                    <tr class="border-b border-zinc-200"><td class="px-5 py-2 font-bold text-zinc-900">30 × 30 × 3</td><td class="px-5 py-2 text-right">1,34</td><td class="px-5 py-2 text-right">8,05</td></tr>
                    <tr class="border-b border-zinc-200"><td class="px-5 py-2 font-bold text-zinc-900">40 × 40 × 4</td><td class="px-5 py-2 text-right">2,39</td><td class="px-5 py-2 text-right">14,32</td></tr>
                    <tr><td class="px-5 py-2 font-bold text-zinc-900">50 × 50 × 5</td><td class="px-5 py-2 text-right">3,73</td><td class="px-5 py-2 text-right">22,37</td></tr>
                </tbody>
            </table>
        </div>
        <h3>Tube carré : 4 × (côté − épaisseur) × épaisseur × 0,00785</h3>
        <div class="my-6 bg-white border border-zinc-200 rounded-lg overflow-x-auto">
            <table class="w-full text-[15px] leading-relaxed">
                <thead><tr class="border-b-2 border-zinc-200 text-zinc-900"><th class="px-5 py-3 text-left">Tube (mm)</th><th class="px-5 py-3 text-right">kg par mètre</th><th class="px-5 py-3 text-right">kg la barre de 6 m</th></tr></thead>
                <tbody>
                    <tr class="border-b border-zinc-200"><td class="px-5 py-2 font-bold text-zinc-900">30 × 30 × 2</td><td class="px-5 py-2 text-right">1,76</td><td class="px-5 py-2 text-right">10,55</td></tr>
                    <tr class="border-b border-zinc-200"><td class="px-5 py-2 font-bold text-zinc-900">40 × 40 × 2</td><td class="px-5 py-2 text-right">2,39</td><td class="px-5 py-2 text-right">14,32</td></tr>
                    <tr><td class="px-5 py-2 font-bold text-zinc-900">50 × 50 × 2</td><td class="px-5 py-2 text-right">3,01</td><td class="px-5 py-2 text-right">18,09</td></tr>
                </tbody>
            </table>
        </div>
        <h3>Tôle : épaisseur en mm × 7,85 = kg par m²</h3>
        <div class="my-6 bg-white border border-zinc-200 rounded-lg overflow-x-auto">
            <table class="w-full text-[15px] leading-relaxed">
                <thead><tr class="border-b-2 border-zinc-200 text-zinc-900"><th class="px-5 py-3 text-left">Épaisseur</th><th class="px-5 py-3 text-right">kg par m²</th><th class="px-5 py-3 text-right">kg la tôle de 2 × 1 m</th></tr></thead>
                <tbody>
                    <tr class="border-b border-zinc-200"><td class="px-5 py-2 font-bold text-zinc-900">1 mm</td><td class="px-5 py-2 text-right">7,85</td><td class="px-5 py-2 text-right">15,70</td></tr>
                    <tr class="border-b border-zinc-200"><td class="px-5 py-2 font-bold text-zinc-900">2 mm</td><td class="px-5 py-2 text-right">15,70</td><td class="px-5 py-2 text-right">31,40</td></tr>
                    <tr><td class="px-5 py-2 font-bold text-zinc-900">3 mm</td><td class="px-5 py-2 text-right">23,55</td><td class="px-5 py-2 text-right">47,10</td></tr>
                </tbody>
            </table>
        </div>
        <h2 id="marge">Le prix au kilo bouge : surveiller la marge</h2>
        <p>Quand l’acier augmente, le stock acheté hier et celui d’aujourd’hui n’ont pas le même coût. Avant de confirmer un devis, comparez votre prix de vente avec le <strong>dernier prix payé</strong>, affiché sur le bon de commande. Exemple : une barre Ø12 de 10,66 kg achetée 8 DH le kilo coûte 85,28 DH ; à 9 DH le kilo, elle coûte 95,94 DH. Un prix de vente resté à 95 DH ne couvre plus l’achat.</p>
        <figure class="my-6 border border-zinc-200 bg-white shadow-xl shadow-zinc-900/10 rounded-xl">
            <img src="/images/fer/credit-clients-marchand-de-fer.webp" width="1000" height="756" loading="lazy" alt="Crédit des clients d’un marchand de fer : état des soldes par chantier et par client" class="w-full">
            <figcaption class="px-3 py-2 border-t border-zinc-200 text-xs text-zinc-600">Le crédit des clients du marchand de fer : ce que chacun doit (données fictives).</figcaption>
        </figure>
        <h2 id="retours">Retours et dépassements de crédit</h2>
        <p>Un chantier rapporte des barres non posées ? Sur un bon livré et pas encore facturé, un <strong>bon de retour</strong> remet la marchandise en stock et réduit la dette du client. Si le bon est déjà facturé, on fait un avoir sur la facture.</p>
        <p>Vous pouvez aussi fixer un <strong>plafond de crédit</strong> par client. L’état des plafonds signale qui approche ou dépasse sa limite, avec les factures échues et les chèques encore en portefeuille. La vente n’est pas bloquée toute seule.</p>

        <h2 id="prix">Le prix</h2>
        <p>Le <strong>plan gratuit</strong> comprend les devis, les bons de livraison, le stock, la caisse et {{ $free }} factures par mois, sans carte bancaire. <strong>Pro</strong> : {{ $pro }} par an, factures illimitées. <strong>Premium</strong> : {{ $premium }} par an, avec en plus les outils IA et chèques. À l’inscription, vous avez <strong>{{ $trial }} jours d’essai Premium</strong>. Détail sur la page <a href="{{ route('seo.tarifs') }}">tarifs</a>.</p>

        <h2 id="limites">Ce que Stokito ne fait pas</h2>
        <ul>
            <li>il ne convertit pas automatiquement des kilos en barres au moment de la vente ;</li>
            <li>il ne se branche pas sur un pont-bascule : vous saisissez le poids ;</li>
            <li>il ne calcule pas les plans de découpe ni les chutes ;</li>
            <li>la quantité en stock d’un produit se compte en nombres entiers.</li>
        </ul>
        <p>Vous vendez aussi de la droguerie ? Voir le <a href="{{ route('seo.pos-droguerie') }}">POS droguerie et quincaillerie</a>. Et du bois ? Voir le <a href="{{ route('seo.marchand-bois') }}">logiciel marchand de bois</a>.</p>

        <div class="my-12 bg-zinc-900 text-white shadow-sm">
            <div class="p-7">
                <p class="!mb-2 ind-h text-xl leading-none text-white">Essayez avant de créer un compte</p>
                <p class="!mb-5 text-zinc-300">La démo contient des fers, des tubes et des tôles fictifs : faites un devis, livrez, facturez.</p>
                <div class="flex flex-wrap gap-3">
                    <a href="{{ route('demo.login') }}" rel="nofollow" class="ind-btn bg-[#ffcc00] !text-[#111] !no-underline">Ouvrir la démo</a>
                    <a href="{{ route('register') }}" class="ind-btn bg-white !text-[#111] !no-underline">Créer un compte gratuit</a>
                </div>
            </div>
        </div>

        <x-liens-metiers sauf="seo.marchand-fer" />

        <h2 id="faq">Questions fréquentes</h2>
        @foreach ($faqs as [$q, $a])
            <h3>{{ $q }}</h3>
            <p>{{ $a }}</p>
        @endforeach
    </article>
</div>
@endcomponent
