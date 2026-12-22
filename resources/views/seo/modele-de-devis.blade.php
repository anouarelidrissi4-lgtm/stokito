{{-- SEO tool page (FR), 2026-12-14 — Semrush FR « devis gratuit » CSV (14/12): modèle devis word gratuit 590 (KD 28), modèle devis gratuit excel 390 (KD 24), faire un devis gratuit 590 (KD 35),
     faire devis gratuit 590 (KD 36), faire des devis gratuit 480 (KD 10); earlier research: modèle de devis 2 400 / 590 (KD 34-37). The « devis gratuit » head (2 400) is mostly consumers asking for quotes: not targeted.
     Tool: shared form seo/_facture-form preset on « devis » (own storage key) + two free downloads in public/docs (xlsx with formulas, docx).
     Sources read on 2026-12-14: Service-Public Entreprendre F31144 « Devis obligatoire : activités concernées » (vérifié 09 septembre 2022: older than the other pages, said so on the page).
     Not claimed: a general legal list of mentions for every devis (Service-Public lists mentions only for sectors where a devis is compulsory); the 1-3 months validity is given as a common practice. --}}
@php
    $url = route('seo.modele-devis');
    $sp = 'https://entreprendre.service-public.gouv.fr/vosdroits/F31144';
    $faqs = [
        ['Comment faire un devis gratuit ?', 'Trois façons : remplir le formulaire de cette page et télécharger le PDF, télécharger le modèle Excel (les totaux se calculent seuls), ou télécharger le modèle Word et le compléter. Dans tous les cas, indiquez vos coordonnées, celles du client, les prestations avec quantité et prix unitaire HT, la TVA, le total, la durée de validité et les conditions de paiement.'],
        ['Que doit contenir un devis ?', 'Il n’existe pas une liste unique pour tous les métiers. Pour les travaux et dépannages du bâtiment, Service-Public liste : date de rédaction, nom et adresse de l’entreprise, nom du client, lieu d’exécution, nature exacte des travaux, détail en quantité et en prix, taux horaire de main-d’œuvre, frais de déplacement, total HT et TTC avec le taux de TVA, durée de validité, et l’indication « gratuit » ou « payant ». Les autres métiers s’en inspirent.'],
        ['Le devis est-il obligatoire ?', 'Seulement dans certains cas : par exemple les travaux et dépannages du bâtiment (maçonnerie, plomberie, électricité, peinture, isolation…) et les déménagements. Sans devis dans ces métiers, l’entreprise s’expose à une amende administrative pouvant aller jusqu’à 3 000 € pour un entrepreneur individuel et 15 000 € pour une société (Service-Public). Dans les autres cas, le devis n’est pas imposé mais reste très utile.'],
        ['Un devis signé engage-t-il ?', 'Le devis est une offre de contrat. Le professionnel est engagé dès que le client l’accepte ; le client est engagé à partir du moment où il le signe, avec la mention « bon pour accord » (ou « bon pour travaux ») au-dessus de sa signature (Service-Public).'],
        ['Quelle durée de validité pour un devis ?', 'Pour les devis du bâtiment, la durée de validité de l’offre est une mention exigée. Ailleurs, vous la fixez vous-même ; une durée de un à trois mois est courante. Passé cette date sans acceptation, vous n’êtes plus tenu par vos prix.'],
        ['Un devis est-il gratuit ou payant ?', 'Les deux sont possibles. Dans les cas où le devis est obligatoire, il doit indiquer s’il est gratuit ou payant et, s’il est payant, son coût (Service-Public).'],
        ['Peut-on annuler un devis signé ?', 'Si le client a accepté le devis à la suite d’un démarchage, il dispose de 14 jours pour se rétracter, sauf travaux ou réparations d’urgence (Service-Public). Si de l’argent a été versé, la fiche distingue l’acompte, qui engage les deux parties, et les arrhes, qui permettent au consommateur de revenir sur sa décision en perdant la somme, et au professionnel de renoncer en rendant le double. Sans précision au contrat, la somme versée est considérée comme des arrhes.'],
        ['Quelle différence entre devis, facture pro forma et facture ?', 'Le devis est une offre de prix avant la vente. La facture pro forma est un document informatif, utile par exemple pour une banque ou la douane. La facture est émise une fois la vente faite ou la prestation réalisée. Le générateur de cette page gère les trois.'],
        ['Ce modèle de devis est-il gratuit ?', 'Oui : les modèles Word et Excel se téléchargent librement, et le formulaire PDF fonctionne sans inscription et sans limite. Le PDF est fabriqué dans votre navigateur : ce que vous saisissez n’est pas envoyé à notre serveur.'],
    ];
    $jsonLd = json_encode(['@context' => 'https://schema.org', '@graph' => [
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => url('/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Générateur de facture PDF', 'item' => route('seo.generateur-facture')],
                ['@type' => 'ListItem', 'position' => 3, 'name' => 'Modèle de devis', 'item' => $url],
            ],
        ],
        [
            '@type' => 'WebApplication',
            'name' => 'Générateur de devis PDF gratuit',
            'url' => $url,
            'applicationCategory' => 'BusinessApplication',
            'operatingSystem' => 'Tous (navigateur web)',
            'inLanguage' => 'fr',
            'isAccessibleForFree' => true,
            'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'EUR'],
            'publisher' => ['@type' => 'Organization', '@id' => 'https://stokito.com/#org', 'name' => 'Stokito', 'url' => url('/')],
        ],
        [
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faqs),
        ],
    ]], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $a = 'font-semibold text-zinc-900 underline decoration-amber-400 decoration-2 underline-offset-4';
    $h2 = 'mt-16 mb-5 pt-4 border-t border-zinc-200 text-2xl sm:text-3xl font-bold tracking-tight leading-tight text-zinc-900 scroll-mt-24';
    $box = 'my-5 rounded-xl border-l-4 border-amber-300 bg-[#fff8db] px-5 py-4 text-[16px]';
    $dl = 'inline-flex items-center h-12 px-5 rounded-lg border border-white/30 font-semibold text-white hover:bg-white/10';
@endphp
@component('layouts.public', [
    'title' => 'Modèle de devis gratuit : Word, Excel et PDF à remplir',
    'description' => 'Modèle de devis gratuit à télécharger en Word ou Excel, ou à remplir en ligne et exporter en PDF. Mentions à indiquer, validité, bon pour accord.',
    'canonical' => $url,
    'jsonLd' => $jsonLd,
])
<div>
    <section class="bg-zinc-900 text-white">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 pt-10 pb-14">
            <nav aria-label="Fil d’Ariane" class="text-xs text-zinc-400">
                <a href="{{ url('/') }}" class="hover:text-white">Accueil</a> <span aria-hidden="true">/</span>
                <a href="{{ route('seo.generateur-facture') }}" class="hover:text-white">Générateur de facture PDF</a> <span aria-hidden="true">/</span>
                <span class="text-zinc-300">Modèle de devis</span>
            </nav>
            <p class="mt-8 text-sm font-semibold text-amber-300">Gratuit · sans inscription · Word, Excel ou PDF</p>
            <h1 class="mt-3 text-4xl sm:text-5xl font-extrabold tracking-tight leading-[1.05]">Modèle de devis gratuit : <span class="text-amber-300">Word, Excel et PDF</span></h1>
            <p class="mt-5 max-w-3xl text-lg text-zinc-300 leading-relaxed">Téléchargez le modèle dans le format de votre choix, ou <strong class="text-white">remplissez le devis en ligne</strong> : les totaux se calculent, la TVA aussi, et vous téléchargez le PDF prêt à envoyer.</p>
            <div class="mt-6 mb-8 flex flex-wrap gap-3">
                <a href="/docs/modele-devis-stokito.docx" download class="{{ $dl }}" data-dl="word">Télécharger le modèle Word</a>
                <a href="/docs/modele-devis-stokito.xlsx" download class="{{ $dl }}" data-dl="excel">Télécharger le modèle Excel</a>
                <a href="#devis-en-ligne" class="inline-flex items-center h-12 px-5 rounded-lg bg-[#ffcc00] text-zinc-900 font-semibold hover:bg-[#ffd633]">Remplir en ligne (PDF)</a>
            </div>
            <div id="devis-en-ligne" class="scroll-mt-24">
                @include('seo._facture-form', ['country' => 'FR', 'presetType' => 'devis', 'storageKey' => 'stk_devis_pdf_v1'])
            </div>
        </div>
    </section>

    <article class="max-w-3xl mx-auto px-4 sm:px-6 py-12 text-[17px] leading-[1.85] text-zinc-700">

        <h2 id="comment" class="mt-4 mb-5 text-2xl sm:text-3xl font-bold tracking-tight leading-tight text-zinc-900 scroll-mt-24">Comment faire un devis gratuit en 5 étapes</h2>
        <ol class="mb-6 list-decimal ps-6 space-y-2">
            <li>Indiquez le <strong class="text-zinc-900">numéro du devis</strong>, sa date et sa <strong class="text-zinc-900">durée de validité</strong>.</li>
            <li>Renseignez <strong class="text-zinc-900">votre entreprise</strong> (nom, adresse, SIRET) et <strong class="text-zinc-900">le client</strong>.</li>
            <li>Décrivez chaque prestation ou produit : désignation, quantité, <strong class="text-zinc-900">prix unitaire HT</strong>, taux de TVA.</li>
            <li>Vérifiez le total HT, la TVA et le <strong class="text-zinc-900">total TTC</strong>, puis les conditions de paiement (acompte, délai).</li>
            <li>Envoyez le devis ; le client le retourne daté et signé avec la mention <strong class="text-zinc-900">« bon pour accord »</strong>.</li>
        </ol>
        <p class="mb-5">Le formulaire ci-dessus fait les étapes 1 à 4 pour vous. Choisissez le modèle <strong class="text-zinc-900">Excel</strong> si vous préférez un tableau (les totaux se calculent dans le fichier) ou le modèle <strong class="text-zinc-900">Word</strong> pour un document que vous retouchez à la main : dans le fichier Word, les montants se saisissent à la main.</p>

        <h2 id="mentions" class="{{ $h2 }}">Que doit contenir un devis ?</h2>
        <p class="mb-5">Il n’existe pas une liste unique pour tous les métiers. <a href="{{ $sp }}" class="{{ $a }}" rel="noopener" target="_blank">Service-Public</a> détaille les mentions pour les secteurs où le devis est obligatoire. Pour les <strong class="text-zinc-900">travaux et dépannages du bâtiment</strong>, le devis comporte :</p>
        <ul class="mb-6 list-disc ps-6 space-y-2">
            <li>la date de rédaction, le nom et l’adresse de l’entreprise, le nom du client ;</li>
            <li>le lieu d’exécution et la nature exacte des travaux ;</li>
            <li>le décompte détaillé, en quantité et en prix, de chaque prestation et produit (dénomination, prix unitaire, quantité prévue) ;</li>
            <li>le taux horaire de main-d’œuvre TTC, les modalités de décompte du temps, et les frais de déplacement s’il y en a ;</li>
            <li>la somme globale à payer, HT et TTC, avec le taux de TVA ;</li>
            <li>la durée de validité de l’offre ;</li>
            <li>l’indication « gratuit » ou « payant », et le coût du devis s’il est payant.</li>
        </ul>
        <p class="mb-5">Les autres métiers reprennent le plus souvent cette trame. Ajoutez votre numéro SIRET, un numéro de devis, les conditions de paiement et, si vous êtes en franchise en base de TVA, la mention correspondante : cochez « Franchise en base de TVA » dans le formulaire pour qu’elle s’ajoute au document.</p>
        <div class="{{ $box }}"><strong class="text-zinc-900">À savoir :</strong> la fiche de Service-Public sur le devis obligatoire a été vérifiée pour la dernière fois en septembre 2022. Pour un métier réglementé, vérifiez la fiche de votre activité.</div>

        <h2 id="obligatoire" class="{{ $h2 }}">Le devis est-il obligatoire ?</h2>
        <p class="mb-5">Pas pour tous les métiers. <a href="{{ $sp }}" class="{{ $a }}" rel="noopener" target="_blank">Service-Public</a> indique que la remise d’un devis est obligatoire dans certains cas, par exemple pour les <strong class="text-zinc-900">travaux et dépannages du bâtiment</strong> (maçonnerie, plomberie, électricité, peinture, isolation, menuiserie…) et pour le <strong class="text-zinc-900">déménagement</strong>. Sans devis préalable, l’entreprise s’expose à une amende administrative pouvant aller jusqu’à 3 000 € pour un entrepreneur individuel et 15 000 € pour une société.</p>

        <h2 id="engagement" class="{{ $h2 }}">Le devis engage-t-il le client et l’entreprise ?</h2>
        <p class="mb-5">Oui, une fois accepté. Selon <a href="{{ $sp }}" class="{{ $a }}" rel="noopener" target="_blank">Service-Public</a>, le devis est une offre de contrat qui engage le professionnel dès que le client l’a acceptée. Le client n’est engagé qu’à partir du moment où il le <strong class="text-zinc-900">signe</strong>, avec la mention « bon pour accord » ou « bon pour travaux » au-dessus de sa signature.</p>
        <ul class="mb-6 list-disc ps-6 space-y-2">
            <li><strong class="text-zinc-900">Acompte ou arrhes :</strong> avec un acompte, le devis engage les deux parties ; avec des arrhes, le consommateur peut renoncer en perdant la somme, et le professionnel en la rendant au double. Le contrat doit préciser lequel ; sans précision, ce sont des arrhes.</li>
            <li><strong class="text-zinc-900">Démarchage :</strong> un client qui accepte un devis à la suite d’un démarchage a 14 jours pour se rétracter, sauf travaux ou réparations d’urgence.</li>
        </ul>

        <h2 id="validite" class="{{ $h2 }}">Durée de validité et devis gratuit ou payant</h2>
        <p class="mb-5">La <strong class="text-zinc-900">durée de validité</strong> est une mention exigée dans les devis du bâtiment ; ailleurs, vous la choisissez. Un à trois mois est courant : au-delà, vos prix d’achat ou vos tarifs ont pu changer. Le devis peut être <strong class="text-zinc-900">gratuit ou payant</strong> ; quand il est obligatoire, il doit dire lequel des deux, et le coût s’il est payant.</p>

        <h2 id="stokito" class="{{ $h2 }}">Du devis à la facture sans tout retaper</h2>
        <p class="mb-5">Un modèle fait un document à la fois. Avec <a href="{{ route('seo.logiciel-devis-facture') }}" class="{{ $a }}">le logiciel de devis et factures Stokito</a>, vous gardez vos clients et vos produits, vos devis sont numérotés, et un devis accepté se transforme en facture en un clic : les lignes, les remises et les prix sont repris. Vous suivez ensuite les règlements et vous relancez les impayés.</p>
        <div class="my-8 rounded-2xl bg-zinc-900 text-white p-6 sm:p-8">
            <p class="text-xl font-bold">Faites vos devis dans un logiciel gratuit</p>
            <p class="mt-2 text-zinc-300">Stokito a un plan gratuit, sans carte bancaire : stock, devis, bons de livraison et {{ \App\Support\Plans::FREE_INVOICES_PER_MONTH }} factures par mois.</p>
            <div class="mt-5 flex flex-wrap gap-3">
                <a href="{{ route('register') }}" class="inline-flex items-center h-11 px-5 rounded-lg bg-[#ffcc00] text-zinc-900 font-semibold">Créer un compte gratuit</a>
                <a href="{{ route('demo.login') }}" class="inline-flex items-center h-11 px-5 rounded-lg border border-white/25 font-semibold hover:bg-white/10">Tester la démo</a>
            </div>
        </div>
        <p class="mb-5">À lire aussi : <a href="{{ route('blog.show', 'difference-devis-facture') }}" class="{{ $a }}">différence entre devis et facture</a>, <a href="{{ route('seo.pro-forma') }}" class="{{ $a }}">facture pro forma</a>, <a href="{{ route('seo.generateur-facture') }}" class="{{ $a }}">générateur de facture PDF</a> et <a href="{{ route('seo.bon-de-livraison') }}" class="{{ $a }}">bon de livraison</a>.</p>

        <p class="mb-5">Pour approfondir : <a href="{{ route('blog.show', 'facture-acompte-avoir-pro-forma-difference') }}" class="{{ $a }}">acompte, avoir ou pro forma : quel document choisir</a> et <a href="{{ route('blog.show', 'mentions-obligatoires-facture-2026') }}" class="{{ $a }}">mentions obligatoires sur une facture</a>. Voir aussi : <a href="{{ route('blog.show', 'tva-travaux-renovation-taux-10-5-5-20-devis-facture') }}" class="{{ $a }}">TVA des travaux de rénovation</a>.</p>

        <p class="mb-5">À lire aussi : <a href="{{ route('blog.show', 'conditions-generales-de-vente-cgv-obligatoires-contenu') }}" class="{{ $a }}">CGV : obligations et contenu</a> et <a href="{{ route('blog.show', 'remise-rabais-ristourne-escompte-difference-facture') }}" class="{{ $a }}">remise, rabais, ristourne et escompte : les différences</a>.</p>

        <p class="mb-5">À lire aussi : <a href="{{ route('blog.show', 'devis-obligatoire-mentions-validite-valeur-juridique') }}" class="{{ $a }}">devis obligatoire : mentions, validité et valeur juridique</a>.</p>

        <h2 id="faq" class="{{ $h2 }}">Questions fréquentes sur le modèle de devis</h2>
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
        <p class="mt-8 text-sm text-zinc-500">Informations tirées de la fiche <a href="{{ $sp }}" class="underline" rel="noopener" target="_blank">F31144</a> de Service-Public Entreprendre, consultée en décembre 2026 (dernière vérification de la fiche : septembre 2022). Cette page ne remplace pas l’avis d’un professionnel du droit.</p>
    </article>
</div>
@endcomponent
