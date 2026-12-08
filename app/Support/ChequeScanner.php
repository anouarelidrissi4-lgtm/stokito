<?php

namespace App\Support;

use App\Models\ReglementClient;
use App\Models\Societe;

/**
 * « Scanner un chèque » (2026-12-08): the photo of a cheque or bill received from a customer is read by Claude
 * and fills the payment form. Nothing is saved: the user checks. controls() compares what was read, in plain code.
 * Bound in the container so tests can swap in a fake (no API call, no cost).
 */
class ChequeScanner extends InvoiceScanner
{
    public function scan(string $path, string $mime): array
    {
        return $this->ask($path, $mime, self::CONSIGNE, self::format(), 'Lis ce chèque ou cet effet.',
            'Le chèque n’a pas pu être lu. Essayez une photo plus nette, bien à plat.');
    }

    public const CONSIGNE = <<<'TXT'
Tu lis la photo d'un chèque ou d'un effet (lettre de change) reçu par une entreprise au Maroc, en France ou en Afrique francophone.
Recopie ce qui est écrit, sans rien deviner ni corriger : un texte absent ou illisible vaut "", un nombre absent ou illisible vaut null.
- type : "cheque", "effet" (lettre de change) ou "autre".
- banque : la banque imprimée. numero : le numéro du chèque ou de l'effet.
- montant_chiffres : le montant écrit en chiffres.
- montant_lettres_texte : les mots exacts du montant en lettres, dans leur langue (français ou arabe).
- montant_lettres_valeur : le nombre que disent ces mots, lu UNIQUEMENT dans les mots, jamais recopié depuis les chiffres. Si les mots et les chiffres diffèrent, garde la valeur des mots.
- beneficiaire : à l'ordre de qui. tireur : le titulaire du compte qui paie (imprimé ou écrit).
- date : la date écrite, AAAA-MM-JJ. echeance : la date d'échéance si elle est écrite à part, AAAA-MM-JJ.
- signature : true seulement si une signature manuscrite est visible.
Nombres en JSON : point décimal, sans espace ni symbole.
TXT;

    public static function format(): array
    {
        $s = ['type' => 'string'];
        $n = ['type' => ['number', 'null']];
        $props = ['type' => ['type' => 'string', 'enum' => ['cheque', 'effet', 'autre']], 'banque' => $s, 'numero' => $s, 'montant_chiffres' => $n,
            'montant_lettres_texte' => $s, 'montant_lettres_valeur' => $n, 'beneficiaire' => $s, 'tireur' => $s, 'date' => $s, 'echeance' => $s,
            'signature' => ['type' => 'boolean']];

        return ['type' => 'object', 'additionalProperties' => false, 'required' => array_keys($props), 'properties' => $props];
    }

    public static function day(?string $v): ?string
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', (string) $v, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $v : null;
    }

    /**
     * What the user must look at before saving.
     *
     * @return array<int, array{0: 'rouge'|'jaune', 1: string}>
     */
    public static function controls(array $d, Societe $societe): array
    {
        $out = [];
        $figures = $d['montant_chiffres'] ?? null;
        $words = $d['montant_lettres_valeur'] ?? null;
        if ($figures === null) {
            $out[] = ['rouge', 'Montant en chiffres illisible : saisissez-le.'];
        } elseif ($words === null) {
            $out[] = ['jaune', 'Montant en lettres illisible : comparez vous-même avec le chèque.'];
        } elseif (abs((float) $figures - (float) $words) >= 0.005) {
            $out[] = ['rouge', 'Les chiffres disent '.Fmt::money($figures).' mais les lettres disent '.Fmt::money($words).' : regardez le chèque.'];
        }
        if (empty($d['signature'])) {
            $out[] = ['rouge', 'Aucune signature visible sur la photo.'];
        }
        if (! self::day($d['date'] ?? null)) {
            $out[] = ['jaune', 'Aucune date lisible sur le chèque.'];
        }
        $benef = trim((string) ($d['beneficiaire'] ?? ''));
        $a = self::norm($benef);
        $b = self::norm($societe->name);
        if ($benef === '') {
            $out[] = ['jaune', 'Le bénéficiaire n’est pas rempli.'];
        } elseif ($a !== '' && $b !== '' && ! str_contains($a, $b) && ! str_contains($b, $a)) {
            $out[] = ['jaune', 'Libellé à l’ordre de « '.$benef.' », pas de « '.$societe->name.' ».'];
        }
        $numero = trim((string) ($d['numero'] ?? ''));
        if ($numero !== '' && ($old = ReglementClient::with('client')->whereIn('mode', SalesLists::MODES_PAPIER)->where('numero_cheque', $numero)->first())) {
            $out[] = ['rouge', 'Un chèque n° '.$numero.' est déjà enregistré : '.SalesLists::clientLabel($old->client).', '.Fmt::money($old->montant).', le '.$old->date?->format('d/m/Y').'.'];
        }

        return $out;
    }
}
