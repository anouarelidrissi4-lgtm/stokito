<?php

namespace App\Support;

use App\Models\Societe;
use App\Models\User;

/**
 * Canonical catalog of the customizable sidebar links + the default
 * section layout. The "Menu lateral" editor on the Societe page lets the
 * admin override label/order/section per item (and add/reorder/rename/
 * delete sections) without ever being able to point a link anywhere other
 * than one of these real, permission-gated routes.
 *
 * Superadmin-only links (Projets, Blog) and the "Profil" footer link are
 * intentionally NOT part of this catalog - they are platform-level, not
 * tenant-level, and stay hardcoded in the navigation view.
 */
class MenuItems
{
    public const DEFAULT_SECTIONS = [
        'tableau_de_bord' => ['label' => 'Tableau de bord', 'icon' => '🏠', 'order' => 10],
        'catalogue' => ['label' => 'Catalogue', 'icon' => '📦', 'order' => 20],
        'ventes' => ['label' => 'Ventes', 'icon' => '👥', 'order' => 30],
        'achats' => ['label' => 'Achats', 'icon' => '🚚', 'order' => 40],
        'caisse' => ['label' => 'Caisse', 'icon' => '🧾', 'order' => 45],
        'tresorerie' => ['label' => 'Tresorerie', 'icon' => '💰', 'order' => 50],
        'personnel' => ['label' => 'Personnel', 'icon' => '👷', 'order' => 55],
        'administration' => ['label' => 'Administration', 'icon' => '⚙️', 'order' => 60],
    ];

    /**
     * key => [label, route, active (routeIs pattern, null = never highlighted),
     * permission (null = always visible once authed), module (Societe boolean
     * column that must also be true), admin_override (isAdmin() also grants
     * access regardless of permission), section, order]
     */
    public const ALL = [
        'dashboard' => ['label' => 'Dashboard', 'route' => 'dashboard', 'active' => 'dashboard', 'permission' => 'dashboard', 'module' => null, 'admin_override' => false, 'section' => 'tableau_de_bord', 'order' => 10],

        'copilot' => ['label' => 'Copilot IA', 'route' => 'copilot', 'active' => 'copilot', 'permission' => 'copilot', 'module' => null, 'admin_override' => false, 'section' => 'tableau_de_bord', 'order' => 20],
        'scanner.facture' => ['label' => 'Scanner IA', 'route' => 'scanner.facture', 'active' => 'scanner.facture', 'permission' => 'gestion_commandes_fournisseurs', 'module' => null, 'admin_override' => false, 'section' => 'tableau_de_bord', 'order' => 30],

        'products.index' => ['label' => 'Produits', 'route' => 'products.index', 'active' => 'products.index', 'permission' => 'produits_consulter', 'module' => null, 'admin_override' => false, 'section' => 'catalogue', 'order' => 10],
        'products.labels' => ['label' => 'Étiquettes code barre', 'route' => 'products.labels', 'active' => 'products.labels', 'permission' => 'produits_consulter', 'module' => null, 'admin_override' => false, 'section' => 'catalogue', 'order' => 12],
        'categories.index' => ['label' => 'Categories', 'route' => 'categories.index', 'active' => 'categories.index', 'permission' => 'gestion_categories', 'module' => null, 'admin_override' => false, 'section' => 'catalogue', 'order' => 20],
        'brands.index' => ['label' => 'Marques', 'route' => 'brands.index', 'active' => 'brands.index', 'permission' => 'gestion_marques', 'module' => null, 'admin_override' => false, 'section' => 'catalogue', 'order' => 30],

        'transferts.index' => ['label' => 'Transferts de stock', 'route' => 'transferts.index', 'active' => 'transferts.*', 'permission' => 'inventaire', 'module' => null, 'admin_override' => false, 'section' => 'catalogue', 'order' => 41],
        'magasins.index' => ['label' => 'Magasins', 'route' => 'magasins.index', 'active' => 'magasins.*', 'permission' => 'gestion_societe', 'module' => null, 'admin_override' => true, 'section' => 'administration', 'order' => 45],
        'inventaire.index' => ['label' => 'Inventaire', 'route' => 'inventaire.index', 'active' => 'inventaire.*', 'permission' => 'inventaire', 'module' => null, 'admin_override' => false, 'section' => 'catalogue', 'order' => 40],

        // Caisse has its own section since 2026-11-25 (was the first row of Ventes)
        'caisse.pos' => ['label' => 'Vente au comptoir', 'route' => 'caisse.pos', 'active' => 'caisse.pos', 'permission' => 'caisse', 'module' => 'caisse_enabled', 'admin_override' => false, 'section' => 'caisse', 'order' => 10],
        'caisse.tickets' => ['label' => 'Tickets', 'route' => 'caisse.tickets', 'active' => 'caisse.tickets', 'permission' => 'caisse', 'module' => 'caisse_enabled', 'admin_override' => false, 'section' => 'caisse', 'order' => 20],
        'caisse.clotures' => ['label' => 'Clôtures (Z)', 'route' => 'caisse.clotures', 'active' => 'caisse.clotures', 'permission' => 'caisse_cloturer', 'module' => 'caisse_enabled', 'admin_override' => false, 'section' => 'caisse', 'order' => 30],
        'clients.index' => ['label' => 'Clients', 'route' => 'clients.index', 'active' => 'clients.index', 'permission' => 'gestion_clients', 'module' => null, 'admin_override' => false, 'section' => 'ventes', 'order' => 10],
        'devis.index' => ['label' => 'Liste des devis', 'route' => 'devis.index', 'active' => ['devis.index', 'devis.edit'], 'permission' => 'devis_consulter', 'module' => null, 'admin_override' => false, 'section' => 'ventes', 'order' => 30],
        'devis.create' => ['label' => 'Ajouter un devis', 'route' => 'devis.create', 'active' => 'devis.create', 'permission' => 'devis_creer', 'module' => null, 'admin_override' => false, 'section' => 'ventes', 'order' => 20],
        'commandes-clients.create' => ['label' => 'Ajouter une commande client', 'route' => 'commandes-clients.create', 'active' => 'commandes-clients.create', 'permission' => 'bl_creer', 'module' => null, 'admin_override' => false, 'section' => 'ventes', 'order' => 34, 'masque' => true],
        'commandes-clients.index' => ['label' => 'Liste des commandes clients', 'route' => 'commandes-clients.index', 'active' => ['commandes-clients.index', 'commandes-clients.edit'], 'permission' => 'bl_consulter', 'module' => null, 'admin_override' => false, 'section' => 'ventes', 'order' => 35, 'masque' => true],
        'retours-clients.index' => ['label' => 'Bons de retour', 'route' => 'retours-clients.index', 'active' => 'retours-clients.*', 'permission' => 'bl_consulter', 'module' => null, 'admin_override' => false, 'section' => 'ventes', 'order' => 55, 'masque' => true],
        'bon-livraisons.index' => ['label' => 'Liste des bons de livraison', 'route' => 'bon-livraisons.index', 'active' => ['bon-livraisons.index', 'bon-livraisons.edit'], 'permission' => 'bl_consulter', 'module' => null, 'admin_override' => false, 'section' => 'ventes', 'order' => 50],
        'bon-livraisons.create' => ['label' => 'Ajouter un bon de livraison', 'route' => 'bon-livraisons.create', 'active' => 'bon-livraisons.create', 'permission' => 'bl_creer', 'module' => null, 'admin_override' => false, 'section' => 'ventes', 'order' => 40],
        'factures.index' => ['label' => 'Liste des factures', 'route' => 'factures.index', 'active' => ['factures.index', 'factures.edit'], 'permission' => 'factures_consulter', 'module' => null, 'admin_override' => false, 'section' => 'ventes', 'order' => 61],
        'factures.create' => ['label' => 'Ajouter une facture', 'route' => 'factures.create', 'active' => 'factures.create', 'permission' => 'factures_consulter', 'module' => null, 'admin_override' => false, 'section' => 'ventes', 'order' => 60],
        'bons-de-chargement.index' => ['label' => 'Bons de Chargement', 'route' => 'bons-de-chargement.index', 'active' => 'bons-de-chargement.*', 'permission' => 'bons_chargement', 'module' => 'bons_chargement_enabled', 'admin_override' => false, 'section' => 'ventes', 'order' => 70],
        'reglements-clients.index' => ['label' => 'Reglements Clients', 'route' => 'reglements-clients.index', 'active' => 'reglements-clients.*', 'permission' => 'gestion_reglements_clients', 'module' => null, 'admin_override' => false, 'section' => 'ventes', 'order' => 80],
        'avoirs-clients.create' => ['label' => 'Ajouter un avoir', 'route' => 'avoirs-clients.create', 'active' => 'avoirs-clients.create', 'permission' => 'gestion_avoirs_clients', 'module' => null, 'admin_override' => false, 'section' => 'ventes', 'order' => 89],
        'avoirs-clients.index' => ['label' => 'Liste des avoirs', 'route' => 'avoirs-clients.index', 'active' => 'avoirs-clients.index', 'permission' => 'gestion_avoirs_clients', 'module' => null, 'admin_override' => false, 'section' => 'ventes', 'order' => 90],
        'soldes-clients.index' => ['label' => 'Soldes Clients', 'route' => 'soldes-clients.index', 'active' => 'soldes-clients.index', 'permission' => 'soldes_clients', 'module' => null, 'admin_override' => false, 'section' => 'ventes', 'order' => 100],
        'dossier-clients.index' => ['label' => 'Dossier clients', 'route' => 'dossier-clients.index', 'active' => 'dossier-clients.*', 'permission' => 'dossier_client', 'module' => null, 'admin_override' => false, 'section' => 'ventes', 'order' => 105],
        'plafonds-clients.index' => ['label' => 'Plafonds Clients', 'route' => 'plafonds-clients.index', 'active' => 'plafonds-clients.index', 'permission' => 'plafonds_clients', 'module' => null, 'admin_override' => false, 'section' => 'ventes', 'order' => 110],

        'fournisseurs.index' => ['label' => 'Fournisseurs', 'route' => 'fournisseurs.index', 'active' => 'fournisseurs.index', 'permission' => 'gestion_fournisseurs', 'module' => null, 'admin_override' => false, 'section' => 'achats', 'order' => 10],
        'commande-fournisseurs.index' => ['label' => 'Liste des bons de commande', 'route' => 'commande-fournisseurs.index', 'active' => ['commande-fournisseurs.index', 'commande-fournisseurs.edit'], 'permission' => 'gestion_commandes_fournisseurs', 'module' => null, 'admin_override' => false, 'section' => 'achats', 'order' => 30],
        'commande-fournisseurs.create' => ['label' => 'Ajouter un bon de commande', 'route' => 'commande-fournisseurs.create', 'active' => 'commande-fournisseurs.create', 'permission' => 'gestion_commandes_fournisseurs', 'module' => null, 'admin_override' => false, 'section' => 'achats', 'order' => 20],
        'bl-achats.create' => ['label' => 'Ajouter un bon de livraison fournisseur', 'route' => 'bl-achats.create', 'active' => 'bl-achats.create', 'permission' => 'gestion_commandes_fournisseurs', 'module' => null, 'admin_override' => false, 'section' => 'achats', 'order' => 31],
        'bl-achats.index' => ['label' => 'Liste des bons de livraison fournisseur', 'route' => 'bl-achats.index', 'active' => ['bl-achats.index', 'bl-achats.edit'], 'permission' => 'gestion_commandes_fournisseurs', 'module' => null, 'admin_override' => false, 'section' => 'achats', 'order' => 31],
        'factures-achat.create' => ['label' => 'Ajouter une facture d’achat', 'route' => 'factures-achat.create', 'active' => 'factures-achat.create', 'permission' => 'gestion_commandes_fournisseurs', 'module' => null, 'admin_override' => false, 'section' => 'achats', 'order' => 32],
        'factures-achat.index' => ['label' => 'Liste des factures d’achat', 'route' => 'factures-achat.index', 'active' => ['factures-achat.index', 'factures-achat.edit'], 'permission' => 'gestion_commandes_fournisseurs', 'module' => null, 'admin_override' => false, 'section' => 'achats', 'order' => 34],
        'reglements-fournisseurs.index' => ['label' => 'Reglements Fournisseurs', 'route' => 'reglements-fournisseurs.index', 'active' => 'reglements-fournisseurs.*', 'permission' => 'gestion_reglements_fournisseurs', 'module' => null, 'admin_override' => false, 'section' => 'achats', 'order' => 40],
        'avoirs-fournisseurs.create' => ['label' => 'Ajouter un avoir', 'route' => 'avoirs-fournisseurs.create', 'active' => 'avoirs-fournisseurs.create', 'permission' => 'gestion_avoirs_fournisseurs', 'module' => null, 'admin_override' => false, 'section' => 'achats', 'order' => 49],
        'avoirs-fournisseurs.index' => ['label' => 'Liste des avoirs', 'route' => 'avoirs-fournisseurs.index', 'active' => 'avoirs-fournisseurs.index', 'permission' => 'gestion_avoirs_fournisseurs', 'module' => null, 'admin_override' => false, 'section' => 'achats', 'order' => 50],
        'soldes-fournisseurs.index' => ['label' => 'Soldes Fournisseurs', 'route' => 'soldes-fournisseurs.index', 'active' => 'soldes-fournisseurs.index', 'permission' => 'soldes_fournisseurs', 'module' => null, 'admin_override' => false, 'section' => 'achats', 'order' => 60],

        'equipe.index' => ['label' => 'Équipe terrain', 'route' => 'equipe.index', 'active' => 'equipe.*', 'permission' => 'gestion_societe', 'module' => null, 'admin_override' => true, 'section' => 'ventes', 'order' => 4],
        'chantiers.index' => ['label' => 'Chantiers', 'route' => 'chantiers.index', 'active' => 'chantiers.*', 'permission' => 'chantiers', 'module' => null, 'admin_override' => false, 'section' => 'ventes', 'order' => 5, 'masque' => true],
        'depenses.index' => ['label' => 'Dépenses', 'route' => 'depenses.index', 'active' => 'depenses.index', 'permission' => 'depenses', 'module' => null, 'admin_override' => false, 'section' => 'tresorerie', 'order' => 5],

        'depenses.recurrentes' => ['label' => 'Dépenses récurrentes', 'route' => 'depenses.recurrentes', 'active' => 'depenses.recurrentes*', 'permission' => 'depenses', 'module' => null, 'admin_override' => false, 'section' => 'tresorerie', 'order' => 6],
        'tresorerie.comptes-bancaires' => ['label' => 'Comptes Bancaires', 'route' => 'tresorerie.comptes-bancaires', 'active' => 'tresorerie.comptes-bancaires', 'permission' => 'gestion_comptes_bancaires', 'module' => null, 'admin_override' => false, 'section' => 'tresorerie', 'order' => 10],
        'tresorerie.porte-feuilles' => ['label' => 'Porte-Feuilles', 'route' => 'tresorerie.porte-feuilles', 'active' => 'tresorerie.porte-feuilles', 'permission' => 'porte_feuilles', 'module' => null, 'admin_override' => false, 'section' => 'tresorerie', 'order' => 20],
        'cheques.ecrire' => ['label' => 'Écrire un chèque', 'route' => 'cheques.ecrire', 'active' => 'cheques.ecrire', 'permission' => null, 'module' => null, 'admin_override' => false, 'section' => 'tresorerie', 'order' => 28],
        'cheques-clients.index' => ['label' => 'Chèques / Effets Clients', 'route' => 'cheques-clients.index', 'active' => 'cheques-clients.*', 'permission' => 'gestion_reglements_clients', 'module' => null, 'admin_override' => false, 'section' => 'tresorerie', 'order' => 29],
        'cheques-fournisseurs.index' => ['label' => 'Cheques / Effets Fournisseurs', 'route' => 'cheques-fournisseurs.index', 'active' => 'cheques-fournisseurs.*', 'permission' => null, 'module' => null, 'admin_override' => false, 'section' => 'tresorerie', 'order' => 30],
        'traites.index' => ['label' => 'Traites', 'route' => 'traites.index', 'active' => 'traites.*', 'permission' => 'gestion_reglements_clients', 'module' => null, 'admin_override' => false, 'section' => 'tresorerie', 'order' => 31],
        'tresorerie.mouvements-bancaires' => ['label' => 'Mouvements Bancaires', 'route' => 'tresorerie.mouvements-bancaires', 'active' => 'tresorerie.mouvements-bancaires', 'permission' => 'mouvements_bancaires', 'module' => null, 'admin_override' => false, 'section' => 'tresorerie', 'order' => 40],

        'personnel.index' => ['label' => 'Employés', 'route' => 'personnel.index', 'active' => ['personnel.index', 'personnel.show'], 'permission' => 'personnel', 'module' => null, 'admin_override' => false, 'section' => 'personnel', 'order' => 10],
        'personnel.pointage' => ['label' => 'Pointage', 'route' => 'personnel.pointage', 'active' => 'personnel.pointage', 'permission' => 'personnel', 'module' => null, 'admin_override' => false, 'section' => 'personnel', 'order' => 20],
        'statistiques.index' => ['label' => 'Statistiques', 'route' => 'statistiques.index', 'active' => 'statistiques.index', 'permission' => 'statistiques', 'module' => null, 'admin_override' => false, 'section' => 'administration', 'order' => 10],
        'documents-externes.index' => ['label' => 'Documents externes', 'route' => 'documents-externes.index', 'active' => 'documents-externes.index', 'permission' => 'documents_externes', 'module' => null, 'admin_override' => false, 'section' => 'administration', 'order' => 20],
        'rappels.index' => ['label' => 'Rappels', 'route' => 'rappels.index', 'active' => 'rappels.index', 'permission' => 'rappels', 'module' => null, 'admin_override' => false, 'section' => 'administration', 'order' => 30],
        'corbeille.index' => ['label' => 'Corbeille', 'route' => 'corbeille.index', 'active' => 'corbeille.index', 'permission' => 'corbeille', 'module' => null, 'admin_override' => true, 'section' => 'administration', 'order' => 45],
        'utilisateurs.index' => ['label' => 'Utilisateurs', 'route' => 'utilisateurs.index', 'active' => 'utilisateurs.index', 'permission' => 'gestion_utilisateurs', 'module' => null, 'admin_override' => true, 'section' => 'administration', 'order' => 40],
        'societe.edit' => ['label' => 'Ma Societe', 'route' => 'societe.edit', 'active' => 'societe.edit', 'permission' => 'gestion_societe', 'module' => null, 'admin_override' => true, 'emphasis' => true, 'section' => 'administration', 'order' => 50],
    ];

    /**
     * Merge the catalog defaults with the tenant's stored overrides
     * (Societe::menu_config) into the final structure to render, already
     * ordered. Permission/module visibility is NOT applied here - the
     * caller still filters per-item with the current user.
     *
     * An item whose resolved section is '' (empty string) is a "lien sans
     * section": the admin explicitly pulled it out of any section via the
     * Menu lateral editor, so it renders as a plain top-level link with no
     * section header above it.
     *
     * @param  array|null  $config  Societe::menu_config, shape:
     *     ['sections' => [key => ['label'=>.., 'order'=>.., 'icon'=>..]],
     *      'items' => [key => ['label'=>.., 'section'=>.., 'order'=>..]]]
     * @return array{unsectioned: array, sections: array<string, array{key:string, label:string, icon:string, order:int, items:array}>}
     */
    public static function resolve(?array $config): array
    {
        $sectionOverrides = $config['sections'] ?? [];
        $itemOverrides = $config['items'] ?? [];

        $sections = [];
        foreach (self::DEFAULT_SECTIONS as $key => $section) {
            $sections[$key] = array_merge($section, $sectionOverrides[$key] ?? []);
        }
        // Custom sections the admin added that aren't in the defaults.
        foreach ($sectionOverrides as $key => $section) {
            if (! isset($sections[$key])) {
                $sections[$key] = array_merge(['label' => $key, 'icon' => '📎', 'order' => 999], $section);
            }
        }

        foreach ($sections as $key => &$section) {
            $section['key'] = $key;
            $section['items'] = [];
        }
        unset($section);

        $unsectioned = [];

        foreach (self::ALL as $key => $item) {
            if ($key === 'equipe.index' && ! Prevente::enabled()) {
                continue;   // module switched on per company by the superadmin (2026-12-26)
            }
            $override = $itemOverrides[$key] ?? [];
            $resolved = array_merge($item, $override);
            $resolved['key'] = $key;
            $sectionKey = $resolved['section'];

            if ($sectionKey === '' || $sectionKey === null) {
                $unsectioned[] = $resolved;

                continue;
            }

            if (! isset($sections[$sectionKey])) {
                // The item was moved to a section that no longer exists - fall back.
                $sectionKey = $item['section'];
            }

            $sections[$sectionKey]['items'][] = $resolved;
        }

        usort($unsectioned, fn ($a, $b) => $a['order'] <=> $b['order']);

        $sections = collect($sections)->sortBy('order')->all();
        foreach ($sections as &$section) {
            usort($section['items'], fn ($a, $b) => $a['order'] <=> $b['order']);
        }
        unset($section);

        return ['unsectioned' => $unsectioned, 'sections' => $sections];
    }

    /**
     * Whether the given item (as returned inside resolve()'s items arrays)
     * should be shown to this user, matching the exact gating logic that
     * used to be hardcoded per-link in navigation.blade.php.
     */
    public static function visibleFor(array $item, User $user, Societe $societe): bool
    {
        // the demo shows nothing of the AI nor the cheque writing (2026-12-08)
        if ($user->isDemo() && in_array($item['route'], ['copilot', 'scanner.facture', 'cheques.ecrire'], true)) {
            return false;
        }

        if ($item['route'] === 'equipe.index' && ! $user->isAdmin()) {
            return false;
        }

        // hidden from the sidebar (2026-12-10): Bons de retour is reached from the delivery note (« Retour de marchandise »)
        if (! empty($item['masque'])) {
            return false;
        }

        $allowed = $item['admin_override'] && $user->isAdmin();

        if (! $allowed) {
            $allowed = $item['permission'] === null || $user->hasPermission($item['permission']);
        }

        if ($allowed && $item['module'] && ! $societe->{$item['module']}) {
            $allowed = false;
        }

        return $allowed;
    }
}
