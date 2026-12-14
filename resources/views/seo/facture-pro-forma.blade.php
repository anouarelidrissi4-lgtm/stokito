{{-- SEO page (FR), 2026-12-03 — "facture pro forma" (2 900, KD 23). Semrush FR, 2026-12-03.
     No official page read on 2026-12-03 defines the pro forma (service-public F31808, F23208, F31412; BOFiP 140-PGP, 13245-PGP):
     the page presents it as usual practice. The CTA is the free generator, which has a real "Pro forma" document type. --}}
@php
    $url = route('seo.pro-forma');
    $gen = route('seo.generateur-facture');
    $faqs = [
        ['Qu’est-ce qu’une facture pro forma ?', 'Un document qui présente une vente comme le ferait une facture, avant qu’elle ait lieu. Il sert à informer : ce n’est pas la facture de la vente et il ne demande pas, à lui seul, un paiement dû.'],
        ['Quelle différence entre un devis et une facture pro forma ?', 'Le devis est une offre : accepté et signé, il engage les deux parties. La pro forma sert surtout à montrer à un tiers (banque, douane, service achats) à quoi ressemblera la facture.'],
        ['Une facture pro forma est-elle obligatoire ?', 'À notre connaissance, aucun texte général ne l’impose en France. Elle est établie à la demande d’un client, d’un financeur ou pour des formalités.'],
        ['Peut-on payer une facture pro forma ?', 'Un client peut verser une somme à partir d’une pro forma, mais elle ne remplace pas la facture : pour la somme encaissée, établissez une facture d’acompte, puis la facture définitive.'],
        ['Faut-il numéroter une facture pro forma ?', 'Donnez-lui sa propre série (par exemple PF-2026-001). Elle ne doit pas prendre un numéro dans la suite chronologique de vos factures, qui doit rester continue.'],
        ['Comment dit-on facture pro forma en anglais ?', 'Pro forma invoice.'],
    ];
    $jsonLd = json_encode(['@context' => 'https://schema.org', '@graph' => [
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => url('/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Facture pro forma', 'item' => $url],
            ],
        ],
        [
            '@type' => 'Article', 'headline' => 'Facture pro forma : définition, mentions et modèle', 'url' => $url, 'inLanguage' => 'fr',
            'datePublished' => '2026-12-03', 'dateModified' => '2026-12-03',
            'author' => ['@type' => 'Organization', '@id' => 'https://stokito.com/#org', 'name' => 'Stokito', 'url' => url('/')],
            'publisher' => ['@type' => 'Organization', '@id' => 'https://stokito.com/#org', 'name' => 'Stokito', 'url' => url('/')],
        ],
        [
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faqs),
        ],
    ]], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $a = 'font-semibold text-zinc-900 underline decoration-amber-400 decoration-2 underline-offset-4';
    $h2 = 'mt-16 mb-5 pt-4 border-t border-zinc-200 text-2xl sm:text-3xl font-bold tracking-tight leading-tight text-zinc-900 scroll-mt-24';
    $th = 'text-start font-semibold px-4 py-3';
@endphp
@component('layouts.public', [
    'title' => 'Facture pro forma : définition, mentions et modèle gratuit | Stokito',
    'description' => 'Facture pro forma : à quoi elle sert, ce qu’il faut y écrire, différence avec le devis et la facture, et comment la créer gratuitement en PDF.',
    'canonical' => $url,
    'jsonLd' => $jsonLd,
])
<div>
    <section class="bg-zinc-900 text-white">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 pt-10 pb-14">
            <nav aria-label="Fil d’Ariane" class="text-xs text-zinc-400">
                <a href="{{ url('/') }}" class="hover:text-white">Accueil</a> <span aria-hidden="true">/</span> <span class="text-zinc-300">Facture pro forma</span>
            </nav>
            <p class="mt-8 text-sm font-semibold text-amber-300">Définition · mentions · PDF gratuit</p>
            <h1 class="mt-3 text-4xl sm:text-5xl font-extrabold tracking-tight leading-[1.05]">Facture pro forma : <span class="text-amber-300">à quoi elle sert</span></h1>
            <p class="mt-5 text-lg text-zinc-300 leading-relaxed">Une <strong class="text-white">facture pro forma</strong> montre à l’avance ce que contiendra la facture d’une vente. C’est un document d’information : <strong class="text-white">ce n’est pas une facture</strong>.</p>
            <div class="mt-7 flex flex-wrap gap-3">
                <a href="{{ $gen }}" class="inline-flex items-center h-12 px-6 rounded-lg bg-[#ffcc00] text-zinc-900 font-semibold hover:bg-[#ffd633]">Créer une pro forma en PDF</a>
                <a href="#mentions" class="inline-flex items-center h-12 px-6 rounded-lg border border-white/25 font-semibold hover:bg-white/10">Les mentions</a>
            </div>
        </div>
    </section>

    <article class="max-w-3xl mx-auto px-4 sm:px-6 py-12 text-[17px] leading-[1.85] text-zinc-700">

        <h2 id="definition" class="mt-4 mb-5 text-2xl sm:text-3xl font-bold tracking-tight leading-tight text-zinc-900 scroll-mt-24">Qu’est-ce qu’une facture pro forma ?</h2>
        <p class="mb-5">« Pro forma » signifie « pour la forme ». Le document reprend la présentation d’une facture (vendeur, client, articles, prix, TVA, total) alors que la vente n’est pas encore faite. Dans l’usage, il n’a pas de valeur comptable : il ne s’enregistre pas en comptabilité et ne permet pas à votre client de déduire de TVA.</p>

        <h2 id="usages" class="{{ $h2 }}">Quand utiliser une facture pro forma ?</h2>
        <ul class="mb-6 list-disc ps-6 space-y-2">
            <li><strong class="text-zinc-900">Douane et export</strong> : indiquer la nature et la valeur des marchandises avant leur départ.</li>
            <li><strong class="text-zinc-900">Financement</strong> : une banque ou un organisme veut voir le montant exact d’un achat avant d’accorder un prêt.</li>
            <li><strong class="text-zinc-900">Service achats</strong> : un client a besoin d’un document au format facture pour valider une commande en interne.</li>
        </ul>
        <p class="mb-5">Les exigences varient selon le destinataire : demandez-lui les informations qu’il attend avant de rédiger.</p>

        <h2 id="mentions" class="{{ $h2 }}">Ce qu’il faut écrire sur une pro forma</h2>
        <ul class="mb-6 list-disc ps-6 space-y-2">
            <li>la mention <strong class="text-zinc-900">« Facture pro forma »</strong>, bien visible, pour qu’on ne la confonde pas avec une facture ;</li>
            <li>un numéro dans une <strong class="text-zinc-900">série à part</strong> et la date ;</li>
            <li>vos coordonnées et identifiants, ceux du client ;</li>
            <li>chaque article ou prestation : désignation, quantité, prix unitaire HT, taux de TVA ;</li>
            <li>les totaux HT, TVA et TTC ;</li>
            <li>la durée de validité des prix et les conditions de paiement et de livraison.</li>
        </ul>

        <h2 id="difference" class="{{ $h2 }}">Devis, pro forma, facture : les différences</h2>
        <div class="my-6 overflow-x-auto rounded-xl border border-zinc-200 bg-white">
            <table class="w-full text-[15px]">
                <thead class="bg-zinc-50 text-zinc-500 text-sm"><tr><th class="{{ $th }}">Document</th><th class="{{ $th }}">Rôle</th><th class="{{ $th }}">Comptabilité</th></tr></thead>
                <tbody class="divide-y divide-zinc-100">
                    <tr><td class="px-4 py-3 font-semibold text-zinc-900">Devis</td><td class="px-4 py-3">Offre de prix, engage une fois acceptée</td><td class="px-4 py-3">Non enregistré</td></tr>
                    <tr><td class="px-4 py-3 font-semibold text-zinc-900">Facture pro forma</td><td class="px-4 py-3">Aperçu de la facture, pour information</td><td class="px-4 py-3">Non enregistrée</td></tr>
                    <tr><td class="px-4 py-3 font-semibold text-zinc-900"><a href="{{ route('seo.facture-acompte') }}" class="{{ $a }}">Facture d’acompte</a></td><td class="px-4 py-3">Constate une somme demandée ou versée avant la fin de la vente</td><td class="px-4 py-3">Enregistrée</td></tr>
                    <tr><td class="px-4 py-3 font-semibold text-zinc-900">Facture</td><td class="px-4 py-3">Constate la vente et demande le paiement</td><td class="px-4 py-3">Enregistrée</td></tr>
                </tbody>
            </table>
        </div>
        <p class="mb-5">Pour corriger une facture déjà émise, voyez la <a href="{{ route('seo.facture-avoir') }}" class="{{ $a }}">facture d’avoir</a>. Détails dans notre article <a href="{{ route('blog.show', 'difference-devis-facture') }}" class="{{ $a }}">différence entre devis et facture</a>.</p>

        <h2 id="creer" class="{{ $h2 }}">Créer une facture pro forma gratuitement</h2>
        <ol class="mb-6 list-decimal ps-6 space-y-2">
            <li>Ouvrez le <a href="{{ $gen }}" class="{{ $a }}">générateur de facture PDF</a>.</li>
            <li>Choisissez le type de document <strong class="text-zinc-900">« Pro forma »</strong>.</li>
            <li>Remplissez vos informations, celles du client et les lignes.</li>
            <li>Téléchargez le PDF : il porte le titre « Facture pro forma » et la mention « sans valeur de facture ».</li>
        </ol>
        <p class="mb-5">Sans inscription, et vos données restent dans votre navigateur. Les PDF gratuits portent la mention « Créée avec Stokito ».</p>
        <p class="mb-5">Quand la vente se confirme, passez au <a href="{{ route('seo.logiciel-devis-facture') }}" class="{{ $a }}">logiciel devis facture</a> pour garder vos clients, vos numéros et vos règlements, ou préparez la livraison avec un <a href="{{ route('seo.bon-de-livraison') }}" class="{{ $a }}">bon de livraison</a>.</p>

        <p class="mb-5">Pour approfondir : <a href="{{ route('blog.show', 'facture-acompte-avoir-pro-forma-difference') }}" class="{{ $a }}">acompte, avoir ou pro forma : quel document choisir</a> et <a href="{{ route('blog.show', 'mentions-obligatoires-facture-2026') }}" class="{{ $a }}">mentions obligatoires sur une facture</a>.</p>

        <h2 id="faq" class="{{ $h2 }}">Questions fréquentes sur la facture pro forma</h2>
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
        <p class="mt-8 text-sm text-zinc-500">La facture pro forma décrit ici un usage commercial courant. Cette page ne remplace pas l’avis d’un expert-comptable ou, pour l’export, d’un commissionnaire en douane.</p>
    </article>
</div>
@endcomponent
