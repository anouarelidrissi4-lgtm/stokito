{{-- SEO page (FR), 2026-12-08 — "facturation electronique micro entreprise" (3 600, KD 29), Semrush FR. Informational: what a
     micro-entrepreneur must do and when. The software angle stays in /logiciel-facturation-auto-entrepreneur, the general
     calendar in the blog article facture-electronique-obligatoire-2026-2027.
     Checked 2026-12-08: DGFiP fiches TPE 2, 4, 7, 8 (October 2026) and FAQ (free offers); BOFiP BOI-TVA-DECLA-20-30-50-30 and
     -20-30-60 of 30/09/2026 (franchise: every two calendar months, between the 25th and the end of the following month, nothing
     if no operation); Service-Public F23208 (penalties; new franchise wording since 1/9/2026, 293 B tolerated until 31/12/2027)
     and F31808 (four new mentions). Stokito is not a plateforme agréée and does no e-reporting; new documents print the CIBS wording (App\Support\MentionFranchise). --}}
@php
    $url = route('seo.efacture-micro');
    $blog = route('blog.show', 'facture-electronique-obligatoire-2026-2027');
    $free = \App\Support\Plans::FREE_INVOICES_PER_MONTH;
    $dgfip = 'https://www.impots.gouv.fr/sites/default/files/media/1_metier/2_professionnel/EV/2_gestion/290_facturation_electronique/';
    $fiche2 = $dgfip.'fiche-2_mon-entreprise-sera-t-elle-obligee-de-facturer-electroniquement.pdf';
    $fiche7 = $dgfip.'fiche-7_tpe_transmission-des-donnees-de-transaction.pdf';
    $fiche8 = $dgfip.'fiche-8_tpe_transmission-des-donnees-de-paiement.pdf';
    $bofip = 'https://bofip.impots.gouv.fr/bofip/13900-PGP.html/identifiant=BOI-TVA-DECLA-20-30-50-30-20260930';
    $spRegles = 'https://entreprendre.service-public.gouv.fr/vosdroits/F23208';
    $spPlateformes = 'https://entreprendre.service-public.gouv.fr/vosdroits/R74145';
    $impotsMention = 'https://www.impots.gouv.fr/professionnel/les-regimes-dimposition-la-tva';
    $mention = \App\Support\MentionFranchise::ACTUELLE;
    $faqs = [
        ['Je ne vends qu’à des particuliers : suis-je concerné ?', 'Oui. Vous devez pouvoir recevoir les factures électroniques de vos fournisseurs depuis le 1er septembre 2026, et transmettre à partir du 1er septembre 2027 les données de vos ventes (e-reporting). Vos factures aux particuliers, elles, ne passent pas par la facture électronique.'],
        ['Un PDF envoyé par e-mail suffit-il ?', 'Pas pour une facture à un professionnel établi en France à partir du 1er septembre 2027 : elle devra être électronique et passer par une plateforme agréée. Pour un particulier, vous pouvez continuer à remettre un PDF ou un papier.'],
        ['Faut-il payer une plateforme ?', 'Pas forcément. Selon la DGFiP, au 1er août 2026, plus d’une dizaine de plateformes sur les 150 agréées proposaient des offres gratuites ou sans surcoût pour les besoins essentiels des plus petites structures. Il n’existe pas de plateforme gratuite de l’État.'],
        ['Je n’ai fait aucune vente sur la période : dois-je transmettre quelque chose ?', 'Non. En l’absence d’opérations sur une période, aucune transmission n’est attendue (BOFiP).'],
        ['Je viens de créer mon auto-entreprise avec un petit chiffre d’affaires : suis-je dispensé ?', 'Non. La franchise en base de TVA ne dispense pas de la réforme : vous restez assujetti à la TVA, donc concerné en réception et en émission.'],
    ];
    $jsonLd = json_encode(['@context' => 'https://schema.org', '@graph' => [
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => url('/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Facture électronique Factur-X', 'item' => route('seo.factur-x')],
                ['@type' => 'ListItem', 'position' => 3, 'name' => 'Facturation électronique en micro-entreprise', 'item' => $url],
            ],
        ],
        [
            '@type' => 'Article',
            'headline' => 'Facturation électronique en micro-entreprise : ce qu’il faut faire, et quand',
            'inLanguage' => 'fr',
            'datePublished' => '2026-12-08',
            'dateModified' => '2026-12-08',
            'mainEntityOfPage' => $url,
            'author' => ['@type' => 'Organization', '@id' => 'https://stokito.com/#org', 'name' => 'Stokito', 'url' => 'https://stokito.com/'],
            'publisher' => ['@type' => 'Organization', '@id' => 'https://stokito.com/#org', 'name' => 'Stokito', 'url' => 'https://stokito.com/'],
            'citation' => [$fiche2, $bofip, $spRegles],
        ],
        [
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faqs),
        ],
    ]], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $a = 'font-semibold text-zinc-900 underline decoration-amber-400 decoration-2 underline-offset-4';
    $h2 = 'mt-16 mb-5 pt-4 border-t border-zinc-200 text-2xl sm:text-3xl font-bold tracking-tight leading-tight text-zinc-900 scroll-mt-24';
    $wrap = 'my-6 overflow-x-auto rounded-xl border border-zinc-200 bg-white';
    $th = 'text-start font-semibold px-4 py-3';
    $td = 'px-4 py-3 align-top';
    $cta = 'inline-flex items-center h-12 px-6 rounded-lg bg-[#ffcc00] text-zinc-900 font-semibold hover:bg-[#ffd633]';
@endphp
@component('layouts.public', [
    'title' => 'Facturation électronique micro-entreprise : quoi faire, quand',
    'description' => 'Facturation électronique en micro-entreprise : recevoir depuis septembre 2026, émettre en 2027, e-reporting tous les deux mois, nouvelle mention de TVA.',
    'canonical' => $url,
    'jsonLd' => $jsonLd,
])
<div>
    <section class="bg-zinc-900 text-white">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 pt-10 pb-14">
            <nav aria-label="Fil d’Ariane" class="text-xs text-zinc-400">
                <a href="{{ url('/') }}" class="hover:text-white">Accueil</a> <span aria-hidden="true">/</span>
                <a href="{{ route('seo.factur-x') }}" class="hover:text-white">Facture électronique</a> <span aria-hidden="true">/</span>
                <span class="text-zinc-300">Micro-entreprise</span>
            </nav>
            <p class="mt-8 text-sm font-semibold text-amber-300">Vérifié le 8 décembre 2026</p>
            <h1 class="mt-3 text-4xl sm:text-5xl font-extrabold tracking-tight leading-[1.05]">Facturation électronique en micro-entreprise : <span class="text-amber-300">ce qu’il faut faire, et quand</span></h1>
            <p class="mt-5 text-lg text-zinc-300 leading-relaxed">Oui, vous êtes concerné, <strong class="text-white">même sans TVA</strong>. Vous devez pouvoir recevoir des factures électroniques depuis le 1er septembre 2026. À partir du 1er septembre 2027, vous devrez aussi en émettre pour vos clients professionnels et transmettre les données de vos autres ventes.</p>
            <div class="mt-7 flex flex-wrap gap-3">
                <a href="#maintenant" class="{{ $cta }}">Voir quoi faire maintenant</a>
                <a href="#clients" class="inline-flex items-center h-12 px-6 rounded-lg border border-white/25 font-semibold hover:bg-white/10">Selon votre client</a>
            </div>
        </div>
    </section>

    <article class="max-w-3xl mx-auto px-4 sm:px-6 py-12 text-[17px] leading-[1.85] text-zinc-700">

        <h2 id="concerne" class="mt-4 mb-5 text-2xl sm:text-3xl font-bold tracking-tight leading-tight text-zinc-900 scroll-mt-24">Un auto-entrepreneur sans TVA est-il concerné ?</h2>
        <p class="mb-5">Oui. En franchise en base, vous ne facturez pas la TVA, mais vous restez <strong class="text-zinc-900">assujetti</strong> à la TVA. La <a href="{{ $fiche2 }}" target="_blank" rel="noopener" class="{{ $a }}">DGFiP le dit clairement</a> : tous les micro-entrepreneurs sont concernés, en réception et en émission.</p>
        <div class="{{ $wrap }}">
            <table class="w-full text-[15px]">
                <thead class="bg-zinc-50 text-zinc-500 text-sm"><tr><th class="{{ $th }}">Votre obligation</th><th class="{{ $th }}">Depuis ou à partir du</th></tr></thead>
                <tbody class="divide-y divide-zinc-100">
                    <tr><td class="{{ $td }}"><strong class="text-zinc-900">Recevoir</strong> les factures électroniques de vos fournisseurs</td><td class="{{ $td }}">1er septembre 2026 (en vigueur)</td></tr>
                    <tr><td class="{{ $td }}"><strong class="text-zinc-900">Émettre</strong> des factures électroniques aux professionnels établis en France</td><td class="{{ $td }}">1er septembre 2027</td></tr>
                    <tr><td class="{{ $td }}"><strong class="text-zinc-900">Transmettre</strong> les données des autres ventes et des paiements concernés (e-reporting)</td><td class="{{ $td }}">1er septembre 2027</td></tr>
                </tbody>
            </table>
        </div>

        <h2 id="clients" class="{{ $h2 }}">Selon votre client, que devez-vous faire en 2027 ?</h2>
        <div class="my-6 space-y-3">
            @foreach ([
                ['Un professionnel établi en France', 'électronique, par une plateforme agréée', 'la plateforme s’en charge à partir de la facture'],
                ['Un particulier, ou une association non assujettie', 'comme aujourd’hui', 'votre chiffre d’affaires par jour, sans aucune donnée personnelle'],
                ['Un professionnel à l’étranger', 'comme aujourd’hui', 'une partie des données de la facture'],
            ] as [$client, $facture, $donnees])
                <div class="rounded-xl border border-zinc-200 bg-white overflow-hidden text-[15px]">
                    <p class="bg-zinc-50 px-4 py-3 font-semibold text-zinc-900">Vous vendez à : {{ mb_strtolower(mb_substr($client, 0, 1)).mb_substr($client, 1) }}</p>
                    <dl class="grid sm:grid-cols-2 gap-x-6 gap-y-2 px-4 py-3">
                        <div><dt class="text-sm text-zinc-500">La facture</dt><dd>{{ $facture }}</dd></div>
                        <div><dt class="text-sm text-zinc-500">Ce qui part à l’administration</dt><dd>{{ $donnees }}</dd></div>
                    </dl>
                </div>
            @endforeach
        </div>
        <p class="mb-5">Les achats de biens et de services à des fournisseurs professionnels étrangers sont aussi à déclarer, sauf les importations de biens.</p>

        <h2 id="e-reporting" class="{{ $h2 }}">E-reporting en franchise de TVA : tous les deux mois</h2>
        <p class="mb-5">En franchise en base, la transmission se fait par <strong class="text-zinc-900">bimestre civil</strong> (janvier-février, mars-avril, etc.), par votre plateforme agréée, <strong class="text-zinc-900">entre le 25 et la fin du mois suivant</strong>.</p>
        <p class="mb-5 rounded-xl border-s-4 border-[#ffcc00] bg-zinc-50 px-5 py-4">Exemple : vos ventes aux particuliers de septembre et octobre 2027 sont à transmettre entre le 25 et le 30 novembre 2027.</p>
        <p class="mb-5">Deux types de données :</p>
        <ul class="mb-6 list-disc ps-6 space-y-2">
            <li>les <strong class="text-zinc-900">données de transaction</strong> : pour les particuliers, le chiffre d’affaires réalisé chaque jour, et non vente par vente (<a href="{{ $fiche7 }}" target="_blank" rel="noopener" class="{{ $a }}">fiche 7</a>) ;</li>
            <li>les <strong class="text-zinc-900">données de paiement</strong> : date et montant encaissés, pour les opérations dont la TVA est exigible à l’encaissement, comme les prestations de services et les acomptes (<a href="{{ $fiche8 }}" target="_blank" rel="noopener" class="{{ $a }}">fiche 8</a>).</li>
        </ul>
        <p class="mb-5">Sans aucune opération sur la période, rien n’est à envoyer.</p>

        <h2 id="mention" class="{{ $h2 }}">La mention « TVA non applicable » a changé</h2>
        <p class="mb-5">Depuis le 1er septembre 2026, la référence à l’article 293 B du CGI est à remplacer par :</p>
        <p class="mb-5 rounded-xl border-2 border-zinc-900 px-5 py-4 font-semibold text-zinc-900">« {{ $mention }} »</p>
        <p class="mb-5">Une tolérance est admise <strong class="text-zinc-900">jusqu’au 31 décembre 2027</strong> : l’ancienne mention « art. 293 B du CGI » reste acceptée d’ici là (<a href="{{ $spRegles }}" target="_blank" rel="noopener" class="{{ $a }}">Service-Public</a>). Le texte ci-dessus est celui d’<a href="{{ $impotsMention }}" target="_blank" rel="noopener" class="{{ $a }}">impots.gouv.fr</a> ; Service-Public écrit « art. L. 223 et s. ».</p>
        <p class="mb-5">À partir du 1er septembre 2027, les micro-entreprises ajoutent aussi <strong class="text-zinc-900">quatre mentions</strong> : le SIREN du client professionnel, la nature de l’opération (biens, services ou les deux), l’adresse de livraison si elle est différente, et l’option pour la TVA d’après les débits quand elle existe.</p>

        <h2 id="maintenant" class="{{ $h2 }}">Que faire maintenant : 5 étapes</h2>
        <ol class="mb-6 list-decimal ps-6 space-y-2">
            <li><strong class="text-zinc-900">Choisissez une plateforme agréée</strong> pour recevoir vos factures, dans la <a href="{{ $spPlateformes }}" target="_blank" rel="noopener" class="{{ $a }}">liste officielle</a>.</li>
            <li><strong class="text-zinc-900">Vérifiez que vous figurez</strong> dans l’<a href="{{ route('seo.annuaire-efacture') }}" class="{{ $a }}">annuaire de la facturation électronique</a>.</li>
            <li><strong class="text-zinc-900">Complétez vos fiches clients</strong> professionnels : SIREN et raison sociale.</li>
            <li><strong class="text-zinc-900">Demandez à votre logiciel</strong> (facturation, caisse) comment il se connecte à une plateforme agréée.</li>
            <li><strong class="text-zinc-900">Faites un essai</strong> avant septembre 2027.</li>
        </ol>

        <h2 id="sanctions" class="{{ $h2 }}">Les amendes prévues</h2>
        <div class="{{ $wrap }}">
            <table class="w-full text-[15px]">
                <thead class="bg-zinc-50 text-zinc-500 text-sm"><tr><th class="{{ $th }}">Manquement</th><th class="{{ $th }}">Amende</th></tr></thead>
                <tbody class="divide-y divide-zinc-100">
                    <tr><td class="{{ $td }} font-semibold text-zinc-900">Facture non émise en électronique</td><td class="{{ $td }}">50 € par facture, 15 000 € par an au maximum</td></tr>
                    <tr><td class="{{ $td }} font-semibold text-zinc-900">Données non transmises</td><td class="{{ $td }}">500 €, 15 000 € par an au maximum</td></tr>
                    <tr><td class="{{ $td }} font-semibold text-zinc-900">Pas de plateforme pour recevoir</td><td class="{{ $td }}">mise en demeure de 3 mois, puis 500 €, puis 1 000 € tous les 3 mois si rien ne change</td></tr>
                </tbody>
            </table>
        </div>
        <p class="mb-5">Pour les données, il n’y a pas d’amende à la première infraction sur quatre ans si elle est réparée spontanément ou dans les 30 jours après la demande de l’administration. Le calendrier général est dans notre article <a href="{{ $blog }}" class="{{ $a }}">facture électronique obligatoire 2026-2027</a>.</p>

        <h2 id="stokito" class="{{ $h2 }}">Et avec Stokito ?</h2>
        <ul class="mb-6 list-disc ps-6 space-y-2">
            <li>vos factures sont créées au format <a href="{{ route('seo.factur-x') }}" class="{{ $a }}">Factur-X</a>, avec le SIREN du client et la nature de l’opération ;</li>
            <li>en franchise en base, la nouvelle mention (art. L. 223-3 du CIBS) s’imprime toute seule sur vos nouveaux documents ;</li>
            <li>Stokito <strong class="text-zinc-900">n’est pas une plateforme agréée</strong> et ne fait pas l’e-reporting : pour transmettre, vous passerez par la plateforme de votre choix.</li>
        </ul>
        <p class="mb-5">Pour les devis, les factures et les relances au quotidien, voyez la <a href="{{ route('seo.facturation-auto-entrepreneur') }}" class="{{ $a }}">facturation auto-entrepreneur</a>.</p>
        <div class="my-8 rounded-2xl bg-zinc-900 text-white p-6 sm:p-8">
            <p class="text-xl font-bold">Commencez par des factures propres</p>
            <p class="mt-2 text-zinc-300">Plan gratuit : {{ $free }} factures par mois, devis et bons de livraison, sans carte bancaire.</p>
            <div class="mt-5 flex flex-wrap gap-3">
                <a href="{{ route('register') }}" class="{{ $cta }}">Créer un compte gratuit</a>
                <a href="{{ route('demo.login') }}" rel="nofollow" class="inline-flex items-center h-12 px-6 rounded-lg border border-white/25 font-semibold hover:bg-white/10">Tester la démo</a>
            </div>
        </div>

        <p class="mb-5">Pour approfondir : <a href="{{ route('blog.show', 'mentions-obligatoires-facture-2026') }}" class="{{ $a }}">mentions obligatoires sur une facture</a>. Voir aussi : <a href="{{ route('blog.show', 'duree-conservation-factures-documents-entreprise') }}" class="{{ $a }}">durée de conservation des factures</a>.</p>

        <h2 id="faq" class="{{ $h2 }}">Questions fréquentes</h2>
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

        <p class="mt-10 text-sm text-zinc-500">Sources, consultées le 8 décembre 2026 : DGFiP, fiches <a href="{{ $fiche2 }}" target="_blank" rel="noopener" class="underline">2</a>, <a href="{{ $fiche7 }}" target="_blank" rel="noopener" class="underline">7</a> et <a href="{{ $fiche8 }}" target="_blank" rel="noopener" class="underline">8</a> pour les TPE ; <a href="{{ $bofip }}" target="_blank" rel="noopener" class="underline">BOFiP, transmission des données de transaction</a> ; Service-Public, <a href="{{ $spRegles }}" target="_blank" rel="noopener" class="underline">règles de facturation</a>. Page informative : elle ne remplace pas l’avis d’un expert-comptable.</p>
    </article>
</div>
@endcomponent
