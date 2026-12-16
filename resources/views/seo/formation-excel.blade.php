{{-- SEO page (FR), 2026-12-16 — keyword "formation excel" (Semrush FR 2026-12-16: 4 400/month, KD 27, commercial intent, CPC 2.88 USD).
     SERP has AI Overview, video carousel, local pack and ads: many searchers want a certified or in-person course, so the page says
     plainly that this is a free self-study course (no diploma, no CPF) and teaches the Excel a shop/trader actually needs
     (stock, devis, factures). Practice files = the two existing free templates. All formulas are French-Excel syntax. --}}
@php
    $url = route('seo.formation-excel');
    $xlsxStock = '/docs/modele-gestion-de-stock-excel.xlsx';
    $xlsxDevis = '/docs/modele-devis-stokito.xlsx';
    $lessons = [
        [
            'id' => 'lecon-1', 'titre' => 'Bien démarrer : cellules, formats et tableaux', 'duree' => '45 min',
            'texte' => 'Avant la moindre formule, il faut un fichier bien rangé. Une ligne = un produit, un client ou une vente ; une colonne = une information (référence, quantité, prix). Pas de cellules fusionnées ni de lignes vides dans les données : elles bloquent les filtres et les tableaux croisés dynamiques plus tard.',
            'points' => [
                'Choisissez le bon format de cellule : Nombre, Monétaire ou Date (Accueil › groupe Nombre).',
                'Transformez la liste en tableau avec Ctrl + T : les filtres, la mise en forme et les formules s’étendent toutes seules aux nouvelles lignes.',
                'Figez la ligne d’en-tête pour la garder visible : Affichage › Figer les volets.',
            ],
            'formules' => [],
            'exercice' => 'Ouvrez le modèle de gestion de stock et repérez la feuille « Produits » : une ligne par article, des colonnes de saisie et des colonnes grises calculées.',
        ],
        [
            'id' => 'lecon-2', 'titre' => 'Les calculs de base et les références absolues', 'duree' => '45 min',
            'texte' => 'Toute formule commence par le signe =. Excel calcule avec les adresses de cellules, donc le résultat change quand la donnée change. Le piège classique : recopier une formule vers le bas fait « glisser » aussi la cellule du taux de TVA. La touche F4 ajoute les signes $ qui la verrouillent.',
            'points' => [
                'Addition, multiplication, pourcentage : =B2*C2 donne le total d’une ligne.',
                'Les fonctions SOMME, MOYENNE, MIN et MAX travaillent sur une plage de cellules.',
                'Une cellule de paramètre (le taux de TVA, par exemple) se verrouille avec F4 : $G$1.',
            ],
            'formules' => [
                ['Total d’une ligne', '=B2*C2'],
                ['Total de la colonne D', '=SOMME(D2:D50)'],
                ['Prix TTC arrondi au centime, taux en G1', '=ARRONDI(B2*(1+$G$1);2)'],
            ],
            'exercice' => 'Dans un fichier vierge, saisissez 3 produits avec quantité et prix HT, puis calculez le total HT, la TVA à 20 % et le total TTC de chaque ligne.',
        ],
        [
            'id' => 'lecon-3', 'titre' => 'Décider avec SI, ET et OU', 'duree' => '1 h',
            'texte' => 'La fonction SI fait réagir le fichier : elle affiche un résultat si la condition est vraie, un autre sinon. C’est ce qui transforme un tableau de chiffres en tableau de bord : « OK », « À commander », « Rupture ».',
            'points' => [
                'SI(test; si vrai; si faux) : le troisième argument peut être un autre SI.',
                'ET exige que toutes les conditions soient vraies, OU qu’une seule le soit.',
                'Les textes se mettent entre guillemets, les nombres non.',
            ],
            'formules' => [
                ['Statut d’un produit (stock en J2, seuil en K2)', '=SI(J2<=0;"Rupture";SI(J2<=K2;"À commander";"OK"))'],
                ['Remise réservée aux gros volumes', '=SI(ET(B2>=100;C2="Pro");D2*10%;0)'],
            ],
            'exercice' => 'Ajoutez une colonne « Statut » à votre petit fichier de stock et testez-la en changeant le stock d’un produit.',
        ],
        [
            'id' => 'lecon-4', 'titre' => 'Additionner et compter sous conditions', 'duree' => '1 h',
            'texte' => 'SOMME.SI.ENS additionne seulement les lignes qui répondent à un ou plusieurs critères : le total des entrées d’un produit, les ventes d’un mois, les achats d’un fournisseur. NB.SI.ENS compte ces lignes. Ce sont les deux fonctions les plus utiles pour un journal de mouvements ou de ventes.',
            'points' => [
                'Chaque paire « plage + critère » ajoute une condition.',
                'Un critère de comparaison se construit avec & : ">="&DATE(2026;1;1).',
                'Toutes les plages doivent avoir la même taille.',
            ],
            'formules' => [
                ['Total des entrées du produit en A2', '=SOMME.SI.ENS(Mouvements!D:D;Mouvements!B:B;A2;Mouvements!C:C;"Entrée")'],
                ['Nombre de produits en rupture', '=NB.SI.ENS(Produits!L:L;"Rupture")'],
                ['Ventes depuis le 1er janvier 2026', '=SOMME.SI.ENS(Ventes!D:D;Ventes!A:A;">="&DATE(2026;1;1))'],
            ],
            'exercice' => 'Dans le modèle de gestion de stock, cliquez sur une cellule de la colonne « Entrées » de la feuille « Produits » : c’est une formule SOMME.SI.ENS.',
        ],
        [
            'id' => 'lecon-5', 'titre' => 'Retrouver une information : RECHERCHEV, RECHERCHEX, INDEX et EQUIV', 'duree' => '1 h',
            'texte' => 'Taper une référence et voir apparaître la désignation et le prix : c’est le rôle des fonctions de recherche. RECHERCHEV existe dans toutes les versions mais ne cherche que vers la droite. RECHERCHEX (Excel 2021 et Microsoft 365) est plus simple. INDEX avec EQUIV fonctionne partout et dans tous les sens.',
            'points' => [
                'Dans RECHERCHEV, le dernier argument FAUX demande une correspondance exacte.',
                'SIERREUR remplace le message d’erreur #N/A par un texte lisible.',
                'La référence cherchée doit exister à l’identique dans la liste (attention aux espaces en trop).',
            ],
            'formules' => [
                ['Désignation avec RECHERCHEV', '=RECHERCHEV(A2;Produits!A:E;2;FAUX)'],
                ['Prix de vente avec RECHERCHEX', '=RECHERCHEX(A2;Produits!A:A;Produits!F:F;"Introuvable")'],
                ['Même résultat avec INDEX et EQUIV', '=SIERREUR(INDEX(Produits!B:B;EQUIV(A2;Produits!A:A;0));"Introuvable")'],
            ],
            'exercice' => 'Dans la feuille « Mouvements » du modèle, la désignation s’affiche dès que vous choisissez une référence : retrouvez la formule INDEX / EQUIV qui le fait.',
        ],
        [
            'id' => 'lecon-6', 'titre' => 'Listes déroulantes et mise en forme conditionnelle', 'duree' => '45 min',
            'texte' => 'Deux outils rendent un fichier fiable pour plusieurs utilisateurs. La validation des données impose un choix dans une liste, donc plus de faute de frappe dans une référence ou un statut. La mise en forme conditionnelle colore les cellules selon leur valeur, pour voir les alertes d’un coup d’œil.',
            'points' => [
                'Données › Validation des données › Autoriser : Liste, puis sélectionnez la plage des valeurs permises.',
                'Accueil › Mise en forme conditionnelle › Règles de mise en surbrillance des cellules › Texte qui contient.',
                'Rouge pour « Rupture », orange pour « À commander » : deux règles suffisent.',
            ],
            'formules' => [],
            'exercice' => 'Ajoutez une liste déroulante « Entrée / Sortie » et colorez en rouge les statuts « Rupture » de votre fichier.',
        ],
        [
            'id' => 'lecon-7', 'titre' => 'Analyser avec un tableau croisé dynamique', 'duree' => '1 h',
            'texte' => 'Le tableau croisé dynamique (TCD) résume des centaines de lignes en quelques clics : ventes par produit, par client ou par mois, sans écrire une seule formule. Il ne faut que des données propres, c’est-à-dire la règle de la leçon 1.',
            'points' => [
                'Insertion › Tableau croisé dynamique, en partant de votre tableau.',
                'Glissez « Produit » dans Lignes et « Quantité » dans Valeurs : vous obtenez le total par produit.',
                'Un TCD ne se met pas à jour tout seul : clic droit › Actualiser après chaque nouvelle saisie.',
            ],
            'formules' => [],
            'exercice' => 'Faites un TCD des ventes par mois, puis ajoutez un segment (Analyse du tableau croisé › Insérer un segment) pour filtrer par client.',
        ],
        [
            'id' => 'lecon-8', 'titre' => 'Graphiques, impression et export PDF', 'duree' => '45 min',
            'texte' => 'Un résultat n’existe que s’il se lit. Un graphique en colonnes compare des produits, une courbe montre une évolution dans le temps. Pour un devis ou une facture envoyés au client, la mise en page compte autant que le calcul.',
            'points' => [
                'Insertion › Graphiques recommandés propose le type adapté à vos données.',
                'Mise en page › Zone d’impression, puis Aperçu avant impression pour vérifier les sauts de page.',
                'Fichier › Exporter › Créer un document PDF pour envoyer un devis qui ne se modifie pas.',
            ],
            'formules' => [],
            'exercice' => 'Mettez le modèle de devis en page sur une seule feuille A4 et exportez-le en PDF.',
        ],
    ];
    $raccourcis = [
        ['Ctrl + T', 'Transformer la liste en tableau'],
        ['F4', 'Verrouiller une cellule ($A$1) dans une formule'],
        ['Ctrl + Maj + L', 'Activer ou retirer les filtres'],
        ['Alt + =', 'Insérer une somme automatique'],
        ['Ctrl + ;', 'Saisir la date du jour (fixe)'],
        ['Ctrl + flèche', 'Aller à la dernière cellule remplie'],
        ['Ctrl + Z', 'Annuler la dernière action'],
    ];
    $noms = [
        ['SI', 'IF'], ['ET / OU', 'AND / OR'], ['SOMME.SI.ENS', 'SUMIFS'], ['NB.SI.ENS', 'COUNTIFS'],
        ['RECHERCHEV', 'VLOOKUP'], ['RECHERCHEX', 'XLOOKUP'], ['EQUIV', 'MATCH'], ['SIERREUR', 'IFERROR'],
        ['ARRONDI', 'ROUND'], ['AUJOURDHUI', 'TODAY'],
    ];
    $faqs = [
        ['Où suivre une formation Excel gratuite ?', 'Cette page est une formation Excel gratuite en 8 leçons, sans inscription : vous la suivez à votre rythme, avec deux fichiers d’exercices à télécharger. Elle est pensée pour un commerce ou une petite entreprise (stock, devis, factures). Microsoft propose aussi des tutoriels gratuits sur son site d’assistance.'],
        ['Cette formation Excel est-elle certifiante ou financée par le CPF ?', 'Non. C’est un cours en ligne gratuit, sans examen, sans diplôme et sans prise en charge CPF. Si vous avez besoin d’une certification (TOSA ou PCIE, par exemple) ou d’une formation en présentiel, renseignez-vous auprès d’un organisme de formation : c’est lui qui précise si son parcours est finançable.'],
        ['Combien de temps faut-il pour apprendre Excel ?', 'Comptez environ une heure par leçon, en pratiquant sur un vrai fichier. Les 8 leçons de cette page suffisent pour tenir un stock, faire un devis et suivre des ventes ; la maîtrise vient ensuite avec la pratique.'],
        ['Par où commencer quand on est débutant ?', 'Par la leçon 1 : un fichier bien rangé (une ligne par enregistrement, une colonne par information) évite la plupart des erreurs. Passez ensuite aux calculs de base, puis à la fonction SI.'],
        ['Les formules fonctionnent-elles avec toutes les versions d’Excel ?', 'Presque toutes. RECHERCHEX demande Excel 2021 ou Microsoft 365 ; avec une version plus ancienne, utilisez RECHERCHEV ou INDEX et EQUIV, présentées dans la leçon 5. Les noms des fonctions sont en français ici : le tableau plus haut donne leurs équivalents anglais.'],
        ['Peut-on suivre cette formation avec Google Sheets ?', 'La plupart des fonctions des leçons (SI, SOMME.SI.ENS, INDEX, EQUIV, RECHERCHEV) existent aussi dans Google Sheets. Les menus changent un peu, surtout pour les tableaux croisés dynamiques et la mise en forme conditionnelle.'],
        ['Faut-il quitter Excel quand le fichier grossit ?', 'Pas forcément. Excel convient à une petite activité. Quand plusieurs personnes saisissent ou que chaque vente doit être recopiée dans le stock, un logiciel évite les ressaisies. Avec Stokito, vos fichiers Excel de produits s’importent tels quels.'],
    ];
    $jsonLd = json_encode(['@context' => 'https://schema.org', '@graph' => [
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => url('/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Gestion de stock Excel', 'item' => route('seo.stock-excel')],
                ['@type' => 'ListItem', 'position' => 3, 'name' => 'Formation Excel', 'item' => $url],
            ],
        ],
        [
            '@type' => 'Course',
            'name' => 'Formation Excel gratuite pour le stock, les devis et les factures',
            'description' => 'Huit leçons pour apprendre Excel : formats et tableaux, calculs, SI, SOMME.SI.ENS, RECHERCHEX, listes déroulantes, tableaux croisés dynamiques, graphiques et export PDF.',
            'url' => $url,
            'inLanguage' => 'fr',
            'educationalLevel' => 'Débutant',
            'isAccessibleForFree' => true,
            'provider' => ['@type' => 'Organization', '@id' => 'https://stokito.com/#org', 'name' => 'Stokito', 'url' => url('/')],
        ],
        [
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faqs),
        ],
    ]], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $a = 'font-semibold text-zinc-900 underline decoration-[#ffcc00] decoration-2 underline-offset-4';
    $h2 = 'mt-16 mb-5 pt-4 border-t border-zinc-200 text-2xl sm:text-3xl font-bold tracking-tight leading-tight text-zinc-900 scroll-mt-24';
    $code = 'block my-2 overflow-x-auto rounded-lg bg-zinc-900 px-4 py-3 font-mono text-[14px] leading-relaxed text-amber-200 whitespace-pre';
@endphp
@component('layouts.public', [
    'title' => 'Formation Excel gratuite : 8 leçons stock et factures | Stokito',
    'description' => 'Formation Excel gratuite en 8 leçons : formules, SI, SOMME.SI.ENS, RECHERCHEX, tableaux croisés dynamiques. Exercices pour gérer stock, devis et factures.',
    'canonical' => $url,
    'jsonLd' => $jsonLd,
    'ogImage' => url('/images/excel/gestion-stock-excel-produits.webp'),
])
<div>
    {{-- HERO --}}
    <section class="bg-zinc-900 text-white">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 pt-10 pb-14">
            <nav aria-label="Fil d’Ariane" class="text-xs text-zinc-400">
                <a href="{{ url('/') }}" class="hover:text-white">Accueil</a> <span aria-hidden="true">/</span>
                <a href="{{ route('seo.stock-excel') }}" class="hover:text-white">Gestion de stock Excel</a> <span aria-hidden="true">/</span>
                <span class="text-zinc-300">Formation Excel</span>
            </nav>
            <div class="mt-8 max-w-3xl">
                <p class="text-sm font-semibold text-[#ffcc00]">8 leçons · gratuit · sans inscription · pour le commerce</p>
                <h1 class="mt-3 text-4xl sm:text-5xl font-extrabold tracking-tight leading-[1.05]">Formation Excel gratuite : <span class="text-[#ffcc00]">les 8 leçons utiles</span> au travail</h1>
                <p class="mt-5 text-lg text-zinc-300 leading-relaxed">Apprenez Excel avec des exemples de commerçant : suivre un stock, faire un devis, calculer une facture, résumer des ventes. Chaque leçon donne les formules à copier et un petit exercice, sur des fichiers que vous pouvez télécharger.</p>
                <div class="mt-7 flex flex-wrap items-center gap-3">
                    <a href="#lecon-1" class="inline-flex items-center h-12 px-6 rounded-lg bg-[#ffcc00] text-zinc-900 font-semibold hover:bg-[#ffd633]">Commencer la leçon 1</a>
                    <a href="{{ $xlsxStock }}" download class="inline-flex items-center gap-2 h-12 px-6 rounded-lg border border-white/25 font-semibold hover:bg-white/10">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v12m0 0-5-5m5 5 5-5M5 20h14"/></svg>
                        Fichier d’exercices (.xlsx)
                    </a>
                </div>
            </div>
            <figure class="mt-10 rounded-2xl bg-white p-3 sm:p-4 shadow-2xl shadow-black/40">
                <div class="overflow-x-auto">
                    <img src="/images/excel/gestion-stock-excel-produits.webp" width="1748" height="338" alt="Fichier d’exercices de la formation Excel : feuille Produits avec formules SI et SOMME.SI.ENS, stock actuel et statut" class="block min-w-[720px] w-full h-auto">
                </div>
                <figcaption class="mt-2 px-1 text-xs text-zinc-500">Le fichier d’exercices : les colonnes grises sont calculées par des formules que vous apprendrez dans les leçons 2 à 5.</figcaption>
            </figure>
        </div>
    </section>

    {{-- SOMMAIRE --}}
    <div class="max-w-3xl mx-auto px-4 sm:px-6 pt-12">
        <div class="bg-white border border-zinc-200 shadow-sm p-5 rounded-xl">
            <p class="text-xs font-semibold text-zinc-500">Sommaire de la formation Excel</p>
            <ol class="mt-2 grid sm:grid-cols-2 gap-x-6 gap-y-1.5 text-[15px] list-decimal ps-5">
                @foreach ($lessons as $l)
                    <li><a href="#{{ $l['id'] }}" class="{{ $a }}">{{ $l['titre'] }}</a></li>
                @endforeach
            </ol>
            <p class="mt-3 text-[15px]">Puis : <a href="#raccourcis" class="{{ $a }}">raccourcis</a> · <a href="#projets" class="{{ $a }}">3 mini-projets</a> · <a href="#logiciel" class="{{ $a }}">passer à un logiciel</a> · <a href="#faq" class="{{ $a }}">questions</a></p>
        </div>
    </div>

    <article class="max-w-3xl mx-auto px-4 sm:px-6 py-12 text-[17px] leading-[1.85] text-zinc-700">

        <h2 id="pour-qui" class="mt-4 mb-5 text-2xl sm:text-3xl font-bold tracking-tight leading-tight text-zinc-900 scroll-mt-24">À qui s’adresse cette formation Excel gratuite ?</h2>
        <p class="mb-4">À toute personne qui gère une petite activité avec un tableur : une boutique, une quincaillerie, un artisan, un indépendant. Le programme ne cherche pas à tout couvrir : il retient les huit sujets qui servent chaque semaine quand on suit un stock, qu’on prépare un devis ou qu’on contrôle une facture.</p>
        <div class="my-6 rounded-xl border-l-4 border-[#ffcc00] bg-[#fff8db] px-5 py-4 text-[16px]">
            <strong class="text-zinc-900">À savoir avant de commencer.</strong> C’est un cours en ligne gratuit, à suivre seul. Il ne délivre ni diplôme ni certificat, et il n’est pas finançable par le CPF. Si vous cherchez une formation certifiante ou en présentiel, passez par un organisme de formation.
        </div>
        <p class="mb-2">Deux fichiers Excel gratuits servent d’exercices :</p>
        <ul class="mb-6 space-y-2">
            <li class="flex gap-3"><span class="mt-2.5 w-2 h-2 shrink-0 rounded-full bg-[#ffcc00]"></span><span><a href="{{ $xlsxStock }}" download class="{{ $a }}">le modèle de gestion de stock</a> (feuilles Produits, Mouvements, tableau de bord), détaillé sur la page <a href="{{ route('seo.stock-excel') }}" class="{{ $a }}">gestion de stock Excel</a> ;</span></li>
            <li class="flex gap-3"><span class="mt-2.5 w-2 h-2 shrink-0 rounded-full bg-[#ffcc00]"></span><span><a href="{{ $xlsxDevis }}" download class="{{ $a }}">le modèle de devis</a>, présenté sur la page <a href="{{ route('seo.modele-devis') }}" class="{{ $a }}">modèle de devis</a>.</span></li>
        </ul>

        {{-- LESSONS --}}
        @foreach ($lessons as $i => $l)
            <section id="{{ $l['id'] }}" class="mt-14 scroll-mt-24">
                <p class="flex items-center gap-3 text-sm font-semibold text-zinc-500">
                    <span class="grid place-items-center w-9 h-9 rounded-full bg-[#ffcc00] text-zinc-900 font-bold">{{ $i + 1 }}</span>
                    Leçon {{ $i + 1 }} sur {{ count($lessons) }} · environ {{ $l['duree'] }}
                </p>
                <h2 class="mt-3 mb-4 text-2xl sm:text-3xl font-bold tracking-tight leading-tight text-zinc-900">{{ $l['titre'] }}</h2>
                <p class="mb-4">{{ $l['texte'] }}</p>
                <ul class="mb-4 space-y-2">
                    @foreach ($l['points'] as $p)
                        <li class="flex gap-3"><span class="mt-2.5 w-2 h-2 shrink-0 rounded-full bg-[#ffcc00]"></span><span>{{ $p }}</span></li>
                    @endforeach
                </ul>
                @foreach ($l['formules'] as [$lib, $f])
                    <p class="mt-4 mb-1 text-[15px]"><strong class="text-zinc-900">{{ $lib }}</strong></p>
                    <code class="{{ $code }}">{{ $f }}</code>
                @endforeach
                <p class="mt-5 rounded-xl bg-zinc-50 border border-zinc-200 px-4 py-3 text-[16px]"><strong class="text-zinc-900">Exercice.</strong> {{ $l['exercice'] }}</p>
            </section>
        @endforeach

        <h2 id="raccourcis" class="{{ $h2 }}">Les raccourcis clavier Excel qui font gagner du temps</h2>
        <p class="mb-4">Sept raccourcis suffisent pour aller nettement plus vite au quotidien :</p>
        <div class="my-5 overflow-x-auto rounded-xl border border-zinc-200 bg-white">
            <table class="w-full text-[15px]">
                <thead><tr class="bg-[#ffcc00] text-zinc-900 text-start"><th class="px-4 py-2.5 text-start">Raccourci</th><th class="px-4 py-2.5 text-start">Effet</th></tr></thead>
                <tbody class="divide-y divide-zinc-200">
                    @foreach ($raccourcis as [$k, $d])
                        <tr><td class="px-4 py-2.5 font-mono font-semibold text-zinc-900 whitespace-nowrap">{{ $k }}</td><td class="px-4 py-2.5">{{ $d }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <h2 id="noms" class="{{ $h2 }}">Les fonctions Excel en français et en anglais</h2>
        <p class="mb-4">Les leçons utilisent les noms français. Si votre Excel est en anglais, voici les équivalents. Attention : dans un Excel en français, les arguments se séparent par un point-virgule ; dans un Excel en anglais, par une virgule.</p>
        <div class="my-5 overflow-x-auto rounded-xl border border-zinc-200 bg-white">
            <table class="w-full text-[15px]">
                <thead><tr class="bg-[#ffcc00] text-zinc-900"><th class="px-4 py-2.5 text-start">Excel en français</th><th class="px-4 py-2.5 text-start">Excel en anglais</th></tr></thead>
                <tbody class="divide-y divide-zinc-200">
                    @foreach ($noms as [$fr, $en])
                        <tr><td class="px-4 py-2.5 font-mono text-zinc-900">{{ $fr }}</td><td class="px-4 py-2.5 font-mono">{{ $en }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <h2 id="projets" class="{{ $h2 }}">3 mini-projets pour mettre la formation Excel en pratique</h2>
        <p class="mb-4">On apprend vraiment Excel en construisant quelque chose d’utile. Trois projets, du plus simple au plus complet :</p>
        <ol class="mb-6 space-y-4">
            @foreach ([
                ['Un tableau de stock', 'Listez vos produits, ajoutez un journal des entrées et sorties, calculez le stock avec SOMME.SI.ENS et signalez les ruptures avec SI. Vous pouvez partir du <a href="'.route('seo.stock-excel').'" class="'.$a.'">modèle de gestion de stock</a>, puis fixer vos seuils avec le <a href="'.route('seo.stock-securite').'" class="'.$a.'">calcul du stock de sécurité</a>.'],
                ['Un devis qui se calcule seul', 'Quantité × prix, remise, TVA et total TTC, avec une liste déroulante pour les produits et un export PDF. Comparez avec le <a href="'.route('seo.modele-devis').'" class="'.$a.'">modèle de devis</a>.'],
                ['Un tableau de marges', 'Pour chaque produit, prix d’achat, prix de vente, marge et taux de marge, puis un tableau croisé dynamique par catégorie. Les formules sont détaillées dans le <a href="'.route('seo.calcul-marge').'" class="'.$a.'">calcul de marge</a>, le <a href="'.route('seo.prix-revient').'" class="'.$a.'">calcul du prix de revient</a> et le <a href="'.route('seo.cump').'" class="'.$a.'">calcul du CUMP</a>.'],
            ] as $i => [$t, $d])
                <li class="flex gap-4">
                    <span class="grid place-items-center w-9 h-9 shrink-0 rounded-full bg-[#ffcc00] text-zinc-900 font-bold">{{ $i + 1 }}</span>
                    <span><strong class="text-zinc-900">{{ $t }}.</strong> {!! $d !!}</span>
                </li>
            @endforeach
        </ol>

        <h2 id="logiciel" class="{{ $h2 }}">Quand Excel ne suffit plus : passer à un logiciel</h2>
        <p class="mb-4">Excel reste un excellent outil pour calculer et analyser. Il montre ses limites quand plusieurs personnes saisissent en même temps, quand chaque facture doit être recopiée en sortie de stock, ou quand il faut des alertes sans ouvrir le fichier.</p>
        <p class="mb-5"><a href="{{ url('/') }}" class="{{ $a }}">Stokito</a> reprend ces idées sans les ressaisies : le stock baisse à chaque facture ou bon de livraison, les devis se transforment en factures, et votre fichier Excel de produits s’importe tel quel (Catalogue › Produits › Importer Excel). Ce que vous avez appris ici reste utile : exporter, analyser et contrôler vos chiffres.</p>
        <div class="my-8 rounded-2xl bg-zinc-900 text-white p-6 sm:p-8">
            <p class="text-xl font-bold">Votre stock, vos devis et vos factures au même endroit</p>
            <p class="mt-2 text-zinc-300">Stokito est un <a href="{{ route('seo.logiciel-gratuit') }}" class="underline decoration-[#ffcc00] decoration-2 underline-offset-4">logiciel de gestion de stock gratuit</a>, sans carte bancaire. Importez votre fichier Excel et votre catalogue est prêt en une minute.</p>
            <div class="mt-5 flex flex-wrap gap-3">
                <a href="{{ route('register') }}" class="inline-flex items-center h-11 px-5 rounded-lg bg-[#ffcc00] text-zinc-900 font-semibold">Créer un compte gratuit</a>
                <a href="{{ route('demo.login') }}" class="inline-flex items-center h-11 px-5 rounded-lg border border-white/25 font-semibold hover:bg-white/10">Tester la démo</a>
            </div>
        </div>

        <h2 id="faq" class="{{ $h2 }}">Questions fréquentes sur la formation Excel</h2>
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
    </article>
</div>
@endcomponent
