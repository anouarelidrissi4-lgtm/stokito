<?php

namespace App\Support;

use App\Models\Client;
use App\Models\Fournisseur;
use Illuminate\Support\Carbon;

/**
 * Creates or updates customers / suppliers from the rows read by PartySheet (2026-12-15).
 * A customer is found by his code, else his ICE, else his name; a supplier by his ICE, else his name. An empty cell on an existing
 * row keeps what is there, so that a re-imported export never wipes data. The opening balance of a customer is what he owed before the app.
 */
class PartyImport
{
    public const MAX_ROWS = 5000;

    public static function run(string $kind, array $rows): array
    {
        $created = $updated = 0;
        $errors = [];
        foreach (array_slice($rows, 0, self::MAX_ROWS) as $r) {
            try {
                $res = match ($kind) {
                    'client' => self::client($r),
                    'fournisseur' => self::fournisseur($r),
                    'cheque_client' => self::chequeClient($r),
                    default => self::chequeFournisseur($r),
                };
            } catch (\Illuminate\Database\QueryException $e) {
                $res = str_contains($e->getMessage(), 'code') ? 'code déjà utilisé' : 'non enregistrée';
            }
            if ($res === 'created') {
                $created++;
            } elseif ($res === 'updated') {
                $updated++;
            } else {
                $errors[] = 'Ligne '.$r['_line'].' : '.$res;
            }
        }
        if (count($rows) > self::MAX_ROWS) {
            $errors[] = 'Seules les '.self::MAX_ROWS.' premières lignes ont été lues.';
        }

        return ['created' => $created, 'updated' => $updated, 'errors' => $errors];
    }

    private static function str($v, int $max = 255): string
    {
        $s = $v === null ? '' : trim(is_float($v) && floor($v) == $v && abs($v) < 1e15 ? number_format($v, 0, '', '') : (string) $v);

        return mb_substr($s, 0, $max);
    }

    private static function date($v): ?string
    {
        $s = self::str($v);
        if ($s === '') {
            return null;
        }
        try {
            return preg_match('#^\d{1,2}/\d{1,2}/\d{4}$#', $s) ? Carbon::createFromFormat('d/m/Y', $s)->toDateString() : Carbon::parse($s)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    private static function common(array $r): array
    {
        $data = [];
        foreach (['name' => 255, 'ice' => 50, 'rc' => 50, 'forme_juridique' => 50, 'phone' => 50, 'email' => 255, 'address' => 500, 'prenom' => 255] as $f => $max) {
            if (array_key_exists($f, $r) && ($v = self::str($r[$f], $max)) !== '') {
                $data[$f] = $v;
            }
        }

        return $data;
    }

    private static function client(array $r): string
    {
        $data = self::common($r);
        $code = self::str($r['code'] ?? null, 50);
        $q = fn () => Client::query();
        $client = $code !== '' ? $q()->where('code', $code)->first() : null;
        if (! $client && ($data['ice'] ?? '') !== '') {
            $client = $q()->where('ice', $data['ice'])->first();
        }
        if (! $client && ($data['name'] ?? '') !== '') {
            $client = $q()->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($data['name'])])
                ->when(($data['prenom'] ?? '') !== '', fn ($w) => $w->whereRaw('LOWER(TRIM(COALESCE(prenom, ""))) = ?', [mb_strtolower($data['prenom'])]))->first();
        }

        if (array_key_exists('credit_limit', $r) && ($n = ProductSheet::num($r['credit_limit'])) !== null) {
            $data['credit_limit'] = max(0, $n);
        }
        $solde = array_key_exists('solde_ouverture', $r) ? ProductSheet::num($r['solde_ouverture']) : null;
        if ($solde !== null) {
            $solde = round($solde, 2);
            $data['solde_ouverture'] = $solde;
            $data['solde_ouverture_date'] = $solde != 0.0 ? (self::date($r['solde_ouverture_date'] ?? null) ?? $client?->solde_ouverture_date?->toDateString() ?? now()->toDateString()) : null;
        }

        if ($client) {
            $client->update($data);

            return 'updated';
        }
        if (($data['name'] ?? '') === '') {
            return 'nom manquant';
        }
        Client::create($data + ($code !== '' ? ['code' => $code] : []));

        return 'created';
    }

    private static function fournisseur(array $r): string
    {
        $data = self::common($r);
        unset($data['prenom']);
        $f = null;
        if (($data['ice'] ?? '') !== '') {
            $f = Fournisseur::where('ice', $data['ice'])->first();
        }
        if (! $f && ($data['name'] ?? '') !== '') {
            $f = Fournisseur::whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($data['name'])])->first();
        }
        $solde = array_key_exists('solde_ouverture', $r) ? ProductSheet::num($r['solde_ouverture']) : null;
        if ($solde !== null) {
            $solde = round($solde, 2);
            $data['solde_ouverture'] = $solde;
            $data['solde_ouverture_date'] = $solde != 0.0 ? (self::date($r['solde_ouverture_date'] ?? null) ?? $f?->solde_ouverture_date?->toDateString() ?? now()->toDateString()) : null;
        }
        if ($f) {
            $f->update($data);

            return 'updated';
        }
        if (($data['name'] ?? '') === '') {
            return 'nom manquant';
        }
        Fournisseur::create($data);

        return 'created';
    }

    private static function typeCheque($v): string
    {
        return str_contains(mb_strtolower(self::str($v)), 'effet') ? 'effet' : 'cheque';
    }

    /** the customer named in a cheque row: by code, else by name (first name and name, in any order) */
    private static function trouverClient(string $nom): ?Client
    {
        $n = mb_strtolower(trim($nom));
        if ($n === '') {
            return null;
        }

        return Client::whereRaw('LOWER(code) = ?', [$n])->first()
            ?? Client::whereRaw('LOWER(TRIM(name)) = ?', [$n])->first()
            ?? Client::whereRaw('LOWER(TRIM(CONCAT(COALESCE(prenom, ""), " ", name))) = ?', [$n])->first()
            ?? Client::whereRaw('LOWER(TRIM(CONCAT(name, " ", COALESCE(prenom, "")))) = ?', [$n])->first();
    }

    /** A cheque or bill received from a customer: a payment of his, to cash on its due date (« Encaissé le » filled = already cashed). */
    private static function chequeClient(array $r): string
    {
        $nom = self::str($r['tiers'] ?? null);
        if ($nom === '') {
            return 'client manquant';
        }
        if (! ($client = self::trouverClient($nom))) {
            return 'client introuvable : '.$nom.' (importez d’abord les clients)';
        }
        $montant = ProductSheet::num($r['montant'] ?? null);
        if ($montant === null || $montant <= 0) {
            return 'montant manquant';
        }
        $numero = self::str($r['numero_cheque'] ?? null, 50);
        if ($numero === '') {
            return 'numéro manquant';
        }
        if (\App\Models\ReglementClient::where('client_id', $client->id)->whereIn('mode', SalesLists::MODES_PAPIER)->where('numero_cheque', $numero)->where('montant', round($montant, 2))->exists()) {
            return 'déjà enregistré (n° '.$numero.')';
        }
        \App\Models\ReglementClient::create([
            'client_id' => $client->id, 'montant' => round($montant, 2), 'mode' => self::typeCheque($r['type'] ?? null), 'numero_cheque' => $numero,
            'banque' => self::str($r['banque'] ?? null, 100) ?: null, 'tireur' => self::str($r['tireur'] ?? null, 150) ?: null,
            'date' => self::date($r['date'] ?? null) ?? now()->toDateString(), 'date_echeance' => self::date($r['date_echeance'] ?? null),
            'encaisse_le' => self::date($r['encaisse_le'] ?? null),
        ]);

        return 'created';
    }

    /** A cheque or bill given to a supplier, followed until it is paid. */
    private static function chequeFournisseur(array $r): string
    {
        $nom = self::str($r['tiers'] ?? null);
        if ($nom === '') {
            return 'fournisseur manquant';
        }
        $f = Fournisseur::whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($nom)])->first();
        if (! $f) {
            return 'fournisseur introuvable : '.$nom.' (importez d’abord les fournisseurs)';
        }
        $montant = ProductSheet::num($r['montant'] ?? null);
        if ($montant === null || $montant <= 0) {
            return 'montant manquant';
        }
        $numero = self::str($r['numero_cheque'] ?? null, 50);
        if ($numero === '') {
            return 'numéro manquant';
        }
        $echeance = self::date($r['date_echeance'] ?? null);
        if (! $echeance) {
            return 'échéance manquante';
        }
        if (\App\Models\ChequeEffetFournisseur::where('fournisseur_id', $f->id)->where('numero_cheque', $numero)->where('montant', round($montant, 2))->exists()) {
            return 'déjà enregistré (n° '.$numero.')';
        }
        $statut = mb_strtolower(self::str($r['statut'] ?? null));
        \App\Models\ChequeEffetFournisseur::create([
            'fournisseur_id' => $f->id, 'type' => self::typeCheque($r['type'] ?? null), 'numero_cheque' => $numero, 'banque' => self::str($r['banque'] ?? null, 100) ?: null,
            'montant' => round($montant, 2), 'date_emission' => self::date($r['date'] ?? null) ?? now()->toDateString(), 'date_echeance' => $echeance,
            'status' => str_contains($statut, 'rej') ? 'rejete' : (preg_match('/^(pay|enc)/u', $statut) ? 'encaisse' : 'en_attente'),
        ]);

        return 'created';
    }
}
