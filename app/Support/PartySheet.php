<?php

namespace App\Support;

use Illuminate\Support\Collection;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

/**
 * Customers and suppliers <-> spreadsheet (2026-12-15), same idea as ProductSheet: a real .xlsx export, a blank model,
 * and an import that reads .xlsx / .ods / .csv and finds the columns by their header name.
 * For a customer the file also carries what he owed before using the app (« Solde de départ », his opening balance).
 */
class PartySheet
{
    public const HEADERS = [
        'client' => [
            'code' => 'Code client', 'name' => 'Nom / Raison sociale', 'prenom' => 'Prénom', 'ice' => 'ICE', 'rc' => 'RC', 'forme_juridique' => 'Forme juridique',
            'phone' => 'Téléphone', 'email' => 'Email', 'address' => 'Adresse', 'credit_limit' => 'Plafond de crédit',
            'solde_ouverture' => 'Solde de départ', 'solde_ouverture_date' => 'Date du solde',
        ],
        'fournisseur' => [
            'name' => 'Nom / Raison sociale', 'ice' => 'ICE', 'rc' => 'RC', 'forme_juridique' => 'Forme juridique',
            'phone' => 'Téléphone', 'email' => 'Email', 'address' => 'Adresse',
            'solde_ouverture' => 'Solde de départ', 'solde_ouverture_date' => 'Date du solde',
        ],
        'cheque_client' => [
            'tiers' => 'Client', 'type' => 'Type', 'numero_cheque' => 'N° chèque / effet', 'banque' => 'Banque', 'tireur' => 'Tireur', 'montant' => 'Montant',
            'date' => 'Date de réception', 'date_echeance' => 'Échéance', 'encaisse_le' => 'Encaissé le',
        ],
        'cheque_fournisseur' => [
            'tiers' => 'Fournisseur', 'type' => 'Type', 'numero_cheque' => 'N° chèque / effet', 'banque' => 'Banque', 'montant' => 'Montant',
            'date' => 'Date de dépôt', 'date_echeance' => 'Échéance', 'statut' => 'Paiement',
        ],
    ];

    private const ALIASES = [
        'tiers' => ['client', 'fournisseur', 'nom', 'tiers', 'nom client', 'nom fournisseur', 'raison sociale', 'beneficiaire'],
        'type' => ['type', 'nature', 'chèque effet'],
        'numero_cheque' => ['n cheque effet', 'n cheque', 'numero cheque', 'numero', 'n', 'cheque', 'effet', 'numero effet', 'n effet', 'num cheque', 'n du cheque'],
        'banque' => ['banque', 'bank'],
        'tireur' => ['tireur', 'emetteur', 'titulaire'],
        'montant' => ['montant', 'somme', 'valeur', 'amount'],
        'date' => ['date', 'date de reception', 'date reception', 'date de depot', 'date depot', 'date emission', 'date d emission', 'recu le'],
        'date_echeance' => ['echeance', 'date echeance', 'date d echeance', 'a encaisser le'],
        'encaisse_le' => ['encaisse le', 'date encaissement', 'encaissement'],
        'statut' => ['paiement', 'statut', 'etat', 'situation'],
        'code' => ['code', 'code client', 'ref', 'reference'],
        'name' => ['nom', 'nom raison sociale', 'raison sociale', 'societe', 'client', 'fournisseur', 'designation', 'name', 'nom client', 'nom fournisseur'],
        'prenom' => ['prenom', 'first name'],
        'ice' => ['ice', 'siret', 'n ice', 'identifiant commun entreprise'],
        'rc' => ['rc', 'registre commerce', 'registre de commerce', 'rcs'],
        'forme_juridique' => ['forme juridique', 'forme', 'statut juridique'],
        'phone' => ['telephone', 'tel', 'tele', 'gsm', 'mobile', 'phone', 'portable', 'whatsapp'],
        'email' => ['email', 'e mail', 'mail', 'courriel'],
        'address' => ['adresse', 'address', 'ville adresse'],
        'credit_limit' => ['plafond de credit', 'plafond', 'plafond credit', 'limite de credit', 'credit limit'],
        'solde_ouverture' => ['solde de depart', 'solde depart', 'solde d ouverture', 'solde ouverture', 'solde initial', 'ancien solde', 'solde', 'report', 'reste a payer', 'creance'],
        'solde_ouverture_date' => ['date du solde', 'date solde', 'date de depart', 'date d ouverture', 'date ouverture'],
    ];

    public static function fieldFor(string $kind, string $header): ?string
    {
        $h = ProductSheet::norm($header);
        if ($h === '') {
            return null;
        }
        $fields = self::HEADERS[$kind];
        foreach ($fields as $field => $label) {
            if ($h === ProductSheet::norm($label)) {
                return $field;
            }
        }
        foreach (self::ALIASES as $field => $aliases) {
            if (isset($fields[$field]) && in_array($h, $aliases, true)) {
                return $field;
            }
        }

        return null;
    }

    /** ['rows' => list<array<field, mixed>> (each with '_line'), 'unknown' => list<string>] */
    public static function read(string $path, string $ext, string $kind): array
    {
        $ext = strtolower($ext);
        $raw = in_array($ext, ['xlsx', 'ods'], true) ? ProductSheet::readSpreadsheet($path, $ext) : ProductSheet::readCsv($path);
        if (! $raw) {
            return ['rows' => [], 'unknown' => []];
        }
        $header = array_shift($raw);
        $map = [];
        $unknown = [];
        foreach ($header as $i => $h) {
            $field = self::fieldFor($kind, (string) $h);
            if ($field && ! in_array($field, $map, true)) {
                $map[$i] = $field;
            } elseif (trim((string) $h) !== '') {
                $unknown[] = trim((string) $h);
            }
        }
        $offset = 0;
        // no recognisable header: assume the column order of our own export
        if (! in_array(str_starts_with($kind, 'cheque') ? 'tiers' : 'name', $map, true)) {
            $map = array_keys(self::HEADERS[$kind]);
            array_unshift($raw, $header);
            $unknown = [];
            $offset = 1;
        }

        $rows = [];
        foreach ($raw as $n => $cells) {
            $row = ['_line' => $n + 2 - $offset];
            $empty = true;
            foreach ($map as $i => $field) {
                $v = $cells[$i] ?? null;
                if (is_string($v)) {
                    $v = trim($v);
                }
                if ($v !== null && $v !== '') {
                    $empty = false;
                }
                $row[$field] = $v;
            }
            if (! $empty) {
                $rows[] = $row;
            }
        }

        return ['rows' => $rows, 'unknown' => $unknown];
    }

    /** Writes the rows (or only the header and one example line when $rows is null) to a temporary .xlsx and returns its path. */
    public static function export(string $kind, ?Collection $rows): string
    {
        $path = tempnam(sys_get_temp_dir(), 'stk').'.xlsx';
        $writer = new XlsxWriter();
        $writer->openToFile($path);
        $writer->getCurrentSheet()->setName(['client' => 'Clients', 'fournisseur' => 'Fournisseurs', 'cheque_client' => 'Chèques clients', 'cheque_fournisseur' => 'Chèques fournisseurs'][$kind]);
        foreach (range(1, count(self::HEADERS[$kind])) as $col) {
            $writer->getCurrentSheet()->setColumnWidth($col === 2 && $kind === 'client' || $col === 1 && $kind !== 'client' ? 34 : 18, $col);
        }
        $writer->addRow(Row::fromValues(array_values(self::HEADERS[$kind]), (new Style())->setFontBold()->setFontColor('FFFFFF')->setBackgroundColor('107C41')));
        if ($rows === null) {
            $writer->addRow(Row::fromValues(match ($kind) {
                'client' => ['', 'Atlas Bâtiment SARL', '', '001234567000089', '', 'SARL', '0600000000', 'contact@atlas.ma', 'Tanger', 20000, 1500, now()->format('Y-m-d')],
                'fournisseur' => ['Fer du Nord SARL', '001234567000089', '', 'SARL', '0600000000', 'contact@fer.ma', 'Casablanca', 3200, now()->format('Y-m-d')],
                'cheque_client' => ['Atlas Bâtiment SARL', 'Chèque', '1133509', 'BP Jorf el Melha', 'Atlas Bâtiment', 12700, now()->format('Y-m-d'), now()->addDays(30)->format('Y-m-d'), ''],
                default => ['Fer du Nord SARL', 'Chèque', '2204871', 'CIH', 5400, now()->format('Y-m-d'), now()->addDays(45)->format('Y-m-d'), 'Non payé'],
            }));
        } else {
            foreach ($rows as $r) {
                $writer->addRow(Row::fromValues(array_map(fn ($f) => match ($f) {
                    'credit_limit', 'solde_ouverture' => $r->{$f} !== null && (float) $r->{$f} != 0.0 ? (float) $r->{$f} : '',
                    'solde_ouverture_date' => $r->solde_ouverture_date?->format('Y-m-d') ?? '',
                    default => (string) ($r->{$f} ?? ''),
                }, array_keys(self::HEADERS[$kind]))));
            }
        }
        $writer->close();

        return $path;
    }
}
