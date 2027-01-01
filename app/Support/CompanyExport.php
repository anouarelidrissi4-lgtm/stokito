<?php

namespace App\Support;

use App\Models\AvoirClient;
use App\Models\BonLivraison;
use App\Models\BonRetour;
use App\Models\CommandeClient;
use App\Models\CommandeFournisseur;
use App\Models\Devis;
use App\Models\Facture;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use ZipArchive;

/**
 * « Télécharger toutes mes données » (2026-12-08): one ZIP with an Excel workbook of every record of the company,
 * the PDF of its documents and the files it uploaded. The workbook is complete in every part; the PDFs are cut in
 * parts so that a big company still gets all of them.
 */
class CompanyExport
{
    public const PDF_PER_PART = 250;

    /** table => sheet name (31 characters at most), in the order of the workbook */
    public const SHEETS = [
        'societe' => 'Ma société', 'users' => 'Utilisateurs', 'clients' => 'Clients', 'fournisseurs' => 'Fournisseurs',
        'products' => 'Produits', 'categories' => 'Catégories', 'brands' => 'Marques',
        'devis' => 'Devis', 'devis_items' => 'Devis - lignes',
        'commandes_clients' => 'Commandes clients', 'commande_client_items' => 'Commandes clients - lignes',
        'bon_livraisons' => 'Bons de livraison', 'bon_livraison_items' => 'Bons de livraison - lignes',
        'bons_de_chargement' => 'Bons de chargement', 'bon_chargement_lignes' => 'Chargements - lignes', 'bon_chargement_items' => 'Chargements - BL',
        'bons_retour' => 'Bons de retour', 'bon_retour_items' => 'Bons de retour - lignes',
        'factures' => 'Factures', 'facture_items' => 'Factures - lignes', 'avoirs_clients' => 'Avoirs clients', 'reglements_clients' => 'Règlements clients', 'client_operations' => 'Opérations clients',
        'commande_fournisseurs' => 'Bons de commande', 'commande_fournisseur_items' => 'Bons de commande - lignes',
        'factures_achat' => 'Factures d’achat', 'facture_achat_items' => 'Factures d’achat - lignes', 'avoirs_fournisseurs' => 'Avoirs fournisseurs',
        'reglements_fournisseurs' => 'Règlements fournisseurs', 'fournisseur_operations' => 'Opérations fournisseurs', 'cheques_effets_fournisseurs' => 'Chèques fournisseurs',
        'depenses' => 'Dépenses', 'chantiers' => 'Chantiers', 'chantier_sorties' => 'Chantiers - sorties de stock', 'depenses_recurrentes' => 'Dépenses récurrentes',
        'tresorerie_comptes' => 'Comptes', 'mouvements_bancaires' => 'Mouvements de trésorerie', 'stock_movements' => 'Mouvements de stock',
        'inventaires' => 'Inventaires', 'inventaire_items' => 'Inventaires - lignes',
        'magasins' => 'Magasins', 'product_stocks' => 'Stock par magasin', 'transferts' => 'Transferts de stock', 'transfert_items' => 'Transferts - lignes',
        'employes' => 'Employés', 'employe_paies' => 'Paies', 'employe_avances' => 'Avances', 'employe_credits' => 'Crédits employés', 'employe_presences' => 'Présences',
        'rappels' => 'Rappels', 'documents_externes' => 'Documents',
        'caisse_tickets' => 'Caisse - tickets', 'caisse_ticket_lignes' => 'Caisse - lignes', 'caisse_paiements' => 'Caisse - paiements', 'caisse_clotures' => 'Caisse - clôtures',
    ];

    /** table => date column that says in which period a record falls. Tables that are not listed here (clients, products, suppliers,
     *  accounts, stores, employees, settings) are reference lists: they are always exported in full. Line tables follow their parent. */
    public const DATE_COLUMNS = [
        'devis' => 'date', 'commandes_clients' => 'date', 'bon_livraisons' => 'date', 'bons_de_chargement' => 'date', 'bons_retour' => 'date',
        'factures' => 'date', 'avoirs_clients' => 'date', 'reglements_clients' => 'date', 'client_operations' => 'date',
        'commande_fournisseurs' => 'date', 'factures_achat' => 'date', 'avoirs_fournisseurs' => 'date', 'reglements_fournisseurs' => 'date', 'fournisseur_operations' => 'date',
        'cheques_effets_fournisseurs' => 'date_emission', 'depenses' => 'date', 'mouvements_bancaires' => 'date', 'stock_movements' => 'date',
        'inventaires' => 'date', 'transferts' => 'date', 'employe_paies' => 'date_paiement', 'employe_avances' => 'date', 'employe_credits' => 'date',
        'employe_presences' => 'date', 'rappels' => 'due_date', 'documents_externes' => 'created_at',
        'caisse_tickets' => 'created_at', 'caisse_clotures' => 'created_at',
    ];

    /** working data that is not part of the company's records (the till journal has its own signed archive) */
    public const SKIPPED = ['ai_scans', 'cheque_modeles', 'inventaire_brouillons', 'caisse_attentes', 'caisse_journal'];

    /** tables without project_id that the deletion list does not describe => [column, parent table] */
    private const CHILDREN = ['caisse_ticket_lignes' => ['ticket_id', 'caisse_tickets'], 'caisse_paiements' => ['ticket_id', 'caisse_tickets']];

    /** only these columns leave the users table */
    private const USER_COLUMNS = ['name', 'first_name', 'last_name', 'login', 'email', 'phone', 'role', 'status', 'created_at'];

    private const HIDDEN = ['id', 'project_id', 'is_demo', 'updated_at', 'hash', 'prev_hash', 'menu_config', 'logo_path', 'image_path',
        'document_path', 'justificatif_path', 'file_path', 'reference_type', 'reference_id', 'chargement_supprime'];

    /** foreign key => [table, column that names the row, header] ; a key that is not listed is left out */
    private const LINKS = [
        'client_id' => ['clients', 'name', 'Client'], 'fournisseur_id' => ['fournisseurs', 'name', 'Fournisseur'],
        'product_id' => ['products', 'name', 'Produit'], 'category_id' => ['categories', 'name', 'Catégorie'],
        'brand_id' => ['brands', 'name', 'Marque'], 'devis_id' => ['devis', 'numero', 'Devis'],
        'bon_livraison_id' => ['bon_livraisons', 'numero', 'Bon de livraison'], 'facture_id' => ['factures', 'numero', 'Facture'],
        'acompte_facture_id' => ['factures', 'numero', 'Facture d’acompte'], 'remplace_facture_id' => ['factures', 'numero', 'Remplace la facture'],
        'caisse_ticket_id' => ['caisse_tickets', 'numero', 'Ticket'], 'ticket_id' => ['caisse_tickets', 'numero', 'Ticket'],
        'annule_ticket_id' => ['caisse_tickets', 'numero', 'Annule le ticket'],
        'commande_fournisseur_id' => ['commande_fournisseurs', 'numero', 'Bon de commande'],
        'commande_client_id' => ['commandes_clients', 'numero', 'Commande client'],
        'facture_achat_id' => ['factures_achat', 'numero', 'Facture d’achat'],
        'bon_de_chargement_id' => ['bons_de_chargement', 'numero', 'Bon de chargement'],
        'bon_retour_id' => ['bons_retour', 'numero', 'Bon de retour'], 'inventaire_id' => ['inventaires', 'numero', 'Inventaire'],
        'employe_id' => ['employes', 'nom', 'Employé'], 'tresorerie_compte_id' => ['tresorerie_comptes', 'name', 'Compte'],
        'user_id' => ['users', 'name', 'Par'], 'uploaded_by' => ['users', 'name', 'Ajouté par'],
    ];

    private const LABELS = [
        'name' => 'Nom', 'prenom' => 'Prénom', 'phone' => 'Téléphone', 'address' => 'Adresse', 'numero' => 'Numéro', 'quantity' => 'Quantité',
        'unit' => 'Unité', 'unit_price' => 'Prix unitaire', 'total_ht' => 'Total HT', 'total_ttc' => 'Total TTC', 'tva_rate' => 'TVA %',
        'montant' => 'Montant', 'montant_paye' => 'Montant payé', 'status' => 'Statut', 'date' => 'Date', 'due_date' => 'Échéance',
        'date_echeance' => 'Échéance', 'created_at' => 'Créé le', 'reference' => 'Référence', 'barcode' => 'Code-barres',
        'purchase_price' => 'Prix d’achat', 'sale_price' => 'Prix de vente TTC', 'wholesale_price' => 'Prix gros', 'stock_qty' => 'Stock',
        'designation' => 'Désignation', 'libelle' => 'Libellé', 'categorie' => 'Catégorie', 'mode' => 'Mode', 'notes' => 'Notes',
    ];

    private array $names = [];

    /** $from / $to: first and last day wanted (Y-m-d), null = no limit on that side (2026-12-21) */
    public function __construct(private User $user, private ?string $from = null, private ?string $to = null)
    {
    }

    /**
     * Keeps only real Y-m-d dates and puts them in order.
     *
     * @return array{du?: string, au?: string}
     */
    public static function range(mixed $from, mixed $to): array
    {
        $ok = fn ($d) => is_string($d) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $d, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
        $r = [];
        if ($ok($from)) {
            $r['du'] = $from;
        }
        if ($ok($to)) {
            $r['au'] = $to;
        }
        if (isset($r['du'], $r['au']) && $r['du'] > $r['au']) {
            [$r['du'], $r['au']] = [$r['au'], $r['du']];
        }

        return $r;
    }

    /** number of ZIP files needed to hold every PDF */
    public static function parts(?string $from = null, ?string $to = null): int
    {
        $docs = array_sum(array_map(fn ($q) => $q->count(), self::documentQueries($from, $to)));

        return max(1, (int) ceil($docs / self::PDF_PER_PART));
    }

    /** @return string path of the ZIP (the caller deletes it after the download) */
    public function zip(int $part = 1): string
    {
        $path = tempnam(sys_get_temp_dir(), 'stkx');
        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::OVERWRITE);

        $xlsx = $this->workbook();
        $zip->addFile($xlsx, 'donnees.xlsx');
        $failed = $this->addPdfs($zip, $part);
        if ($part === 1) {
            $this->addAttachments($zip);
        }
        $parts = self::parts($this->from, $this->to);
        $zip->addFromString('LISEZMOI.txt', implode("\r\n", array_filter([
            'Sauvegarde Stokito du '.now()->format('d/m/Y H:i'),
            $this->from || $this->to ? 'Période : '.($this->from ? 'du '.date('d/m/Y', strtotime($this->from)).' ' : '').($this->to ? 'au '.date('d/m/Y', strtotime($this->to)) : '').' (documents, règlements, dépenses, mouvements). Les listes de base (clients, produits, fournisseurs, comptes) sont complètes.' : null,
            '',
            'donnees.xlsx : tous vos enregistrements, une feuille par liste.',
            'PDF : vos devis, bons de livraison, factures et autres documents.',
            $part === 1 ? 'Pieces jointes : les fichiers que vous avez ajoutés.' : null,
            $parts > 1 ? "Partie $part sur $parts : téléchargez toutes les parties pour avoir tous les PDF." : null,
            $failed ? 'PDF non créés (téléchargez-les depuis Stokito) : '.implode(', ', $failed) : null,
        ], fn ($l) => $l !== null))."\r\n");
        $zip->close();
        @unlink($xlsx);

        return $path;
    }

    public function workbook(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'stk').'.xlsx';
        $writer = new XlsxWriter();
        $writer->openToFile($path);
        $head = (new Style())->setFontBold()->setBackgroundColor('FFCC00');
        $first = true;
        foreach (self::SHEETS as $table => $title) {
            $query = $this->query($table);
            if (! (clone $query)->exists()) {
                continue;
            }
            $columns = $this->columns($table);
            $sheet = $first ? $writer->getCurrentSheet() : $writer->addNewSheetAndMakeItCurrent();
            $first = false;
            $sheet->setName($title);
            $writer->addRow(Row::fromValues(array_map(fn ($c) => self::label($c), array_keys($columns)), $head));
            foreach ($query->orderBy($table.'.id')->lazy(500) as $row) {
                $cells = [];
                foreach ($columns as $column => $type) {
                    $cells[] = $this->cell($column, $type, $row->{$column});
                }
                $writer->addRow(new Row($cells));
            }
        }
        $writer->close();

        return $path;
    }

    private static function label(string $column): string
    {
        return self::LINKS[$column][2] ?? self::LABELS[$column] ?? ucfirst(str_replace('_', ' ', $column));
    }

    /** $scoped = false: the whole company, whatever the period (to find the name behind a link to a record outside the period) */
    private function query(string $table, bool $scoped = true): \Illuminate\Database\Query\Builder
    {
        $link = self::CHILDREN[$table] ?? CompanyRemoval::TABLES[$table] ?? true;
        $q = DB::table($table);
        if ($link !== true) {
            return $q->whereIn($table.'.'.$link[0], $this->query($link[1], $scoped)->select($link[1].'.id'));
        }
        $q->where($table.'.project_id', $this->user->project_id);
        if (Schema::hasColumn($table, 'is_demo')) {
            $q->where($table.'.is_demo', $this->user->isDemo());
        }
        if ($scoped && ($column = self::DATE_COLUMNS[$table] ?? null)) {
            $q->when($this->from, fn ($w) => $w->whereDate($table.'.'.$column, '>=', $this->from))
                ->when($this->to, fn ($w) => $w->whereDate($table.'.'.$column, '<=', $this->to));
        }

        return $q;
    }

    /** column => database type, without the internal ones */
    private function columns(string $table): array
    {
        $out = [];
        foreach (Schema::getColumns($table) as $c) {
            $name = $c['name'];
            if ($table === 'users') {
                $keep = in_array($name, self::USER_COLUMNS, true);
            } else {
                $keep = ! in_array($name, self::HIDDEN, true) && (isset(self::LINKS[$name]) || ! str_ends_with($name, '_id'));
            }
            if ($keep) {
                $out[$name] = strtolower($c['type_name']);
            }
        }

        return $out;
    }

    private function cell(string $column, string $type, mixed $value): Cell
    {
        if ($value === null || $value === '') {
            return new Cell\EmptyCell(null, null);
        }
        if (isset(self::LINKS[$column])) {
            [$table, $name] = self::LINKS[$column];
            $this->names[$table] ??= $this->query($table, false)->pluck($table.'.'.$name, $table.'.id')->all();

            return new Cell\StringCell((string) ($this->names[$table][$value] ?? ''), null);
        }
        if (preg_match('/int|decimal|numeric|float|double|real/', $type) && is_numeric($value)) {
            return new Cell\NumericCell($value + 0, null);
        }

        // always a text cell: a name that starts with "=" must never become an Excel formula
        return new Cell\StringCell((string) $value, null);
    }

    /** PDF folder => query of its documents, scoped to the company by the models */
    private static function documentQueries(?string $from = null, ?string $to = null): array
    {
        $queries = [
            'Factures' => Facture::query(), 'Avoirs' => AvoirClient::query()->whereNotNull('facture_id'),
            'Devis' => Devis::query(), 'Bons de livraison' => BonLivraison::query(),
            'Commandes clients' => CommandeClient::query(), 'Bons de retour' => BonRetour::query(),
            'Bons de commande' => CommandeFournisseur::query(),
        ];

        return array_map(fn ($q) => $q->when($from, fn ($w) => $w->whereDate('date', '>=', $from))->when($to, fn ($w) => $w->whereDate('date', '<=', $to)), $queries);
    }

    private function render(string $folder, $doc): ?\Barryvdh\DomPDF\PDF
    {
        return match ($folder) {
            'Factures' => DocumentPdf::facture($doc),
            'Avoirs' => ($lines = AvoirDocument::lines($doc)) === null ? null : DocumentPdf::avoir($doc, $lines),
            'Devis' => DocumentPdf::devis($doc),
            'Bons de livraison' => DocumentPdf::bonLivraison($doc),
            'Commandes clients', 'Bons de retour' => OrderPdf::pdf($doc),
            'Bons de commande' => DocumentPdf::commandeFournisseur($doc),
        };
    }

    /** @return list<string> numbers of the documents that could not be drawn */
    private function addPdfs(ZipArchive $zip, int $part): array
    {
        $skip = ($part - 1) * self::PDF_PER_PART;
        $left = self::PDF_PER_PART;
        $failed = [];
        $used = [];
        foreach (self::documentQueries($this->from, $this->to) as $folder => $query) {
            $count = (clone $query)->count();
            if ($skip >= $count) {
                $skip -= $count;
                continue;
            }
            foreach ($query->orderBy('id')->skip($skip)->take($left)->get() as $doc) {
                $left--;
                try {
                    if ($pdf = $this->render($folder, $doc)) {
                        $name = self::safe((string) ($doc->numero ?: $doc->id));
                        if (isset($used[$folder.'/'.$name])) {
                            $name .= '-'.$doc->id;
                        }
                        $used[$folder.'/'.$name] = true;
                        $zip->addFromString('PDF/'.$folder.'/'.$name.'.pdf', $pdf->output());
                    }
                } catch (\Throwable $e) {
                    report($e);
                    $failed[] = (string) $doc->numero;
                }
            }
            $skip = 0;
            if ($left <= 0) {
                break;
            }
        }

        return $failed;
    }

    private function addAttachments(ZipArchive $zip): void
    {
        $sources = [   // [table, path column, name column, disk, folder]
            ['societe', 'logo_path', 'name', 'public', 'Logo'],
            ['products', 'image_path', 'name', 'public', 'Photos produits'],
            ['documents_externes', 'file_path', 'title', 'public', 'Documents'],
            ['depenses', 'justificatif_path', 'libelle', 'local', 'Justificatifs de dépenses'],
            ['factures_achat', 'document_path', 'numero', 'local', 'Factures fournisseurs'],
        ];
        foreach ($sources as [$table, $column, $label, $disk, $folder]) {
            foreach ($this->query($table)->whereNotNull($column)->get(['id', $column, $label]) as $row) {
                if ($row->{$column} && Storage::disk($disk)->exists($row->{$column})) {
                    $ext = pathinfo($row->{$column}, PATHINFO_EXTENSION) ?: 'bin';
                    $zip->addFile(Storage::disk($disk)->path($row->{$column}), "Pieces jointes/$folder/".self::safe((string) $row->{$label}).'-'.$row->id.'.'.$ext);
                }
            }
        }
    }

    private static function safe(string $name): string
    {
        return trim(mb_substr(preg_replace('/[^\p{L}\p{N}._ -]+/u', '-', $name), 0, 60), ' .-') ?: 'fichier';
    }
}
