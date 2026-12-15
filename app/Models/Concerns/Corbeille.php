<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\SoftDeletes;

/** A deleted sales document goes to the trash (deleted_at + who deleted it); only an admin brings it back (2026-12-14). */
trait Corbeille
{
    use SoftDeletes;

    /** line table => [its column, the document table it belongs to] */
    private const LIGNES = ['facture_items' => ['facture_id', 'factures'], 'bon_livraison_items' => ['bon_livraison_id', 'bon_livraisons'],
        'devis_items' => ['devis_id', 'devis'], 'commande_client_items' => ['commande_client_id', 'commandes_clients'],
        'commande_fournisseur_items' => ['commande_fournisseur_id', 'commande_fournisseurs'], 'facture_achat_items' => ['facture_achat_id', 'factures_achat']];

    /** @var array<string, array<int, array{0: string, 1: string}>> parent table => [[child table, child column]] that refuse the deletion */
    private static array $restreints = [];

    protected static function bootCorbeille(): void
    {
        // The row stays in the table now, so the database no longer refuses a deletion that another document still depends on:
        // keep that protection (same message through Tenant::tryDelete) (2026-12-14)
        static::deleting(function ($model) {
            if ($model->isForceDeleting()) {
                return;
            }
            foreach (self::fkRestreintes($model->getTable()) as [$table, $colonne]) {
                $q = \Illuminate\Support\Facades\DB::table($table)->where($colonne, $model->getKey());
                if (\Illuminate\Support\Facades\Schema::hasColumn($table, 'deleted_at')) {
                    $q->whereNull('deleted_at');
                }
                // the lines of a document that is itself in the trash do not hold anything back
                if ($proprio = self::LIGNES[$table] ?? null) {
                    $q->whereNotExists(fn ($s) => $s->from($proprio[1])->whereColumn($proprio[1].'.id', $table.'.'.$proprio[0])->whereNotNull($proprio[1].'.deleted_at'));
                }
                if ($q->exists()) {
                    $e = new \PDOException('Cannot delete: a row in '.$table.' still refers to it');
                    $e->errorInfo = ['23000', 1451, $e->getMessage()];

                    throw new \Illuminate\Database\QueryException(config('database.default'), 'delete '.$model->getTable(), [], $e);
                }
            }
        });
        static::deleted(function ($model) {
            if (! $model->isForceDeleting() && ($uid = auth()->id())) {
                $model->newQueryWithoutScopes()->whereKey($model->getKey())->update(['deleted_by' => $uid]);
            }
        });
        static::restored(fn ($model) => $model->newQueryWithoutScopes()->whereKey($model->getKey())->update(['deleted_by' => null]));
    }

    private static function fkRestreintes(string $parent): array
    {
        if (isset(self::$restreints[$parent])) {
            return self::$restreints[$parent];
        }
        $db = \Illuminate\Support\Facades\DB::connection();
        $out = [];
        if ($db->getDriverName() === 'sqlite') {
            foreach ($db->select("select name from sqlite_master where type = 'table'") as $t) {
                foreach ($db->select('pragma foreign_key_list("'.$t->name.'")') as $fk) {
                    if ($fk->table === $parent && ! in_array(strtoupper((string) $fk->on_delete), ['CASCADE', 'SET NULL'], true)) {
                        $out[] = [$t->name, $fk->from];
                    }
                }
            }
        } else {
            $rows = $db->select('select k.TABLE_NAME as t, k.COLUMN_NAME as c, r.DELETE_RULE as rule from information_schema.KEY_COLUMN_USAGE k
                join information_schema.REFERENTIAL_CONSTRAINTS r on r.CONSTRAINT_NAME = k.CONSTRAINT_NAME and r.CONSTRAINT_SCHEMA = k.CONSTRAINT_SCHEMA
                where k.REFERENCED_TABLE_NAME = ? and k.TABLE_SCHEMA = database()', [$parent]);
            foreach ($rows as $r) {
                if (! in_array(strtoupper((string) $r->rule), ['CASCADE', 'SET NULL'], true)) {
                    $out[] = [$r->t, $r->c];
                }
            }
        }

        return self::$restreints[$parent] = $out;
    }
}
