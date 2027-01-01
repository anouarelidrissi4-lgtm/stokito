@php
    $locale = app()->getLocale();
    $rtl = $locale === 'ar';
    $ma = \App\Support\Guides::visitorMorocco();   // Morocco or France version of the page (2026-12-16)
    $guide = $rtl ? '/docs/guide-stokito-ar.pdf' : ($ma ? '/docs/guide-stokito-fr.pdf' : \App\Support\Guides::FRANCE);
    $wa = 'https://wa.me/212676035777';
    $faqs = [
        ['Stokito fonctionne-t-il sur téléphone ?', "Oui. Stokito s'ouvre dans le navigateur de votre ordinateur, de votre tablette ou de votre téléphone. Il n'y a rien à installer."],
        ['Mes factures affichent-elles les identifiants de mon entreprise ?', 'Oui, selon votre pays : SIRET, N° TVA et RCS en France ; ICE, IF, RC, Taxe professionnelle et CNSS au Maroc. Les identifiants du client, la TVA détaillée et le montant en lettres sont aussi imprimés. Faites valider vos mentions par votre comptable.'],
        ['Comment le stock se met-il à jour ?', 'Le stock baisse quand un bon de livraison passe en « Livré » ou quand vous faites une facture directe. Il augmente quand vous marquez une commande fournisseur comme reçue. L’inventaire corrige les écarts.'],
        ['Puis-je saisir une facture fournisseur en la prenant en photo ?', 'Oui. Dans « Nouveau bon de commande », touchez « Photo ou PDF » : Stokito lit le fournisseur, la date, le numéro et les lignes de la facture, puis retrouve vos produits. Vous vérifiez avant d’enregistrer. Inclus dans le plan Premium.'],
        ['Qu’est-ce que le Copilot IA ?', 'Un assistant dans Stokito : écrivez en français, en arabe ou en darija. Il répond avec vos chiffres (ventes, factures impayées, stock) et prépare vos devis, factures, bons de livraison et bons de commande. Il ne les enregistre jamais tout seul : le formulaire s’ouvre rempli, vous vérifiez puis vous enregistrez. Inclus dans le plan Premium.'],
        ['Stokito a-t-il une caisse pour vendre au comptoir ?', 'Oui. Activez la caisse dans « Ma Société » : vous scannez ou touchez les produits, encaissez en espèces, carte ou chèque, et le ticket s’imprime. Chaque ticket est numéroté, signé et ne peut plus être modifié ; une erreur se corrige par un ticket d’annulation. Les clôtures Z journalières, mensuelles et annuelles sont automatiques.'],
        ['La caisse fonctionne-t-elle sans internet ?', 'Oui. Ouvrez la caisse une première fois avec internet : le mode hors ligne continue ensuite sans connexion (ventes en espèces, par carte ou à crédit, et devis) et les envoie dès que la connexion revient. Les factures et les achats demandent une connexion.'],
        ['Plusieurs employés peuvent-ils travailler en même temps ?', 'Oui. Chaque employé a son compte et vous choisissez ce qu’il peut voir : par exemple cacher les prix d’achat et les marges aux vendeurs.'],
        ['Puis-je importer mes produits depuis Excel ?', 'Oui. Exportez la liste pour obtenir le modèle, remplissez-le dans Excel puis importez-le : les catégories manquantes sont créées automatiquement.'],
        ['Mes données sont-elles sauvegardées ?', 'Oui. Une sauvegarde automatique est faite chaque nuit et chaque société ne voit que ses propres données.'],
        ['Combien coûte Stokito ?', 'Le plan Free est gratuit : devis, bons de livraison, stock, caisse et 5 factures par mois. Le plan Pro ajoute les factures illimitées et le module Personnel : 99 € par an (999 DH au Maroc). Le plan Premium ajoute le Copilot IA, le scanner IA et l’impression des chèques : 149 € par an (1 499 DH au Maroc).'],
        ['Comment obtenir un compte ?', 'Cliquez sur « Créer un compte gratuit », choisissez votre pays et votre espace est prêt. C’est gratuit, sans carte bancaire. Si vous voulez, nous vous aidons à importer vos produits sur WhatsApp.'],
    ];
    if (! $ma) {
        $faqs = array_map(fn ($f) => [$f[0], strtr($f[1], [
            'Oui, selon votre pays : SIRET, N° TVA et RCS en France ; ICE, IF, RC, Taxe professionnelle et CNSS au Maroc.' => 'Oui : SIRET, N° TVA et RCS.',
            'écrivez en français, en arabe ou en darija' => 'écrivez en français',
            ' (999 DH au Maroc)' => '', ' (1 499 DH au Maroc)' => '',
            ', le scanner IA et l’impression des chèques' => ' et le scanner IA',
            'nous vous aidons à importer vos produits sur WhatsApp' => 'nous vous aidons à importer vos produits par email',
        ])], $faqs);
    }
    $screens = [
        ['dashboard', 'Tableau de bord'], ['devis_form', 'Devis'], ['factures', 'Factures'], ['inventaire', 'Inventaire'], ['products', 'Produits'],
    ];
    $sectors = ['Quincailleries', 'Parapharmacies', 'Entreprises de BTP', 'Pièces auto', 'Négoce de matériaux', 'Alimentation générale', 'Grossistes', 'Distributeurs', 'Sanitaire et plomberie', 'Électricité', 'Cafés et restaurants', 'Peinture et droguerie', 'Fournitures de bureau', 'Matériel agricole'];
    $waIcon = '<svg viewBox="0 0 24 24" class="h-4 w-4 fill-current" aria-hidden="true"><path d="M12.04 2c-5.46 0-9.91 4.45-9.91 9.91 0 1.75.46 3.45 1.32 4.95L2 22l5.25-1.38c1.45.79 3.08 1.2 4.78 1.2h.01c5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.816 9.816 0 0012.04 2zm5.8 14.01c-.24.68-1.4 1.3-1.93 1.38-.49.08-1.12.11-1.81-.11-.42-.13-.95-.31-1.64-.6-2.89-1.25-4.78-4.15-4.92-4.34-.14-.19-1.18-1.57-1.18-3 0-1.42.75-2.12 1.01-2.41.26-.29.57-.36.76-.36.19 0 .38 0 .55.01.18.01.41-.07.64.49.24.58.81 2.01.88 2.16.07.15.12.32.02.51-.09.19-.14.31-.28.48-.14.17-.29.37-.41.5-.14.14-.28.3-.12.58.16.28.72 1.19 1.55 1.93 1.07.95 1.96 1.25 2.24 1.39.28.14.44.12.6-.07.16-.19.68-.79.87-1.06.18-.27.37-.22.62-.13.26.09 1.63.77 1.91.91.28.14.47.21.54.33.07.12.07.68-.17 1.36z"/></svg>';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', $locale) }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <x-favicons />
    <title>{{ __('Logiciel de gestion de stock et de facturation gratuit | Stokito') }}</title>
    <meta name="description" content="{{ __('Stokito, logiciel de gestion de stock en ligne gratuit : devis, bons de livraison, factures, inventaire, alertes de stock bas et relances clients. Sans installation, sans carte bancaire.') }}">
    <link rel="canonical" href="https://stokito.com/">
    <meta name="google-site-verification" content="H8XthOFRDaYoH40nAZcc3p3AuApVdpXNPTAukNDdub8" />
    <meta name="google-site-verification" content="XEy0-r-vrdATmXb-MhIP0hg5zhoY9-tW4Q5uWn-H0zY" />
    <meta name="p:domain_verify" content="36e023ba8f344ecd69328e3f92b803e3"/>
    <meta property="og:title" content="Stokito">
    <meta property="og:description" content="{{ __('Gestion de stock, devis, bons de livraison et factures pour les PME. Gratuit, sans installation.') }}">
    <meta property="og:image" content="https://stokito.com/images/screens/screen-dashboard.webp?v=20261125m">
    <script type="application/ld+json">
    {!! json_encode([
        '@context' => 'https://schema.org',
        '@graph' => [
            ['@type' => 'Organization', '@id' => 'https://stokito.com/#org', 'name' => 'Stokito', 'url' => 'https://stokito.com/', 'logo' => 'https://stokito.com/images/brand/icon-512.png', 'email' => 'contact@stokito.com', 'sameAs' => ['https://www.facebook.com/stokitoapp', 'https://www.instagram.com/sto.kito/', 'https://www.youtube.com/@sto-kito', 'https://www.g2.com/products/stokito/reviews']],
            ['@type' => 'WebSite', 'name' => 'Stokito', 'url' => 'https://stokito.com/', 'publisher' => ['@id' => 'https://stokito.com/#org']],
            ['@type' => 'SoftwareApplication', '@id' => 'https://stokito.com/#software', 'publisher' => ['@type' => 'Organization', '@id' => 'https://stokito.com/#org', 'name' => 'Stokito', 'url' => 'https://stokito.com/'], 'name' => 'Stokito', 'applicationCategory' => 'BusinessApplication', 'operatingSystem' => 'Web', 'url' => 'https://stokito.com', 'inLanguage' => ['fr', 'ar', 'en'],
             'description' => 'Logiciel de gestion de stock et de facturation en ligne pour les PME.', 'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'EUR']],
            ['@type' => 'FAQPage', 'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => __($f[0]), 'acceptedAnswer' => ['@type' => 'Answer', 'text' => __($f[1])]], $faqs)],
        ],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
    </script>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700|poppins:600,700,800{{ $rtl ? '|tajawal:400,500,700,800' : '' }}&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    <style>

        /* ---------- industrial / dépôt art direction (2026-11-23) ---------- */
        .ind-btn:hover { transform: translate(2px, 2px); box-shadow: 2px 2px 0 #111; }
        .sp-ind .ind-h { font-family: 'Poppins', 'Tajawal', sans-serif; }
        .gd-book { transition: translate .55s cubic-bezier(.2,.8,.2,1), rotate .55s cubic-bezier(.2,.8,.2,1), box-shadow .3s; animation: gdFloat 6s ease-in-out infinite; }
        .gd-b2 { translate: -78px 10px; rotate: -12deg; animation-delay: -2s; }
        .gd-b1 { translate: -8px -8px; rotate: -3deg; animation-delay: -4s; }
        .gd-b0 { translate: 62px 6px; rotate: 8deg; }
        .gd-stack:hover .gd-b2 { translate: -120px 14px; rotate: -16deg; }
        .gd-stack:hover .gd-b0 { translate: 100px 10px; rotate: 13deg; }
        .gd-stack[data-on="0"] .gd-b0, .gd-stack[data-on="1"] .gd-b1, .gd-stack[data-on="2"] .gd-b2 { rotate: 0deg; z-index: 5; box-shadow: 0 30px 60px -12px rgba(0,0,0,.45), 0 0 0 3px #ffcc00; }
        .gd-stack[data-on="0"] .gd-b0 { translate: 40px -22px; }
        .gd-stack[data-on="1"] .gd-b1 { translate: -8px -26px; }
        .gd-stack[data-on="2"] .gd-b2 { translate: -60px -22px; }
        @keyframes gdFloat { 0%,100% { transform: translateY(0) } 50% { transform: translateY(-8px) } }
        @media (prefers-reduced-motion: reduce) { .gd-book { animation: none; transition: none; } }
        /* ---------- hero 2026-12-27: yellow shop, a shelf and one sheet of paper ---------- */
        .hd-y.hd-y { color: #111; }
        .hd-y.hd-y nav a { color: rgba(17,17,17,.82); } .hd-y.hd-y nav a:hover { color: #000; }
        .hd-y.hd-y .hd-b { border-color: rgba(17,17,17,.35); color: #111; } .hd-y.hd-y .hd-b:hover { background: rgba(17,17,17,.08); border-color: #111; color: #111; }
        .hd-y.hd-y .hd-logo, .hd-y.hd-y .hd-go { background: #111; color: #ffcc00; } .hd-y.hd-y .hd-go { color: #fff; } .hd-y.hd-y .hd-go:hover { background: #000; }
        .hy { background: #ffcc00; color: #111; position: relative; overflow: hidden; display: flex; flex-direction: column; min-height: min(calc(100svh + 48px), 1040px); }
        .hy-in { flex: 1; width: 100%; max-width: 80rem; margin-inline: auto; padding: 80px 24px 0; display: grid; grid-template-columns: minmax(0,1.12fr) minmax(0,1fr); gap: 48px; align-items: center; }
        .hy h1 { font-family: 'Poppins','Tajawal',sans-serif; }
        .hy h1 .k { display: block; font-size: 17px; font-weight: 600; }
        .hy h1 .t { display: block; margin-top: 10px; font-weight: 800; letter-spacing: -.04em; line-height: 1.02; font-size: clamp(40px, min(4.9vw, 7.7vh), 72px); text-wrap: balance; } .hy h1 .t span { display: block; text-wrap: balance; }
        [dir=rtl] .hy h1 .t { letter-spacing: 0; line-height: 1.18; }
        .hy-p { margin-top: 18px; font-size: 18px; line-height: 1.55; max-width: 34em; font-weight: 500; }
        .hy-cta { margin-top: 24px; display: flex; flex-wrap: wrap; gap: 12px; }
        .hy-cta a { display: inline-flex; align-items: center; height: 54px; padding-inline: 26px; border-radius: 10px; font-weight: 600; font-size: 17px; white-space: nowrap; transition: background .15s, color .15s; }
        .hy-cta .a { background: #111; color: #fff; } .hy-cta .a:hover { background: #000; color: #ffcc00; }
        .hy-cta .b { border: 2px solid #111; } .hy-cta .b:hover { background: #111; color: #ffcc00; }
        .hy-n { margin-top: 16px; font-size: 15px; font-weight: 500; }
        .hy-n a { text-decoration: underline; text-underline-offset: 3px; text-decoration-thickness: 2px; }
        .hy a:focus-visible, .hy button:focus-visible { outline: 3px solid #111; outline-offset: 3px; }
        /* the sheet */
        .hy-st { perspective: 1500px; display: flex; justify-content: center; padding-block: 44px 8px; }
        .hy-tilt { position: relative; width: 100%; max-width: 452px; transform-style: preserve-3d; transform: rotateX(var(--rx,5deg)) rotateY(var(--ry,-11deg)) rotateZ(1.6deg); transition: transform .35s ease-out; }
        [dir=rtl] .hy-tilt { transform: rotateX(var(--rx,5deg)) rotateY(calc(var(--ry,-11deg) * -1)) rotateZ(-1.6deg); }
        .hy-sheet, .hy-back { background: #fff; border-radius: 3px; }
        .hy-sheet { position: relative; padding: 24px 26px 22px; box-shadow: 0 1px 0 #e8e4d6, 22px 30px 34px -6px rgba(96,66,0,.42), 4px 6px 8px rgba(96,66,0,.2); }
        .hy-back { position: absolute; inset: 0; padding: 7px 26px; font: 700 14px 'Poppins','Tajawal',sans-serif; opacity: 0; transition: transform .6s cubic-bezier(.2,.9,.25,1), opacity .25s; box-shadow: 8px 12px 20px rgba(96,66,0,.28); }
        .hy-back.on { opacity: 1; } .hy-back.b1.on { transform: translate(8px,-54px) rotate(2.6deg); } .hy-back.b2.on { transform: translate(-8px,-31px) rotate(-1.8deg); }
        .hy-hd { display: flex; justify-content: space-between; gap: 16px; align-items: flex-start; }
        .hy-hd input { flex: 1; min-width: 0; width: 100%; border: 0; border-bottom: 2px dashed #c9c4b4; padding: 2px 0 5px; background: none; font: 700 17px 'Poppins','Tajawal',sans-serif; color: #111; border-radius: 0; }
        .hy-hd input::placeholder { color: #77736a; opacity: 1; } .hy-hd input:focus { outline: 0; box-shadow: none; border-bottom: 2px solid #111; }
        .hy-doc { text-align: end; line-height: 1.15; } .hy-doc b { display: block; font: 800 21px/1.1 'Poppins','Tajawal',sans-serif; white-space: nowrap; } .hy-doc span { font-size: 13px; color: #55524a; }
        .hy-tb { width: 100%; margin-top: 16px; border-collapse: collapse; font-size: 14px; table-layout: fixed; }
        .hy-tb th { background: #ffcc00; text-align: start; font-weight: 600; padding: 6px 8px; font-size: 13px; } .hy-tb td { height: 30px; padding: 0 8px; border-bottom: 1px solid #e9e6dc; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .hy-tb .q { width: 46px; text-align: center; } .hy-tb .m { width: 108px; text-align: end; font-variant-numeric: tabular-nums; }
        .hy-tt { margin-top: 12px; margin-inline-start: auto; width: 236px; font-size: 14px; font-variant-numeric: tabular-nums; } .hy-tt div { display: flex; justify-content: space-between; gap: 10px; white-space: nowrap; padding: 2px 8px; }
        [dir=rtl] .hy-tt { width: 290px; } [dir=rtl] .hy-stamp { bottom: 196px; } [dir=rtl] .hy-tt .g { font-size: 17px; } .hy-tt .g { margin-top: 5px; padding: 6px 8px; font: 800 19px 'Poppins','Tajawal',sans-serif; border-top: 2px solid #111; }
        .hy-go { margin-top: 14px; width: 100%; height: 46px; border-radius: 8px; background: #111; color: #fff; font-weight: 600; font-size: 16px; transition: opacity .2s, background .15s; } .hy-go:hover { background: #000; color: #ffcc00; } .hy-go:disabled { background: #eeebe1; color: #6b675d; }
        .hy-stamp { position: absolute; inset-inline-start: 30px; bottom: 92px; padding: 3px 16px; border: 4px solid #111; border-radius: 8px; font: 800 30px/1.25 'Poppins','Tajawal',sans-serif; transform: rotate(-11deg); opacity: 0; pointer-events: none; } .hy-stamp.on { opacity: .9; }
        /* the trades */
        .hy-tabs { order: 2; position: relative; background: #111; padding: 0 16px 8px; } .hy-tabs > div { display: flex; justify-content: center; gap: 6px; width: max-content; min-width: 100%; }
        .hy-tabs button { height: 38px; padding: 0 16px; border-radius: 8px; color: #d9d5c9; font-size: 15px; font-weight: 600; white-space: nowrap; transition: background .15s, color .15s; } .hy-tabs button:hover { color: #ffcc00; } .hy-tabs button[aria-pressed=true] { background: #ffcc00; color: #111; } .hy .hy-tabs button:focus-visible { outline-color: #ffcc00; outline-offset: 2px; }
        .hy-scroll { order: 1; } .hy-mq { order: 3; }
        /* the shelf */
        .hy-shelf { position: relative; margin-top: 6px; }
        .hy-shelf::before { content: ''; position: absolute; inset-inline: 0; top: calc(var(--p) * .62); height: calc(var(--p) * .4); background: #f0bb00; }
        .hy-rail { position: absolute; inset-inline: 0; top: var(--p); bottom: 0; background: #111; }
        .hy-row { --g: 0px; position: relative; display: grid; grid-template-columns: repeat(6, minmax(0,1fr)); max-width: 84rem; margin-inline: auto; padding-inline: 16px; }
        .hy { --p: clamp(150px, min(16.5vw, 20.4vh), 230px); }
        .hy-it { display: block; text-align: center; padding: 0; background: none; cursor: pointer; color: #111; min-width: 0; }
        .hy-it img { display: block; width: calc(var(--p) * 1.08); height: calc(var(--p) * 1.08); max-width: none; margin: 0 auto calc(var(--p) * -.08); position: relative; left: 50%; transform: translateX(-50%); transform-origin: 50% 90%; transition: scale .22s cubic-bezier(.2,1.6,.4,1); user-select: none; margin-inline: 0; }
        [dir=rtl] .hy-it img { left: auto; right: 50%; transform: translateX(50%); }
        .hy-it:hover img, .hy-it:focus-visible img { scale: 1.07; }
        .hy-it:focus-visible { outline: 0 !important; } .hy-it:focus-visible .hy-tag { outline: 3px solid #ffcc00; outline-offset: 2px; }
        .hy-tag { position: relative; display: inline-block; width: calc(100% - 18px); max-width: 186px; margin: 10px 0 8px; padding: 6px 10px 7px; background: #fff; border-radius: 3px; text-align: start; line-height: 1.25; transition: background .5s; }
        .hy-tag.hit { background: #ffcc00; transition: none; }
        .hy-tag i { display: block; font-style: normal; font-size: 13px; font-weight: 500; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .hy-tag span { display: flex; justify-content: space-between; align-items: baseline; gap: 6px; font-size: 13px; white-space: nowrap; } .hy-tag b { font: 800 17px 'Poppins','Tajawal',sans-serif; } .hy-tag em { font-style: normal; font-variant-numeric: tabular-nums; }
        .hy-fly { position: fixed; z-index: 60; pointer-events: none; margin: 0; }
        .hy-mq { background: #111; color: #a8a498; border-top: 1px solid #2c2b28; padding-block: 13px; overflow: hidden; }
        @media (min-width: 1024px) and (max-height: 760px) { .hy { --p: clamp(118px, 20.4vh, 150px); } .hy-tb tr:nth-child(5):has(td:first-child:empty) { display: none; } .hy-go { height: 40px; margin-top: 10px; } .hy-tt { margin-top: 8px; } .hy-tag { margin-block: 7px 5px; } .hy-sheet { padding-block: 18px 16px; } .hy-tb td { height: 26px; } .hy-tb { margin-top: 10px; } .hy-in { padding-top: 78px; } }
        @media (max-width: 1023px) {
            .hy { --p: 158px; min-height: 0; }
            .hy-in { grid-template-columns: minmax(0,1fr); gap: 34px; padding: 88px 18px 0; }
            .hy h1 .k { font-size: 15px; } .hy h1 .t { font-size: clamp(33px, 10.5vw, 64px); }
            .hy-p { margin-top: 16px; font-size: 17px; }
            .hy-cta { flex-wrap: nowrap; gap: 9px; margin-top: 22px; } .hy-cta a { height: 52px; padding-inline: 15px; font-size: 15px; }
            .hy-tilt { --rx: 3deg; --ry: -5deg; max-width: 440px; } .hy-sheet { padding: 18px 18px 16px; } .hy-st { padding-block: 58px 18px; }
            .hy-hd input { font-size: 16px; } .hy-doc b { font-size: 18px; } .hy-tb td { height: 27px; } .hy-tb .m { width: 106px; }
            .hy-back.b1.on { transform: translate(3px,-56px) rotate(1.6deg); } .hy-back.b2.on { transform: translate(-2px,-31px) rotate(-1.2deg); }
            .hy-scroll { overflow-x: auto; scrollbar-width: none; scroll-snap-type: x proximity; } .hy-scroll::-webkit-scrollbar { display: none; }
            .hy-tabs { order: 0; background: none; padding: 2px 18px 6px; overflow-x: auto; scrollbar-width: none; } .hy-tabs::-webkit-scrollbar { display: none; } .hy-tabs button { height: 42px; color: #111; border: 2px solid rgba(17,17,17,.28); } .hy-tabs button:hover { color: #111; border-color: #111; } .hy-tabs button[aria-pressed=true] { background: #111; border-color: #111; color: #ffcc00; } .hy .hy-tabs button:focus-visible { outline-color: #111; }
            .hy-row { width: 1080px; max-width: none; padding-inline: 8px; } .hy-it { scroll-snap-align: center; }
            .hy-tag span { display: block; } .hy-tag b { display: block; } .hy-tt { width: 226px; } .hy-tt .g { font-size: 17px; } [dir=rtl] .hy-tt { width: 280px; } .hy-stamp { inset-inline-start: 14px; bottom: 96px; padding: 1px 9px; border-width: 3px; font-size: 21px; } [dir=rtl] .hy-stamp { bottom: 188px; } .hy-tb .q { width: 40px; padding-inline: 2px; }
        }
        @media (prefers-reduced-motion: reduce) { .hy *, .hy-tilt { transition: none !important; } }
        /* ---------- small card loops (8s) ---------- */
        .lp-loop * { animation-duration: 8s; animation-iteration-count: infinite; }
        .c-line { opacity: 0; animation-name: cLine; }
        .c-line:nth-child(2) { animation-delay: .6s; } .c-line:nth-child(3) { animation-delay: 1.2s; }
        @keyframes cLine { 0%,5% { opacity: 0; transform: translateX(-6px); } 12%,88% { opacity: 1; transform: none; } 95%,100% { opacity: 0; } }
        .c-click { animation-name: cClick; }
        @keyframes cClick { 0%,30% { background: #fff; color: #4338ca; } 34%,88% { background: #059669; color: #fff; border-color: #059669; } 95%,100% { background: #fff; color: #4338ca; } }
        .c-a { animation-name: cA; } .c-b { opacity: 0; animation-name: cB; }
        @keyframes cA { 0%,34% { opacity: 1; } 38%,92% { opacity: 0; } 96%,100% { opacity: 1; } }
        @keyframes cB { 0%,34% { opacity: 0; } 38%,92% { opacity: 1; } 96%,100% { opacity: 0; } }
        .c-pay { animation-name: cPay; }
        @keyframes cPay { 0%,20% { width: 0%; } 40%,55% { width: 40%; } 75%,90% { width: 100%; } 100% { width: 0%; } }
        .c-paid { opacity: 0; animation-name: cPaid; }
        @keyframes cPaid { 0%,74% { opacity: 0; } 78%,92% { opacity: 1; } 100% { opacity: 0; } }
        .c-toggle { animation-name: cToggle; }
        @keyframes cToggle { 0%,35% { background: #4f46e5; } 40%,85% { background: #cbd5e1; } 90%,100% { background: #4f46e5; } }
        .c-knob { animation-name: cKnob; }
        @keyframes cKnob { 0%,35% { transform: translateX(14px); } 40%,85% { transform: translateX(0); } 90%,100% { transform: translateX(14px); } }
        [dir=rtl] .c-knob { animation-name: cKnobR; }
        @keyframes cKnobR { 0%,35% { transform: translateX(-14px); } 40%,85% { transform: translateX(0); } 90%,100% { transform: translateX(-14px); } }
        .c-bar { transform-origin: bottom; animation-name: cBar; }
        .c-bar:nth-child(2) { animation-delay: .2s; } .c-bar:nth-child(3) { animation-delay: .4s; } .c-bar:nth-child(4) { animation-delay: .6s; } .c-bar:nth-child(5) { animation-delay: .8s; } .c-bar:nth-child(6) { animation-delay: 1s; }
        @keyframes cBar { 0%,5% { transform: scaleY(.08); } 22%,88% { transform: scaleY(1); } 100% { transform: scaleY(.08); } }
        .c-lang-fr { animation-name: cA; } .c-lang-ar { opacity: 0; animation-name: cB; }
        .lp-marquee { animation: lpMarquee 38s linear infinite; }
        [dir=rtl] .lp-marquee { animation-name: lpMarqueeR; }
        @keyframes lpMarquee { to { transform: translateX(-50%); } }
        @keyframes lpMarqueeR { to { transform: translateX(50%); } }
        .lp-shot { display: none; } .lp-shot.on { display: block; animation: lpFade .5s ease; }
        /* scanner IA section (2026-11-24) */
        @keyframes scBeam { 0%,3% { top: 0; opacity: 0; } 5% { opacity: 1; } 27% { top: calc(100% - 4px); opacity: 1; } 30%,100% { top: calc(100% - 4px); opacity: 0; } }
        @keyframes scRow { 0%,28% { opacity: 0; transform: translateY(6px); } 33%,93% { opacity: 1; transform: none; } 98%,100% { opacity: 0; } }
        @keyframes scTag { 0%,26% { opacity: 1; } 29%,100% { opacity: 0; } }
        @keyframes scTag2 { 0%,26% { opacity: 0; } 29%,93% { opacity: 1; } 98%,100% { opacity: 0; } }
        .sc-beam { position: absolute; left: -6px; right: -6px; height: 4px; background: #ffcc00; box-shadow: 0 0 0 1px #111, 0 0 18px 6px rgba(255,204,0,.55); animation: scBeam 9s infinite; }
        .sc-row { animation: scRow 9s infinite; animation-delay: calc(var(--i) * .35s); }
        .sc-tag1 { animation: scTag 9s infinite; } .sc-tag2 { animation: scTag2 9s infinite; }
        @media (prefers-reduced-motion: reduce) {
            .sc-beam, .sc-tag1 { animation: none !important; opacity: 0 !important; }
            .sc-row, .sc-tag2 { animation: none !important; opacity: 1 !important; }
        }
        @keyframes lpFade { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: none; } }
        @media (prefers-reduced-motion: reduce) {
            .lp-loop *, .lp-marquee { animation: none !important; }
        }

        /* industrial colours for the shared loops */
        @keyframes cClick { 0%,30% { background: #fff; color: #111; } 34%,88% { background: #ffcc00; color: #111; } 95%,100% { background: #fff; color: #111; } }
        @keyframes cToggle { 0%,35% { background: #111; } 40%,85% { background: #cfcac0; } 90%,100% { background: #111; } }
    </style>
@include('partials.analytics')
</head>
<body class="antialiased sp-ind text-zinc-900" x-data="{ menu: false }">

{{-- ============ HEADER (solid, no glass) ============ --}}
<header class="fixed top-0 inset-x-0 z-40 hd-y text-white border-b border-transparent transition-colors duration-300" x-data="{ sc: false }" x-init="sc = window.scrollY > 40" @scroll.window="sc = window.scrollY > 40" :class="{ 'hd-y border-transparent': !(sc || menu), 'bg-[#0d0d0e]/90 backdrop-blur border-white/10': sc || menu }">
    <div class="max-w-7xl mx-auto h-16 px-4 sm:px-6 flex items-center justify-between gap-4">
        <a href="/" class="flex items-center gap-3 shrink-0">
            <span class="grid place-items-center hd-logo w-9 h-9 rounded-lg bg-[#ffcc00] text-zinc-900"><x-sp-icon name="cube" class="w-5 h-5" /></span>
            <span class="text-base font-medium">Stokito</span>
            <span class="hidden 2xl:inline hd-b ind-mono text-[11px] text-white/50 border border-white/20 px-1.5 py-0.5 rounded-lg">v2026</span>
        </a>
        <nav class="hidden xl:flex items-center gap-6 whitespace-nowrap text-sm font-medium text-white/75">
            <a href="#parcours" class="hidden 2xl:inline hover:text-white">{{ __('Comment ça marche') }}</a>
            <a href="#fonctionnalites" class="hover:text-white">{{ __('Fonctionnalités') }}</a>
            <a href="#caisse" class="hover:text-white">{{ __('Caisse') }}</a>
            <a href="#scanner" class="hover:text-white">{{ __('Scanner IA') }}</a>
            <a href="#copilot" class="hover:text-white">{{ __('Copilot') }}</a>
            <a href="#ecrans" class="hover:text-white">{{ __('Écrans') }}</a>
            <a href="#guide" class="hover:text-white">{{ __('Guide') }}</a>
            <a href="#tarifs" class="hover:text-white">{{ __('Tarifs') }}</a>
            <a href="#faq" class="hover:text-white">{{ __('Questions') }}</a>
            <a href="{{ route('blog.index') }}" class="hover:text-white">{{ __('Blog') }}</a>
        </nav>
        <div class="flex items-center gap-2">
            <div x-data="{ open: false }" class="relative">
                <button @click="open = !open" type="button" class="hd-b h-9 px-2.5 border border-white/20 text-xs font-medium text-white/80 hover:bg-white/10 rounded-lg">{{ strtoupper($locale) }}</button>
                <div x-show="open" @click.outside="open = false" x-cloak class="absolute {{ $rtl ? 'left-0' : 'right-0' }} mt-2 w-36 bg-white text-zinc-900 border border-zinc-200 text-sm rounded-lg">
                    <a href="{{ route('locale.switch', 'fr') }}" class="block px-3 py-2 hover:bg-zinc-100">Français</a>
                    @if ($ma)
                    <a href="{{ route('locale.switch', 'ar') }}" class="block px-3 py-2 hover:bg-zinc-100">العربية</a>
                    <a href="{{ route('locale.switch', 'en') }}" class="block px-3 py-2 hover:bg-zinc-100">English</a>
                    @endif
                </div>
            </div>
            @if ($ma)<a href="{{ $wa }}" target="_blank" rel="noopener" class="hd-b hidden sm:flex h-9 px-3 items-center gap-1.5 border border-white/20 text-sm font-semibold hover:border-[#25d366] hover:text-[#25d366] rounded-lg">{!! $waIcon !!} <span class="hidden 2xl:inline">WhatsApp</span></a>@endif
            @guest<a href="{{ route('login') }}" class="hd-b flex h-9 px-2.5 sm:px-3 items-center whitespace-nowrap border border-white/20 text-sm font-medium hover:bg-white/10 rounded-lg">{{ __('Se connecter') }}</a>@endguest
            <a href="{{ auth()->check() ? route('dashboard') : route('register') }}" class="{{ auth()->check() ? 'flex' : 'hidden sm:flex' }} hd-go h-9 px-3 sm:px-4 items-center whitespace-nowrap bg-[#ffcc00] text-zinc-900 text-sm font-semibold hover:bg-[#ffd633] rounded-lg">@auth<span class="sm:hidden">{{ __('Mon espace') }}</span><span class="hidden sm:inline">{{ __('Tableau de bord') }}</span>@else{{ __('Créer un compte gratuit') }}@endauth</a>
            <button type="button" @click="menu = !menu" class="hd-b xl:hidden p-2 border border-white/20 rounded-lg" aria-label="Menu">
                <x-sp-icon name="menu" class="w-6 h-6" x-show="!menu" /><x-sp-icon name="x" class="w-6 h-6" x-show="menu" x-cloak />
            </button>
        </div>
    </div>
    <div x-show="menu" x-cloak @click="menu = false" class="xl:hidden border-t border-white/10 px-4 pb-4 pt-2 text-base font-medium">
        <a href="#parcours" class="block py-2.5 border-b border-white/10">{{ __('Comment ça marche') }}</a>
        <a href="#fonctionnalites" class="block py-2.5 border-b border-white/10">{{ __('Fonctionnalités') }}</a>
        <a href="#caisse" class="block py-2.5 border-b border-white/10">{{ __('Caisse') }}</a>
        <a href="#scanner" class="block py-2.5 border-b border-white/10">{{ __('Scanner IA') }}</a>
        <a href="#copilot" class="block py-2.5 border-b border-white/10">{{ __('Copilot') }}</a>
        <a href="#ecrans" class="block py-2.5 border-b border-white/10">{{ __('Écrans') }}</a>
        <a href="#guide" class="block py-2.5 border-b border-white/10">{{ __('Guide') }}</a>
        <a href="#tarifs" class="block py-2.5 border-b border-white/10">{{ __('Tarifs') }}</a>
        <a href="#faq" class="block py-2.5 border-b border-white/10">{{ __('Questions') }}</a>
        <a href="{{ route('blog.index') }}" class="block py-2.5 border-b border-white/10">{{ __('Blog') }}</a>
        @guest<a href="{{ route('register') }}" class="mt-3 flex h-12 items-center justify-center rounded-lg bg-[#ffcc00] text-zinc-900 font-semibold">{{ __('Créer un compte gratuit') }}</a>@endguest
        <div class="grid grid-cols-2 gap-2 pt-3 font-sans text-sm">
            @if ($ma)<a href="{{ $wa }}" target="_blank" rel="noopener" class="flex h-11 items-center justify-center gap-1.5 border border-white/20 rounded-lg">{!! $waIcon !!} WhatsApp</a>@endif
            <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="flex h-11 items-center justify-center rounded-lg bg-white text-zinc-900 font-semibold">{{ auth()->check() ? __('Tableau de bord') : __('Se connecter') }}</a>
        </div>
    </div>
</header>

@if ($ma)<a href="{{ $wa }}" target="_blank" rel="noopener" aria-label="WhatsApp" class="fixed bottom-5 {{ $rtl ? 'left-5' : 'right-5' }} z-40 h-14 w-14 grid place-items-center bg-[#25d366] text-white border border-zinc-200 shadow-md shadow-zinc-900/5 rounded-lg"><span class="[&>svg]:h-7 [&>svg]:w-7">{!! $waIcon !!}</span></a>@endif

{{-- ============ HERO (2026-12-27): a shop shelf in 3D (one per trade, it changes by itself) and one sheet of paper. Tap a product, it goes on the quote; the quote becomes delivery note, invoice, paid. ============ --}}
@php
    $hyCur = $ma ? 'DH' : '€';
    $hyFmt = fn ($n) => number_format($n, 2, ',', ' ').' '.$hyCur;
    // one shelf per trade (2026-12-27: Stokito is for every trade, not only hardware). image, name, price EUR, price MAD, stock, quantity in the example
    $hyTrades = [
        'droguerie' => [__('Droguerie'), 20, [
            ['peinture', __('Peinture blanche 4 L'), 32.5, 185, 18, 2], ['vis', __('Vis 5,5 × 50, boîte de 100'), 9.8, 65, 42, 3], ['disque', __('Disque à tronçonner 115'), 1.4, 9, 120, 10],
            ['vanne', __('Vanne laiton 1/2"'), 8.6, 55, 25, 2], ['diluant', __('Diluant synthétique 1 L'), 6.9, 35, 30, 2], ['cable', __('Câble 3G 2,5 mm², 100 m'), 94, 690, 9, 1]]],
        'parapharmacie' => [__('Parapharmacie'), 20, [
            ['solaire', __('Crème solaire 50+'), 14.9, 149, 32, 2], ['serum', __('Sérum vitamine C 30 ml'), 24.5, 189, 14, 1], ['shampooing', __('Shampooing doux 500 ml'), 8.9, 79, 27, 3],
            ['creme', __('Crème visage 50 ml'), 19.9, 165, 21, 1], ['vitamine', __('Vitamine C, 60 comprimés'), 11.9, 95, 40, 2], ['savon', __('Savon lait d’amande'), 3.5, 25, 64, 6]]],
        'btp' => [__('BTP'), 20, [
            ['ciment', __('Ciment, sac de 25 kg'), 7.9, 45, 180, 20], ['casque', __('Casque de chantier'), 12.5, 75, 24, 4], ['brique', __('Brique creuse 6 trous'), 0.95, 4.5, 950, 300],
            ['etancheite', __('Étanchéité, rouleau 10 m²'), 48, 390, 16, 2], ['carrelage', __('Carrelage 60 × 60, m²'), 18.9, 95, 220, 35], ['fer', __('Fer à béton Ø 12, 6 m'), 8.7, 72, 140, 25]]],
        'auto' => [__('Pièces auto'), 20, [
            ['filtre', __('Filtre à huile'), 8.5, 60, 45, 2], ['frein', __('Disque de frein ventilé'), 34, 280, 18, 2], ['batterie', __('Batterie 12 V 60 Ah'), 79, 750, 11, 1],
            ['huile', __('Huile moteur 5W-30, 5 L'), 29.9, 320, 26, 1], ['bougie', __('Bougie d’allumage'), 6.9, 45, 80, 4], ['pneu', __('Pneu 205/55 R16'), 64, 620, 20, 4]]],
        'alimentation' => [__('Alimentation'), $ma ? 10 : 5.5, [
            ['cafe', __('Café moulu 250 g'), 4.2, 28, 60, 12], ['olive', __('Huile d’olive 1 L'), 9.9, 85, 34, 6], ['tomate', __('Double concentré de tomate'), 1.6, 9, 150, 24],
            ['lait', __('Lait entier 1 L'), 1.15, 8.5, 90, 12], ['miel', __('Miel 500 g'), 8.9, 70, 22, 3], ['pates', __('Pâtes penne 500 g'), 1.3, 7.5, 110, 20]]],
    ];
    // ?metier=btp opens on that trade (handy for ads); otherwise each visit starts on another one
    $hyKey = request()->query('metier');
    $hyKey = is_string($hyKey) && isset($hyTrades[$hyKey]) ? $hyKey : array_rand($hyTrades);
    [, $hyTva, $hyItems] = $hyTrades[$hyKey];
    $hyShow = array_values(array_map(fn ($t, $k) => ['k' => $k, 'tva' => $t[1], 'i' => array_map(fn ($i) => ['s' => $i[0], 'n' => $i[1], 'p' => $i[$ma ? 3 : 2], 'st' => $i[4], 'q' => $i[5]], $t[2])], $hyTrades, array_keys($hyTrades)));
    $hySteps = [
        ['t' => __('Devis'), 'n' => 'DEV-00012', 'b' => __('Livrer')],
        ['t' => __('Bon de livraison'), 'n' => 'BL-00012', 'b' => __('Facturer')],
        ['t' => __('Facture'), 'n' => 'FAC-00012', 'b' => __('Encaisser')],
        ['t' => __('Facture'), 'n' => 'FAC-00012', 'b' => __('Nouveau devis')],
    ];
    $hyLines = [$hyItems[0], $hyItems[2], $hyItems[5]];
    $hyHt = array_sum(array_map(fn ($i) => $i[5] * $i[$ma ? 3 : 2], $hyLines));
@endphp
<section class="hy" id="hy">
    <div class="hy-in">
        <div>
            {{-- SEO 2026-11-27: « Logiciel de gestion de stock en ligne » fait partie du H1 --}}
            <h1><span class="k">{{ __('Logiciel de gestion de stock en ligne') }}</span> <span class="t"><span>{{ __('Votre stock, vos devis et vos factures.') }}</span> <span>{{ __('Au même endroit.') }}</span></span></h1>
            <p class="hy-p">{{ __('Faites le devis, livrez, facturez, encaissez : le stock se met à jour tout seul. Et vous relancez vos clients sur WhatsApp.') }}</p>
            <div class="hy-cta">
                <a class="a" href="{{ route('register') }}">{{ __('Créer un compte gratuit') }}</a>
                <a class="b" href="{{ route('demo.login') }}">{{ __('Tester la démo') }}</a>
            </div>
            <p class="hy-n">{{ __('Plan gratuit, sans carte bancaire.') }} <a href="{{ route('seo.caisse-hors-ligne') }}">{{ __('La caisse marche même sans internet') }}</a></p>
        </div>
        <div class="hy-st" role="group" aria-label="{{ __('Exemple : un devis qui devient une facture') }}">
            <div class="hy-tilt">
                <div class="hy-back b1" aria-hidden="true">{{ __('Devis') }}</div>
                <div class="hy-back b2" aria-hidden="true">{{ __('Bon de livraison') }}</div>
                <div class="hy-sheet">
                    <div class="hy-hd">
                        <input type="text" maxlength="26" autocomplete="off" spellcheck="false" placeholder="{{ __('Nom de votre magasin') }}" aria-label="{{ __('Nom de votre magasin') }}">
                        <p class="hy-doc"><b data-t>{{ __('Devis') }}</b><span data-n dir="ltr">DEV-00012</span></p>
                    </div>
                    <table class="hy-tb">
                        <thead><tr><th>{{ __('Produit') }}</th><th class="q">{{ __('Qté') }}</th><th class="m">{{ __('Total') }}</th></tr></thead>
                        <tbody>
                            @for ($r = 0; $r < 6; $r++)
                                <tr @if ($r === 5) hidden @endif>@if (isset($hyLines[$r]))<td>{{ $hyLines[$r][1] }}</td><td class="q">{{ $hyLines[$r][5] }}</td><td class="m">{{ $hyFmt($hyLines[$r][5] * $hyLines[$r][$ma ? 3 : 2]) }}</td>@else<td></td><td class="q"></td><td class="m"></td>@endif</tr>
                            @endfor
                        </tbody>
                    </table>
                    <div class="hy-tt">
                        <div><span>{{ __('Total HT') }}</span><span data-ht>{{ $hyFmt($hyHt) }}</span></div>
                        <div><span>{{ __('TVA') }} <span data-tr>{{ str_replace('.', ',', $hyTva) }}</span> %</span><span data-tva>{{ $hyFmt($hyHt * $hyTva / 100) }}</span></div>
                        <div class="g"><span>{{ __('Total TTC') }}</span><span data-ttc>{{ $hyFmt($hyHt * (1 + $hyTva / 100)) }}</span></div>
                    </div>
                    <span class="hy-stamp" aria-hidden="true">{{ __('Payé') }}</span>
                    <button type="button" class="hy-go">{{ __('Livrer') }}</button>
                </div>
            </div>
        </div>
    </div>
    <div class="hy-tabs" role="group" aria-label="{{ __('Choisissez votre métier') }}">
        <div>
            @foreach ($hyTrades as $k => $t)<button type="button" data-k="{{ $k }}" aria-pressed="{{ $k === $hyKey ? 'true' : 'false' }}">{{ $t[0] }}</button>@endforeach
        </div>
    </div>
    <div class="hy-scroll">
        <div class="hy-shelf">
            <div class="hy-rail"></div>
            <div class="hy-row">
                @foreach ($hyItems as $it)
                    <button type="button" class="hy-it" data-name="{{ $it[1] }}" data-q="{{ $it[5] }}" data-price="{{ $it[$ma ? 3 : 2] }}" data-stock="{{ $it[4] }}" aria-label="{{ __('Ajouter au devis') }} : {{ $it[1] }}">
                        <img src="/images/hero/{{ $it[0] }}.webp" width="560" height="560" alt="" draggable="false">
                        <span class="hy-tag"><i data-i>{{ $it[1] }}</i><span><b data-p>{{ $hyFmt($it[$ma ? 3 : 2]) }}</b><em>{{ __('Stock') }} <span data-s style="display:inline">{{ $it[4] }}</span></em></span></span>
                    </button>
                @endforeach
            </div>
        </div>
    </div>
    <div class="hy-mq">
        <div class="flex w-max lp-marquee">
            @foreach ([1, 2] as $copy)
                <div class="flex items-center gap-8 px-4" @if ($copy === 2) aria-hidden="true" @endif>
                    @foreach ($sectors as $sec)<span class="whitespace-nowrap text-base font-medium">{{ __($sec) }}</span>@endforeach
                </div>
            @endforeach
        </div>
    </div>
</section>
<script>
(function () {
    var R = document.getElementById('hy'), q = function (s) { return R.querySelector(s); }, qa = function (s) { return [].slice.call(R.querySelectorAll(s)); };
    var cur = @json($hyCur), calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
    var T = {!! json_encode($hySteps, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) !!}, hint = @json(__('Touchez un produit du rayon'));
    var S = {!! json_encode($hyShow, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) !!}, add_ = @json(__('Ajouter au devis')), cur_ = @json($hyKey), tva = {{ $hyTva }}, seen = false, run = 0, demo = false;
    var its = qa('.hy-it'), rows = qa('.hy-tb tbody tr'), go = q('.hy-go'), sheet = q('.hy-sheet'), tilt = q('.hy-tilt'), stamp = q('.hy-stamp'), backs = qa('.hy-back');
    var lines = [], stage = 0, auto = !calm, shown = 0, raf = 0;
    function money(n) { return n.toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ' + cur; }
    function totals(v) { q('[data-ht]').textContent = money(v); q('[data-tva]').textContent = money(v * tva / 100); q('[data-ttc]').textContent = money(v * (1 + tva / 100)); }
    function draw() {
        rows[5].hidden = lines.length < 6;
        rows.forEach(function (tr, i) {
            var l = lines[i], c = tr.children;
            c[0].textContent = l ? l.name : ''; c[1].textContent = l ? l.q : ''; c[2].textContent = l ? money(l.q * l.p) : '';
        });
        var to = lines.reduce(function (a, l) { return a + l.q * l.p; }, 0), from = shown, t0 = performance.now();
        shown = to; cancelAnimationFrame(raf);
        if (calm || from === to) { totals(to); }
        else { (function step(t) { var k = Math.min(1, Math.max(0, (t - t0) / 380)); totals(from + (to - from) * (1 - Math.pow(1 - k, 3))); if (k < 1) { raf = requestAnimationFrame(step); } })(t0); }
        q('[data-t]').textContent = T[stage].t; q('[data-n]').textContent = T[stage].n;
        go.disabled = !lines.length; go.textContent = lines.length ? T[stage].b : hint;
        backs[0].classList.toggle('on', stage > 0); backs[1].classList.toggle('on', stage > 1); stamp.classList.toggle('on', stage === 3);
    }
    var tabs = qa('.hy-tabs button'), ctr = q('.hy-tabs'), scr = q('.hy-scroll');
    function idx() { for (var i = 0; i < S.length; i++) { if (S[i].k === cur_) { return i; } } return 0; }
    function load(t) { return Promise.all(t.i.map(function (p) { var m = new Image(); m.src = '/images/hero/' + p.s + '.webp'; return m.decode ? m.decode().catch(function () {}) : 0; })); }
    // change the trade: the shelf empties, the new products drop on it
    function trade(k, then) {
        cur_ = k; var t = S[idx()], me = ++run;
        tabs.forEach(function (b) { var on = b.dataset.k === k; b.setAttribute('aria-pressed', on ? 'true' : 'false'); if (on) { ctr.scrollTo({ left: b.offsetLeft - (ctr.clientWidth - b.offsetWidth) / 2, behavior: calm ? 'auto' : 'smooth' }); } });
        load(t).then(function () {
            if (me !== run) { return; }
            tva = t.tva; q('[data-tr]').textContent = String(tva).replace('.', ',');
            reset(); scr.scrollTo({ left: 0 });
            its.forEach(function (it, i) {
                var p = t.i[i], im = it.querySelector('img');
                function set() { im.src = '/images/hero/' + p.s + '.webp'; it.dataset.name = p.n; it.dataset.price = p.p; it.dataset.stock = p.st; it.dataset.q = p.q; it.setAttribute('aria-label', add_ + ' : ' + p.n); it.querySelector('[data-i]').textContent = p.n; it.querySelector('[data-p]').textContent = money(p.p); it.querySelector('[data-s]').textContent = p.st; }
                if (calm) { set(); return; }
                im.animate([{ translate: '0 0', opacity: 1 }, { translate: '0 26px', opacity: 0 }], { duration: 170, delay: i * 45, fill: 'both', easing: 'ease-in' }).onfinish = function () {
                    this.cancel(); if (me !== run) { return; } set();
                    im.animate([{ translate: '0 -90px', opacity: 0, easing: 'cubic-bezier(.5,0,.9,.6)' }, { translate: '0 0', opacity: 1, offset: .62, easing: 'ease-out' }, { translate: '0 -9px', offset: .8, easing: 'ease-in' }, { translate: '0 0' }], { duration: 430 });
                };
            });
            if (then) { setTimeout(function () { if (me === run) { then(); } }, calm ? 0 : 850); }
        });
    }
    function reset() { lines = []; stage = 0; draw(); }
    function put(it, n) {
        var l = lines.filter(function (x) { return x.it === it; })[0];
        if (l) { l.q += n; } else { l = { it: it, name: it.dataset.name, p: +it.dataset.price, q: n }; lines.push(l); }
        draw();
        if (!calm) { rows[lines.indexOf(l)].animate([{ background: '#ffcc00' }, { background: '#fff' }], { duration: 700, easing: 'ease-out' }); }
    }
    function add(it, n) {
        if (stage > 0) { reset(); }
        if (calm) { put(it, n); return; }
        var im = it.querySelector('img'), a = im.getBoundingClientRect(), i = lines.length;
        lines.forEach(function (l, k) { if (l.it === it) { i = k; } });
        var b = rows[Math.min(i, 4)].getBoundingClientRect(), f = im.cloneNode(), at = run;
        f.className = 'hy-fly'; f.style.cssText = 'left:' + a.left + 'px;top:' + a.top + 'px;width:' + a.width + 'px;height:' + a.height + 'px';
        document.body.appendChild(f);
        var dx = b.left + b.width * .3 - a.left - a.width / 2, dy = b.top + b.height / 2 - a.top - a.height / 2;
        im.animate([{ opacity: 0, scale: .7 }, { opacity: 0, scale: .7, offset: .45 }, { opacity: 1, scale: 1 }], { duration: 720, easing: 'cubic-bezier(.2,1.3,.4,1)' });
        f.animate([
            { transform: 'none', easing: 'cubic-bezier(.2,.7,.4,1)' },
            { transform: 'translate(' + dx * .5 + 'px,' + (Math.min(dy, 0) - 70) + 'px) rotate(-14deg) scale(.86)', offset: .55, easing: 'cubic-bezier(.6,0,.9,.6)' },
            { transform: 'translate(' + dx + 'px,' + dy + 'px) rotate(8deg) scale(.14)' }
        ], { duration: 680 }).onfinish = function () { f.remove(); if (stage === 0) { if (at === run) { put(it, n); } } };
    }
    function next() {
        if (stage === 3) { reset(); return; }
        stage++; draw();
        if (stage === 1) {
            lines.forEach(function (l, i) {
                setTimeout(function () {
                    var s = l.it.querySelector('[data-s]'), v = +l.it.dataset.stock - l.q, tag = l.it.querySelector('.hy-tag');
                    if (v < 1) { v += 200; }
                    l.it.dataset.stock = v; s.textContent = v; tag.classList.add('hit'); setTimeout(function () { tag.classList.remove('hit'); }, 900);
                }, calm ? 0 : 250 + i * 220);
            });
        }
        if (calm) { return; }
        if (stage < 3) { sheet.animate([{ transform: 'translateY(46px) rotate(3deg)', opacity: 0 }, { transform: 'none', opacity: 1 }], { duration: 480, easing: 'cubic-bezier(.2,.9,.25,1)' }); }
        else { stamp.animate([{ transform: 'rotate(-20deg) scale(2.4)', opacity: 0 }, { transform: 'rotate(-11deg) scale(.94)', opacity: 1, offset: .7 }, { transform: 'rotate(-11deg) scale(1)', opacity: .9 }], { duration: 300, easing: 'ease-in' }); }
    }
    its.forEach(function (it) { it.addEventListener('click', function () { auto = false; if (demo) { demo = false; run++; reset(); } add(it, 1); }); });
    go.addEventListener('click', function () { auto = false; next(); });
    R.addEventListener('pointerdown', function (e) { if (e.target.closest('.hy-st, .hy-shelf')) { auto = false; } });
    its.forEach(function (it) { it.addEventListener('focus', function () { auto = false; }); });
    if (matchMedia('(hover: hover) and (min-width: 1024px)').matches) {
        if (!calm) { R.addEventListener('pointermove', function (e) {
            tilt.style.setProperty('--ry', (-11 + (e.clientX / innerWidth - .5) * 12).toFixed(2) + 'deg'); tilt.style.setProperty('--rx', (5 - (e.clientY / innerHeight - .5) * 8).toFixed(2) + 'deg');
        }); }
    }
    if (calm) { lines = [0, 2, 5].map(function (x) { var it = its[x]; return { it: it, name: it.dataset.name, p: +it.dataset.price, q: +it.dataset.q }; }); draw(); }
    // the example of one trade: three products, delivered, invoiced, paid; then the next trade. It stops at the first touch.
    function ex(i) { return function () { demo = true; add(its[i], +its[i].dataset.q); }; }
    function play(more) {
        var small = innerWidth < 1024, me = run, plan = [[350, ex(0)], [800, ex(small ? 1 : 2)], [800, ex(small ? 2 : 5)], [1300, next], [1600, next], [1200, next]];
        (function step(i) {
            if (i === plan.length) { if (more) { setTimeout(function () { wait(function () { if (me === run) { trade(S[(idx() + 1) % S.length].k, function () { play(true); }); } }); }, 2300); } return; }
            setTimeout(function () { wait(function () { if (me === run) { plan[i][1](); step(i + 1); } }); }, plan[i][0]);
        })(0);
    }
    // runs only while the sheet is on screen, and never after a touch
    function wait(f) { if (!auto) { return; } if (seen) { if (!document.hidden) { f(); return; } } setTimeout(function () { wait(f); }, 400); }
    tabs.forEach(function (b) { b.addEventListener('click', function () { auto = !calm; trade(b.dataset.k, calm ? null : function () { play(false); }); }); });
    if (calm) { return; }
    reset();
    new IntersectionObserver(function (e) { seen = e[0].isIntersecting; }, { threshold: .6 }).observe(sheet);
    play(true);
})();
</script>

{{-- ============ HOW IT WORKS: 4 stations ============ --}}
{{-- Video "Tout Stokito en 6 minutes" (YouTube, 2026-12-09): thumbnail first, the player loads only on click --}}
@php
    $ytId = 'mwzFTrqzuJ0';
    $ytChapters = [
        [0, "Le problème : cahier, Excel, impayés"],
        [27, "Le tableau de bord"],
        [62, "Ma société et les utilisateurs"],
        [89, "Les produits, l'import Excel et les étiquettes"],
        [128, "Les clients, plafonds de crédit et dossier client"],
        [152, "Du devis à la facture : BL, retours et avoirs"],
        [194, "Règlements, chèques et soldes clients"],
        [221, "La caisse, les tickets, la clôture Z et les dépenses"],
        [257, "Les achats : fournisseurs et bons de commande"],
        [282, "Inventaire, trésorerie, statistiques et personnel"],
        [315, "Pour finir : la démo"],
    ];
    $ytTotal = 342;
    $ytParts = [];
    foreach ($ytChapters as $i => [$sec, $label]) {
        $end = $ytChapters[$i + 1][0] ?? $ytTotal;
        $ytParts[] = [
            '@type' => 'Clip',
            'name' => $label,
            'startOffset' => $sec,
            'endOffset' => $end,
            'url' => 'https://www.youtube.com/watch?v='.$ytId.'&t='.$sec.'s',
        ];
    }
    $ytLd = [
        '@context' => 'https://schema.org',
        '@type' => 'VideoObject',
        'name' => 'Logiciel de gestion de stock et de facturation : visite complète de Stokito (6 min)',
        'description' => 'Visite guidée de Stokito, écran par écran : produits et stock, clients, devis, bons de livraison, factures, règlements et chèques, caisse, achats, trésorerie, inventaire, statistiques et personnel. Sur téléphone comme sur ordinateur. Les écrans viennent de la démo (données fictives).',
        'thumbnailUrl' => 'https://stokito.com/images/video/stokito-tout-general.jpg',
        'uploadDate' => '2026-12-09T12:00:00+01:00',
        'duration' => 'PT5M42S',
        'embedUrl' => 'https://www.youtube.com/embed/'.$ytId,
        'contentUrl' => 'https://www.youtube.com/watch?v='.$ytId,
        'inLanguage' => 'fr',
        'isFamilyFriendly' => true,
        'publisher' => ['@id' => 'https://stokito.com/#org'],
        'hasPart' => $ytParts,
    ];
@endphp
<section id="video" class="py-16 sm:py-20 scroll-mt-20 bg-white border-b border-zinc-200">
    <div class="max-w-6xl mx-auto px-4 sm:px-6">
        <style>#video .vid-split{display:grid;gap:2.5rem;align-items:start}@media(min-width:1024px){#video .vid-split{grid-template-columns:minmax(0,1fr) minmax(0,1.1fr);gap:3.5rem}#video .vid-split figure{order:2;position:sticky;top:6rem}}</style>
        <div class="vid-split" x-data="{ on: false, t: 0 }">
            <figure>
                <div x-ref="box" class="relative rounded-2xl overflow-hidden shadow-xl ring-1 ring-zinc-200 bg-zinc-900 aspect-video">
                    <img src="/images/video/stokito-tout-general.jpg?v=20261209" width="1280" height="720" loading="lazy" decoding="async" class="absolute inset-0 w-full h-full object-cover" alt="{{ __('Aperçu de la vidéo « Tout Stokito en 6 minutes » : tableau de bord, devis, factures et caisse de Stokito') }}">
                    <button type="button" x-show="!on" @click="on = true" class="group absolute inset-0 grid place-items-center bg-black/10 hover:bg-black/0 transition" aria-label="{{ __('Lire la vidéo') }}">
                        <span class="grid place-items-center w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-[#ffcc00] text-zinc-900 shadow-2xl ring-8 ring-white/30 group-hover:scale-105 transition">
                            <svg class="w-8 h-8 sm:w-9 sm:h-9 ms-1" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5.5v13l10.5-6.5z"/></svg>
                        </span>
                    </button>
                    <template x-if="on">
                        <video class="absolute inset-0 w-full h-full bg-black" controls playsinline autoplay preload="auto" poster="/images/video/stokito-tout-general.jpg?v=20261209" src="/videos/tout-stokito.mp4" title="{{ __('Tout Stokito en 6 minutes') }}" x-init="const v = $el; v.addEventListener('loadedmetadata', () => { if (t) v.currentTime = t; }, { once: true }); v.play().catch(() => {})"></video>
                    </template>
                </div>
                <figcaption class="mt-3 text-sm text-zinc-500">
                    {{ __('Vidéo : tout Stokito en 6 minutes, sur la démo de Stokito (données fictives).') }}
                    <a href="https://www.youtube.com/watch?v={{ $ytId }}" target="_blank" rel="noopener" class="font-semibold text-zinc-700 underline underline-offset-2 hover:text-zinc-900">{{ __('Voir sur YouTube') }}</a>
                </figcaption>
            </figure>

            <div>
                <p class="text-sm font-semibold text-zinc-500">{{ __('En vidéo') }}</p>
                <h2 class="mt-2 text-3xl sm:text-4xl font-bold tracking-tight text-zinc-900">{{ __('Tout Stokito en 6 minutes') }}</h2>
                <p class="mt-3 text-zinc-600">{{ __('Une visite guidée, écran par écran, de notre logiciel de gestion de stock et de facturation : produits, clients, devis, bons de livraison, factures, chèques, caisse, achats, inventaire et statistiques. Les écrans viennent de la démo (données fictives) et la vidéo est en français.') }}</p>

                <h3 class="mt-7 text-lg font-bold text-zinc-900">{{ __('Ce que vous allez voir') }}</h3>
                <ol class="mt-3 space-y-0.5">
                    @foreach ($ytChapters as [$sec, $label])
                        <li>
                            <a href="https://www.youtube.com/watch?v={{ $ytId }}&amp;t={{ $sec }}s" @click.prevent="t = {{ $sec }}; on = true; $nextTick(() => { const v = $refs.box.querySelector('video'); if (v) { v.currentTime = t; v.play().catch(() => {}); } $refs.box.scrollIntoView({ block: 'center', behavior: 'smooth' }); })" class="flex items-baseline gap-3 rounded-lg px-2 py-1.5 text-sm text-zinc-700 hover:bg-zinc-50 hover:text-zinc-900">
                                <span class="shrink-0 w-11 font-mono text-xs font-semibold text-zinc-500" dir="ltr">{{ intdiv($sec, 60) }}:{{ str_pad((string) ($sec % 60), 2, '0', STR_PAD_LEFT) }}</span>
                                <span>{{ __($label) }}</span>
                            </a>
                        </li>
                    @endforeach
                </ol>
                <p class="mt-6">
                    <a href="{{ route('demo.login') }}" class="inline-flex items-center rounded-lg bg-zinc-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-zinc-700">{{ __('Parcourir la démo sans inscription') }}</a>
                </p>
            </div>
        </div>
    </div>
    <script type="application/ld+json">{!! json_encode($ytLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
</section>

<section id="parcours" class="py-14 sm:py-16 scroll-mt-20 bg-white">
    @php
        $steps = [
            ['devis', __('Le devis'), __('Tapez le nom du produit, la quantité : le prix HT, la TVA et le total se calculent seuls. Tarif normal ou tarif de gros.'), 310, null, 'DEV-00042', null],
            ['bl', __('La livraison'), __('Un clic transforme le devis en bon de livraison. Quand il passe en « Livré », le stock baisse automatiquement.'), 260, '−50', 'BL-00031', null],
            ['facture', __('La facture'), __('Facture PDF avec votre logo, vos identifiants fiscaux, la TVA détaillée et le montant en lettres.'), 260, null, 'FAC-00058', null],
            ['facture', __('L’encaissement'), __('Enregistrez chaque paiement. Pour un retard, le bouton « Relancer » prépare le message WhatsApp pour vous.'), 260, null, 'FAC-00058', __('PAYÉE')],
        ];
    @endphp
    <div class="max-w-6xl mx-auto px-4 sm:px-6">
        <p class="text-sm text-zinc-500">{{ __('Comment ça marche') }}</p>
        <h2 class="mt-2 ind-h text-3xl sm:text-4xl leading-tight max-w-2xl">{{ __('Du devis à l’encaissement, en 4 étapes') }}</h2>
        <p class="mt-3 max-w-xl text-zinc-600">{{ __('Chaque document reprend le précédent : vous ne retapez jamais les mêmes lignes.') }}</p>
        <p class="mt-6 inline-block border-b-4 border-[#ffcc00] pb-1 font-semibold">{{ __('Suivez 50 barres de fer rond Ø10, du devis au paiement.') }}</p>

        <ol class="mt-8">
            @foreach ($steps as $i => [$doc, $title, $text, $stock, $move, $numero, $stamp])
                <li class="grid items-center gap-6 border-t border-zinc-200 py-6 md:grid-cols-12 md:gap-8">
                    <figure class="w-full max-w-[280px] sm:max-w-sm md:col-span-5">
                        <div class="relative border border-zinc-300 bg-white shadow-[6px_6px_0_#f4f4f5]" dir="ltr">
                            <a href="/images/parcours/{{ $doc }}.jpg" target="_blank" rel="noopener"><img src="/images/parcours/{{ $doc }}.jpg" alt="{{ $title }} {{ $numero }}" loading="lazy" class="block w-full h-auto"></a>
                            @if ($stamp)<span class="absolute right-3 bottom-3 -rotate-12 border-4 border-[#0a7a3e] px-3 py-0.5 text-xl font-extrabold tracking-widest text-[#0a7a3e]">{{ $stamp }}</span>@endif
                        </div>
                    </figure>
                    <div class="md:col-span-5">
                        <p class="text-sm tabular-nums text-zinc-400" dir="ltr">{{ $i + 1 }} / 4 · {{ $numero }}</p>
                        <h3 class="mt-1 ind-h text-2xl">{{ $title }}</h3>
                        <p class="mt-2 leading-relaxed text-zinc-600">{{ $text }}</p>
                    </div>
                    <div class="md:col-span-2 md:text-end">
                        <p class="text-sm text-zinc-500">{{ __('En stock') }}</p>
                        <p class="text-4xl font-extrabold tabular-nums" dir="ltr">{{ $stock }}</p>
                        @if ($move)<p class="inline-block bg-[#ffcc00] px-2 text-sm font-bold" dir="ltr">{{ $move }}</p>@endif
                    </div>
                </li>
            @endforeach
        </ol>
        <p class="border-t border-zinc-200 pt-4 text-sm text-zinc-500">{{ __('Documents PDF réellement produits par Stokito, avec les données fictives de la démo.') }}</p>
    </div>
</section>


{{-- ============ FEATURES: rack of modules ============ --}}
<section id="fonctionnalites" class="py-20 sm:py-24 scroll-mt-20 bg-zinc-50 border-y border-zinc-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <div class="border-b border-zinc-200 pb-6">
            <p class="text-sm text-zinc-500">{{ __('Fonctionnalités') }}</p>
            <h2 class="mt-2 ind-h text-3xl sm:text-4xl leading-tight max-w-3xl">{{ __('Ce qu’il faut pour un commerce, sans le superflu') }}</h2>
        </div>
        <div class="mt-10 grid md:grid-cols-6 border border-zinc-200 bg-white lp-loop rounded-lg">
            <div class="md:col-span-3 p-6 border-b md:border-e border-zinc-200">
                <h3 class="mt-2 ind-h text-xl">{{ __('Stock toujours à jour') }}</h3>
                <p class="mt-2 text-sm text-zinc-600">{{ __('Entrées à la réception des commandes, sorties à la livraison, alerte quand un produit passe sous son seuil.') }}</p>
                <div class="mt-5 space-y-3 text-xs" dir="ltr">
                    @foreach ([['FER-RD-10', 'Fer rond Ø10', '260', 72, 'bg-zinc-900'], ['TUB-CAR-60', 'Tube carré 60×60', '12 / 20', 38, 'bg-[#ffcc00]'], ['VANNE-1/2', 'Vanne laiton 1/2"', '0 / 10', 4, 'bg-[#c62828]']] as [$r, $n, $q, $w, $c])
                        <div><div class="flex justify-between"><span><span class="ind-mono text-[10px] text-zinc-400 me-2">{{ $r }}</span>{{ $n }}</span><b class="ind-mono">{{ $q }}</b></div><div class="mt-1 h-2.5 border border-zinc-200 rounded-lg"><div class="h-full {{ $c }}" style="width: {{ $w }}%"></div></div></div>
                    @endforeach
                </div>
            </div>
            <div class="md:col-span-3 p-6 border-b border-zinc-200">
                <h3 class="mt-2 ind-h text-xl">{{ __('Vos chiffres du mois') }}</h3>
                <p class="mt-2 text-sm text-zinc-600">{{ __('Chiffre d’affaires, encaissé, impayés et ventes des 6 derniers mois sur le tableau de bord.') }}</p>
                <div class="mt-5 h-24 flex items-end gap-2 border-b border-zinc-200" dir="ltr">
                    @foreach ([46, 62, 46, 80, 92, 34] as $h)
                        <div class="c-bar flex-1 {{ $loop->last ? 'bg-[#ffcc00]' : 'bg-zinc-800' }} rounded-md" style="height: {{ $h }}%"></div>
                    @endforeach
                </div>
                <div class="mt-1 flex justify-between ind-mono text-[10px] text-zinc-500" dir="ltr"><span>JUIN</span><span>JUIL.</span><span>AOÛT</span><span>SEPT.</span><span>OCT.</span><span>NOV.</span></div>
            </div>
            <div class="md:col-span-2 p-6 border-b md:border-b-0 md:border-e border-zinc-200">
                <h3 class="mt-2 ind-h text-lg">{{ __('Inventaire') }}</h3>
                <p class="mt-2 text-sm text-zinc-600">{{ __('Comptez, Stokito montre les écarts et corrige le stock.') }}</p>
                <div class="mt-4 border border-zinc-200 text-xs ind-mono rounded-lg" dir="ltr">
                    <div class="flex justify-between px-3 py-2 border-b border-zinc-200"><span>DISQ-115</span><span>500 → 480 <b class="text-[#c62828]">−20</b></span></div>
                    <div class="flex justify-between px-3 py-2"><span>COR-40</span><span>140 → 140 <b class="text-[#0a7a3e]">OK</b></span></div>
                </div>
            </div>
            <div class="md:col-span-2 p-6 border-b md:border-b-0 md:border-e border-zinc-200">
                <h3 class="mt-2 ind-h text-lg">{{ __('Équipe et permissions') }}</h3>
                <p class="mt-2 text-sm text-zinc-600">{{ __('Chaque employé son compte. Cachez les prix d’achat et les marges aux vendeurs.') }}</p>
                <div class="mt-4 space-y-2 text-xs" dir="ltr">
                    <div class="flex items-center justify-between border border-zinc-200 px-3 py-2 rounded-lg"><span>Devis : Créer</span><span class="w-8 h-4 bg-zinc-900 relative"><span class="absolute top-0.5 left-0.5 w-3 h-3 bg-[#ffcc00] translate-x-[14px]"></span></span></div>
                    <div class="flex items-center justify-between border border-zinc-200 px-3 py-2 rounded-lg"><span>Voir prix d'achat</span><span class="c-toggle w-8 h-4 relative"><span class="c-knob absolute top-0.5 left-0.5 w-3 h-3 bg-white"></span></span></div>
                </div>
            </div>
            <div class="md:col-span-2 p-6">
                <h3 class="mt-2 ind-h text-lg">{{ $ma ? __('En français et en arabe') : __('Tout en français') }}</h3>
                <p class="mt-2 text-sm text-zinc-600">{{ $ma ? __('Chaque utilisateur choisit sa langue ; l’arabe s’affiche de droite à gauche.') : __('Menus, devis, factures PDF et emails en français, avec les mentions légales françaises.') }}</p>
                <div class="mt-4 relative h-14 border border-zinc-200 bg-zinc-50 rounded-lg">
                    <div class="{{ $ma ? 'c-lang-fr' : '' }} absolute inset-0 flex items-center px-4 font-semibold" dir="ltr">Tableau de bord · Ventes</div>
                    @if ($ma)
                    <div class="c-lang-ar absolute inset-0 flex items-center px-4 font-semibold" dir="rtl" style="font-family:Tajawal,sans-serif">لوحة القيادة · المبيعات</div>
                    @endif
                </div>
            </div>
        </div>
        {{-- MOD-06: country rules, Maroc + France tabs (2026-11-23) --}}
        <div class="mt-6 bg-zinc-900 text-white p-6 sm:p-8" x-data="{ c: 'fr' }">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold text-amber-300">{{ __('Conformité') }}</p>
                    <h3 class="mt-1 ind-h text-xl">{{ $ma ? __('Fait pour les règles de la France et du Maroc') : __('Fait pour les règles de la France') }}</h3>
                </div>
                @if ($ma)
                <div class="flex" role="tablist">
                    <button type="button" role="tab" @click="c = 'fr'" :aria-selected="c === 'fr'" class="ind-h px-4 py-1.5 border border-amber-300 -me-0.5 rounded-lg" :class="c === 'fr' ? 'bg-[#ffcc00] text-zinc-900' : 'text-amber-300 hover:bg-zinc-800'">{{ __('France') }}</button>
                    <button type="button" role="tab" @click="c = 'ma'" :aria-selected="c === 'ma'" class="ind-h px-4 py-1.5 border border-amber-300 rounded-lg" :class="c === 'ma' ? 'bg-[#ffcc00] text-zinc-900' : 'text-amber-300 hover:bg-zinc-800'">{{ __('Maroc') }}</button>
                </div>
                @endif
            </div>
            @foreach (collect([
                'fr' => [__('SIRET, N° TVA intracommunautaire et RCS sur vos documents, SIRET ou N° TVA du client, TVA à 20 % réglable, montants et montant en lettres en euros, conditions de paiement en pied de facture.'),
                         ['SIRET', 'N° TVA', 'RCS', 'TVA 20 %', 'EUR', __('Montant en lettres'), __('Avec ou sans en-tête')]],
                'ma' => [__('ICE, IF, RC, Taxe professionnelle et CNSS sur vos documents, ICE du client, TVA par défaut réglable, montant en lettres en dirhams, conditions de paiement en pied de facture.'),
                         ['ICE', 'IF', 'RC', 'TP', 'CNSS', 'TVA 20 %', 'MAD', __('Montant en lettres'), __('Avec ou sans en-tête')]],
            ])->only($ma ? ['fr', 'ma'] : ['fr'])->all() as $code => [$txt, $chips])
                <div x-show="c === '{{ $code }}'" @if ($code !== 'fr') x-cloak @endif class="mt-5 grid md:grid-cols-2 gap-6 items-center">
                    <p class="text-sm text-zinc-300">{{ $txt }}</p>
                    <div class="flex flex-wrap gap-2" dir="ltr">
                        @foreach ($chips as $chip)
                            <span class="border border-amber-300 text-amber-300 ind-mono text-sm px-3 py-1 rounded-lg">{{ $chip }}</span>
                        @endforeach
                    </div>
                </div>
            @endforeach
            <p class="mt-5 pt-4 border-t border-zinc-800 ind-mono text-[11px] text-zinc-400">{{ __('Aussi : Belgique, Suisse, Luxembourg, Sénégal, Côte d’Ivoire, Cameroun, Tunisie, Algérie. Devise, TVA et identifiants s’adaptent au pays choisi.') }}</p>
        </div>
    </div>
</section>

{{-- ============ CAISSE (2026-11-25) ============ --}}
<section id="caisse" class="py-20 sm:py-24 scroll-mt-20 bg-zinc-900 text-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 grid lg:grid-cols-12 gap-12 items-center">
        <div class="lg:col-span-6">
            <p class="text-sm text-zinc-500">{{ __('Caisse') }}</p>
            <h2 class="mt-3 ind-h text-3xl sm:text-4xl leading-tight">{{ __('Une caisse pour le comptoir, reliée au stock.') }}</h2>
            <p class="mt-5 text-lg font-semibold text-white" style="border-inline-start:4px solid #ffcc00;padding-inline-start:1rem">{{ __('La caisse fonctionne même sans internet.') }}<span class="block mt-1 text-sm font-normal text-zinc-300">{{ __('Vente en espèces, par carte ou à crédit, et devis : tout reste sur l’appareil et part dès que la connexion revient. Ouvrez-la une première fois avec internet.') }}</span></p>
            <p class="mt-5 text-zinc-300">{{ __('Scannez, encaissez en espèces, par carte ou par chèque : le rendu de monnaie se calcule et le ticket s’imprime. Chaque vente sort du stock et compte dans votre tableau de bord.') }}</p>
            <ul class="mt-6 space-y-2.5 text-sm">
                @foreach ([
                    __('Tickets numérotés et signés : impossible de les modifier ou de les supprimer'),
                    __('Erreur ou retour : ticket d’annulation, et chaque réimpression est notée « duplicata »'),
                    __('Clôture Z chaque jour, puis chaque mois et chaque année, avec le grand total perpétuel'),
                    __('Archives signées de chaque période et contrôle d’intégrité en un clic'),
                ] as $pt)
                    <li class="flex gap-3"><span class="mt-0.5 grid place-items-center w-5 h-5 shrink-0 rounded-full bg-[#ffcc00] text-zinc-900 text-[11px] font-bold">✓</span><span>{{ $pt }}</span></li>
                @endforeach
            </ul>
            <div class="mt-8 flex flex-wrap items-center gap-3">
                <a href="{{ route('register') }}" class="ind-btn bg-[#ffcc00] text-zinc-900">{{ __('Créer un compte gratuit') }} <span aria-hidden="true">{{ $rtl ? '←' : '→' }}</span></a>
                <a href="{{ route('demo.login') }}" class="ind-btn bg-white text-zinc-900 shadow-sm">{{ __('Essayer la caisse') }}</a>
                <a href="{{ route('seo.caisse') }}" class="text-sm font-semibold underline decoration-amber-400 decoration-2 underline-offset-4">{{ __('En savoir plus') }}</a>
            </div>
            <p class="mt-4 ind-mono text-[11px] text-zinc-400">{{ __('En France : conçue pour les quatre conditions de la loi anti-fraude à la TVA (inaltérabilité, sécurisation, conservation, archivage). À activer dans Ma Société.') }}</p>
        </div>

        {{-- coded receipt + Z (fictional demo data) --}}
        <div class="lg:col-span-6 flex flex-col sm:flex-row items-center sm:items-start justify-center gap-6" dir="ltr" aria-hidden="true">
            <div class="w-[290px] bg-white text-zinc-900 px-5 py-6 ind-mono text-[11.5px] leading-snug shadow-sm -rotate-1">
                <div class="text-center font-bold text-[13px]">DÉMO MATÉRIAUX SAS</div>
                <div class="text-center text-[10px] text-zinc-500">12 rue de l’Industrie, 69007 Lyon<br>SIRET : 000 000 000 00000</div>
                <div class="my-2 border-t border-dashed border-zinc-200"></div>
                <div class="flex justify-between"><span>Ticket T-000128</span><span>25/11 10:15</span></div>
                <div class="my-2 border-t border-dashed border-zinc-200"></div>
                @foreach ([['Disque à tronçonner 115', '4 x 1,00', '4,00'], ['Électrodes 2,5 mm (5 kg)', '1 x 16,50', '16,50'], ['Fer rond Ø8 (12 m)', '2 x 5,50', '11,00']] as [$n, $q, $t])
                    <div>{{ $n }}</div><div class="flex justify-between ps-3 text-zinc-600"><span>{{ $q }}</span><span>{{ $t }}</span></div>
                @endforeach
                <div class="my-2 border-t border-dashed border-zinc-200"></div>
                <div class="flex justify-between font-bold text-[14px]"><span>TOTAL TTC</span><span>31,50 €</span></div>
                <div class="flex justify-between text-[10px] text-zinc-500"><span>TVA 20 % sur 26,25</span><span>5,25</span></div>
                <div class="my-2 border-t border-dashed border-zinc-200"></div>
                <div class="flex justify-between"><span>Espèces</span><span>50,00</span></div>
                <div class="flex justify-between font-bold"><span>Rendu</span><span>18,50</span></div>
                <div class="mt-3 text-center text-[9px] text-zinc-500">Stokito Caisse · Signature 7FA9095F</div>
            </div>
            <div class="w-[220px] sm:mt-16 border border-amber-300 p-4 ind-mono text-[11px] text-amber-300 rotate-1 rounded-xl">
                <div class="ind-h text-lg text-white">CLÔTURE Z</div>
                <div class="text-[#bbb]">Jour · 25/11/2026 · Z n° 42</div>
                <div class="mt-3 flex justify-between"><span>Ventes</span><span class="text-white">37</span></div>
                <div class="flex justify-between"><span>Annulations</span><span class="text-white">1</span></div>
                <div class="flex justify-between"><span>Total TTC</span><span class="text-white">1 284,60</span></div>
                <div class="mt-2 pt-2 border-t border-[#444] flex justify-between"><span>Grand total</span><span class="text-white">48 912,30</span></div>
            </div>
        </div>
    </div>
</section>

{{-- ============ SCANNER IA (2026-11-24) ============ --}}
<section id="scanner" class="py-20 sm:py-24 scroll-mt-20 bg-zinc-50 border-b border-zinc-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 grid lg:grid-cols-12 gap-12 items-center">
        <div class="lg:col-span-5">
            <p class="text-sm text-zinc-500">{{ __('Scanner IA') }}</p>
            <h2 class="mt-3 ind-h text-3xl sm:text-4xl leading-tight">{{ __('Une photo de la facture. Le bon de commande se remplit.') }}</h2>
            <p class="mt-5 text-zinc-700">{{ __('Prenez en photo la facture de votre fournisseur, ou choisissez le PDF. Stokito lit le fournisseur, la date, le numéro et chaque ligne, puis retrouve vos produits. Vous vérifiez, vous enregistrez : à la réception, le stock monte tout seul.') }}</p>
            <ul class="mt-6 space-y-2.5 text-sm">
                @foreach ([
                    ($ma ? __('Fournisseur reconnu par son SIRET, son ICE ou son nom') : __('Fournisseur reconnu par son SIRET ou son nom')),
                    __('Produits retrouvés par référence, code-barres ou désignation'),
                    __('Produit inconnu : créé en un clic, déjà prérempli'),
                    __('Rien n’est enregistré sans votre validation'),
                ] as $pt)
                    <li class="flex gap-3"><span class="mt-0.5 grid place-items-center w-5 h-5 shrink-0 rounded-full bg-[#ffcc00] text-zinc-900 text-[11px] font-bold">✓</span><span>{{ $pt }}</span></li>
                @endforeach
            </ul>
            <div class="mt-8 flex flex-wrap items-center gap-3">
                <a href="{{ route('register') }}" class="ind-btn bg-zinc-900 text-white">{{ __('Créer un compte gratuit') }} <span aria-hidden="true">{{ $rtl ? '←' : '→' }}</span></a>
                <a href="{{ route('seo.scanner-facture') }}" class="ind-btn bg-white text-zinc-900">{{ __('En savoir plus') }}</a>
            </div>
            <p class="mt-4 ind-mono text-[11px] text-zinc-500">{{ __('Plan Premium · photo JPG, PNG ou PDF · 10 Mo max.') }}</p>
        </div>

        {{-- animation: the invoice is read, then the lines appear in the purchase order --}}
        <div class="lg:col-span-7 grid sm:grid-cols-[0.9fr_1.1fr] gap-5 items-center" dir="ltr" aria-hidden="true">
            <div class="relative bg-white border border-zinc-200 p-4 shadow-lg shadow-zinc-900/5 -rotate-1 text-[11px] leading-snug rounded-xl">
                <div class="sc-beam"></div>
                <div class="flex justify-between items-start">
                    <div><b class="text-[12px]">QUINCAILLERIE RHÔNE PRO</b><div class="text-zinc-500">SIRET 812 345 678 00027</div><div class="text-zinc-500">69007 Lyon</div></div>
                    <div class="text-right"><b class="ind-h text-lg">FACTURE</b><div class="ind-mono text-[10px]">FA-24-11872</div><div class="ind-mono text-[10px]">18/11/2026</div></div>
                </div>
                <div class="mt-3 border-t border-zinc-200 pt-1 space-y-1 ind-mono text-[10px]">
                    <div class="flex justify-between"><span>VIS-440 Vis inox 4x40</span><span>10 × 6,50</span></div>
                    <div class="flex justify-between"><span>CHV-08 Chevilles 8 mm</span><span>5 × 3,20</span></div>
                    <div class="flex justify-between"><span>PSF18 Perceuse 18V</span><span>1 × 89,00</span></div>
                    <div class="flex justify-between"><span>Frais de port</span><span>1 × 12,00</span></div>
                </div>
                <div class="mt-2 border-t border-zinc-200 pt-1 flex justify-between font-bold"><span>TOTAL HT</span><span>182,00 €</span></div>
                <div class="mt-3 relative h-4 ind-mono text-[10px]">
                    <span class="sc-tag1 absolute inset-0 text-zinc-500">photo.jpg · {{ __('lecture…') }}</span>
                    <span class="sc-tag2 absolute inset-0 text-[#0a7a3e] font-semibold">✓ {{ __('4 lignes lues') }}</span>
                </div>
            </div>

            <div class="bg-white border border-zinc-200 shadow-lg shadow-zinc-900/5 text-xs rounded-xl">
                <div class="bg-zinc-900 text-white ind-mono text-[10px] px-3 py-2 flex justify-between"><span>{{ __('BON DE COMMANDE') }} · CF-00031</span><span>N° FA-24-11872</span></div>
                <div class="px-3 py-2 border-b border-zinc-100 flex justify-between"><span class="text-zinc-500">{{ __('Fournisseur') }}</span><b>Quincaillerie Rhône Pro</b></div>
                @foreach ([
                    ['Vis inox 4x40 (boîte 100)', '10', '6,50', 'ok'],
                    ['Chevilles nylon 8 mm', '5', '3,20', 'ok'],
                    ['Perceuse sans fil 18V', '1', '89,00', 'check'],
                    ['Frais de port', '1', '12,00', 'new'],
                ] as $i => [$n, $q, $pu, $st])
                    <div class="sc-row px-3 py-2 border-b border-[#eee]" style="--i: {{ $i }}">
                        <div class="flex justify-between gap-2"><span class="font-medium truncate">{{ $n }}</span><span class="ind-mono shrink-0">{{ $q }} × {{ $pu }}</span></div>
                        @if ($st === 'ok')
                            <span class="ind-mono text-[10px] text-[#0a7a3e]">✓ {{ __('Reconnu') }}</span>
                        @elseif ($st === 'check')
                            <span class="ind-mono text-[10px] text-[#a15c00]">{{ __('À vérifier') }}</span>
                        @else
                            <span class="ind-mono text-[10px] bg-[#ffcc00] border border-zinc-200 px-1 rounded-lg">+ {{ __('Créer ce produit') }}</span>
                        @endif
                    </div>
                @endforeach
                <div class="px-3 py-2.5 flex items-center justify-between">
                    <b class="ind-mono">182,00 € HT</b>
                    <span class="bg-zinc-900 text-white ind-h text-sm px-3 py-1">{{ __('Enregistrer') }}</span>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ============ COPILOT IA (2026-11-25) ============ --}}
<section id="copilot" class="py-20 sm:py-24 scroll-mt-20 bg-zinc-50 border-y border-zinc-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 grid lg:grid-cols-12 gap-12 items-center">
        <div class="lg:col-span-5">
            <p class="text-sm text-zinc-500">{{ __('Copilot IA') }}</p>
            <h2 class="mt-3 ind-h text-3xl sm:text-4xl leading-tight">{{ __('Demandez. Le Copilot prépare, vous validez.') }}</h2>
            <p class="mt-5 text-zinc-700">{{ $ma ? __('Écrivez en français, en arabe ou en darija. Le Copilot répond avec vos propres chiffres et prépare vos documents à partir de vos clients et de votre catalogue.') : __('Écrivez en français. Le Copilot répond avec vos propres chiffres et prépare vos documents à partir de vos clients et de votre catalogue.') }}</p>
            <ul class="mt-6 space-y-2.5 text-sm">
                @foreach ([
                    __('Devis, factures, bons de livraison et bons de commande préparés en une phrase'),
                    __('Vos ventes du jour ou du mois, les factures impayées, le stock bas'),
                    __('Rien n’est enregistré sans vous : le formulaire s’ouvre rempli, vous vérifiez'),
                    __('Inclus dans le plan Premium'),
                ] as $pt)
                    <li class="flex gap-3"><span class="mt-0.5 grid place-items-center w-5 h-5 shrink-0 rounded-full bg-[#ffcc00] text-zinc-900 text-[11px] font-bold">✓</span><span>{{ $pt }}</span></li>
                @endforeach
            </ul>
            <div class="mt-8"><a href="{{ route('register') }}" class="ind-btn bg-zinc-900 text-white">{{ __('Créer un compte gratuit') }} <span aria-hidden="true">{{ $rtl ? '←' : '→' }}</span></a></div>
        </div>

        {{-- coded chat (fictional demo data) --}}
        <div class="lg:col-span-7" aria-hidden="true">
            <div class="max-w-xl ms-auto border border-zinc-200 bg-white shadow-2xl shadow-zinc-900/10 rounded-xl">
                <div class="flex items-center gap-3 px-4 py-3 bg-zinc-900 text-white">
                    <span class="grid place-items-center w-9 h-9 rounded-lg bg-[#ffcc00] text-zinc-900"><svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3l1.8 4.7L18.5 9.5l-4.7 1.8L12 16l-1.8-4.7L5.5 9.5l4.7-1.8z"/><path d="M19 15l.9 2.1L22 18l-2.1.9L19 21l-.9-2.1L16 18l2.1-.9z"/></svg></span>
                    <div><div class="ind-h text-lg leading-none">Copilot Stokito</div><div class="ind-mono text-[10px] text-zinc-400">{{ $ma ? 'FR · العربية · darija' : 'FR' }}</div></div>
                </div>
                <div class="p-4 space-y-3 text-[13.5px]" dir="ltr">
                    <div class="sc-row flex justify-end" style="--i: 0"><div class="max-w-[85%] bg-zinc-900 text-white px-3 py-2">Devis pour Bâti Plus : 50 fer rond Ø10</div></div>
                    <div class="sc-row" style="--i: 2">
                        <div class="max-w-[90%] border border-zinc-200 bg-zinc-50 px-3 py-2.5 rounded-lg">
                            <div class="font-semibold">Devis préparé pour Bâti Plus SARL</div>
                            <div class="ind-mono text-[12px] text-zinc-600 mt-0.5">50 × Fer rond à béton Ø10 · 6,83 € HT</div>
                            <div class="ind-mono text-[12px] mt-0.5"><b>341,50 € HT</b> · 409,80 € TTC</div>
                            <span class="mt-2 inline-block border border-zinc-200 bg-[#ffcc00] px-2.5 py-1 text-[12px] font-bold rounded-lg">Ouvrir le devis pré-rempli →</span>
                        </div>
                    </div>
                    <div class="sc-row flex justify-end" style="--i: 4"><div class="max-w-[85%] bg-zinc-900 text-white px-3 py-2">{{ $ma ? 'chhal bi3t had chhar?' : 'Combien j’ai vendu ce mois-ci ?' }}</div></div>
                    <div class="sc-row" style="--i: 6">
                        <div class="max-w-[90%] border border-zinc-200 bg-zinc-50 px-3 py-2.5 rounded-lg">
                            @if ($ma)Had chhar bi3ti <b>18 420,60 € TTC</b>: 15 210,00 b les factures o 3 210,60 f la caisse. Top produit: Fer rond Ø10.@else Ce mois-ci, vous avez vendu <b>18 420,60 € TTC</b> : 15 210,00 en factures et 3 210,60 en caisse. Top produit : Fer rond Ø10.@endif
                        </div>
                    </div>
                </div>
                <div class="border-t border-zinc-200 p-2.5 flex gap-2">
                    <div class="flex-1 border border-zinc-200 px-3 py-2 text-[13px] text-zinc-400 rounded-lg">Ex. : Facture pour Café Central, 20 chaises à {{ $ma ? '175 DH' : '175 €' }} HT</div>
                    <span class="ind-h border border-zinc-200 bg-[#ffcc00] px-3 py-2 text-sm rounded-lg">Envoyer</span>
                </div>
            </div>
        </div>
    </div>
</section>


{{-- ============ SCREENS (coded replicas, 2026-11-24) ============ --}}
@include('landing.screens')

{{-- ============ GUIDE (2026-11-25: three booklets FR / AR / EN fanned out, download rows) ============ --}}
@php
    $guides = [
        ['code' => 'FR', 'href' => '/docs/guide-stokito-fr.pdf', 'name' => 'Français', 'meta' => 'PDF · 65 pages', 'cover' => "Guide d'utilisation", 'dir' => 'ltr'],
        ['code' => 'ع', 'href' => '/docs/guide-stokito-ar.pdf', 'name' => 'العربية', 'meta' => 'PDF · 65 صفحة', 'cover' => 'دليل الاستخدام', 'dir' => 'rtl'],
        ['code' => 'EN', 'href' => '/docs/guide-stokito-en.pdf', 'name' => 'English', 'meta' => 'PDF · 65 pages', 'cover' => 'User guide', 'dir' => 'ltr'],
    ];
    if (! $ma) {
        $guides = [['code' => 'FR', 'href' => \App\Support\Guides::FRANCE, 'name' => 'Français', 'meta' => 'PDF · 66 pages', 'cover' => "Guide d'utilisation", 'dir' => 'ltr']];
    }
@endphp
<section id="guide" class="py-20 sm:py-24 scroll-mt-20 bg-white border-y border-zinc-200 overflow-hidden">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 grid lg:grid-cols-2 gap-14 items-center">
        {{-- booklets --}}
        <div class="gd-stack group relative h-[300px] sm:h-[380px] flex items-center justify-center scale-[.78] sm:scale-100" aria-hidden="true">
            <div class="absolute w-[300px] h-[300px] rounded-full bg-[#ffcc00]/25 blur-3xl"></div>
            @foreach (array_reverse($guides, true) as $n => $g)
                <div class="gd-book gd-b{{ $n }} absolute w-48 sm:w-52 h-64 sm:h-72 rounded-e-xl rounded-s-md bg-[#141414] text-white shadow-2xl shadow-black/30 overflow-hidden" dir="{{ $g['dir'] }}">
                    <span class="absolute inset-y-0 start-0 w-3 bg-gradient-to-r from-black/60 to-transparent rtl:bg-gradient-to-l"></span>
                    <svg class="absolute -bottom-10 -end-10 w-44 h-44 opacity-25" viewBox="0 0 24 24" fill="none" stroke="#ffcc00" stroke-width=".6" stroke-linejoin="round"><path d="M12 2.5 3.5 7v10L12 21.5 20.5 17V7z"/><path d="M3.5 7 12 11.5 20.5 7M12 11.5v10"/></svg>
                    <div class="relative h-full flex flex-col p-5 ps-6">
                        <span class="grid place-items-center w-9 h-9 rounded-lg bg-[#ffcc00] text-zinc-900"><x-sp-icon name="cube" class="w-5 h-5" /></span>
                        <span class="mt-auto text-[11px] font-semibold text-[#ffcc00]">Stokito</span>
                        <span class="mt-1 text-xl font-bold leading-tight" style="font-family: 'Poppins', 'Tajawal', sans-serif">{{ $g['cover'] }}</span>
                        <span class="mt-4 inline-flex w-max items-center rounded-full border border-white/20 px-2 py-0.5 text-[11px] text-white/70">{{ $g['name'] }}</span>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- text + downloads --}}
        <div>
            <p class="text-sm text-zinc-500">{{ __('Guide') }}</p>
            <h2 class="mt-2 ind-h text-3xl sm:text-4xl leading-tight">{{ __("Guide d'utilisation gratuit") }}</h2>
            <p class="mt-4 text-zinc-600 leading-relaxed">{{ __("Tout Stokito expliqué simplement, avec des captures d'écran : produits, devis, bons de livraison, factures, encaissements, inventaire. Idéal pour former votre équipe.") }}</p>
            <div class="mt-8 space-y-3">
                @foreach ($guides as $n => $g)
                    <a href="{{ $g['href'] }}" target="_blank" rel="noopener" @mouseenter="$el.closest('section').querySelector('.gd-stack').dataset.on = '{{ $n }}'" @mouseleave="$el.closest('section').querySelector('.gd-stack').dataset.on = ''"
                        class="gd-row group/row flex items-center gap-4 rounded-xl border border-zinc-200 bg-white px-4 py-3.5 transition hover:border-zinc-900 hover:shadow-lg hover:shadow-zinc-900/5 hover:-translate-y-0.5">
                        <span class="grid place-items-center w-11 h-11 shrink-0 rounded-lg bg-zinc-900 text-[#ffcc00] font-bold">{{ $g['code'] }}</span>
                        <span class="flex-1 min-w-0 text-start">
                            <span class="block font-semibold text-zinc-900"><bdi>{{ $g['name'] }}</bdi></span>
                            <span class="block text-sm text-zinc-500"><bdi>{{ $g['meta'] }}</bdi></span>
                        </span>
                        <span class="grid place-items-center w-9 h-9 shrink-0 rounded-full bg-zinc-100 text-zinc-700 transition group-hover/row:bg-[#ffcc00] group-hover/row:text-zinc-900">
                            <svg class="w-4 h-4 transition-transform group-hover/row:translate-y-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4v12m0 0-5-5m5 5 5-5M5 20h14"/></svg>
                        </span>
                    </a>
                @endforeach
            </div>
        </div>
    </div>
</section>

{{-- ============ BLOG: latest articles (internal links to the guides) ============ --}}
@php $latestPosts = \App\Models\BlogPost::published()->forVisitor()->latest('published_at')->take(3)->get(); @endphp
@if ($latestPosts->isNotEmpty())
<section id="blog" class="py-20 scroll-mt-20 bg-zinc-50 border-b border-zinc-200">
    <div class="max-w-6xl mx-auto px-4 sm:px-6">
        <div class="flex flex-wrap items-end justify-between gap-6 border-b border-zinc-200 pb-6">
            <div>
                <p class="text-sm text-zinc-500">BLOG · {{ __('Guides pratiques') }}</p>
                <h2 class="mt-2 ind-h text-3xl sm:text-4xl leading-tight">{{ __('Derniers articles') }}</h2>
            </div>
            <a href="{{ route('blog.index') }}" class="ind-h underline decoration-amber-400 decoration-2 underline-offset-4">{{ __('Tous les articles du blog') }} →</a>
        </div>
        <div class="mt-8 grid md:grid-cols-3 gap-6">
            @foreach ($latestPosts as $bp)
                <a href="{{ route('blog.show', $bp->slug) }}" class="group flex flex-col bg-white border border-zinc-200 shadow-lg shadow-zinc-900/5 hover:bg-zinc-100 rounded-xl">
                    <span class="px-5 py-2.5 border-b border-zinc-200 ind-mono text-[11px]">{{ $bp->category ?: 'Blog' }}</span>
                    <span class="p-5 flex-1 flex flex-col">
                        <span class="ind-h text-lg leading-none">{{ $bp->title }}</span>
                        <span class="mt-3 text-sm text-zinc-600 line-clamp-3">{{ $bp->description }}</span>
                        <span class="mt-auto pt-4 ind-h text-sm">{{ __('Lire l’article') }} →</span>
                    </span>
                </a>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ============ FAQ ============ --}}
{{-- Tarifs (2026-11-27): same plans and prices as App\Support\Plans --}}
@php
    $plansP = \App\Support\Plans::PRICES;
    $eur = fn ($plan, $period) => $plansP[$plan][$period]['EUR'].' €';
    $dh = fn ($plan, $period) => number_format($plansP[$plan][$period]['MAD'], 0, ',', ' ').' DH';
    $tiers = [
        'free' => ['Free', __('Pour démarrer'), [[__('Devis, bons de livraison, stock et caisse'), true], [__('5 factures par mois'), true], [__('Module Personnel'), false], [__('Copilot IA et scanner'), false], [__('Écrire et imprimer des chèques'), false]]],
        'pro' => ['Pro', __('Pour facturer sans limite'), [[__('Devis, bons de livraison, stock et caisse'), true], [__('Factures illimitées'), true], [__('Module Personnel (pointage, avances, paie)'), true], [__('Copilot IA et scanner'), false], [__('Écrire et imprimer des chèques'), false]]],
        'premium' => ['Premium', __('Avec l’intelligence artificielle'), [[__('Devis, bons de livraison, stock et caisse'), true], [__('Factures illimitées'), true], [__('Module Personnel (pointage, avances, paie)'), true], [__('Copilot IA et scanner illimités'), true], [__('Écrire et imprimer des chèques'), true]]],
    ];
    if (! $ma) {
        foreach ($tiers as $k => $t) {
            $tiers[$k][2] = array_values(array_filter($t[2], fn ($f) => ! str_contains($f[0], 'imprimer des chèques')));
        }
    }
@endphp
<section id="tarifs" class="py-20 sm:py-24 scroll-mt-20 bg-white border-y border-zinc-200" x-data="{ period: 'annee' }">
    <div class="max-w-6xl mx-auto px-4 sm:px-6">
        <div class="text-center max-w-2xl mx-auto">
            <p class="text-sm text-zinc-500">{{ __('Tarifs') }}</p>
            <h2 class="mt-2 text-3xl sm:text-4xl font-bold tracking-tight text-zinc-900">{{ __('Commencez gratuitement, passez à Pro quand vous grandissez') }}</h2>
            <p class="mt-3 text-zinc-600">{{ __('Le plan Free est gratuit pour toujours, sans carte bancaire.') }}</p>
        </div>
        <div class="mt-10 grid md:grid-cols-3 gap-5 items-stretch">
            @foreach ($tiers as $key => [$name, $tag, $feats])
                @php $top = $key === 'premium'; @endphp
                <div class="relative flex flex-col rounded-2xl p-7 {{ $top ? 'text-white md:-my-3 md:py-10' : 'border border-zinc-200 bg-white' }}" @if ($top) style="background: radial-gradient(120% 70% at 100% 0%, rgba(212,175,55,.20), transparent 55%), linear-gradient(165deg, #1c1c1e 0%, #0b0b0c 100%); border: 1px solid rgba(212,175,55,.65); box-shadow: 0 0 0 1px rgba(212,175,55,.12) inset, 0 30px 60px -25px rgba(0,0,0,.65);" @endif>
                    <p class="text-xl font-extrabold {{ $top ? 'bg-gradient-to-r from-[#f6e27a] via-[#d4af37] to-[#b8862b] bg-clip-text text-transparent' : 'text-zinc-900' }}">{{ $name }}</p>
                    <p class="text-sm {{ $top ? 'text-zinc-400' : 'text-zinc-500' }}">{{ $tag }}</p>
                    <div class="mt-5 min-h-[4.5rem]">
                        @if ($key === 'free')
                            <p><span class="text-4xl font-extrabold text-zinc-900">0 €</span> <span class="text-sm text-zinc-500">{{ __('pour toujours') }}</span></p>
                        @else
                            <p><span class="text-4xl font-extrabold {{ $top ? 'bg-gradient-to-r from-[#f6e27a] via-[#d4af37] to-[#b8862b] bg-clip-text text-transparent' : 'text-zinc-900' }}" x-text="@js($eur($key, 'annee'))"></span>
                               <span class="text-sm {{ $top ? 'text-zinc-400' : 'text-zinc-500' }}" x-text="@js(__('/ an'))"></span></p>
                            @if ($ma)<p class="mt-1 text-sm {{ $top ? 'text-zinc-400' : 'text-zinc-500' }}">{{ __('ou') }} <span x-text="@js($dh($key, 'annee'))"></span> {{ __('au Maroc') }}</p>@endif
                        @endif
                    </div>
                    @if ($top)<div class="mt-5 h-px bg-gradient-to-r from-transparent via-[#d4af37]/60 to-transparent"></div>@endif
                    <ul class="mt-5 space-y-2.5 text-sm flex-1">
                        @foreach ($feats as [$f, $ok])
                            <li class="flex items-start gap-2.5 {{ $top ? 'text-zinc-100' : ($ok ? 'text-zinc-800' : 'text-zinc-400 line-through') }}">
                                <span class="mt-0.5 grid place-items-center w-5 h-5 shrink-0 rounded-full {{ $top ? 'bg-gradient-to-r from-[#f6e27a] via-[#d4af37] to-[#b8862b] text-zinc-900' : ($ok ? 'bg-[#ffcc00] text-zinc-900' : 'bg-zinc-100 text-zinc-400') }}"><x-sp-icon :name="$ok ? 'check' : 'plus'" class="w-3 h-3 {{ $ok ? '' : 'rotate-45' }}" /></span>{{ $f }}
                            </li>
                        @endforeach
                    </ul>
                    @php $payNow = $key !== 'free' && \App\Support\Checkout::shownPublicly(); @endphp
                    <a href="{{ $payNow ? route('pay.start', [$key, 'annee']) : (auth()->check() ? route('abonnement') : route('register')) }}"
                       @if ($payNow) rel="nofollow" @endif
                       class="mt-7 flex h-12 items-center justify-center rounded-lg text-sm font-bold {{ $top ? 'bg-gradient-to-r from-[#f6e27a] via-[#d4af37] to-[#b8862b] text-zinc-900 shadow-lg hover:brightness-110' : ($key === 'pro' ? 'bg-[#ffcc00] text-zinc-900 hover:bg-[#ffd633]' : 'border border-zinc-300 text-zinc-900 hover:border-zinc-900') }}">
                        {{ $payNow ? __('Payer maintenant') : __('Créer un compte gratuit') }}
                    </a>
                </div>
            @endforeach
        </div>
        <p class="mt-6 text-center text-sm text-zinc-500">{{ __('Paiement par carte bancaire, PayPal, virement ou versement bancaire. Sans engagement : à la fin de la période, votre compte repasse au plan Free et vos données restent là.') }}</p>
    </div>
</section>

@if ($ma && $locale === 'fr')
<x-liens-metiers bloc />
@endif

<section id="faq" class="py-20 sm:py-24 scroll-mt-20 bg-zinc-50">
    <div class="max-w-4xl mx-auto px-4 sm:px-6">
        <p class="text-sm text-zinc-500">{{ __('Questions') }}</p>
        <h2 class="mt-2 ind-h text-3xl sm:text-4xl leading-tight">{{ __('Questions fréquentes') }}</h2>
        <div class="mt-10 border border-zinc-200 bg-white rounded-lg" x-data="{ open: 0 }">
            @foreach ($faqs as $i => [$q, $a])
                <div class="{{ $loop->last ? '' : 'border-b-2 border-zinc-200' }}">
                    <button type="button" @click="open = open === {{ $i }} ? null : {{ $i }}" class="w-full flex items-center gap-4 px-5 py-4 text-start" :class="open === {{ $i }} && 'bg-zinc-50'">
                        <span class="flex-1 font-semibold">{{ __($q) }}</span>
                        <span class="ind-h text-lg leading-none shrink-0" x-text="open === {{ $i }} ? '−' : '+'">+</span>
                    </button>
                    <div x-show="open === {{ $i }}" x-collapse @if ($i !== 0) x-cloak @endif class="px-5 pb-5 text-zinc-600">{{ __($a) }}</div>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ============ CTA ============ --}}
<section class="bg-zinc-900 text-white">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 py-16 grid md:grid-cols-3 gap-8 items-center">
        <div class="md:col-span-2">
            <h2 class="ind-h text-3xl sm:text-4xl leading-tight">{{ __('Commencez gratuitement') }}</h2>
            <p class="mt-3 text-zinc-300 max-w-xl">{{ __('Créez votre espace en une minute, sans carte bancaire. Ou essayez d’abord la démo avec des données fictives.') }}</p>
        </div>
        <div class="flex flex-col gap-3">
            <a href="{{ route('register') }}" class="ind-btn bg-[#ffcc00] text-zinc-900 justify-center">{{ __('Créer un compte gratuit') }}</a>
            <a href="{{ route('demo.login') }}" class="ind-btn bg-white text-zinc-900 justify-center">{{ __('Tester la démo') }}</a>
            @if ($ma)<a href="{{ $wa }}" target="_blank" rel="noopener" class="ind-btn bg-[#25d366] text-zinc-900 justify-center">{!! $waIcon !!} {{ __('Nous écrire sur WhatsApp') }}</a>@endif
        </div>
    </div>
</section>

{{-- ============ FOOTER (shared with the blog) ============ --}}
<x-site-footer />

<script>
(function () {
    // Deep links (/#guide): the page keeps changing height while images and fonts load, so the browser
    // stops at the wrong place. Re-align on the target until the layout settles or the visitor scrolls.
    var hash = location.hash;
    if (!hash || hash.length < 2) return;
    var user = false, tries = 0;
    ['wheel', 'touchstart', 'keydown', 'mousedown'].forEach(function (e) {
        addEventListener(e, function () { user = true; }, { passive: true, once: true });
    });
    function go() {
        if (user) return;
        var el = document.getElementById(decodeURIComponent(hash.slice(1)));
        if (!el) return;
        var top = el.getBoundingClientRect().top + window.pageYOffset - 80;
        if (Math.abs(window.pageYOffset - top) > 4) window.scrollTo({ top: top, behavior: 'instant' });
    }
    var iv = setInterval(function () { go(); if (user || ++tries > 20) clearInterval(iv); }, 250);
    addEventListener('load', function () { go(); setTimeout(go, 400); });
})();
</script>
@livewireScripts
@include('partials.cookie-banner')
</body>
</html>
