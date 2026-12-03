{{-- SEO page (FR), 2026-12-03 — cluster "bon de livraison" (1 900, KD 22), "(exemple de) bon de livraison exemple" (590, KD 18-19),
     "en anglais / anglais" (480 + 320), "modele / modèle de bon de livraison" (210 + 110). Semrush FR, 2026-12-03.
     PDFs and images made with stockpilot-seo/bon-de-livraison/make_bl.py.
     Sources checked 2026-12-03: C. com. L133-3 and L123-22 (Légifrance), service-public F10029, BOFiP 13245-PGP §100. --}}
@php
    $url = route('seo.bon-de-livraison');
    $pdf = '/docs/modele-bon-de-livraison-vierge.pdf';
    $pdfEx = '/docs/exemple-bon-de-livraison.pdf';
    $l1333 = 'https://www.legifrance.gouv.fr/codes/article_lc/LEGIARTI000021486442';
    $conserv = 'https://entreprendre.service-public.gouv.fr/vosdroits/F10029';
    $bofip = 'https://bofip.impots.gouv.fr/bofip/13245-PGP.html';
    $faqs = [
        ['Où télécharger un modèle de bon de livraison gratuit ?', 'Sur cette page : le modèle de bon de livraison vierge est un PDF au format A4, gratuit et sans inscription. Imprimez-le et remplissez-le à la main, ou créez vos bons de livraison dans Stokito pour qu’ils soient numérotés et reliés au stock.'],
        ['Le bon de livraison est-il obligatoire ?', 'À notre connaissance, aucun texte général ne l’impose pour toutes les ventes, contrairement à la facture, et il n’existe pas de modèle officiel. Certains transports ont leurs propres documents obligatoires. Il reste vivement conseillé : signé par le destinataire, il sert de preuve de ce qui a été remis et à quelle date.'],
        ['Combien de temps conserver un bon de livraison ?', 'Dix ans à partir de la clôture de l’exercice : le bon de livraison fait partie des pièces justificatives comptables.'],
        ['Faut-il indiquer les prix sur un bon de livraison ?', 'Ce n’est pas nécessaire. Un bon de livraison « non valorisé » n’indique que les quantités, ce qui convient quand la personne qui réceptionne n’a pas à connaître les tarifs. Un bon « valorisé » ajoute les prix unitaires et les totaux.'],
        ['Qui doit signer le bon de livraison ?', 'La personne qui réceptionne la marchandise, avec son nom, la date et, si l’entreprise en a un, son cachet. Elle note ses réserves avant de signer. Chacun garde un exemplaire.'],
        ['Quelle différence entre un bon de livraison et une facture ?', 'Le bon de livraison décrit ce qui est remis au client ; la facture demande le paiement et doit porter des mentions obligatoires. Un bon de livraison ne remplace pas la facture.'],
        ['Comment dit-on bon de livraison en anglais ?', 'Delivery note. On rencontre aussi « packing slip » ou « packing list » pour la liste glissée dans le colis, et « proof of delivery » (POD) pour le document signé qui prouve la remise.'],
        ['Peut-on faire un bon de livraison sur Excel ?', 'Oui, mais il faut numéroter les bons à la main, retirer les quantités du stock et recopier les lignes dans la facture. Un logiciel de gestion de stock fait ces trois choses à partir du même document.'],
    ];
    $jsonLd = json_encode(['@context' => 'https://schema.org', '@graph' => [
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => url('/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Modèle de bon de livraison', 'item' => $url],
            ],
        ],
        [
            '@type' => 'DigitalDocument',
            'name' => 'Modèle de bon de livraison vierge (PDF)',
            'url' => url($pdf),
            'encodingFormat' => 'application/pdf',
            'inLanguage' => 'fr',
            'isAccessibleForFree' => true,
            'publisher' => ['@type' => 'Organization', '@id' => 'https://stokito.com/#org', 'name' => 'Stokito', 'url' => url('/')],
        ],
        [
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faqs),
        ],
    ]], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $a = 'font-semibold text-zinc-900 underline decoration-amber-400 decoration-2 underline-offset-4';
    $h2 = 'mt-16 mb-5 pt-4 border-t border-zinc-200 text-2xl sm:text-3xl font-bold tracking-tight leading-tight text-zinc-900 scroll-mt-24';
@endphp
@component('layouts.public', [
    'title' => 'Bon de livraison : exemple et modèle gratuit (PDF vierge) | Stokito',
    'description' => 'Bon de livraison : exemple rempli, modèle gratuit en PDF vierge, informations à indiquer, réserves à la réception, conservation et traduction en anglais.',
    'canonical' => $url,
    'jsonLd' => $jsonLd,
    'ogImage' => url('/images/bon-de-livraison/exemple-bon-de-livraison.webp'),
])
<div>
    {{-- HERO --}}
    <section class="bg-zinc-900 text-white">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 pt-10 pb-14 grid lg:grid-cols-2 gap-10 items-center">
            <div>
                <nav aria-label="Fil d’Ariane" class="text-xs text-zinc-400">
                    <a href="{{ url('/') }}" class="hover:text-white">Accueil</a> <span aria-hidden="true">/</span> <span class="text-zinc-300">Modèle de bon de livraison</span>
                </nav>
                <p class="mt-8 text-sm font-semibold text-amber-300">Gratuit · PDF vierge · exemple rempli</p>
                <h1 class="mt-3 text-4xl sm:text-5xl font-extrabold tracking-tight leading-[1.05]">Bon de livraison : modèle gratuit <span class="text-amber-300">(exemple + PDF vierge)</span></h1>
                <p class="mt-5 text-lg text-zinc-300 leading-relaxed">Un bon de livraison accompagne la marchandise et fait constater, par une signature, ce qui a été remis au client. Téléchargez le modèle vierge, voyez un exemple rempli et notez vos réserves correctement.</p>
                <div class="mt-7 flex flex-wrap gap-3">
                    <a href="{{ $pdf }}" download class="inline-flex items-center gap-2 h-12 px-6 rounded-lg bg-[#ffcc00] text-zinc-900 font-semibold hover:bg-[#ffd633]">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v12m0 0-5-5m5 5 5-5M5 20h14"/></svg>
                        Télécharger le PDF vierge
                    </a>
                    <a href="#exemple" class="inline-flex items-center h-12 px-6 rounded-lg border border-white/25 font-semibold hover:bg-white/10">Voir l’exemple</a>
                </div>
                <p class="mt-4 text-xs text-zinc-400">A4 · sans inscription · à imprimer</p>
            </div>
            <a href="{{ $pdf }}" download class="block mx-auto max-w-sm rotate-[-1.5deg] rounded-xl bg-white p-2 shadow-2xl shadow-black/40 hover:rotate-0 transition">
                <img src="/images/bon-de-livraison/modele-bon-de-livraison-vierge.webp" width="496" height="702" alt="Modèle de bon de livraison vierge en PDF : expéditeur, destinataire, quantités commandées et livrées, réserves et signatures" class="w-full rounded-md">
            </a>
        </div>
    </section>

    {{-- SOMMAIRE --}}
    <div class="max-w-3xl mx-auto px-4 sm:px-6 pt-12">
        <div class="bg-white border border-zinc-200 shadow-sm p-5 rounded-xl">
            <p class="text-xs font-semibold text-zinc-500">Sommaire</p>
            <ol class="mt-2 grid sm:grid-cols-2 gap-x-6 gap-y-1.5 text-[15px] list-decimal ps-5">
                <li><a href="#definition" class="{{ $a }}">Qu’est-ce qu’un bon de livraison ?</a></li>
                <li><a href="#modele" class="{{ $a }}">Modèle de bon de livraison PDF</a></li>
                <li><a href="#mentions" class="{{ $a }}">Les informations à indiquer</a></li>
                <li><a href="#exemple" class="{{ $a }}">Exemple de bon de livraison</a></li>
                <li><a href="#reserves" class="{{ $a }}">Réserves à la réception</a></li>
                <li><a href="#facture" class="{{ $a }}">Du bon de livraison à la facture</a></li>
                <li><a href="#anglais" class="{{ $a }}">Bon de livraison en anglais</a></li>
                <li><a href="#faq" class="{{ $a }}">Questions fréquentes</a></li>
            </ol>
        </div>
    </div>

    <article class="max-w-3xl mx-auto px-4 sm:px-6 py-12 text-[17px] leading-[1.85] text-zinc-700">

        <h2 id="definition" class="mt-4 mb-5 text-2xl sm:text-3xl font-bold tracking-tight leading-tight text-zinc-900 scroll-mt-24">Qu’est-ce qu’un bon de livraison ?</h2>
        <p class="mb-5">Le <strong class="text-zinc-900">bon de livraison</strong> (souvent abrégé « BL ») est le document que le fournisseur remet avec la marchandise. Il liste les articles et les quantités livrés. Le destinataire vérifie, note ses remarques et signe : les deux parties disposent alors de la même trace de la livraison.</p>
        <p class="mb-5">Il sert à trois choses : <strong class="text-zinc-900">prouver la remise</strong> de la marchandise, <strong class="text-zinc-900">préparer la facture</strong> à partir de ce qui a réellement été livré, et <strong class="text-zinc-900">tenir le stock</strong> à jour, des deux côtés.</p>

        <h2 id="modele" class="{{ $h2 }}">Modèle de bon de livraison PDF gratuit</h2>
        <p class="mb-5">Notre <strong class="text-zinc-900">modèle de bon de livraison</strong> tient sur une page A4 : expéditeur et destinataire, numéro et date, référence de la commande, onze lignes avec la quantité commandée et la quantité livrée, un cadre pour les réserves et deux signatures. Il n’affiche pas de prix.</p>
        <div class="my-8 grid sm:grid-cols-2 gap-4 not-prose">
            <a href="{{ $pdf }}" download class="group flex items-center gap-4 rounded-xl border border-zinc-200 bg-white p-4 hover:border-zinc-900 hover:shadow-lg transition">
                <span class="grid place-items-center w-12 h-12 shrink-0 rounded-lg bg-zinc-900 text-amber-300 text-sm font-bold">PDF</span>
                <span class="flex-1"><span class="block font-semibold text-zinc-900">Bon de livraison vierge</span><span class="block text-sm text-zinc-500">A4 · à imprimer</span></span>
                <svg class="w-5 h-5 text-zinc-400 group-hover:text-zinc-900" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v12m0 0-5-5m5 5 5-5M5 20h14"/></svg>
            </a>
            <a href="{{ $pdfEx }}" download class="group flex items-center gap-4 rounded-xl border border-zinc-200 bg-white p-4 hover:border-zinc-900 hover:shadow-lg transition">
                <span class="grid place-items-center w-12 h-12 shrink-0 rounded-lg bg-[#ffcc00] text-zinc-900 text-sm font-bold">PDF</span>
                <span class="flex-1"><span class="block font-semibold text-zinc-900">Exemple de bon de livraison rempli</span><span class="block text-sm text-zinc-500">avec des données fictives</span></span>
                <svg class="w-5 h-5 text-zinc-400 group-hover:text-zinc-900" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v12m0 0-5-5m5 5 5-5M5 20h14"/></svg>
            </a>
        </div>

        <h2 id="mentions" class="{{ $h2 }}">Les informations à indiquer sur un bon de livraison</h2>
        <p class="mb-5">Il n’existe pas de modèle officiel. Pour qu’il serve vraiment en cas de désaccord, un bon de livraison complet comporte en pratique :</p>
        <ul class="mb-6 list-disc ps-6 space-y-2">
            <li><strong class="text-zinc-900">un numéro et la date</strong> de livraison ;</li>
            <li><strong class="text-zinc-900">l’expéditeur et le destinataire</strong>, avec l’adresse de livraison si elle diffère de l’adresse du client ;</li>
            <li><strong class="text-zinc-900">la référence de la commande</strong> ou du devis accepté ;</li>
            <li><strong class="text-zinc-900">chaque article</strong> : référence, désignation, unité et quantité livrée ;</li>
            <li><strong class="text-zinc-900">le reste à livrer</strong> en cas de livraison partielle ;</li>
            <li><strong class="text-zinc-900">le nombre de colis</strong> ou de palettes ;</li>
            <li><strong class="text-zinc-900">les réserves</strong> du destinataire ;</li>
            <li><strong class="text-zinc-900">la signature</strong> de la personne qui réceptionne, avec son nom et la date.</li>
        </ul>
        <h3 class="mt-8 mb-3 text-xl font-bold text-zinc-900">Bon de livraison valorisé ou non valorisé</h3>
        <p class="mb-5">Un bon <strong class="text-zinc-900">non valorisé</strong> n’indique que les quantités : pratique quand le magasinier ou le chef de chantier qui réceptionne n’a pas à voir les tarifs. Un bon <strong class="text-zinc-900">valorisé</strong> ajoute les prix unitaires et les totaux, ce qui permet au client de contrôler le montant avant de recevoir la facture.</p>

        <h2 id="exemple" class="{{ $h2 }}">Exemple de bon de livraison rempli</h2>
        <p class="mb-5">Dans cet <strong class="text-zinc-900">exemple de bon de livraison</strong>, un négoce de matériaux livre un client sur un chantier (entreprises et numéros fictifs). Trois cornières manquent et une barre arrive tordue : les deux points sont écrits sur le bon avant la signature.</p>
        <figure class="my-8">
            <img src="/images/bon-de-livraison/exemple-bon-de-livraison.webp" width="909" height="1287" loading="lazy" alt="Exemple de bon de livraison rempli : quatre articles, quantités commandées et livrées, 12 cornières reçues sur 15 et réserve sur une barre tordue" class="w-full rounded-xl border border-zinc-200 shadow-lg">
            <figcaption class="mt-2 text-sm text-zinc-500">Exemple de bon de livraison (données fictives). <a href="{{ $pdfEx }}" download class="{{ $a }}">Télécharger cet exemple en PDF</a>.</figcaption>
        </figure>

        <h2 id="reserves" class="{{ $h2 }}">Réserves à la réception : que faire ?</h2>
        <p class="mb-5">Comptez et contrôlez <strong class="text-zinc-900">avant de signer</strong>. Écrivez des réserves précises : l’article, la quantité et le défaut constaté (« 1 barre de tube 40×40 tordue » plutôt que « sous réserve de déballage »). Prenez des photos et faites signer le livreur si possible.</p>
        <p class="mb-5">Quand la marchandise est livrée par un <strong class="text-zinc-900">transporteur</strong>, écrire sur le bon ne suffit pas toujours. Selon l’<a href="{{ $l1333 }}" target="_blank" rel="noopener" class="{{ $a }}">article L133-3 du Code de commerce</a>, pour une avarie ou une perte partielle, le destinataire doit lui notifier une protestation motivée, par lettre recommandée ou acte extrajudiciaire, dans les <strong class="text-zinc-900">trois jours</strong> qui suivent la réception, jours fériés non compris. Passé ce délai, il ne peut plus agir contre le transporteur. Des règles différentes s’appliquent notamment aux particuliers et aux déménagements.</p>

        <h2 id="facture" class="{{ $h2 }}">Du bon de livraison à la facture</h2>
        <p class="mb-5">La facture se prépare à partir de ce qui a été réellement livré, pas seulement de ce qui était commandé. Si vous livrez souvent le même client, vous pouvez regrouper plusieurs livraisons sur une <strong class="text-zinc-900">facture récapitulative</strong>, émise au plus tard à la fin du mois civil concerné (<a href="{{ $bofip }}" target="_blank" rel="noopener" class="{{ $a }}">BOFiP</a>).</p>
        <p class="mb-5">Gardez ensuite vos bons de livraison <strong class="text-zinc-900">dix ans à partir de la clôture de l’exercice</strong> : ce sont des pièces justificatives comptables (<a href="{{ $conserv }}" target="_blank" rel="noopener" class="{{ $a }}">Service-Public</a>).</p>
        <div class="my-6 overflow-x-auto rounded-xl border border-zinc-200 bg-white">
            <table class="w-full text-[15px]">
                <thead class="bg-zinc-50 text-zinc-500 text-sm"><tr><th class="text-start font-semibold px-4 py-3">Document</th><th class="text-start font-semibold px-4 py-3">Quand</th><th class="text-start font-semibold px-4 py-3">À quoi il sert</th></tr></thead>
                <tbody class="divide-y divide-zinc-100">
                    <tr><td class="px-4 py-3 font-semibold text-zinc-900">Devis</td><td class="px-4 py-3">Avant la vente</td><td class="px-4 py-3">Proposer un prix</td></tr>
                    <tr><td class="px-4 py-3 font-semibold text-zinc-900">Bon de commande</td><td class="px-4 py-3">À la commande</td><td class="px-4 py-3">Confirmer ce qui est commandé</td></tr>
                    <tr><td class="px-4 py-3 font-semibold text-zinc-900">Bon de livraison</td><td class="px-4 py-3">À la remise</td><td class="px-4 py-3">Constater ce qui est livré</td></tr>
                    <tr><td class="px-4 py-3 font-semibold text-zinc-900">Facture</td><td class="px-4 py-3">Après la livraison</td><td class="px-4 py-3">Demander le paiement</td></tr>
                </tbody>
            </table>
        </div>
        <p class="mb-5">Voir aussi la <a href="{{ route('seo.pro-forma') }}" class="{{ $a }}">facture pro forma</a>, le <a href="{{ route('seo.bon-de-commande') }}" class="{{ $a }}">modèle de bon de commande</a> et <a href="{{ route('blog.show', 'difference-devis-facture') }}" class="{{ $a }}">la différence entre un devis et une facture</a>.</p>

        <h2 id="anglais" class="{{ $h2 }}">Bon de livraison en anglais</h2>
        <p class="mb-5">Bon de livraison se dit <strong class="text-zinc-900">delivery note</strong>. Pour vos échanges avec un fournisseur ou un client étranger :</p>
        <div class="my-6 overflow-x-auto rounded-xl border border-zinc-200 bg-white">
            <table class="w-full text-[15px]">
                <thead class="bg-zinc-50 text-zinc-500 text-sm"><tr><th class="text-start font-semibold px-4 py-3">Français</th><th class="text-start font-semibold px-4 py-3">Anglais</th></tr></thead>
                <tbody class="divide-y divide-zinc-100">
                    @foreach ([['Bon de livraison', 'Delivery note'], ['Liste de colisage', 'Packing list / packing slip'], ['Preuve de livraison', 'Proof of delivery (POD)'], ['Quantité commandée', 'Quantity ordered'], ['Quantité livrée', 'Quantity delivered'], ['Reste à livrer', 'Back order'], ['Marchandise endommagée', 'Damaged goods'], ['Reçu par', 'Received by'], ['Bon de commande', 'Purchase order (PO)'], ['Facture', 'Invoice']] as [$fr, $en])
                        <tr><td class="px-4 py-3 font-semibold text-zinc-900">{{ $fr }}</td><td class="px-4 py-3" lang="en">{{ $en }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <h2 id="logiciel" class="{{ $h2 }}">Faire ses bons de livraison avec Stokito</h2>
        <p class="mb-5">Dans <a href="{{ url('/') }}" class="{{ $a }}">Stokito</a>, le bon de livraison est relié au reste :</p>
        <ul class="mb-6 list-disc ps-6 space-y-2">
            <li>un devis accepté devient un bon de livraison <strong class="text-zinc-900">sans ressaisie</strong>, avec un numéro automatique ;</li>
            <li>quand le bon passe en « Livré », le <strong class="text-zinc-900">stock baisse</strong> ;</li>
            <li>le PDF s’imprime <strong class="text-zinc-900">avec ou sans les prix</strong> ;</li>
            <li>le bouton « Facturer » crée la facture à partir du bon (un bon à la fois).</li>
        </ul>
        <p class="mb-5">Pour comparer avec d’autres outils : <a href="{{ route('seo.devis-bl-stock') }}" class="{{ $a }}">devis, bon de livraison et stock, quel logiciel gratuit&nbsp;?</a> Voir aussi notre <a href="{{ route('seo.logiciel-gratuit') }}" class="{{ $a }}">logiciel de gestion de stock gratuit</a> et le <a href="{{ route('seo.logiciel-devis-facture') }}" class="{{ $a }}">logiciel devis facture</a>.</p>
        <div class="my-8 rounded-2xl bg-zinc-900 text-white p-6 sm:p-8">
            <p class="text-xl font-bold">Arrêtez de recopier vos livraisons dans le stock</p>
            <p class="mt-2 text-zinc-300">Stokito a un plan gratuit, sans carte bancaire : devis, bons de livraison, stock et {{ \App\Support\Plans::FREE_INVOICES_PER_MONTH }} factures par mois.</p>
            <div class="mt-5 flex flex-wrap gap-3">
                <a href="{{ route('register') }}" class="inline-flex items-center h-11 px-5 rounded-lg bg-[#ffcc00] text-zinc-900 font-semibold">Créer un compte gratuit</a>
                <a href="{{ route('demo.login') }}" class="inline-flex items-center h-11 px-5 rounded-lg border border-white/25 font-semibold hover:bg-white/10">Tester la démo</a>
            </div>
        </div>

        <h2 id="faq" class="{{ $h2 }}">Questions fréquentes sur le bon de livraison</h2>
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
        <p class="mt-8 text-sm text-zinc-500">Sources consultées le 3 décembre 2026 : Légifrance (Code de commerce, L133-3 et L123-22), Service-Public Entreprendre (délais de conservation des documents) et BOFiP (date d’émission de la facture). Cette page ne remplace pas l’avis d’un professionnel.</p>
    </article>
</div>
@endcomponent
