<?php

namespace App\Support;

/**
 * What is printed on a cheque and where (2026-12-08). All positions are in millimetres from the top-left
 * corner of the cheque. The font is monospaced, so the width of a text is known exactly and the
 * screen preview and the PDF cut the lines at the same place.
 */
class ChequeLayout
{
    public const LARGEUR = 175.0;

    public const HAUTEUR = 80.0;

    public const LABELS = [
        'chiffres' => 'Montant en chiffres',
        'lettres1' => 'Montant en lettres, 1re ligne',
        'lettres2' => 'Montant en lettres, 2e ligne',
        'beneficiaire' => 'Bénéficiaire (à l’ordre de)',
        'lieu' => 'Lieu (fait à)',
        'date' => 'Date (le)',
    ];

    /** a starting point only: each bank places its boxes differently */
    public const DEFAUT = [
        'chiffres' => ['x' => 128, 'y' => 27, 'w' => 42],
        'lettres1' => ['x' => 52, 'y' => 21, 'w' => 72],
        'lettres2' => ['x' => 10, 'y' => 29, 'w' => 114],
        'beneficiaire' => ['x' => 26, 'y' => 38, 'w' => 98],
        'lieu' => ['x' => 128, 'y' => 40, 'w' => 42],
        'date' => ['x' => 128, 'y' => 47, 'w' => 42],
    ];

    public const PAPIERS = [
        'cheque' => 'Page à la taille du chèque',
        'a4' => 'Feuille A4, chèque en haut à gauche',
        'a4c' => 'Feuille A4, chèque en haut au centre',
    ];

    public const TAILLES = [10, 9, 8, 7];

    /** width of one character of DejaVu Sans Mono at this size, in mm */
    public static function charMm(float $pt): float
    {
        return 0.60205 * $pt * 25.4 / 72;
    }

    public static function capacity(float $width, float $pt): int
    {
        return (int) floor($width / self::charMm($pt));
    }

    /** saved positions completed with the defaults, numbers only, kept inside the cheque */
    public static function champs(?array $saved, float $largeur = self::LARGEUR, float $hauteur = self::HAUTEUR): array
    {
        $out = [];
        foreach (self::DEFAUT as $k => $d) {
            $c = $saved[$k] ?? [];
            $n = fn ($key) => is_numeric($c[$key] ?? null) ? (float) $c[$key] : (float) $d[$key];
            $out[$k] = [
                'x' => round(max(0, min($largeur - 5, $n('x'))), 1),
                'y' => round(max(0, min($hauteur - 4, $n('y'))), 1),
                'w' => round(min($largeur, max(10, $n('w'))), 1),
            ];
        }

        return $out;
    }

    /** words on two lines; a compound number may be cut after a hyphen */
    protected static function wrap(string $text, int $cap1, int $cap2): ?array
    {
        $tokens = [];
        foreach (explode(' ', $text) as $word) {
            foreach (preg_split('/(?<=-)/u', $word) as $i => $part) {
                $tokens[] = [$part, $i === 0];
            }
        }
        $lines = ['', ''];
        $line = 0;
        foreach ($tokens as [$t, $space]) {
            $glue = $lines[$line] !== '' && $space ? ' ' : '';
            if (mb_strlen($lines[$line].$glue.$t) > ($line ? $cap2 : $cap1)) {
                if ($line === 1 || mb_strlen($t) > $cap2) {
                    return null;
                }
                $line = 1;
                $glue = '';
            }
            $lines[$line] .= $glue.$t;
        }

        return $lines;
    }

    /**
     * The texts to print.
     *
     * @return array{texts: array<string, array{text: string, pt: int, x: float, y: float, w: float}>, errors: string[], words: string, figures: string}
     */
    public static function build(array $champs, float $montant, string $beneficiaire, ?string $date, string $lieu, ?string $currency): array
    {
        $errors = [];
        $texts = [];
        $put = function (string $k, string $text, int $pt) use (&$texts, $champs) {
            $texts[$k] = ['text' => $text, 'pt' => $pt] + $champs[$k];
        };
        $size = fn (string $k, string $v) => collect(self::TAILLES)->first(fn ($s) => mb_strlen($v) <= self::capacity($champs[$k]['w'], $s));

        $decimals = strtoupper((string) $currency) === 'TND' ? 3 : 2;
        $montant = round($montant, $decimals);
        $words = '';
        $figures = '';
        if ($montant <= 0) {
            $errors[] = 'Indiquez le montant.';
        } elseif ($montant >= 1000000000) {
            $errors[] = 'Montant trop grand.';
        } else {
            $figures = number_format($montant, $decimals, ',', ' ');
            $words = MontantEnLettres::format($montant, $currency);
        }

        foreach (['beneficiaire' => [trim($beneficiaire), 'Indiquez le bénéficiaire.'], 'lieu' => [trim($lieu), 'Indiquez le lieu.']] as $k => [$v, $missing]) {
            if ($v === '') {
                $errors[] = $missing;
            } elseif (preg_match('/\p{Arabic}/u', $v)) {
                $errors[] = self::LABELS[$k].' : écrivez en lettres latines, l’arabe ne s’imprime pas encore.';
            } elseif ($pt = $size($k, $v)) {
                $put($k, $v, $pt);
            } else {
                $errors[] = self::LABELS[$k].' : texte trop long pour la zone. Raccourcissez-le ou élargissez la zone.';
            }
        }

        if ($date && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            $put('date', $m[3].'/'.$m[2].'/'.$m[1], 10);
        } else {
            $errors[] = 'Indiquez la date.';
        }

        if ($figures !== '') {
            $v = '**'.$figures.'**';
            if ($pt = $size('chiffres', $v)) {
                $put('chiffres', $v, $pt);
            } else {
                $errors[] = 'La zone du montant en chiffres est trop étroite.';
            }

            $lines = null;
            foreach (self::TAILLES as $s) {
                $cap1 = self::capacity($champs['lettres1']['w'], $s);
                $cap2 = self::capacity($champs['lettres2']['w'], $s);
                // stars before and after, so nothing can be added by hand
                if (! $lines = self::wrap('** '.$words.' **', $cap1, $cap2)) {
                    continue;
                }
                $last = $lines[1] !== '' ? 1 : 0;
                $lines[$last] .= str_repeat('*', max(0, ($last ? $cap2 : $cap1) - mb_strlen($lines[$last])));
                if ($last === 0) {
                    $lines[1] = str_repeat('*', $cap2);
                }
                $put('lettres1', $lines[0], $s);
                $put('lettres2', $lines[1], $s);
                break;
            }
            if (! $lines) {
                $errors[] = 'Le montant en lettres ne tient pas sur les deux lignes : élargissez les zones.';
            }
        }

        return ['texts' => $texts, 'errors' => $errors, 'words' => $words, 'figures' => $figures];
    }
}
