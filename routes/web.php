<?php

use App\Models\BonLivraison;
use App\Models\CommandeFournisseur;
use App\Models\Product;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');

Route::get('blog', \App\Livewire\Blog\Index::class)->name('blog.index');
Route::get('blog/{slug}', \App\Livewire\Blog\Show::class)->name('blog.show');

Route::view('conditions-utilisation', 'legal.terms')->name('legal.terms');
Route::view('confidentialite', 'legal.privacy')->name('legal.privacy');
Route::view('mentions-legales', 'legal.mentions')->name('legal.mentions');
Route::view('suppression-compte', 'legal.suppression')->name('legal.suppression');   // Google Play, 2026-12-07

// SEO pillar page (FR), 2026-11-23
Route::view('logiciel-gestion-de-stock-gratuit', 'seo.logiciel-gratuit')->name('seo.logiciel-gratuit');
Route::view('logiciel-devis-facture-gratuit', 'seo.logiciel-devis-facture')->name('seo.logiciel-devis-facture');
Route::view('scanner-facture-fournisseur', 'seo.scanner-facture')->name('seo.scanner-facture');
Route::view('logiciel-de-caisse-gratuit', 'seo.caisse')->name('seo.caisse');
Route::view('logiciel-de-caisse-hors-ligne', 'seo.caisse-hors-ligne')->name('seo.caisse-hors-ligne');
Route::view('pos-droguerie-quincaillerie', 'seo.pos-droguerie')->name('seo.pos-droguerie');
Route::view('logiciel-marchand-de-fer', 'seo.marchand-de-fer')->name('seo.marchand-fer');
Route::view('logiciel-marchand-de-bois', 'seo.marchand-de-bois')->name('seo.marchand-bois');
Route::view('logiciel-parapharmacie', 'seo.parapharmacie')->name('seo.parapharmacie');
Route::view('logiciel-caisse-superette', 'seo.superette')->name('seo.superette');
Route::view('modele-bon-de-commande', 'seo.bon-de-commande')->name('seo.bon-de-commande');
Route::view('modele-bon-de-livraison', 'seo.bon-de-livraison')->name('seo.bon-de-livraison');
Route::view('generateur-code-barre', 'seo.code-barre')->name('seo.code-barre');
Route::view('code-barre-pays', 'seo.code-barre-pays')->name('seo.code-barre-pays');
Route::view('scanner-code-barre-en-ligne', 'seo.scanner-code-barre')->name('seo.scanner-code-barre');
Route::view('etiquette-code-barre', 'seo.etiquette-code-barre')->name('seo.etiquette-code-barre');
Route::view('gestion-de-stock-excel', 'seo.gestion-de-stock-excel')->name('seo.stock-excel');
Route::view('calcul-stock-de-securite', 'seo.calcul-stock-securite')->name('seo.stock-securite');
Route::view('calcul-de-marge', 'seo.calcul-marge')->name('seo.calcul-marge');
Route::view('calcul-ht-ttc', 'seo.calcul-ht-ttc')->name('seo.calcul-ht-ttc');
Route::view('chiffre-en-lettre', 'seo.chiffre-en-lettre')->name('seo.chiffre-lettre');
Route::view('facture-pro-forma', 'seo.facture-pro-forma')->name('seo.pro-forma');
Route::view('facture-d-avoir', 'seo.facture-avoir')->name('seo.facture-avoir');
Route::view('facture-d-acompte', 'seo.facture-acompte')->name('seo.facture-acompte');
Route::view('inventaire-de-stock', 'seo.inventaire')->name('seo.inventaire');
Route::view('calcul-cump', 'seo.calcul-cump')->name('seo.cump');
Route::view('remplir-un-cheque', 'seo.remplir-un-cheque')->name('seo.remplir-cheque');
Route::view('quittance-de-loyer', 'seo.quittance-de-loyer')->name('seo.quittance');
Route::view('relance-facture-impayee', 'seo.relance-facture-impayee')->name('seo.relance');
Route::view('calcul-seuil-de-rentabilite', 'seo.calcul-seuil-de-rentabilite')->name('seo.seuil');
Route::view('modele-de-devis', 'seo.modele-de-devis')->name('seo.modele-devis');
Route::view('calcul-prix-de-revient', 'seo.calcul-prix-de-revient')->name('seo.prix-revient');
Route::view('logiciel-gestion-commerciale', 'seo.gestion-commerciale')->name('seo.gestion-commerciale');
Route::view('debourse-sec', 'seo.debourse-sec')->name('seo.debourse-sec');
Route::view('calcul-beton', 'seo.calcul-beton')->name('seo.calcul-beton');
Route::view('formation-excel', 'seo.formation-excel')->name('seo.formation-excel');
Route::view('logiciel-inventaire-gratuit', 'seo.logiciel-inventaire')->name('seo.logiciel-inventaire');
Route::view('facture-electronique-factur-x', 'seo.facture-electronique-factur-x')->name('seo.factur-x');
Route::view('annuaire-facturation-electronique', 'seo.annuaire-efacture')->name('seo.annuaire-efacture');
Route::view('facturation-electronique-micro-entreprise', 'seo.efacture-micro')->name('seo.efacture-micro');
Route::view('logiciel-facturation-auto-entrepreneur', 'seo.logiciel-facturation-auto-entrepreneur')->name('seo.facturation-auto-entrepreneur');
Route::view('logiciel-facturation-btp', 'seo.logiciel-facturation-btp')->name('seo.facturation-btp');
Route::view('a-propos', 'seo.a-propos')->name('seo.a-propos');
Route::view('tarifs', 'seo.tarifs')->name('seo.tarifs');
Route::view('generateur-facture-pdf', 'seo.generateur-facture')->name('seo.generateur-facture');
Route::view('verifier-ice', 'seo.verifier-ice')->name('seo.verifier-ice');
Route::view('generateur-facture-maroc', 'seo.generateur-facture-maroc')->name('seo.generateur-facture-maroc');
Route::get('نموذج-فاتورة-المغرب', function () {
    app()->setLocale('ar');

    return view('seo.generateur-facture-maroc-ar');
})->name('seo.generateur-facture-maroc-ar');
Route::view('logiciel-devis-bon-de-livraison-stock-gratuit', 'seo.devis-bl-stock')->name('seo.devis-bl-stock');

// /llms.txt (2026-11-29): a short plain-text summary for AI assistants. Google says it ignores it; harmless elsewhere.
Route::get('llms.txt', function () {
    $P = \App\Support\Plans::PRICES;
    $free = \App\Support\Plans::FREE_INVOICES_PER_MONTH;
    $lines = [
        '# Stokito',
        '',
        '> Logiciel en ligne de gestion de stock, devis, bons de livraison, factures et caisse pour commerces, grossistes, artisans et petites entreprises (France, Maroc, pays francophones). Interface en français, arabe et anglais.',
        '',
        '- Plan gratuit : devis, bons de livraison, stock, caisse et '.$free.' factures par mois, sans carte bancaire.',
        '- Pro : '.$P['pro']['annee']['EUR'].' € par an (factures illimitées, module Personnel). Premium : '.$P['premium']['annee']['EUR'].' € par an (en plus : Copilot IA, scanner IA, écriture des chèques). Essai Premium de '.\App\Support\Plans::TRIAL_DAYS.' jours, pas de renouvellement automatique.',
        '- Factures au format Factur-X (EN 16931) pour les entreprises françaises. Stokito n’est pas une plateforme agréée. La caisse n’est pas certifiée NF525.',
        '',
        '## Pages',
        '- [À propos : faits, prix, limites]('.route('seo.a-propos').')',
        '- [Tarifs : Free, Pro, Premium, essai de 15 jours]('.route('seo.tarifs').')',
        '- [Accueil]('.url('/').')',
        '- [Comparatif : devis, bon de livraison et stock gratuits]('.route('seo.devis-bl-stock').')',
        '- [Créer une facture PDF (France)]('.route('seo.generateur-facture').')',
        '- [Créer une facture PDF (Maroc)]('.route('seo.generateur-facture-maroc').')',
        '- [نموذج فاتورة المغرب]('.route('seo.generateur-facture-maroc-ar').')',
        '- [Gestion de stock]('.route('seo.logiciel-gratuit').')',
        '- [Calcul du stock de sécurité]('.route('seo.stock-securite').')',
        '- [Inventaire de stock]('.route('seo.inventaire').')',
        '- [Calcul du CUMP]('.route('seo.cump').')',
        '- [Remplir un chèque]('.route('seo.remplir-cheque').')',
        '- [Quittance de loyer]('.route('seo.quittance').')',
        '- [Relance facture impayée]('.route('seo.relance').')',
        '- [Calcul du seuil de rentabilité]('.route('seo.seuil').')',
        '- [Modèle de devis]('.route('seo.modele-devis').')',
        '- [Calcul du prix de revient]('.route('seo.prix-revient').')',
        '- [Logiciel de gestion commerciale]('.route('seo.gestion-commerciale').')',
        '- [Calcul du déboursé sec]('.route('seo.debourse-sec').')',
        '- [Calcul béton]('.route('seo.calcul-beton').')',
        '- [Formation Excel gratuite]('.route('seo.formation-excel').')',
        '- [Logiciel d’inventaire gratuit]('.route('seo.logiciel-inventaire').')',
        '- [Calcul de marge]('.route('seo.calcul-marge').')',
        '- [Calcul HT TTC]('.route('seo.calcul-ht-ttc').')',
        '- [Chiffre en lettre]('.route('seo.chiffre-lettre').')',
        '- [Facture pro forma]('.route('seo.pro-forma').')',
        '- [Facture d’avoir]('.route('seo.facture-avoir').')',
        '- [Facture d’acompte]('.route('seo.facture-acompte').')',
        '- [Devis et factures]('.route('seo.logiciel-devis-facture').')',
        '- [Modèle de bon de livraison]('.route('seo.bon-de-livraison').')',
        '- [Factur-X]('.route('seo.factur-x').')',
        '- [Annuaire de la facturation électronique]('.route('seo.annuaire-efacture').')',
        '- [Facture électronique en micro-entreprise]('.route('seo.efacture-micro').')',
        '- [Facturation auto-entrepreneur]('.route('seo.facturation-auto-entrepreneur').')',
        '- [Facturation BTP]('.route('seo.facturation-btp').')',
        '- [Caisse]('.route('seo.caisse').')',
        '- [Caisse sans internet (mode hors ligne)]('.route('seo.caisse-hors-ligne').')',
        '- [POS droguerie et quincaillerie (Maroc)]('.route('seo.pos-droguerie').')',
        '- [Logiciel marchand de fer (Maroc)]('.route('seo.marchand-fer').')',
        '- [Logiciel marchand de bois (Maroc)]('.route('seo.marchand-bois').')',
        '- [Logiciel parapharmacie (Maroc)]('.route('seo.parapharmacie').')',
        '- [Logiciel de caisse supérette (Maroc)]('.route('seo.superette').')',
        '- [Blog]('.route('blog.index').')',
        '- [Durée de conservation des factures et documents]('.route('blog.show', 'duree-conservation-factures-documents-entreprise').')',
        '- [Rotation des stocks : formule et exemple]('.route('blog.show', 'rotation-des-stocks-formule-calcul').')',
        '- [Stock dormant et surstock : repérer et écouler]('.route('blog.show', 'stock-dormant-surstock-comment-reduire').')',
        '- [Numérotation des factures : règles et exemples]('.route('blog.show', 'numerotation-des-factures-regles-exemples').')',
        '- [Méthode ABC en gestion de stock]('.route('blog.show', 'methode-abc-pareto-gestion-de-stock').')',
        '- [Point de commande : formule et exemple]('.route('blog.show', 'point-de-commande-seuil-de-reapprovisionnement-formule').')',
        '- [Indicateurs de gestion de stock : 8 KPI et formules]('.route('blog.show', 'indicateurs-gestion-de-stock-kpi-formules').')',
        '- [Coupure d’internet au magasin : continuer à vendre]('.route('blog.show', 'coupure-internet-magasin-continuer-a-vendre').')',
        '- [TVA travaux de rénovation : 10 %, 5,5 % ou 20 %]('.route('blog.show', 'tva-travaux-renovation-taux-10-5-5-20-devis-facture').')',
        '- [Délai moyen de paiement clients (DSO) : formule et exemple]('.route('blog.show', 'delai-moyen-paiement-clients-dso-formule').')',
        '- [BFR d’un commerce : formule, exemple et leviers]('.route('blog.show', 'bfr-besoin-en-fonds-de-roulement-commerce-calcul').')',
        '- [Mentions obligatoires sur une facture (2026)]('.route('blog.show', 'mentions-obligatoires-facture-2026').')',
        '- [Retard de paiement : pénalités et indemnité de 40 €]('.route('blog.show', 'retard-de-paiement-penalites-indemnite-40-euros').')',
        '- [Acompte, avoir ou pro forma : quel document choisir]('.route('blog.show', 'facture-acompte-avoir-pro-forma-difference').')',
        '- [Taux de marge, taux de marque et coefficient]('.route('blog.show', 'marge-marque-coefficient-prix-de-vente').')',
        '- [Rupture de stock : causes et solutions]('.route('blog.show', 'rupture-de-stock-causes-solutions').')',
        '- [Gestion de stock d’une quincaillerie ou d’un négoce BTP]('.route('blog.show', 'gestion-de-stock-quincaillerie-btp').')',
        '- Contact : contact@stokito.com',
    ];

    return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
})->name('llms');

// old guide file names (before the Stokito rebrand, 2026-11-24) -> new ones
Route::get('docs/guide-stockpilot-{lang}.pdf', fn (string $lang) => redirect('/docs/guide-stokito-'.$lang.'.pdf', 301))->where('lang', 'fr|ar|en');

$sitemapXml = function () {
    $urls = collect([
        ['loc' => url('/'), 'lastmod' => now()->format('Y-m-d'), 'changefreq' => 'weekly', 'priority' => '1.0', 'video' => true],
        ['loc' => route('seo.logiciel-gratuit'), 'lastmod' => '2026-12-21', 'changefreq' => 'monthly', 'priority' => '0.9'],
        ['loc' => route('seo.logiciel-devis-facture'), 'lastmod' => '2026-12-22', 'changefreq' => 'monthly', 'priority' => '0.9'],
        ['loc' => route('seo.scanner-facture'), 'lastmod' => '2026-11-24', 'changefreq' => 'monthly', 'priority' => '0.9'],
        ['loc' => route('seo.caisse'), 'lastmod' => '2026-12-03', 'changefreq' => 'monthly', 'priority' => '0.9'],
        ['loc' => route('seo.caisse-hors-ligne'), 'lastmod' => '2026-12-26', 'changefreq' => 'monthly', 'priority' => '0.8'],
        ['loc' => route('seo.pos-droguerie'), 'images' => ['https://stokito.com/images/droguerie/pos-droguerie-caisse-maroc.webp', 'https://stokito.com/images/droguerie/logiciel-quincaillerie-tableau-de-bord.webp', 'https://stokito.com/images/droguerie/inventaire-stock-quincaillerie.webp'], 'lastmod' => '2027-01-01', 'changefreq' => 'monthly', 'priority' => '0.9'],
        ['loc' => route('seo.marchand-fer'), 'images' => ['https://stokito.com/images/fer/logiciel-marchand-de-fer-commande-au-kilo.webp', 'https://stokito.com/images/fer/bon-de-livraison-marchand-de-fer.webp', 'https://stokito.com/images/fer/credit-clients-marchand-de-fer.webp'], 'lastmod' => '2027-01-01', 'changefreq' => 'monthly', 'priority' => '0.9'],
        ['loc' => route('seo.marchand-bois'), 'images' => ['https://stokito.com/images/bois/bon-de-livraison-marchand-de-bois.webp', 'https://stokito.com/images/bois/gestion-de-stock-bois.webp', 'https://stokito.com/images/bois/inventaire-stock-marchand-de-bois.webp'], 'lastmod' => '2027-01-01', 'changefreq' => 'monthly', 'priority' => '0.9'],
        ['loc' => route('seo.parapharmacie'), 'images' => ['https://stokito.com/images/para/logiciel-caisse-parapharmacie-maroc.webp', 'https://stokito.com/images/para/gestion-de-stock-parapharmacie.webp', 'https://stokito.com/images/para/etiquettes-code-barres-parapharmacie.webp'], 'lastmod' => '2027-01-01', 'changefreq' => 'monthly', 'priority' => '0.9'],
        ['loc' => route('seo.superette'), 'images' => ['https://stokito.com/images/superette/logiciel-caisse-superette-maroc.webp', 'https://stokito.com/images/superette/caisse-superette-vente-a-credit.webp', 'https://stokito.com/images/superette/inventaire-stock-superette.webp'], 'lastmod' => '2027-01-01', 'changefreq' => 'monthly', 'priority' => '0.9'],
        ['loc' => route('seo.bon-de-commande'), 'lastmod' => '2026-12-18', 'changefreq' => 'monthly', 'priority' => '0.9'],
        ['loc' => route('seo.bon-de-livraison'), 'lastmod' => '2026-12-03', 'changefreq' => 'monthly', 'priority' => '0.9'],
        ['loc' => route('seo.code-barre'), 'lastmod' => '2026-11-27', 'changefreq' => 'monthly', 'priority' => '0.9'],
        ['loc' => route('seo.code-barre-pays'), 'lastmod' => '2026-11-27', 'changefreq' => 'monthly', 'priority' => '0.8'],
        ['loc' => route('seo.scanner-code-barre'), 'lastmod' => '2026-11-27', 'changefreq' => 'monthly', 'priority' => '0.9'],
        ['loc' => route('seo.etiquette-code-barre'), 'lastmod' => '2026-12-14', 'changefreq' => 'monthly', 'priority' => '0.9'],
        ['loc' => route('seo.stock-excel'), 'lastmod' => '2026-12-22', 'changefreq' => 'monthly', 'priority' => '0.9'],
        ['loc' => route('seo.stock-securite'), 'lastmod' => '2026-12-19', 'changefreq' => 'monthly', 'priority' => '0.9'],
        ['loc' => route('seo.inventaire'), 'lastmod' => '2026-12-22', 'changefreq' => 'monthly', 'priority' => '0.9'],
        ['loc' => route('seo.cump'), 'lastmod' => '2026-12-21', 'changefreq' => 'monthly', 'priority' => '0.9'],
        ['loc' => route('seo.remplir-cheque'), 'lastmod' => '2026-12-10', 'changefreq' => 'monthly', 'priority' => '0.9'],
        ['loc' => route('seo.quittance'), 'lastmod' => '2026-12-14', 'changefreq' => 'monthly', 'priority' => '0.9'],
        ['loc' => route('seo.relance'), 'lastmod' => '2026-12-21', 'changefreq' => 'monthly', 'priority' => '0.9'],
        ['loc' => route('seo.seuil'), 'lastmod' => '2026-12-21', 'changefreq' => 'monthly', 'priority' => '0.9'],
        ['loc' => route('seo.modele-devis'), 'lastmod' => '2026-12-22', 'changefreq' => 'monthly', 'priority' => '0.9'],
        ['loc' => route('seo.prix-revient'), 'lastmod' => '2026-12-22', 'changefreq' => 'monthly', 'priority' => '0.9'],
        ['loc' => route('seo.gestion-commerciale'), 'images' => ['https://stokito.com/images/gestion-commerciale/logiciel-gestion-commerciale-tableau-de-bord.webp', 'https://stokito.com/images/gestion-commerciale/logiciel-gestion-commerciale-devis.webp', 'https://stokito.com/images/gestion-commerciale/logiciel-gestion-commerciale-credit-clients.webp'], 'lastmod' => '2027-01-01', 'changefreq' => 'monthly', 'priority' => '0.9'],
        ['loc' => route('seo.debourse-sec'), 'images' => ['https://stokito.com/images/btp/debourse-sec-du-cout-au-prix-de-vente.webp', 'https://stokito.com/images/btp/debourse-sec-suivi-chantier.webp'], 'lastmod' => '2027-01-01', 'changefreq' => 'monthly', 'priority' => '0.9'],
        ['loc' => route('seo.calcul-beton'), 'images' => ['https://stokito.com/images/btp/calcul-beton-volume-dalle.webp', 'https://stokito.com/images/btp/calcul-beton-devis-ciment-sable-gravier.webp', 'https://stokito.com/images/btp/calcul-beton-stock-materiaux.webp'], 'lastmod' => '2027-01-01', 'changefreq' => 'monthly', 'priority' => '0.9'],
        ['loc' => route('seo.formation-excel'), 'lastmod' => '2026-12-16', 'changefreq' => 'monthly', 'priority' => '0.9'],
        ['loc' => route('seo.logiciel-inventaire'), 'lastmod' => '2026-12-22', 'changefreq' => 'monthly', 'priority' => '0.9'],
        ['loc' => route('seo.calcul-marge'), 'lastmod' => '2026-12-22', 'changefreq' => 'monthly', 'priority' => '0.9'],
        ['loc' => route('seo.calcul-ht-ttc'), 'lastmod' => '2026-12-22', 'changefreq' => 'monthly', 'priority' => '0.9'],
        ['loc' => route('seo.chiffre-lettre'), 'lastmod' => '2026-12-29', 'changefreq' => 'monthly', 'priority' => '0.9'],
        ['loc' => route('seo.pro-forma'), 'lastmod' => '2026-12-14', 'changefreq' => 'monthly', 'priority' => '0.9'],
        ['loc' => route('seo.facture-avoir'), 'lastmod' => '2026-12-18', 'changefreq' => 'monthly', 'priority' => '0.9'],
        ['loc' => route('seo.facture-acompte'), 'lastmod' => '2026-12-18', 'changefreq' => 'monthly', 'priority' => '0.9'],
        ['loc' => route('seo.factur-x'), 'lastmod' => '2026-12-15', 'changefreq' => 'monthly', 'priority' => '0.9'],
        ['loc' => route('seo.annuaire-efacture'), 'lastmod' => '2026-12-08', 'changefreq' => 'monthly', 'priority' => '0.9'],
        ['loc' => route('seo.efacture-micro'), 'lastmod' => '2026-12-15', 'changefreq' => 'monthly', 'priority' => '0.9'],
        ['loc' => route('seo.facturation-auto-entrepreneur'), 'lastmod' => '2026-12-22', 'changefreq' => 'monthly', 'priority' => '0.9'],
        ['loc' => route('seo.facturation-btp'), 'lastmod' => '2026-12-22', 'changefreq' => 'monthly', 'priority' => '0.9'],
        ['loc' => route('seo.a-propos'), 'lastmod' => '2026-12-14', 'changefreq' => 'monthly', 'priority' => '0.8'],
        ['loc' => route('seo.tarifs'), 'lastmod' => '2026-12-14', 'changefreq' => 'monthly', 'priority' => '0.9'],
        ['loc' => route('seo.generateur-facture'), 'lastmod' => '2026-12-22', 'changefreq' => 'monthly', 'priority' => '0.9'],
        ['loc' => route('seo.verifier-ice'), 'lastmod' => '2026-12-11', 'changefreq' => 'monthly', 'priority' => '0.8'],
        ['loc' => route('seo.generateur-facture-maroc'), 'lastmod' => '2026-12-03', 'changefreq' => 'monthly', 'priority' => '0.9'],
        ['loc' => route('seo.generateur-facture-maroc-ar'), 'lastmod' => '2026-12-03', 'changefreq' => 'monthly', 'priority' => '0.9'],
        ['loc' => route('seo.devis-bl-stock'), 'lastmod' => '2026-12-02', 'changefreq' => 'monthly', 'priority' => '0.9'],
        ['loc' => route('blog.index'), 'lastmod' => now()->format('Y-m-d'), 'changefreq' => 'daily', 'priority' => '0.8'],
    ]);

    $posts = \App\Models\BlogPost::published()->get();
    foreach ($posts as $post) {
        $urls->push([
            'loc' => route('blog.show', $post->slug),
            'lastmod' => $post->updated_at->format('Y-m-d'),
            'changefreq' => 'monthly',
            'priority' => '0.6',
        ]);
    }

    $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:video="http://www.google.com/schemas/sitemap-video/1.1" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">'."\n";
    foreach ($urls as $entry) {
        $xml .= '    <url>'."\n";
        $xml .= '        <loc>'.e($entry['loc']).'</loc>'."\n";
        $xml .= '        <lastmod>'.e($entry['lastmod']).'</lastmod>'."\n";
        $xml .= '        <changefreq>'.e($entry['changefreq']).'</changefreq>'."\n";
        $xml .= '        <priority>'.e($entry['priority']).'</priority>'."\n";
        foreach ($entry['images'] ?? [] as $image) {
            $xml .= '        <image:image><image:loc>'.e($image).'</image:loc></image:image>'."\n";
        }
        if (! empty($entry['video'])) {
            $xml .= '        <video:video>'."\n";
            $xml .= '            <video:thumbnail_loc>https://stokito.com/images/video/stokito-tout-general.jpg</video:thumbnail_loc>'."\n";
            $xml .= '            <video:title>Logiciel de gestion de stock et de facturation : visite complète de Stokito (6 min)</video:title>'."\n";
            $xml .= '            <video:description>Visite guidée de Stokito, écran par écran : produits et stock, clients, devis, bons de livraison, factures, chèques, caisse, achats, inventaire et statistiques.</video:description>'."\n";
            $xml .= '            <video:player_loc>https://www.youtube.com/embed/mwzFTrqzuJ0</video:player_loc>'."\n";
            $xml .= '            <video:duration>342</video:duration>'."\n";
            $xml .= '            <video:publication_date>2026-12-09T12:00:00+01:00</video:publication_date>'."\n";
            $xml .= '            <video:family_friendly>yes</video:family_friendly>'."\n";
            $xml .= '        </video:video>'."\n";
        }
        $xml .= '    </url>'."\n";
    }
    $xml .= '</urlset>';

    return response($xml, 200)->header('Content-Type', 'application/xml');
};
Route::get('sitemap.xml', $sitemapXml)->name('sitemap');
// same sitemap under the /blog prefix that robots.txt already allowed (2026-11-25):
// Google keeps its copy of robots.txt up to 24 h, so /sitemap.xml stayed "could not be read".
Route::get('blog-sitemap.xml', $sitemapXml)->name('sitemap.blog');

// /fr and /ma: the home page of one country, served at that URL (no redirect; canonical stays the home page)
Route::get('fr', function () {
    session(['pays' => 'fr', 'locale' => 'fr']);
    request()->attributes->set('pays', 'fr');
    app()->setLocale('fr');

    return view('welcome');
})->name('pays.fr');

Route::get('ma', function () {
    session(['pays' => 'ma']);
    request()->attributes->set('pays', 'ma');

    return view('welcome');
})->name('pays.ma');

Route::get('locale/{locale}', function (string $locale) {
    if (in_array($locale, \App\Http\Middleware\SetLocale::SUPPORTED)) {
        session(['locale' => $locale]);
    }

    return redirect()->back();
})->name('locale.switch');

// PayPal notifications (2026-11-29): public, no session needed; every event is verified with PayPal before being read.
Route::post('webhooks/paypal', function (\Illuminate\Http\Request $request) {
    abort_unless(\App\Support\PayPal::configured() && filled(config('services.paypal.webhook_id')), 404);
    $raw = (string) $request->getContent();
    abort_unless(strlen($raw) < 200_000 && $request->hasHeader('PAYPAL-TRANSMISSION-SIG'), 400);

    $genuine = \App\Support\PayPal::verifyWebhook([
        'auth_algo' => $request->header('PAYPAL-AUTH-ALGO'),
        'cert_url' => $request->header('PAYPAL-CERT-URL'),
        'transmission_id' => $request->header('PAYPAL-TRANSMISSION-ID'),
        'transmission_sig' => $request->header('PAYPAL-TRANSMISSION-SIG'),
        'transmission_time' => $request->header('PAYPAL-TRANSMISSION-TIME'),
    ], $raw);
    if (! $genuine) {
        \Illuminate\Support\Facades\Log::warning('paypal webhook: signature refused');
        abort(400);
    }
    \App\Support\PayPalWebhook::handle((array) json_decode($raw, true));

    return response()->noContent();
})->middleware('throttle:60,1')->name('paypal.webhook');

// « Payer maintenant » of the homepage (2026-11-29): keeps the chosen plan through sign-up / sign-in.
Route::get('payer/{plan}/{period}', function (string $plan, string $period) {
    abort_unless(\App\Support\Checkout::shownPublicly()
        && in_array($plan, \App\Support\Checkout::PLANS, true) && in_array($period, \App\Support\Plans::SELLABLE, true), 404);
    $checkout = route('abonnement.checkout', ['plan' => $plan, 'period' => $period], false);
    if (auth()->check()) {
        return redirect($checkout);
    }
    session(['checkout_intent' => $checkout, 'url.intended' => $checkout]);

    return redirect()->route('register');
})->name('pay.start');

// One-click free trial: logs the visitor into the sandboxed demo account.
// The demo account only ever sees/creates data flagged is_demo = true
// (see App\Models\Concerns\ScopedToDemoMode), so nothing here can touch
// or expose the real company's data.
// Signed public PDF of a customer's statement (WhatsApp link, 2026-12-04), rendered as that customer's company.
Route::get('r/{id}', function (int $id) {
    $raw = \App\Models\Client::withoutGlobalScopes()->findOrFail($id);
    $owner = \App\Models\User::where('project_id', $raw->project_id)->where('is_demo', (bool) $raw->is_demo)
        ->orderByRaw("role = 'admin' desc")->orderBy('id')->firstOrFail();
    \Illuminate\Support\Facades\Auth::setUser($owner); // this request only, no session login
    $client = \App\Models\Client::findOrFail($id);
    $response = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.grand-livre', ['societe' => \App\Models\Societe::current(), 'client' => $client,
        'ledger' => \App\Support\GrandLivre::client($client), 'from' => null, 'to' => null, 'hidePaid' => false])
        ->stream('releve-'.\Illuminate\Support\Str::slug($client->name).'.pdf');
    \Illuminate\Support\Facades\Auth::forgetUser(); // never leave the owner attached to the visitor's request

    return $response;
})->whereNumber('id')->middleware(['signed', 'throttle:30,1'])->name('releves.public');

// Signed public PDF of a quote / invoice for the customer (WhatsApp link, 2026-11-24). The signature makes the
// id impossible to change; the document is rendered in the context of its own company.
Route::get('d/{type}/{id}', function (string $type, int $id) {
    $cls = $type === 'devis' ? \App\Models\Devis::class : \App\Models\Facture::class;
    $raw = $cls::withoutGlobalScopes()->findOrFail($id);
    $owner = \App\Models\User::where('project_id', $raw->project_id)->where('is_demo', (bool) $raw->is_demo)
        ->orderByRaw("role = 'admin' desc")->orderBy('id')->firstOrFail();
    \Illuminate\Support\Facades\Auth::setUser($owner); // this request only, no session login
    $doc = $cls::findOrFail($id);
    $pdf = $type === 'devis' ? \App\Support\DocumentPdf::devis($doc) : \App\Support\DocumentPdf::facture($doc);

    $response = $type === 'devis' ? $pdf->stream(str_replace(['/', '\\'], '-', $doc->numero).'.pdf') : \App\Support\FacturX::response($doc, $pdf, 'inline');
    \Illuminate\Support\Facades\Auth::forgetUser(); // never leave the owner attached to the visitor's request

    return $response;
})->where('type', 'devis|facture')->whereNumber('id')->middleware(['signed', 'throttle:30,1'])->name('documents.public');

Route::get('demo', function () {
    // Visitors from Morocco get the Moroccan demo (DH); everybody else the French one (EUR).
    // ?pays=ma / ?pays=fr forces one of them (2026-12-09).
    $pays = strtolower((string) request()->query('pays'));
    if ($pays === 'ma' || ($pays !== 'fr' && \App\Support\Geo::isMorocco(request()->ip()))) {
        return redirect()->route('demo.maroc');
    }

    $demo = \App\Models\User::where('email', 'demo@stockpilot.cloud')->where('is_demo', true)->first();

    if (! $demo) {
        return redirect('/')->with('error', 'Demo indisponible pour le moment.');
    }

    auth()->login($demo);
    request()->session()->regenerate();
    \App\Support\VerrouCaisse::ouvrir();   // a lock cookie left by an earlier visit must not lock this one
    session()->flash('gtm_event', ['event' => 'demo_start']);   // GA4 (sent only with consent)

    return redirect()->route('dashboard');
})->middleware('guest')->name('demo.login');

// Morocco ads (2026-11-30): landing page + a second demo account with Moroccan data in DH
// (rebuilt by `demo:reset --country=MA`).
Route::view('maroc', 'landing.maroc')->name('maroc');
// Anonymous counter of the ad landing (2026-11-30): one line per event in storage/logs/landing-maroc.csv.
// No IP, no user agent, no cookie of its own; robots and Meta's checkers are not counted.
Route::post('maroc/e', function (\Illuminate\Http\Request $request) {
    $events = ['vue', 'reste_10s', 'video_play', 'video_moitie', 'video_fin', 'scroll_25', 'scroll_50', 'scroll_fin',
        'clic_demo', 'clic_whatsapp', 'clic_inscription'];
    $event = (string) $request->input('e');
    $robot = preg_match('/bot|crawler|spider|facebookexternalhit|meta-external|HeadlessChrome/i', (string) $request->userAgent())
        || \Illuminate\Support\Str::startsWith((string) $request->ip(), ['173.252.', '69.171.', '69.63.', '57.141.', '57.143.', '57.144.', '31.13.', '66.220.', '2a03:2880']);

    if (! $robot && in_array($event, $events, true)) {
        $clean = fn (string $key) => substr(preg_replace('/[^a-z0-9_-]/', '', strtolower((string) $request->input($key))), 0, 40) ?: '-';
        file_put_contents(config('app.landing_log') ?: storage_path('logs/landing-maroc.csv'),
            implode(',', [now()->format('Y-m-d H:i:s'), $clean('id'), $event, $clean('c'), $clean('a')])."\n", FILE_APPEND | LOCK_EX);
    }

    return response()->noContent();
})->middleware('throttle:240,1')->name('maroc.event');
Route::get('demo/maroc', function () {
    $demo = \App\Models\User::where('email', 'demo-ma@stockpilot.cloud')->where('is_demo', true)->first();

    if (! $demo) {
        return redirect()->route('maroc');
    }

    auth()->login($demo);
    request()->session()->regenerate();
    \App\Support\VerrouCaisse::ouvrir();   // a lock cookie left by an earlier visit must not lock this one
    session()->flash('gtm_event', ['event' => 'demo_start']);

    return redirect()->route('dashboard');
})->middleware('guest')->name('demo.maroc');

Route::get('dashboard', function () {
    // Only a "pure" superadmin with no project of their own lands on Projets;
    // a superadmin who is also a project admin keeps their normal dashboard.
    if (auth()->user()->isSuperAdmin() && ! auth()->user()->project_id) {
        return redirect()->route('projects.index');
    }

    // A non-admin staff member without the "Dashboard" permission is sent to
    // the first module they do have access to, instead of a 403 right after login.
    if (! auth()->user()->hasPermission('dashboard')) {
        // a cashier goes straight to the till (2027-01-02: they met a 403 with no way out)
        $societe = \App\Models\Societe::current();
        if (auth()->user()->hasPermission('caisse') && $societe->caisse_enabled) {
            return redirect()->route('caisse.pos');
        }

        $fallbacks = [
            'devis_consulter' => 'devis.index',
            'bl_consulter' => 'bon-livraisons.index',
            'factures_consulter' => 'factures.index',
            'produits_consulter' => 'products.index',
            'gestion_clients' => 'clients.index',
            'gestion_fournisseurs' => 'fournisseurs.index',
            'gestion_commandes_fournisseurs' => 'commande-fournisseurs.index',
        ];

        foreach ($fallbacks as $permission => $routeName) {
            if (auth()->user()->hasPermission($permission)) {
                return redirect()->route($routeName);
            }
        }

        // any other right: the first page of the menu that it opens
        foreach (\App\Support\MenuItems::ALL as $item) {
            if ($item['permission'] && $item['permission'] !== 'dashboard' && \App\Support\MenuItems::visibleFor($item, auth()->user(), $societe)) {
                return redirect()->route($item['route']);
            }
        }

        abort(403, __("Vous n'avez accès à aucune page. Contactez votre administrateur."));
    }

    // « simple home » of a company (projects.simple_home, 2026-12-20): 4 big buttons + stock/sales summary
    if (auth()->user()->project?->simple_home) {
        return view('dashboard-simple', \App\Support\SimpleHome::data());
    }

    // A product with its own threshold always uses it; a product with no
    // threshold falls back to the company-wide default from "Ma Societe"
    // (when that default is set above 0).
    $defaultThreshold = (int) (\App\Models\Societe::current()->stock_threshold_default ?? 0);

    $lowStock = Product::query()
        ->where(function ($q) use ($defaultThreshold) {
            $q->whereNotNull('stock_alert_threshold')
                ->whereColumn('stock_qty', '<=', 'stock_alert_threshold');

            if ($defaultThreshold > 0) {
                $q->orWhere(function ($q2) use ($defaultThreshold) {
                    $q2->whereNull('stock_alert_threshold')
                        ->where('stock_qty', '<=', $defaultThreshold);
                });
            }
        })
        ->orderBy('stock_qty')
        ->get();

    // "Pilotage" dashboard (2026-11-22): this month vs last month, cash in,
    // unpaid invoices, low stock and a 6-month sales chart (factures TTC).
    $monthStart = now()->startOfMonth();
    $prevStart = now()->subMonthNoOverflow()->startOfMonth();
    // counter sales (caisse tickets, cancellations negative) count with the invoices (2026-11-25)
    $tk = fn ($from, $to = null) => \App\Models\CaisseTicket::where('created_at', '>=', $from)->when($to, fn ($q) => $q->where('created_at', '<', $to));
    $caMois = (float) \App\Models\Facture::horsCaisse()->nonRemplacees()->where('date', '>=', $monthStart)->sum('total_ttc') + (float) $tk($monthStart)->sum('total_ttc');
    $caPrev = (float) \App\Models\Facture::horsCaisse()->nonRemplacees()->whereBetween('date', [$prevStart, $monthStart->copy()->subDay()])->sum('total_ttc')
        + (float) $tk($prevStart, $monthStart)->sum('total_ttc');
    // credit notes come off the sales (2026-12-05)
    $avMois = \App\Support\AvoirsVentes::periode($monthStart->toDateString());
    $caMois -= \App\Support\AvoirsVentes::ttc($avMois);
    $caPrev -= \App\Support\AvoirsVentes::ttc(\App\Support\AvoirsVentes::periode($prevStart->toDateString(), $monthStart->copy()->subDay()->toDateString()));
    $impayes = \App\Models\Facture::with('client')->withSum('avoirs', 'montant')
        ->where('status', '!=', 'payee')
        ->whereRaw('total_ttc - montant_paye > 0.009')
        ->orderByRaw('COALESCE(due_date, date)')
        ->get()
        // what is still due once the credit notes are taken off
        ->each(fn ($f) => $f->reste = round((float) $f->total_ttc - (float) $f->montant_paye - (float) $f->avoirs_sum_montant, 2))
        ->filter(fn ($f) => $f->reste > 0.009)->values();
    $months = collect(range(5, 0))->map(function ($i) use ($tk) {
        $start = now()->subMonthsNoOverflow($i)->startOfMonth();

        return [
            'label' => ucfirst($start->locale(app()->getLocale())->isoFormat('MMM')),
            'total' => (float) \App\Models\Facture::horsCaisse()->nonRemplacees()->whereBetween('date', [$start, $start->copy()->endOfMonth()])->sum('total_ttc')
                + (float) $tk($start, $start->copy()->addMonthNoOverflow())->sum('total_ttc')
                - \App\Support\AvoirsVentes::ttc(\App\Support\AvoirsVentes::periode($start->toDateString(), $start->copy()->endOfMonth()->toDateString())),
        ];
    });

    // widgets (2026-11-24): margin, stock value, quotes, VAT, cash-in within 30 days, top products / clients
    $facIds = fn ($from) => \App\Models\Facture::horsCaisse()->nonRemplacees()->where('date', '>=', $from)->select('id'); // tenant-scoped subquery
    $htMois = (float) \App\Models\Facture::horsCaisse()->nonRemplacees()->where('date', '>=', $monthStart)->sum('total_ht') + (float) $tk($monthStart)->sum('total_ht');
    $coutMois = (float) \App\Models\FactureItem::query()
        ->join('products', 'products.id', '=', 'facture_items.product_id')
        ->whereIn('facture_items.facture_id', $facIds($monthStart))
        ->sum(\Illuminate\Support\Facades\DB::raw('facture_items.quantity * products.purchase_price'))
        + (float) \App\Models\CaisseTicketLigne::query()
            ->join('products', 'products.id', '=', 'caisse_ticket_lignes.product_id')
            ->whereIn('caisse_ticket_lignes.ticket_id', $tk($monthStart)->select('id'))
            ->sum(\Illuminate\Support\Facades\DB::raw('caisse_ticket_lignes.quantity * products.purchase_price'));
    // deposit lines (invoiced or deducted) carry no goods: left out of the margin (2026-12-04)
    $htAcomptes = (float) \App\Models\FactureItem::whereIn('facture_id', $facIds($monthStart))
        ->where(fn ($q) => $q->whereNotNull('acompte_facture_id')->orWhereIn('facture_id', \App\Models\Facture::where('type', 'acompte')->select('id')))
        ->sum('total');
    // margin: the credit notes lower the sales; goods put back into stock lower their cost; deposits stay out of both
    $htMois -= \App\Support\AvoirsVentes::ht($avMois);
    $htAcomptes -= \App\Support\AvoirsVentes::ht($avMois->filter(fn ($a) => $a->facture?->isAcompte()));
    $coutMois -= \App\Support\AvoirsVentes::coutRetourne($avMois);
    $from90 = now()->subDays(90)->startOfDay();
    $devisAttente = \App\Models\Devis::whereIn('status', ['draft', 'sent']);
    $devis90 = \App\Models\Devis::where('date', '>=', $from90)->whereIn('status', ['sent', 'accepted', 'rejected']);
    $devis90Total = (clone $devis90)->count();
    $topProduits = \App\Models\FactureItem::query()
        ->selectRaw('product_id, SUM(total) as ca, SUM(quantity) as qty')
        ->whereNotNull('product_id')
        ->whereIn('facture_id', $facIds($from90))
        ->groupBy('product_id')->orderByDesc('ca')->get();
    $caisseTop = \App\Models\CaisseTicketLigne::query()->selectRaw('product_id, SUM(total_ht) as ca, SUM(quantity) as qty')
        ->whereNotNull('product_id')->whereIn('ticket_id', $tk($from90)->select('id'))->groupBy('product_id')->get();
    $topProduits = $topProduits->concat($caisseTop)->groupBy('product_id')
        ->map(fn ($g, $pid) => (object) ['product_id' => $pid, 'ca' => $g->sum(fn ($r) => (float) $r->ca), 'qty' => $g->sum(fn ($r) => (float) $r->qty)])
        ->sortByDesc('ca')->take(5)->values();
    $topNoms = Product::whereIn('id', $topProduits->pluck('product_id'))->pluck('name', 'id');
    $today = now()->startOfDay();

    $depMois = \App\Models\Depense::where('date', '>=', $monthStart->toDateString());
    $depTtc = (float) (clone $depMois)->sum('montant_ttc');

    return view('dashboard', [
        'depensesMoisTtc' => $depTtc,
        'depensesMoisHt' => $depTtc - (float) (clone $depMois)->sum('montant_tva'),
        'margeMois' => $htMois - $htAcomptes - $coutMois,
        'margePct' => $htMois - $htAcomptes > 0 ? round(($htMois - $htAcomptes - $coutMois) / ($htMois - $htAcomptes) * 100) : null,
        'valeurStock' => (float) Product::where('stock_qty', '>', 0)->sum(\Illuminate\Support\Facades\DB::raw('stock_qty * purchase_price')),
        'dormants' => Product::where('stock_qty', '>', 0)->where('created_at', '<', $from90)
            ->whereNotIn('id', \App\Models\FactureItem::whereNotNull('product_id')->whereIn('facture_id', $facIds($from90))->select('product_id'))->count(),
        'devisAttenteCount' => (clone $devisAttente)->count(),
        'devisAttenteMontant' => (float) (clone $devisAttente)->sum('total_ttc'),
        'tauxAcceptation' => $devis90Total > 0 ? round((clone $devis90)->where('status', 'accepted')->count() / $devis90Total * 100) : null,
        'tvaMois' => $caMois - $htMois,
        'topProduits' => $topProduits->map(fn ($r) => ['name' => $topNoms[$r->product_id] ?? '-', 'ca' => (float) $r->ca, 'qty' => (float) $r->qty]),
        'topClients' => \App\Models\Facture::horsCaisse()->nonRemplacees()->with('client')->where('date', '>=', $from90)
            ->selectRaw('client_id, SUM(total_ttc) as ca, COUNT(*) as nb')->groupBy('client_id')->get()
            ->map(fn ($r) => ['name' => $r->client->name ?? '-', 'nb' => (int) $r->nb,
                'ca' => round((float) $r->ca - \App\Support\AvoirsVentes::ttc(\App\Support\AvoirsVentes::periode($from90->toDateString())->where('client_id', $r->client_id)), 2)])
            ->filter(fn ($r) => $r['ca'] > 0)->sortByDesc('ca')->take(5)->values(),
        'caMois' => $caMois,
        'caEvolution' => $caPrev > 0 ? round(($caMois - $caPrev) / $caPrev * 100) : null,
        'encaisseMois' => (float) \App\Models\ReglementClient::where('date', '>=', $monthStart)->sum('montant')
            + (float) \App\Models\CaissePaiement::whereIn('ticket_id', $tk($monthStart)->select('id'))->sum('montant'),
        'impayes' => $impayes,
        'totalImpayes' => $impayes->sum('reste'),
        'aEncaisser30' => $impayes->filter(fn ($f) => $f->due_date && $f->due_date->between($today, $today->copy()->addDays(30)))->sum('reste'),
        'months' => $months,
        'achatsMois' => (float) CommandeFournisseur::where('date', '>=', $monthStart)->sum('total'),
        'lowStock' => $lowStock,
        'devisEnCours' => \App\Models\Devis::whereIn('status', ['draft', 'sent'])->count(),
        'currency' => \App\Models\Societe::current()->currency ?: 'MAD',
    ]);
})->middleware(['auth', 'verified'])->name('dashboard');

// « Voir un exemple en 1 clic » (2026-12-17): example client, products and quote on the dashboard card, removable
Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('exemple/supprimer', [\App\Http\Controllers\ExempleController::class, 'supprimer'])->name('exemple.supprimer');
});

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

Route::post('logout', function () {
    (new \App\Livewire\Actions\Logout)();
    return redirect('/');
})->middleware('auth')->name('logout');

// lock screen of the till (2027-01-01)
Route::middleware('auth')->group(function () {
    $v = \App\Http\Controllers\VerrouCaisseController::class;
    Route::get('caisse/verrou', [$v, 'ecran'])->name('caisse.verrou');
    Route::post('caisse/verrou', [$v, 'ouvrir'])->middleware('throttle:30,1')->name('caisse.verrou.ouvrir');
    Route::post('caisse/verrou/poser', [$v, 'poser'])->name('caisse.verrou.poser');
});

// second code at sign-in, superadmin only (2026-12-25)
Route::middleware('auth')->prefix('securite')->group(function () {
    $c = \App\Http\Controllers\SecondFactorController::class;
    Route::get('code', [$c, 'code'])->name('securite.code');
    Route::post('code', [$c, 'verify'])->middleware('throttle:20,1')->name('securite.code.verifier');
    Route::get('2fa', [$c, 'show'])->name('securite.2fa');
    Route::post('2fa/activer', [$c, 'enable'])->middleware('throttle:20,1')->name('securite.2fa.activer');
    Route::post('2fa/couper', [$c, 'disable'])->middleware('throttle:20,1')->name('securite.2fa.couper');
});

// leave a client account opened from « Inscriptions » (2026-12-05)
Route::post('superadmin/quitter-client', function () {
    $project = \App\Support\Impersonation::stop();

    return redirect()->route('inscriptions.index', array_filter(['gerer' => $project]));
})->middleware('auth')->name('superadmin.quitter');

Route::middleware(['auth'])->group(function () {
    Route::get('categories', \App\Livewire\Categories\Index::class)->name('categories.index');
    Route::get('magasins', \App\Livewire\Magasins\Index::class)->name('magasins.index');
    Route::get('transferts', \App\Livewire\Transferts\Index::class)->name('transferts.index');
    Route::get('inventaire', \App\Livewire\Inventaire\Index::class)->name('inventaire.index');
    Route::get('inventaire/nouveau', \App\Livewire\Inventaire\Form::class)->name('inventaire.create');
    Route::get('inventaire/{inventaireId}', \App\Livewire\Inventaire\Form::class)->whereNumber('inventaireId')->name('inventaire.show');
    Route::get('depenses', \App\Livewire\Depenses\Index::class)->name('depenses.index');
    // module Personnel (2026-11-28)
    Route::get('personnel', \App\Livewire\Personnel\Index::class)->name('personnel.index');
    Route::get('personnel/pointage', \App\Livewire\Personnel\Pointage::class)->name('personnel.pointage');
    Route::get('personnel/{employeId}', \App\Livewire\Personnel\Show::class)->whereNumber('employeId')->name('personnel.show');
    Route::get('personnel/paies/{paie}/recu', function (int $paie) {
        abort_unless(auth()->user()->hasPermission('personnel'), 403);
        $p = \App\Models\EmployePaie::with('employe')->findOrFail($paie);

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.recu-paie', ['paie' => $p, 'societe' => \App\Models\Societe::current()])
            ->stream('recu-paie-'.\Illuminate\Support\Str::slug($p->employe->nom).'-'.$p->periode_fin->format('Y-m-d').'.pdf');
    })->whereNumber('paie')->name('personnel.recu');
    Route::get('depenses/{depense}/justificatif', function (int $depense) {
        abort_unless(auth()->user()->hasPermission('depenses'), 403);
        $d = \App\Models\Depense::findOrFail($depense);
        abort_unless($d->justificatif_path && \Illuminate\Support\Facades\Storage::disk('local')->exists($d->justificatif_path), 404);

        return \Illuminate\Support\Facades\Storage::disk('local')->response($d->justificatif_path);
    })->whereNumber('depense')->name('depenses.justificatif');
    Route::get('depenses/recurrentes', \App\Livewire\DepensesRecurrentes\Index::class)->name('depenses.recurrentes');
    Route::get('depenses/recurrentes/ajouter', \App\Livewire\DepensesRecurrentes\Index::class)->name('depenses.recurrentes.create');
    // module « Prévente & Livraison » (2026-12-26)
    Route::get('terrain', fn () => redirect()->route(\App\Support\Prevente::PAGES[auth()->user()->terrain_role] ?? 'dashboard'))->name('terrain.accueil');
    Route::get('terrain/commandes', \App\Livewire\Terrain\Prevendeur::class)->name('terrain.prevente');
    Route::get('terrain/livraisons', \App\Livewire\Terrain\Livreur::class)->name('terrain.livraisons');
    Route::get('terrain/stock', \App\Livewire\Terrain\Stock::class)->name('terrain.stock');
    Route::get('equipe', \App\Livewire\Equipe\Index::class)->name('equipe.index');
    Route::get('equipe/{prevendeur}/releve/{mois}/pdf', function (int $prevendeur, string $mois) {
        abort_unless(auth()->user()->isAdmin() && \App\Support\Prevente::enabled(), 403);
        [$du, $au] = \App\Support\Prevente::mois($mois);
        $u = \App\Models\User::where('project_id', auth()->user()->project_id)->find($prevendeur);
        $lignes = \App\Support\Prevente::livrees($du, $au, $prevendeur);
        abort_if(! $u && $lignes->isEmpty(), 404);

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.releve-prevendeur', ['societe' => \App\Models\Societe::current(), 'nom' => $u?->name ?? 'Compte supprimé', 'du' => $du, 'au' => $au, 'lignes' => $lignes])
            ->stream('releve-'.\Illuminate\Support\Str::slug($u?->name ?? 'prevendeur').'-'.$du->format('Y-m').'.pdf');
    })->whereNumber('prevendeur')->name('equipe.releve.pdf');

    // chantiers (2026-12-23)
    Route::get('chantiers', \App\Livewire\Chantiers\Index::class)->name('chantiers.index');
    Route::get('chantiers/{chantier}', \App\Livewire\Chantiers\Show::class)->whereNumber('chantier')->name('chantiers.show');
    Route::get('chantiers/{chantier}/pdf', function (int $chantier) {
        abort_unless(auth()->user()->hasPermission('chantiers'), 403);
        $c = \App\Models\Chantier::with('client')->findOrFail($chantier);

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.chantier', ['c' => $c, 'societe' => \App\Models\Societe::current()] + \App\Support\ChantierStats::report($c))
            ->stream('chantier-'.\Illuminate\Support\Str::slug($c->nom).'.pdf');
    })->whereNumber('chantier')->name('chantiers.pdf');
    // printable sales lists (2026-11-26), same filters as the screen
    foreach (['devis' => ['devis', 'devis_consulter'], 'bon-livraisons' => ['bl', 'bl_consulter'], 'factures' => ['factures', 'factures_consulter'],
              'reglements-clients' => ['reglements', 'gestion_reglements_clients'], 'soldes-clients' => ['soldes', 'soldes_clients'], 'plafonds-clients' => ['plafonds', 'plafonds_clients'],
              'bons-de-chargement' => ['chargements', 'bons_chargement'], 'dossier-clients' => ['dossiers', 'dossier_client']] as $prefix => [$listType, $perm]) {
        Route::get($prefix.'/imprimer', function (\Illuminate\Http\Request $request) use ($listType, $perm, $prefix) {
            abort_unless(auth()->user()->hasPermission($perm), 403);
            abort_if($listType === 'chargements' && ! \App\Models\Societe::current()->bons_chargement_enabled, 403);
            $f = $request->only(['search', 'numeroSearch', 'dateStart', 'dateEnd', 'clientId', 'productId', 'numero', 'tarif', 'transferes', 'solde']);
            [$title, $cols, $rows] = \App\Support\SalesLists::printData($listType, $f);
            $totals = match ($listType) {
                'soldes' => \App\Support\SalesLists::soldesTotals((string) ($f['search'] ?? ''), (bool) auth()->user()->hasPermission('marges'), (string) ($f['solde'] ?? 'tous')),
                'plafonds' => \App\Support\SalesLists::plafondsTotals((string) ($f['search'] ?? '')),
                default => \App\Support\SalesLists::totals($listType, $f),
            };

            return view('print.list', ['title' => $title, 'cols' => $cols, 'rows' => $rows, 'totals' => $totals, 'filters' => $f, 'societe' => \App\Models\Societe::current(), 'back' => route($prefix.'.index')]);
        })->name($prefix.'.print');
    }
    Route::get('products', \App\Livewire\Products\Index::class)->name('products.index');
    // printable product list (2026-11-25): all filtered products, chosen columns, A4
    Route::get('products/imprimer', function (\Illuminate\Http\Request $request) {
        abort_unless(auth()->user()->hasPermission('produits_consulter'), 403);
        $search = trim((string) $request->query('q', ''));
        $cat = $request->query('categorie');
        $marque = $request->query('marque');
        $serie = trim((string) $request->query('serie', ''));
        $couleur = trim((string) $request->query('couleur', ''));
        $depot = trim((string) $request->query('depot', ''));
        // columns in the order chosen in the list ("Colonnes" panel); default = the user's saved choice
        $all = array_values(array_filter(\App\Support\ProductColumns::for(auth()->user()), fn ($c) => $c['key'] !== 'photo'));   // no thumbnails on paper
        $photo = (string) $request->query('photo', '');
        $labels = array_column($all, null, 'key');
        $keys = $request->filled('cols') ? explode(',', (string) $request->query('cols')) : array_column(array_filter($all, fn ($c) => $c['visible']), 'key');
        $cols = array_values(array_filter(array_map(fn ($k) => $labels[$k] ?? null, array_unique($keys))));
        $products = \App\Models\Product::with(['category', 'brand', 'fournisseur'])
            ->matching($search)
            ->when($cat, fn ($q) => $q->where('category_id', $cat))
            ->when($marque, fn ($q) => $q->where('brand_id', $marque))
            ->when($serie !== '', fn ($q) => $q->where('serie', $serie))
            ->when($couleur !== '', fn ($q) => $q->where('couleur', $couleur))
            ->when($depot === '__none', fn ($q) => $q->whereNull('depot'))
            ->when($depot !== '' && $depot !== '__none', fn ($q) => $q->where('depot', $depot))
            ->when($photo === 'avec', fn ($q) => $q->whereNotNull('image_path'))
            ->when($photo === 'sans', fn ($q) => $q->whereNull('image_path'))
            ->orderBy('name')->get();

        return view('products.print', [
            'products' => $products, 'cols' => $cols, 'search' => $search, 'tvaDefault' => \App\Models\Societe::current()?->tva_rate_default,
            'category' => $cat ? \App\Models\Category::find($cat)?->name : null,
            'variante' => implode(' · ', array_filter([$marque ? \App\Models\Brand::find($marque)?->name : null, $serie, $couleur])),
            'societe' => \App\Models\Societe::current(),
        ]);
    })->name('products.print');
    // A4 label sheets with barcodes (2026-11-26): the page only ships the data, /js/etiquettes.js draws and prints
    Route::get('products/etiquettes', function () {
        abort_unless(auth()->user()->hasPermission('produits_consulter'), 403);
        $societe = \App\Models\Societe::current();
        $products = \App\Models\Product::orderBy('name')->get(['id', 'reference', 'name', 'barcode', 'sale_price', 'tva_rate', 'stock_qty', 'category_id']);
        $payload = [
            'company' => $societe?->name,
            'currency' => $societe?->currency,
            'tvaDefault' => (float) ($societe?->tva_rate_default ?? 20),
            'products' => $products->map(fn ($p) => [
                'id' => $p->id, 'ref' => $p->reference, 'name' => $p->name, 'barcode' => $p->barcode,
                'price' => $p->sale_price !== null ? (float) $p->sale_price : null,
                'tva' => $p->tva_rate !== null ? (float) $p->tva_rate : null,
                'stock' => (float) $p->stock_qty, 'stockLabel' => \App\Support\Fmt::qty($p->stock_qty), 'cat' => $p->category_id,
            ])->values(),
        ];

        return view('products.labels', ['payload' => $payload, 'categories' => \App\Models\Category::orderBy('name')->get(['id', 'name'])]);
    })->name('products.labels');
    Route::get('copilot', \App\Livewire\Copilot\Chat::class)->name('copilot');
    // the supplier-invoice scanner has its own menu entry; same page as "Nouveau bon de commande"
    Route::get('scanner-ia', \App\Livewire\CommandeFournisseurs\Form::class)->name('scanner.facture');
    // Caisse / point of sale (2026-11-25)
    Route::get('caisse', \App\Livewire\Caisse\Pos::class)->name('caisse.pos');
    // caisse hors ligne (2026-12-16): page kept by the service worker, its catalogue and the sync of the sales made without internet
    Route::get('caisse/hors-ligne', [\App\Http\Controllers\CaisseHorsLigneController::class, 'page'])->name('caisse.offline');
    Route::get('caisse/hors-ligne/catalogue', [\App\Http\Controllers\CaisseHorsLigneController::class, 'catalogue'])->name('caisse.offline.catalogue');
    Route::post('caisse/hors-ligne/sync', [\App\Http\Controllers\CaisseHorsLigneController::class, 'sync'])->middleware('throttle:30,1')->name('caisse.offline.sync');
    Route::get('caisse/tickets', \App\Livewire\Caisse\Tickets::class)->name('caisse.tickets');
    Route::get('caisse/clotures', \App\Livewire\Caisse\Clotures::class)->name('caisse.clotures');
    Route::get('caisse/tickets/{id}/imprimer', function (int $id) {
        \App\Livewire\Caisse\Pos::guard();
        $t = \App\Models\CaisseTicket::with(['lignes', 'paiements', 'annule'])->findOrFail($id);
        $dup = \App\Support\Caisse::impression($t);

        return view('caisse.ticket-print', ['t' => $t, 'dup' => $dup, 's' => \App\Models\Societe::current()]);
    })->whereNumber('id')->name('caisse.tickets.print');
    Route::get('caisse/clotures/{id}/imprimer', function (int $id) {
        \App\Livewire\Caisse\Pos::guard('caisse_cloturer');
        $c = \App\Models\CaisseCloture::findOrFail($id);
        \App\Support\Caisse::journal('IMPRESSION_Z', 'Impression de la clôture '.$c->type.' n° '.$c->sequence, ['cloture_id' => $c->id]);

        return view('caisse.cloture-print', ['c' => $c, 's' => \App\Models\Societe::current()]);
    })->whereNumber('id')->name('caisse.clotures.print');
    Route::get('caisse/clotures/{id}/archive', function (int $id) {
        \App\Livewire\Caisse\Pos::guard('caisse_cloturer');
        $c = \App\Models\CaisseCloture::findOrFail($id);
        $path = \App\Support\Caisse::archive($c);

        return response()->download($path, 'caisse-'.$c->type.'-'.$c->periode.'-Z'.$c->sequence.'.zip')->deleteFileAfterSend();
    })->whereNumber('id')->name('caisse.clotures.archive');
    Route::get('brands', \App\Livewire\Brands\Index::class)->name('brands.index');
    Route::get('clients', \App\Livewire\Clients\Index::class)->name('clients.index');
    // printable client list (2026-11-25)
    Route::get('clients/imprimer', function (\Illuminate\Http\Request $request) {
        abort_unless(auth()->user()->hasPermission('gestion_clients'), 403);
        $search = trim((string) $request->query('q', ''));

        return view('clients.print', [
            'clients' => \App\Livewire\Clients\Index::searchQuery($search)->get(),
            'search' => $search,
            'societe' => \App\Models\Societe::current(),
        ]);
    })->name('clients.print');
    Route::get('fournisseurs', \App\Livewire\Fournisseurs\Index::class)->name('fournisseurs.index');

    Route::get('devis', \App\Livewire\Devis\Index::class)->name('devis.index');
    Route::get('devis/create', \App\Livewire\Devis\Form::class)->name('devis.create');
    Route::get('devis/{devisId}/edit', \App\Livewire\Devis\Form::class)->name('devis.edit');
    Route::get('devis/{devisId}/pdf', function ($devisId) {
        abort_unless(auth()->user()->hasPermission('devis_consulter'), 403);
        $devis = \App\Models\Devis::with(['client', 'items.product'])->findOrFail($devisId);
        $pdf = \App\Support\DocumentPdf::devis($devis);

        $nom = str_replace(['/', '\\'], '-', $devis->numero).'.pdf';

        return request()->boolean('voir') ? $pdf->stream($nom) : $pdf->download($nom);
    })->name('devis.pdf');
    // quotes ticked in the list -> one PDF, one per page (2026-11-27)
    Route::get('devis/pdf-selection', function (\Illuminate\Http\Request $request) {
        abort_unless(auth()->user()->hasPermission('devis_consulter'), 403);
        $ids = collect(explode(',', (string) $request->query('ids')))->map(fn ($v) => (int) $v)->filter()->unique()->take(200);
        $docs = \App\Models\Devis::with(['client', 'items.product'])->whereIn('id', $ids)->orderBy('date')->orderBy('numero')->get();
        abort_if($docs->isEmpty(), 404);

        return \App\Support\DocumentPdf::many('devis', $docs)->stream('devis-'.now()->format('Y-m-d').'.pdf');
    })->name('devis.pdf-selection');

    Route::get('bon-livraisons', \App\Livewire\BonLivraisons\Index::class)->name('bon-livraisons.index');
    Route::get('bon-livraisons/create', \App\Livewire\BonLivraisons\Form::class)->name('bon-livraisons.create');
    Route::get('bon-livraisons/{bonLivraisonId}/edit', \App\Livewire\BonLivraisons\Form::class)->name('bon-livraisons.edit');
    Route::get('bon-livraisons/{bonLivraisonId}/pdf', function ($bonLivraisonId) {
        abort_unless(auth()->user()->hasPermission('bl_consulter'), 403);
        $bl = \App\Models\BonLivraison::with(['client', 'items.product'])->findOrFail($bonLivraisonId);

        $sansPrix = request()->boolean('sans_prix');

        $pdfBl = \App\Support\DocumentPdf::bonLivraison($bl, $sansPrix);
        $nomBl = $bl->numero.($sansPrix ? '-sans-prix' : '').'.pdf';

        return request()->boolean('voir') ? $pdfBl->stream($nomBl) : $pdfBl->download($nomBl);
    })->name('bon-livraisons.pdf');
    // customer orders and goods returns (2026-12-04)
    Route::get('commandes-clients', \App\Livewire\CommandesClients\Index::class)->name('commandes-clients.index');
    Route::get('commandes-clients/ajouter', \App\Livewire\CommandesClients\Form::class)->name('commandes-clients.create');
    Route::get('commandes-clients/{commandeId}/modifier', \App\Livewire\CommandesClients\Form::class)->whereNumber('commandeId')->name('commandes-clients.edit');
    Route::get('commandes-clients/{id}/pdf', function (int $id) {
        abort_unless(auth()->user()->hasPermission('bl_consulter'), 403);
        $doc = \App\Models\CommandeClient::findOrFail($id);

        return \App\Support\OrderPdf::pdf($doc)->stream($doc->numero.'.pdf');
    })->whereNumber('id')->name('commandes-clients.pdf');
    Route::get('retours-clients', \App\Livewire\Retours\Index::class)->name('retours-clients.index');
    Route::get('retours-clients/{id}/pdf', function (int $id) {
        abort_unless(auth()->user()->hasPermission('bl_consulter'), 403);
        $doc = \App\Models\BonRetour::findOrFail($id);

        return \App\Support\OrderPdf::pdf($doc)->stream($doc->numero.'.pdf');
    })->whereNumber('id')->name('retours-clients.pdf');
    // delivery note on an 80 mm till printer (2026-12-04)
    Route::get('bon-livraisons/{bonLivraisonId}/ticket', function ($bonLivraisonId) {
        abort_unless(auth()->user()->hasPermission('bl_consulter'), 403);
        $bl = \App\Models\BonLivraison::with(['client', 'items.product', 'facture', 'reglements'])->findOrFail($bonLivraisonId);

        return view('bon-livraisons.ticket-print', ['bl' => $bl, 's' => \App\Models\Societe::current()]);
    })->whereNumber('bonLivraisonId')->name('bon-livraisons.ticket');
    // delivery notes ticked in the list -> one PDF, one per page (2026-11-27)
    Route::get('bon-livraisons/pdf-selection', function (\Illuminate\Http\Request $request) {
        abort_unless(auth()->user()->hasPermission('bl_consulter'), 403);
        $ids = collect(explode(',', (string) $request->query('ids')))->map(fn ($v) => (int) $v)->filter()->unique()->take(200);
        $bls = \App\Models\BonLivraison::with(['client', 'items.product'])->whereIn('id', $ids)->orderBy('date')->orderBy('numero')->get();
        abort_if($bls->isEmpty(), 404);

        return \App\Support\DocumentPdf::bonLivraisons($bls, $request->boolean('sans_prix'))->stream('bons-de-livraison-'.now()->format('Y-m-d').'.pdf');
    })->name('bon-livraisons.pdf-selection');

    Route::get('commande-fournisseurs', \App\Livewire\CommandeFournisseurs\Index::class)->name('commande-fournisseurs.index');
    Route::get('commande-fournisseurs/create', \App\Livewire\CommandeFournisseurs\Form::class)->name('commande-fournisseurs.create');
    Route::get('commande-fournisseurs/{commandeId}/edit', \App\Livewire\CommandeFournisseurs\Form::class)->name('commande-fournisseurs.edit');
    // BL-ACHAT (2026-12-29): supplier delivery notes, same components as the purchase orders
    Route::get('bons-livraison-achat', \App\Livewire\CommandeFournisseurs\Index::class)->name('bl-achats.index');
    Route::get('bons-livraison-achat/create', \App\Livewire\CommandeFournisseurs\Form::class)->name('bl-achats.create');
    Route::get('bons-livraison-achat/{commandeId}/edit', \App\Livewire\CommandeFournisseurs\Form::class)->name('bl-achats.edit');
    // factures d'achat (2026-11-28)
    Route::get('factures-achat', \App\Livewire\FacturesAchat\Index::class)->name('factures-achat.index');
    Route::get('factures-achat/create', \App\Livewire\FacturesAchat\Form::class)->name('factures-achat.create');
    Route::get('factures-achat/{factureId}/edit', \App\Livewire\FacturesAchat\Form::class)->name('factures-achat.edit');
    Route::get('factures-achat/{factureId}/document', function ($factureId) {
        abort_unless(auth()->user()->hasPermission('gestion_commandes_fournisseurs'), 403);
        $f = \App\Models\FactureAchat::findOrFail($factureId);
        abort_unless($f->document_path && \Illuminate\Support\Facades\Storage::disk('local')->exists($f->document_path), 404);

        return \Illuminate\Support\Facades\Storage::disk('local')->response($f->document_path, $f->numero.'.'.pathinfo($f->document_path, PATHINFO_EXTENSION));
    })->name('factures-achat.document');
    Route::get('factures-achat/{factureId}/pdf', function ($factureId) {
        abort_unless(auth()->user()->hasPermission('gestion_commandes_fournisseurs'), 403);
        $f = \App\Models\FactureAchat::with(['fournisseur', 'items.product', 'commandes'])->findOrFail($factureId);
        $notes = implode(' · ', array_filter([
            $f->numero_fournisseur ? 'N° facture fournisseur : '.$f->numero_fournisseur : null,
            $f->commandes->isNotEmpty() ? 'BL / bon(s) de commande : '.$f->commandes->pluck('numero')->join(', ') : null,
            'Réglé : '.\App\Support\Fmt::money($f->montant_paye).' · Reste à payer : '.\App\Support\Fmt::money($f->resteAPayer()),
            $f->notes,
        ]));
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.document', [
            'societe' => \App\Models\Societe::current(),
            'title' => 'Facture d’achat',
            'numero' => $f->numero,
            'date' => $f->date->format('d/m/Y'),
            'dueDate' => $f->due_date?->format('d/m/Y'),
            'status' => $f->status,
            'partyLabel' => 'Fournisseur',
            'party' => $f->fournisseur,
            'items' => $f->items->map(fn ($i) => ['name' => ($i->product->name ?? '-').(($d = \App\Support\Units::detail($i)) ? ' · '.$d : ''), 'unit' => $i->product->unit ?? '', 'quantity' => $i->quantity,
                'unit_price' => $i->unit_price, 'total' => $i->total]),
            'showPrices' => true,
            'totals' => ['brut' => $f->montantBrutHt(), 'remise' => $f->montantRemise(), 'ht' => $f->total_ht, 'tva_rate' => $f->tva_rate, 'ttc' => $f->total_ttc],
            'notes' => $notes,
        ]);

        return $pdf->stream($f->numero.'.pdf');
    })->name('factures-achat.pdf');
    Route::get('commande-fournisseurs/{commandeId}/pdf', function ($commandeId) {
        abort_unless(auth()->user()->hasPermission('gestion_commandes_fournisseurs'), 403);
        $commande = \App\Models\CommandeFournisseur::findOrFail($commandeId);

        return \App\Support\DocumentPdf::commandeFournisseur($commande)->download($commande->numero.'.pdf');
    })->name('commande-fournisseurs.pdf');

    Route::get('tresorerie/comptes-bancaires', \App\Livewire\TresorerieComptes\Index::class)->name('tresorerie.comptes-bancaires')->defaults('type', 'banque');
    Route::get('tresorerie/porte-feuilles', \App\Livewire\TresorerieComptes\Index::class)->name('tresorerie.porte-feuilles')->defaults('type', 'caisse');

    Route::get('factures', \App\Livewire\Factures\Index::class)->name('factures.index');
    Route::get('factures/create/{blId?}', \App\Livewire\Factures\Form::class)->name('factures.create');
    Route::get('factures/{factureId}/edit', \App\Livewire\Factures\Form::class)->name('factures.edit');
    Route::get('factures/{factureId}/pdf', function ($factureId) {
        abort_unless(auth()->user()->hasPermission('factures_consulter'), 403);
        $facture = \App\Models\Facture::with(['client', 'items.product'])->findOrFail($factureId);
        $pdf = \App\Support\DocumentPdf::facture($facture);

        return \App\Support\FacturX::response($facture, $pdf, request()->boolean('voir') ? 'inline' : 'attachment'); // Factur-X (EN 16931) for companies in France
    })->name('factures.pdf');
    Route::get('factures/{factureId}/xml', function ($factureId) {
        abort_unless(auth()->user()->hasPermission('factures_consulter'), 403);
        $facture = \App\Models\Facture::with(['client', 'items.product'])->findOrFail($factureId);
        $name = preg_replace('/[^A-Za-z0-9._-]/', '-', (string) $facture->numero).'-factur-x.xml';

        return response(\App\Support\FacturX::xml($facture), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="'.$name.'"',
        ]);
    })->name('factures.xml');
    // invoices ticked in the list -> one PDF, one per page (2026-11-27)
    Route::get('factures/pdf-selection', function (\Illuminate\Http\Request $request) {
        abort_unless(auth()->user()->hasPermission('factures_consulter'), 403);
        $ids = collect(explode(',', (string) $request->query('ids')))->map(fn ($v) => (int) $v)->filter()->unique()->take(200);
        $docs = \App\Models\Facture::with(['client', 'items.product', 'devis'])->whereIn('id', $ids)->orderBy('date')->orderBy('numero')->get();
        abort_if($docs->isEmpty(), 404);

        return \App\Support\DocumentPdf::many('facture', $docs)->stream('factures-'.now()->format('Y-m-d').'.pdf');
    })->name('factures.pdf-selection');

    Route::get('reglements-clients', \App\Livewire\ReglementsClients\Index::class)->name('reglements-clients.index');
    Route::get('reglements-clients/create/{factureId?}', \App\Livewire\ReglementsClients\Index::class)->name('reglements-clients.create');

    Route::get('avoirs-clients', \App\Livewire\AvoirsClients\Index::class)->name('avoirs-clients.index');
    Route::get('avoirs-clients/ajouter', \App\Livewire\AvoirsClients\Index::class)->name('avoirs-clients.create');
    Route::get('avoirs-clients/{avoir}/pdf', function (int $avoir) {
        abort_unless(auth()->user()->hasPermission('gestion_avoirs_clients'), 403);
        $a = \App\Models\AvoirClient::with(['client', 'facture'])->findOrFail($avoir);
        $lines = \App\Support\AvoirDocument::lines($a);
        abort_if($lines === null, 404, 'Liez cet avoir à une facture (et choisissez le taux de TVA) pour obtenir le document.');

        return \App\Support\DocumentPdf::avoir($a, $lines)->stream(preg_replace('/[^A-Za-z0-9._-]/', '-', (string) $a->numero).'.pdf');
    })->whereNumber('avoir')->name('avoirs-clients.pdf');

    Route::get('reglements-fournisseurs', \App\Livewire\ReglementsFournisseurs\Index::class)->name('reglements-fournisseurs.index');
    Route::get('reglements-fournisseurs/create/{commandeId?}', \App\Livewire\ReglementsFournisseurs\Index::class)->name('reglements-fournisseurs.create');

    Route::get('avoirs-fournisseurs', \App\Livewire\AvoirsFournisseurs\Index::class)->name('avoirs-fournisseurs.index');
    Route::get('avoirs-fournisseurs/ajouter', \App\Livewire\AvoirsFournisseurs\Index::class)->name('avoirs-fournisseurs.create');

    Route::get('cheques-clients', \App\Livewire\ChequesClients\Index::class)->name('cheques-clients.index');
    // traites (effets de commerce): the list of both sides, and a form that prints a traite (2026-12-16)
    Route::get('traites', \App\Livewire\Traites\Index::class)->name('traites.index');
    Route::get('traites/ecrire', \App\Livewire\Traites\Ecrire::class)->name('traites.ecrire');
    Route::get('traites/imprimer', function (\Illuminate\Http\Request $request) {
        abort_unless(\App\Support\Plans::premium(), 403, 'Écrire et imprimer des traites est réservé au plan Premium.');
        abort_unless(auth()->user()->hasPermission('gestion_reglements_clients'), 403);
        $str = fn ($k, $max = 160) => mb_substr(trim((string) $request->query($k, '')), 0, $max);
        $day = fn ($k) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $str($k, 10)) ? $str($k, 10) : null;
        $montant = round((float) str_replace([' ', ','], ['', '.'], $str('montant', 20)), 2);
        abort_if($montant <= 0, 422, 'Montant invalide.');
        $societe = \App\Models\Societe::current();

        $data = [
            'societe' => $societe, 'numero' => $str('numero', 40), 'echeance' => $day('echeance'), 'date' => $day('date') ?? now()->format('Y-m-d'),
            'lieu' => $str('lieu', 60), 'montant' => $montant, 'enLettres' => \App\Support\MontantEnLettres::format($montant, $societe->currency),
            'tire' => $str('tire'), 'adresse' => $str('adresse', 200), 'ice' => $str('ice', 30), 'banque' => $str('banque', 120), 'motif' => $str('motif', 120),
            'beneficiaire' => $str('beneficiaire', 80) ?: $societe->name,
        ];
        // the bank's own LCN paper, 200 x 105 mm (Bank Al-Maghrib, lettre circulaire 41/DOMC/07), or a plain A4 page
        if ($request->query('papier') !== 'a4') {
            $shift = fn ($k) => max(-15.0, min(15.0, (float) str_replace(',', '.', $str($k, 8))));

            return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.traite-lcn', $data + ['dx' => $shift('dx'), 'dy' => $shift('dy'), 'modele' => (bool) $request->query('modele')])
                ->setPaper([0, 0, 200 * 72 / 25.4, 105 * 72 / 25.4])->stream('lcn-'.now()->format('Ymd-Hi').'.pdf');
        }

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.traite', $data)->setPaper('a4', 'landscape')->stream('traite-'.now()->format('Ymd-Hi').'.pdf');
    })->name('traites.imprimer');
    // écrire un chèque and print it on the bank's own cheque (2026-12-08)
    Route::get('cheques/ecrire', \App\Livewire\Cheques\Ecrire::class)->name('cheques.ecrire');
    Route::get('cheques/imprimer', function (\Illuminate\Http\Request $request) {
        abort_unless(\App\Support\Plans::premium(), 403, 'Écrire et imprimer des chèques est réservé au plan Premium.');
        $m = \App\Models\ChequeModele::where('banque', trim((string) $request->query('banque')))->first();
        $largeur = $m->largeur ?? \App\Support\ChequeLayout::taille(trim((string) $request->query('banque')))[0];
        $hauteur = $m->hauteur ?? \App\Support\ChequeLayout::taille(trim((string) $request->query('banque')))[1];
        $papier = $m->papier ?? 'cheque';
        $built = \App\Support\ChequeLayout::build(\App\Support\ChequeLayout::champs($m?->champs, $largeur, $hauteur, trim((string) $request->query('banque'))), (float) $request->query('montant'),
            (string) $request->query('beneficiaire'), (string) $request->query('date'), (string) $request->query('lieu'), \App\Models\Societe::current()->currency);
        abort_if($built['errors'] !== [], 422, implode(' ', $built['errors']));
        // « Aperçu PDF »: the drawn model around the texts, on a page of the cheque's size
        $apercu = $request->boolean('apercu');
        $papier = $apercu ? 'cheque' : $papier;
        $ox = $apercu ? 0 : ($papier === 'a4c' ? (210 - $largeur) / 2 : 0) + ($m->decalage_x ?? 0);
        $oy = $apercu ? 0 : ($m->decalage_y ?? 0);
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.cheque', ['texts' => $built['texts'], 'ox' => $ox, 'oy' => $oy,
            'largeur' => $largeur, 'hauteur' => $hauteur, 'essai' => ! $apercu && $request->boolean('essai'),
            'decor' => $apercu ? \App\Support\ChequeLayout::decor(\App\Support\ChequeLayout::champs($m?->champs, $largeur, $hauteur, trim((string) $request->query('banque'))), $largeur, $hauteur,
                \App\Models\Societe::current()->currency, trim((string) $request->query('banque'))) : []]);
        $papier === 'cheque' ? $pdf->setPaper([0, 0, $largeur * 72 / 25.4, $hauteur * 72 / 25.4]) : $pdf->setPaper('a4');

        return $pdf->stream('cheque-'.now()->format('Ymd-Hi').'.pdf');
    })->name('cheques.imprimer');
    Route::get('cheques/modele/{id}/photo', function ($id) {
        $m = \App\Models\ChequeModele::findOrFail($id);
        abort_unless($m->photo_path && \Illuminate\Support\Facades\Storage::disk('local')->exists($m->photo_path), 404);

        return \Illuminate\Support\Facades\Storage::disk('local')->response($m->photo_path);
    })->whereNumber('id')->name('cheques.photo');

    // état des chèques clients for a due-date range, same filters as the screen (2026-12-08)
    Route::get('cheques-clients/pdf', function (\Illuminate\Http\Request $request) {
        abort_unless(auth()->user()->hasPermission('gestion_reglements_clients'), 403);
        $data = \App\Livewire\ChequesClients\Index::pdfData((string) $request->query('q', ''), (string) $request->query('du', ''), (string) $request->query('au', ''), (string) $request->query('voir', 'attente'));

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.cheques-clients', $data + ['societe' => \App\Models\Societe::current()])
            ->setPaper('a4', 'landscape')->stream('etat-cheques-clients-'.now()->format('Ymd-Hi').'.pdf');
    })->name('cheques-clients.pdf');

    Route::get('cheques-fournisseurs', \App\Livewire\ChequesFournisseurs\Index::class)->name('cheques-fournisseurs.index');
    // printable list, same filters as the screen (2026-11-27)
    Route::get('cheques-fournisseurs/pdf', function (\Illuminate\Http\Request $request) {
        $data = \App\Livewire\ChequesFournisseurs\Index::data((string) $request->query('q', ''), (string) $request->query('du', ''), (string) $request->query('au', ''), (string) $request->query('statut', ''));

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.cheques-fournisseurs', $data + ['societe' => \App\Models\Societe::current()])
            ->setPaper('a4', 'landscape')->stream('cheques-effets-fournisseurs-'.now()->format('Ymd-Hi').'.pdf');
    })->name('cheques-fournisseurs.pdf');

    Route::get('tresorerie/mouvements-bancaires', \App\Livewire\MouvementsBancaires\Index::class)->name('tresorerie.mouvements-bancaires');

    Route::get('soldes-clients', \App\Livewire\ClientReports\Index::class)->name('soldes-clients.index')->defaults('mode', 'soldes');
    Route::get('plafonds-clients', \App\Livewire\ClientReports\Index::class)->name('plafonds-clients.index')->defaults('mode', 'plafonds');
    Route::get('dossier-clients', \App\Livewire\DossierClients\Index::class)->name('dossier-clients.index');
    Route::get('dossier-clients/{clientId}', \App\Livewire\DossierClients\Show::class)->name('dossier-clients.show');
    // grand livre client, printable (2026-11-27)
    Route::get('dossier-clients/{clientId}/pdf', function (\Illuminate\Http\Request $request, $clientId) {
        abort_unless(auth()->user()->hasPermission('dossier_client'), 403);
        $client = \App\Models\Client::findOrFail($clientId);
        $d = fn ($k) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query($k)) ? $request->query($k) : null;
        $ledger = \App\Support\GrandLivre::client($client, $d('du'), $d('au'), $request->boolean('payes'));

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.grand-livre', ['societe' => \App\Models\Societe::current(), 'client' => $client, 'ledger' => $ledger,
            'from' => $d('du'), 'to' => $d('au'), 'hidePaid' => $request->boolean('payes')])
            ->stream('grand-livre-'.\Illuminate\Support\Str::slug($client->name).'-'.now()->format('Ymd').'.pdf');
    })->whereNumber('clientId')->name('dossier-clients.pdf');

    Route::get('soldes-fournisseurs', \App\Livewire\FournisseurReports\Index::class)->name('soldes-fournisseurs.index');
    Route::get('dossier-fournisseurs/{fournisseurId}', \App\Livewire\DossierFournisseurs\Show::class)->name('dossier-fournisseurs.show');
    // grand livre fournisseur, printable (2027-01-01)
    Route::get('dossier-fournisseurs/{fournisseurId}/pdf', function ($fournisseurId) {
        abort_unless(auth()->user()->hasPermission('dossier_fournisseur'), 403);
        $f = \App\Models\Fournisseur::findOrFail($fournisseurId);

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.grand-livre', ['societe' => \App\Models\Societe::current(), 'client' => $f, 'supplier' => true,
            'ledger' => \App\Support\GrandLivre::fournisseur($f), 'from' => null, 'to' => null, 'hidePaid' => false])
            ->stream('grand-livre-fournisseur-'.\Illuminate\Support\Str::slug($f->name).'-'.now()->format('Ymd').'.pdf');
    })->whereNumber('fournisseurId')->name('dossier-fournisseurs.pdf');

    Route::get('bons-de-chargement', \App\Livewire\BonsDeChargement\Index::class)->name('bons-de-chargement.index');
    // loading slips: print one or the ticked ones, one per page (2026-11-27)
    Route::get('bons-de-chargement/pdf-selection', function (\Illuminate\Http\Request $request) {
        abort_unless(auth()->user()->hasPermission('bons_chargement'), 403);
        $ids = collect(explode(',', (string) $request->query('ids')))->map(fn ($v) => (int) $v)->filter()->unique()->take(200);
        $bcs = \App\Models\BonDeChargement::with(['lignes', 'bonLivraison.client'])->whereIn('id', $ids)->orderBy('date')->orderBy('numero')->get();
        abort_if($bcs->isEmpty(), 404);

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.chargements', ['societe' => \App\Models\Societe::current(), 'bcs' => $bcs])
            ->stream('bons-de-chargement-'.now()->format('Y-m-d').'.pdf');
    })->name('bons-de-chargement.pdf-selection');
    // the loading slips of the period / search shown in the list, one per page (2026-12-10)
    Route::get('bons-de-chargement/pdf-periode', function (\Illuminate\Http\Request $request) {
        abort_unless(auth()->user()->hasPermission('bons_chargement') && \App\Models\Societe::current()->bons_chargement_enabled, 403);
        $bcs = \App\Support\SalesLists::chargements($request->only(['search', 'dateStart', 'dateEnd']))->reorder()->with(['lignes', 'bonLivraison.client'])->orderBy('date')->orderBy('numero')->limit(200)->get();
        abort_if($bcs->isEmpty(), 404);

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.chargements', ['societe' => \App\Models\Societe::current(), 'bcs' => $bcs])
            ->stream('bons-de-chargement-'.now()->format('Y-m-d').'.pdf');
    })->name('bons-de-chargement.pdf-periode');
    Route::get('bons-de-chargement/{id}/pdf', function ($id) {
        abort_unless(auth()->user()->hasPermission('bons_chargement'), 403);
        $bc = \App\Models\BonDeChargement::with(['lignes', 'bonLivraison.client'])->findOrFail($id);

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.chargements', ['societe' => \App\Models\Societe::current(), 'bcs' => collect([$bc])])
            ->download($bc->numero.'.pdf');
    })->name('bons-de-chargement.pdf');
    Route::get('bons-de-chargement/{id}', \App\Livewire\BonsDeChargement\Show::class)->name('bons-de-chargement.show');

    Route::get('rappels', \App\Livewire\Rappels\Index::class)->name('rappels.index');
    Route::get('documents-externes', \App\Livewire\DocumentsExternes\Index::class)->name('documents-externes.index');
    Route::get('corbeille', \App\Livewire\Corbeille\Index::class)->name('corbeille.index');
    Route::get('utilisateurs', \App\Livewire\Utilisateurs\Index::class)->name('utilisateurs.index');
    Route::get('utilisateurs/create', \App\Livewire\Utilisateurs\Form::class)->name('utilisateurs.create');
    Route::get('utilisateurs/{userId}/edit', \App\Livewire\Utilisateurs\Form::class)->name('utilisateurs.edit');
    Route::get('projets', \App\Livewire\Projects\Index::class)->name('projects.index');
    Route::get('inscriptions', \App\Livewire\Inscriptions\Index::class)->name('inscriptions.index');
    Route::get('prospects', \App\Livewire\Prospects\Index::class)->name('prospects.index');
    Route::get('cheques-formats', \App\Livewire\Cheques\Formats::class)->name('cheques.formats');

    Route::get('blog-admin', \App\Livewire\BlogAdmin\Index::class)->name('blog-admin.index');
    Route::get('blog-admin/create', \App\Livewire\BlogAdmin\Form::class)->name('blog-admin.create');
    Route::get('blog-admin/{postId}/edit', \App\Livewire\BlogAdmin\Form::class)->name('blog-admin.edit');
    Route::get('ma-societe', \App\Livewire\Societe\Edit::class)->name('societe.edit');
    // « Télécharger toutes mes données » (2026-12-08): the company admin only
    Route::get('ma-societe/mes-donnees', function (\Illuminate\Http\Request $request) {
        $user = auth()->user();
        abort_unless($user->project_id && $user->isAdmin() && ! $user->isDemo(), 403);
        // optional period (2026-12-21): ?du=Y-m-d&au=Y-m-d ; without it, everything
        $range = \App\Support\CompanyExport::range($request->query('du'), $request->query('au'));
        $parts = \App\Support\CompanyExport::parts($range['du'] ?? null, $range['au'] ?? null);
        $part = min(max((int) $request->query('partie', 1), 1), $parts);
        set_time_limit(600);
        $name = 'stokito-donnees-'.now()->format('Y-m-d').(isset($range['du']) ? '-du-'.$range['du'] : '').(isset($range['au']) ? '-au-'.$range['au'] : '').($parts > 1 ? '-partie-'.$part : '').'.zip';

        return response()->download((new \App\Support\CompanyExport($user, $range['du'] ?? null, $range['au'] ?? null))->zip($part), $name)->deleteFileAfterSend();
    })->middleware('throttle:30,10')->name('societe.export');
    Route::get('abonnement', \App\Livewire\Abonnement\Index::class)->name('abonnement');
    Route::get('abonnement/payer', \App\Livewire\Abonnement\Checkout::class)->name('abonnement.checkout');

    Route::get('statistiques', function () {
        abort_unless(auth()->user()->hasPermission('statistiques'), 403);

        $comptes = \App\Models\TresorerieCompte::all();

        $factures = \App\Models\Facture::whereIn('status', ['envoyee', 'partiellement_payee', 'en_retard'])->get();

        $topClients = \App\Models\Client::all()->map(function ($client) {
            $client->solde_calcule = $client->solde();

            return $client;
        })->sortByDesc('solde_calcule')->take(5)->values();

        // invoices + till lines (2026-11-25); invoices made for a till ticket are skipped (the ticket is counted)
        $topProduits = \App\Models\FactureItem::selectRaw('product_id, SUM(quantity) as qte_vendue')->whereNotNull('product_id')
            ->whereIn('facture_id', \App\Models\Facture::horsCaisse()->nonRemplacees()->select('id'))
            ->groupBy('product_id')->get()
            ->concat(\App\Models\CaisseTicketLigne::selectRaw('product_id, SUM(quantity) as qte_vendue')->whereNotNull('product_id')
                ->whereIn('ticket_id', \App\Models\CaisseTicket::select('id'))->groupBy('product_id')->get())
            ->groupBy('product_id')->map(fn ($g, $pid) => (float) $g->sum('qte_vendue'))->sortDesc()->take(5);
        $noms = Product::whereIn('id', $topProduits->keys())->pluck('name', 'id');
        $topProduits = $topProduits->map(fn ($q, $pid) => (object) ['name' => $noms[$pid] ?? '-', 'qte_vendue' => $q])->values();

        return view('statistiques', [
            'caEncaisse' => (float) \App\Models\ReglementClient::sum('montant') + (float) \App\Models\CaissePaiement::whereIn('ticket_id', \App\Models\CaisseTicket::select('id'))->sum('montant'),
            'caCaisse' => (float) \App\Models\CaissePaiement::whereIn('ticket_id', \App\Models\CaisseTicket::select('id'))->sum('montant'),
            'creancesEnCours' => $factures->sum(fn ($f) => $f->resteAPayer()),
            // purchases = orders not invoiced + purchase invoices (an invoiced order is counted once, through its invoice) (2026-11-28)
            'totalAchats' => (float) \App\Models\CommandeFournisseur::whereNull('facture_achat_id')->sum('total') + (float) \App\Models\FactureAchat::sum('total_ttc'),
            'soldeTresorerie' => $comptes->sum(fn ($c) => $c->currentBalance()),
            'topClients' => $topClients,
            'topProduits' => $topProduits,
            'chequesEnRetard' => \App\Models\ChequeEffetFournisseur::with('fournisseur')
                ->where('status', 'en_attente')
                ->where('date_echeance', '<', now())
                ->get(),
        ]);
    })->name('statistiques.index');
});

require __DIR__.'/auth.php';
