{{-- SEO page (FR), 2026-12-08 — "annuaire facture electronique" (6 600, KD 27), Semrush FR. Informational: how to check a company
     in the official directory. The calendar and penalties stay in the blog article facture-electronique-obligatoire-2026-2027.
     Checked 2026-12-08: Service-Public R74135 (what it shows, AIFE search tool) and F39785 (platform + addresses, change of platform,
     15 working days, 1 year); DGFiP FAQ (client without platform); DGFiP guide pratique q.10 and q.26 (fed by the platforms, client
     not found, 3 months formal notice); the official tool asks for a captcha before any search (its search fields were NOT seen,
     so the page does not name them). Stokito is not a plateforme agréée and does not query the directory. --}}
@php
    $url = route('seo.annuaire-efacture');
    $blog = route('blog.show', 'facture-electronique-obligatoire-2026-2027');
    $officiel = 'https://facturation.chorus-pro.gouv.fr/annuaire/';
    $spAnnuaire = 'https://entreprendre.service-public.gouv.fr/vosdroits/R74135';
    $spConformite = 'https://entreprendre.service-public.gouv.fr/vosdroits/F39785';
    $spPlateformes = 'https://entreprendre.service-public.gouv.fr/vosdroits/R74145';
    $dgfipBase = 'https://www.impots.gouv.fr/sites/default/files/media/1_metier/2_professionnel/EV/2_gestion/290_facturation_electronique/';
    $faqs = [
        ['Où consulter l’annuaire de la facture électronique ?', 'Sur l’outil de recherche de l’État, à l’adresse facturation.chorus-pro.gouv.fr/annuaire, géré par l’AIFE. Service-Public renvoie vers cet outil. Il demande de recopier les caractères d’une image avant la recherche.'],
        ['Faut-il s’inscrire soi-même dans l’annuaire ?', 'L’annuaire est alimenté par les informations que transmettent les plateformes agréées. La démarche passe donc par la plateforme que vous avez choisie : demandez-lui de confirmer que votre entreprise y figure.'],
        ['L’annuaire et la liste des plateformes agréées, est-ce la même chose ?', 'Non. La liste des plateformes agréées recense les prestataires immatriculés par l’administration. L’annuaire recense les entreprises et indique, pour chacune, la plateforme qui reçoit ses factures.'],
        ['Les auto-entrepreneurs sont-ils concernés par l’annuaire ?', 'Oui. Depuis le 1er septembre 2026, une micro-entreprise doit pouvoir recevoir des factures électroniques, par une plateforme agréée. Elle devra aussi en émettre pour ses clients professionnels en France à partir du 1er septembre 2027.'],
        ['Mes clients particuliers sont-ils dans l’annuaire ?', 'Non. L’annuaire recense les entreprises et les entités publiques soumises aux obligations d’émettre et de recevoir des factures électroniques.'],
        ['Stokito consulte-t-il l’annuaire à ma place ?', 'Non. Stokito n’est pas une plateforme agréée et n’interroge pas l’annuaire. Il crée vos factures au format Factur-X, avec le SIREN de votre client quand sa fiche le contient.'],
    ];
    $jsonLd = json_encode(['@context' => 'https://schema.org', '@graph' => [
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => url('/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Facture électronique Factur-X', 'item' => route('seo.factur-x')],
                ['@type' => 'ListItem', 'position' => 3, 'name' => 'Annuaire de la facturation électronique', 'item' => $url],
            ],
        ],
        [
            '@type' => 'Article',
            'headline' => 'Annuaire de la facturation électronique : vérifier qu’une entreprise y figure',
            'inLanguage' => 'fr',
            'datePublished' => '2026-12-08',
            'dateModified' => '2026-12-08',
            'mainEntityOfPage' => $url,
            'author' => ['@type' => 'Organization', '@id' => 'https://stokito.com/#org', 'name' => 'Stokito', 'url' => 'https://stokito.com/'],
            'publisher' => ['@type' => 'Organization', '@id' => 'https://stokito.com/#org', 'name' => 'Stokito', 'url' => 'https://stokito.com/'],
            'citation' => [$spAnnuaire, $spConformite],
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
    $box = 'flex-1 rounded-xl border-2 border-zinc-900 px-4 py-3 text-center text-[15px] leading-snug';
@endphp
@component('layouts.public', [
    'title' => 'Annuaire facture électronique : vérifier une entreprise',
    'description' => 'Annuaire de la facturation électronique : où le consulter, ce qu’il affiche, et que faire si votre entreprise ou votre client n’y figure pas.',
    'canonical' => $url,
    'jsonLd' => $jsonLd,
])
<div>
    <section class="bg-zinc-900 text-white">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 pt-10 pb-14">
            <nav aria-label="Fil d’Ariane" class="text-xs text-zinc-400">
                <a href="{{ url('/') }}" class="hover:text-white">Accueil</a> <span aria-hidden="true">/</span>
                <a href="{{ route('seo.factur-x') }}" class="hover:text-white">Facture électronique</a> <span aria-hidden="true">/</span>
                <span class="text-zinc-300">Annuaire</span>
            </nav>
            <p class="mt-8 text-sm font-semibold text-amber-300">Vérifié le 8 décembre 2026</p>
            <h1 class="mt-3 text-4xl sm:text-5xl font-extrabold tracking-tight leading-[1.05]">Annuaire de la facturation électronique : <span class="text-amber-300">vérifier qu’une entreprise y figure</span></h1>
            <p class="mt-5 text-lg text-zinc-300 leading-relaxed">C’est le répertoire de l’État qui indique, pour chaque entreprise concernée, <strong class="text-white">la plateforme agréée qui reçoit ses factures</strong> et ses adresses de facturation électronique. On le consulte en ligne.</p>
            <div class="mt-7 flex flex-wrap gap-3">
                <a href="{{ $officiel }}" target="_blank" rel="noopener" class="{{ $cta }}">Ouvrir l’annuaire officiel ↗</a>
                <a href="#client-absent" class="inline-flex items-center h-12 px-6 rounded-lg border border-white/25 font-semibold hover:bg-white/10">Mon client n’y est pas</a>
            </div>
            <p class="mt-4 text-sm text-zinc-400">Stokito n’est ni l’annuaire ni une plateforme agréée : ce guide explique comment s’en servir.</p>
        </div>
    </section>

    <article class="max-w-3xl mx-auto px-4 sm:px-6 py-12 text-[17px] leading-[1.85] text-zinc-700">

        <h2 id="definition" class="mt-4 mb-5 text-2xl sm:text-3xl font-bold tracking-tight leading-tight text-zinc-900 scroll-mt-24">À quoi sert l’annuaire ?</h2>
        <p class="mb-5">Une facture électronique ne part pas par e-mail : elle va de la plateforme du fournisseur à celle du client. Pour savoir où l’envoyer, les plateformes s’appuient sur l’<strong class="text-zinc-900">annuaire de la facturation électronique</strong>.</p>
        <div class="my-6 flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
            <div class="{{ $box }}"><strong class="block text-zinc-900">Votre plateforme</strong>a la facture à envoyer</div>
            <span class="text-center text-xl font-bold text-zinc-400 rotate-90 sm:rotate-0" aria-hidden="true">→</span>
            <div class="{{ $box }} bg-[#ffcc00] text-zinc-900"><strong class="block">Annuaire</strong>qui reçoit, et à quelle adresse ?</div>
            <span class="text-center text-xl font-bold text-zinc-400 rotate-90 sm:rotate-0" aria-hidden="true">→</span>
            <div class="{{ $box }}"><strong class="block text-zinc-900">Plateforme du client</strong>reçoit la facture</div>
        </div>
        <div class="{{ $wrap }}">
            <table class="w-full text-[15px]">
                <tbody class="divide-y divide-zinc-100">
                    <tr><td class="{{ $td }} font-semibold text-zinc-900">Qui y figure</td><td class="{{ $td }}">les entreprises et entités publiques soumises aux obligations d’émettre et de recevoir des factures électroniques</td></tr>
                    <tr><td class="{{ $td }} font-semibold text-zinc-900">Ce qu’il indique</td><td class="{{ $td }}">la plateforme agréée de réception et les adresses de facturation électronique</td></tr>
                    <tr><td class="{{ $td }} font-semibold text-zinc-900">Qui l’alimente</td><td class="{{ $td }}">les plateformes agréées, avec les informations qu’elles transmettent</td></tr>
                    <tr><td class="{{ $td }} font-semibold text-zinc-900">Outil de recherche</td><td class="{{ $td }}">géré par l’AIFE, l’Agence pour l’informatique financière de l’État</td></tr>
                </tbody>
            </table>
        </div>
        <p class="mb-5">L’<strong class="text-zinc-900">adresse de facturation électronique</strong> n’est pas une adresse e-mail : elle sert à acheminer les factures entre plateformes.</p>

        <h2 id="consulter" class="{{ $h2 }}">Comment consulter l’annuaire</h2>
        <ol class="mb-6 list-decimal ps-6 space-y-2">
            <li>Ouvrez l’<a href="{{ $officiel }}" target="_blank" rel="noopener" class="{{ $a }}">outil officiel de l’annuaire</a> (adresse en <strong class="text-zinc-900">.gouv.fr</strong>).</li>
            <li>Recopiez les caractères de l’image : le site vérifie que vous n’êtes pas un robot.</li>
            <li>Recherchez l’entreprise, en ayant sous la main son <strong class="text-zinc-900">SIREN</strong> et sa raison sociale.</li>
            <li>Regardez si elle est raccordée à une plateforme agréée, et relevez son adresse de facturation électronique.</li>
        </ol>
        <p class="mb-5">Commencez par votre propre entreprise : c’est la façon la plus simple de savoir si vos fournisseurs peuvent vous envoyer leurs factures.</p>

        <h2 id="entreprise-absente" class="{{ $h2 }}">Mon entreprise n’apparaît pas : que faire ?</h2>
        <ol class="mb-6 list-decimal ps-6 space-y-2">
            <li><strong class="text-zinc-900">Avez-vous une plateforme de réception ?</strong> Elle est obligatoire pour toutes les entreprises concernées depuis le 1er septembre 2026, micro-entreprises comprises. La <a href="{{ $spPlateformes }}" target="_blank" rel="noopener" class="{{ $a }}">liste des plateformes agréées</a> est publiée par l’administration.</li>
            <li><strong class="text-zinc-900">Demandez à votre plateforme</strong> si elle a bien enregistré votre entreprise, avec le bon SIREN et le bon établissement.</li>
            <li><strong class="text-zinc-900">Revérifiez ensuite</strong> dans l’annuaire.</li>
        </ol>
        <p class="mb-5">Sans plateforme de réception, le texte prévoit une <strong class="text-zinc-900">mise en demeure</strong> de se conformer sous trois mois avant toute amende. Le détail des sanctions et du calendrier est dans notre article <a href="{{ $blog }}" class="{{ $a }}">facture électronique obligatoire 2026-2027</a>.</p>

        <h2 id="client-absent" class="{{ $h2 }}">Mon client n’est pas dans l’annuaire : comment lui facturer ?</h2>
        <p class="mb-5">Vérifiez d’abord que la facture doit passer par une plateforme : cela vise les factures entre entreprises établies en France, et seulement à partir de votre date d’obligation. Pour les PME et les micro-entreprises, l’émission obligatoire commence le <strong class="text-zinc-900">1er septembre 2027</strong> : d’ici là, vous pouvez facturer comme avant.</p>
        <p class="mb-5">Si vous devez déjà émettre en électronique :</p>
        <ol class="mb-6 list-decimal ps-6 space-y-2">
            <li>vérifiez ce que vous avez saisi : <strong class="text-zinc-900">SIREN, SIRET, établissement destinataire, dénomination</strong> ;</li>
            <li>demandez à votre plateforme s’il s’agit d’une donnée erronée, d’une mise à jour qui manque ou d’un problème d’acheminement ;</li>
            <li>contactez votre client pour confirmer ses informations de réception, et gardez une trace de la demande ;</li>
            <li>si la facture ne peut pas attendre, envoyez-la exceptionnellement par e-mail ou par courrier.</li>
        </ol>
        <p class="mb-5">Selon la DGFiP, cet envoi par e-mail ou courrier ne change rien à votre créance ni au paiement. Il ne crée pas une deuxième facture : ne doublez pas systématiquement vos envois.</p>

        <h2 id="changer" class="{{ $h2 }}">Changer de plateforme : et ma fiche ?</h2>
        <p class="mb-5">C’est la <strong class="text-zinc-900">nouvelle plateforme</strong> qui fait les démarches et met à jour vos informations dans l’annuaire. D’après Service-Public, elles sont enregistrées au plus tard <strong class="text-zinc-900">15 jours ouvrables</strong> après l’accord de l’ancienne plateforme (ou à la fin du délai dont elle dispose pour s’y opposer), et l’ancienne continue d’assurer certains services pendant <strong class="text-zinc-900">un an</strong> pour que la réception ne s’interrompe pas.</p>

        <h2 id="preparer" class="{{ $h2 }}">Préparer vos fiches clients dès maintenant</h2>
        <p class="mb-5">Une donnée fausse ou incomplète suffit à ne pas trouver un client. Avant septembre 2027, notez pour chaque client professionnel :</p>
        <ul class="mb-6 list-disc ps-6 space-y-2">
            <li>son <strong class="text-zinc-900">SIREN ou SIRET</strong> ;</li>
            <li>sa raison sociale exacte ;</li>
            <li>l’adresse de livraison quand elle diffère de son adresse.</li>
        </ul>
        <p class="mb-5">Dans Stokito, le champ « SIRET / N° TVA » de la fiche client reprend ce numéro sur vos factures au format <a href="{{ route('seo.factur-x') }}" class="{{ $a }}">Factur-X</a>, sur le PDF et dans le fichier XML. Auto-entrepreneur ? Lisez la <a href="{{ route('seo.efacture-micro') }}" class="{{ $a }}">facturation électronique en micro-entreprise</a> et voyez la <a href="{{ route('seo.facturation-auto-entrepreneur') }}" class="{{ $a }}">facturation auto-entrepreneur</a>.</p>
        <div class="my-8 rounded-2xl bg-zinc-900 text-white p-6 sm:p-8">
            <p class="text-xl font-bold">Des factures Factur-X avec vos fiches clients à jour</p>
            <p class="mt-2 text-zinc-300">Devis, bons de livraison, factures et stock. Pour la transmission, vous choisissez votre plateforme agréée.</p>
            <div class="mt-5 flex flex-wrap gap-3">
                <a href="{{ route('register') }}" class="{{ $cta }}">Créer un compte gratuit</a>
                <a href="{{ route('demo.login') }}" rel="nofollow" class="inline-flex items-center h-12 px-6 rounded-lg border border-white/25 font-semibold hover:bg-white/10">Tester la démo</a>
            </div>
        </div>

        <h2 id="faq" class="{{ $h2 }}">Questions fréquentes sur l’annuaire facture électronique</h2>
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

        <p class="mt-10 text-sm text-zinc-500">Sources, consultées le 8 décembre 2026 : Service-Public Entreprendre, <a href="{{ $spAnnuaire }}" target="_blank" rel="noopener" class="underline">annuaire de la facturation électronique</a> et <a href="{{ $spConformite }}" target="_blank" rel="noopener" class="underline">fiche de mise en conformité</a> ; DGFiP, <a href="{{ $dgfipBase }}faq_tout_savoir_facturation-electronique.pdf" target="_blank" rel="noopener" class="underline">FAQ</a> et <a href="{{ $dgfipBase }}guide_pratique_facturation_electronique.pdf" target="_blank" rel="noopener" class="underline">guide pratique de démarrage</a>. Page informative : elle ne remplace pas l’avis d’un expert-comptable.</p>
    </article>
</div>
@endcomponent
