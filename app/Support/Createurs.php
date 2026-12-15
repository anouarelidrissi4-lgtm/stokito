<?php

namespace App\Support;

use App\Models\User;

/** « Créé par » on documents: only the admin of a company with several users sees it (2026-12-14). */
class Createurs
{
    /** documents that remember the user who created them (column created_by, 2026-12-14) */
    public const TABLES = ['devis', 'bon_livraisons', 'factures', 'commandes_clients', 'commande_fournisseurs', 'factures_achat',
        'reglements_clients', 'avoirs_clients', 'bons_de_chargement', 'bons_retour', 'avoirs_fournisseurs', 'reglements_fournisseurs', 'depenses'];

    private static array $noms = [];

    private static array $plusieurs = [];

    /** forget what was loaded (tests reuse project ids) */
    public static function oublier(): void
    {
        self::$noms = self::$plusieurs = [];
    }

    /** the users to pick in the « Utilisateur » filter: only for the admin of a company with several users */
    public static function utilisateurs(): array
    {
        $me = auth()->user();
        if (! $me || ! $me->project_id || ! $me->isAdmin()) {
            return [];
        }
        $users = User::where('project_id', $me->project_id)->orderBy('name')->get(['id', 'name']);

        return $users->count() > 1 ? $users->map(fn ($u) => ['id' => $u->id, 'name' => $u->name])->all() : [];
    }

    /** the name of the user who created a document, or null when it must not be shown */
    public static function nom($doc): ?string
    {
        $me = auth()->user();
        if (! $me || ! $me->project_id || ! $me->isAdmin() || ! $doc->created_by) {
            return null;
        }
        $p = $me->project_id;
        self::$plusieurs[$p] ??= User::where('project_id', $p)->count() > 1;
        if (! self::$plusieurs[$p]) {
            return null;
        }
        self::$noms[$p] ??= User::where('project_id', $p)->pluck('name', 'id')->all();

        return self::$noms[$p][$doc->created_by] ?? null;
    }
}
