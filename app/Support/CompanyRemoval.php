<?php

namespace App\Support;

use App\Models\Project;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

/**
 * Deleting a client company for good (2026-12-05, superadmin only). Every row is written to a backup file first;
 * « php artisan company:restore <file> » puts it back. Uploaded files stay on disk. Online payments are kept
 * (the platform's own accounts). A company with till records cannot be deleted: the database refuses (triggers).
 */
class CompanyRemoval
{
    /** deletion order (a restore inserts in the reverse order); true = rows carry project_id, else [column, parent] */
    public const TABLES = [
        'bon_chargement_items' => ['bon_de_chargement_id', 'bons_de_chargement'],
        'bon_chargement_lignes' => ['bon_de_chargement_id', 'bons_de_chargement'],
        'bon_livraison_items' => ['bon_livraison_id', 'bon_livraisons'],
        'bon_retour_items' => ['bon_retour_id', 'bons_retour'],
        'commande_client_items' => ['commande_client_id', 'commandes_clients'],
        'commande_fournisseur_items' => ['commande_fournisseur_id', 'commande_fournisseurs'],
        'devis_items' => ['devis_id', 'devis'],
        'facture_achat_items' => ['facture_achat_id', 'factures_achat'],
        'facture_items' => ['facture_id', 'factures'],
        'inventaire_items' => ['inventaire_id', 'inventaires'],
        'transfert_items' => ['transfert_id', 'transferts'],
        'documents_externes' => true,
        'rappels' => true,
        'ai_scans' => true,
        'avoirs_clients' => true,
        'avoirs_fournisseurs' => true,
        'bons_retour' => true,
        'commandes_clients' => true,
        'bons_de_chargement' => true,
        'reglements_clients' => true,
        'client_operations' => true,
        'cheques_effets_fournisseurs' => true,
        'cheque_modeles' => true,
        'reglements_fournisseurs' => true,
        'fournisseur_operations' => true,
        'mouvements_bancaires' => true,
        'employe_avances' => true,
        'employe_credits' => true,
        'employe_presences' => true,
        'employe_paies' => true,
        'depenses' => true,
        'chantiers' => true,
        'chantier_sorties' => true,
        'depenses_recurrentes' => true,
        'employes' => true,
        'transferts' => true,
        'stock_movements' => true,
        'inventaire_brouillons' => true,
        'inventaires' => true,
        'factures' => true,
        'bon_livraisons' => true,
        'devis' => true,
        'commande_fournisseurs' => true,
        'factures_achat' => true,
        'caisse_attentes' => true,
        'product_stocks' => true,
        'products' => true,
        'categories' => true,
        'brands' => true,
        'fournisseurs' => true,
        'clients' => true,
        'tresorerie_comptes' => true,
        'magasins' => true,
        'societe' => true,
        'users' => true,
    ];

    /** protected till records: a company that has any is never deleted */
    public const FISCAL = ['caisse_tickets', 'caisse_ticket_lignes', 'caisse_paiements', 'caisse_clotures', 'caisse_journal'];

    public const KEPT = ['subscription_payments'];

    public static function refusal(Project $p): ?string
    {
        if (DB::table('users')->where('project_id', $p->id)->where('is_superadmin', true)->exists()) {
            return 'C’est la société de votre compte superadmin : elle ne peut pas être supprimée.';
        }
        if ($p->name === 'Demo' || DB::table('users')->where('project_id', $p->id)->where('is_demo', true)->exists()) {
            return 'C’est un compte de démonstration : il ne peut pas être supprimé.';
        }
        foreach (['caisse_tickets', 'caisse_clotures', 'caisse_journal'] as $table) {
            if (DB::table($table)->where('project_id', $p->id)->exists()) {
                return 'Cette société a utilisé la caisse. La loi impose de garder ces enregistrements : désactivez son compte au lieu de la supprimer.';
            }
        }

        return null;
    }

    protected static function rows(string $table, true|array $link, int $projectId)
    {
        $q = DB::table($table);

        return $link === true
            ? $q->where('project_id', $projectId)
            : $q->whereIn($link[0], DB::table($link[1])->where('project_id', $projectId)->select('id'));
    }

    /** @return string path of the backup file */
    public static function delete(Project $p): string
    {
        if ($why = self::refusal($p)) {
            throw new RuntimeException($why);
        }

        return DB::transaction(function () use ($p) {
            $data = ['project' => (array) DB::table('projects')->where('id', $p->id)->lockForUpdate()->first(), 'tables' => []];
            foreach (self::TABLES as $table => $link) {
                $data['tables'][$table] = self::rows($table, $link, $p->id)->get()->map(fn ($r) => (array) $r)->all();
            }
            $path = self::write($p->id, $data);

            $users = collect($data['tables']['users']);
            DB::table('sessions')->whereIn('user_id', $users->pluck('id'))->delete();
            DB::table('password_reset_tokens')->whereIn('email', $users->pluck('email'))->delete();
            foreach (self::TABLES as $table => $link) {
                self::rows($table, $link, $p->id)->delete();
            }
            DB::table('projects')->where('id', $p->id)->delete();

            return $path;
        });
    }

    /** nothing is deleted unless this file can be written and read back */
    protected static function write(int $projectId, array $data): string
    {
        $dir = storage_path('app/private/deleted-companies');
        File::ensureDirectoryExists($dir, 0750);
        $path = $dir.'/'.$projectId.'-'.now()->format('Ymd-His').'.json.gz';
        File::put($path, gzencode(json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION)));
        if ((self::read($path)['project']['id'] ?? null) !== $projectId) {
            throw new RuntimeException('Sauvegarde illisible : rien n’a été supprimé.');
        }

        return $path;
    }

    public static function read(string $path): array
    {
        return json_decode(gzdecode(File::get($path)), true, 512, JSON_THROW_ON_ERROR);
    }

    public static function restore(string $path): int
    {
        $data = self::read($path);
        $id = (int) $data['project']['id'];
        if (DB::table('projects')->where('id', $id)->exists()) {
            throw new RuntimeException('La société '.$id.' existe déjà.');
        }
        $emails = array_column($data['tables']['users'], 'email');
        if ($taken = DB::table('users')->whereIn('email', $emails)->value('email')) {
            throw new RuntimeException('Email déjà utilisé par un autre compte : '.$taken);
        }

        DB::transaction(function () use ($data) {
            DB::table('projects')->insert($data['project']);
            foreach (array_reverse(array_keys(self::TABLES)) as $table) {
                foreach (array_chunk($data['tables'][$table] ?? [], 100) as $chunk) {
                    DB::table($table)->insert($chunk);
                }
            }
        });

        return $id;
    }
}
