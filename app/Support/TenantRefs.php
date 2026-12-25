<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

/**
 * A record of one company may only point to records of the same company (2026-12-25).
 * The global scopes already stop a company from reading another's data; this stops it from saving its own
 * document with another company's client, product, account... id (typed by hand in the browser request),
 * which would then block the real owner from deleting that record.
 * One check for every model and every form: add a new « xxx_id » column to TABLES when it links two
 * company tables.
 */
class TenantRefs
{
    public const TABLES = [
        'client_id' => 'clients',
        'fournisseur_id' => 'fournisseurs',
        'product_id' => 'products',
        'category_id' => 'categories',
        'brand_id' => 'brands',
        'magasin_id' => 'magasins',
        'from_magasin_id' => 'magasins',
        'to_magasin_id' => 'magasins',
        'tresorerie_compte_id' => 'tresorerie_comptes',
        'devis_id' => 'devis',
        'facture_id' => 'factures',
        'acompte_facture_id' => 'factures',
        'remplace_facture_id' => 'factures',
        'bon_livraison_id' => 'bon_livraisons',
        'bon_de_chargement_id' => 'bons_de_chargement',
        'bon_retour_id' => 'bons_retour',
        'commande_client_id' => 'commandes_clients',
        'commande_fournisseur_id' => 'commande_fournisseurs',
        'facture_achat_id' => 'factures_achat',
        'reglement_fournisseur_id' => 'reglements_fournisseurs',
        'caisse_ticket_id' => 'caisse_tickets',
        'annule_ticket_id' => 'caisse_tickets',
        'ticket_id' => 'caisse_tickets',
        'inventaire_id' => 'inventaires',
        'transfert_id' => 'transferts',
        'chantier_id' => 'chantiers',
        'employe_id' => 'employes',
        'paie_id' => 'employe_paies',
        'depense_id' => 'depenses',
        'depense_recurrente_id' => 'depenses_recurrentes',
    ];

    public const MESSAGE = 'Cet élément n’appartient pas à votre société.';

    public static function register(): void
    {
        Event::listen('eloquent.saving: *', function (string $event, array $data) {
            self::check($data[0]);
        });
    }

    /** Only the links being written are checked; a row that does not exist at all is left to the database. */
    public static function check(Model $model): void
    {
        $links = array_intersect_key($model->getDirty(), self::TABLES);
        if (! $links) {
            return;
        }
        $user = auth()->user();
        // the owner is the record's company; line rows have none: then the company of whoever is saving
        $project = $model->getAttribute('project_id') ?? $user?->project_id;
        if (! $project) {
            return;
        }
        $demo = (bool) ($model->getAttribute('is_demo') ?? $user?->is_demo);

        foreach ($links as $column => $id) {
            if ($id === null || $id === '') {
                continue;
            }
            $target = DB::table(self::TABLES[$column])->where('id', $id)->first(['project_id', 'is_demo']);
            abort_if($target && ((int) $target->project_id !== (int) $project || (bool) $target->is_demo !== $demo), 403, self::MESSAGE);
        }
    }
}
