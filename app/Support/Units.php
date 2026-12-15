<?php

namespace App\Support;

use App\Models\Product;
use Illuminate\Support\Str;

/**
 * Units offered in the product forms: a list to pick from instead of free text (2026-11-28), reduced to seven full
 * names (2026-11-30). Units a company already uses stay in the list; another spelling of a standard unit
 * (« piece », « kg », « M3 »…) is not listed a second time, and is kept on the product that has it.
 */
class Units
{
    public const STANDARD = ['Unité', 'Kilogramme', 'Litre', 'Mètre Carré', 'Mètre Cube', 'Mètre Linéaire', 'Rouleau'];

    public const DEFAULT = 'Unité';

    private const ALIASES = [
        'piece' => 'unite', 'pieces' => 'unite', 'pc' => 'unite', 'pcs' => 'unite', 'u' => 'unite', 'unites' => 'unite',
        'kg' => 'kilogramme', 'kilo' => 'kilogramme', 'l' => 'litre', 'litres' => 'litre',
        'm2' => 'metre carre', 'm3' => 'metre cube', 'm' => 'metre lineaire', 'ml' => 'metre lineaire', 'metre' => 'metre lineaire',
        'rouleaux' => 'rouleau',
    ];

    /** Measures a line needs for this unit: 1 = length (linear metre), 2 = length and width (square metre). */
    public static function dimensions(?string $unit): int
    {
        return match (self::key($unit)) {
            'metre lineaire' => 1,
            'metre carre' => 2,
            default => 0,
        };
    }

    /** « 10 × 6 m » or « 4 × 3 m × 1,25 m » for a document line, null when it was typed as a plain quantity. */
    public static function detail(object $line): ?string
    {
        if (! $line->nombre || ! $line->longueur) {
            return null;
        }
        $n = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, ',', ' '), '0'), ',');

        return $n($line->nombre).' × '.$n($line->longueur).' m'.($line->largeur ? ' × '.$n($line->largeur).' m' : '');
    }

    /** Reads back the detail written at the end of a till line (« Tôle · 4 × 3 m × 1,25 m »), [] when there is none. */
    public static function parseDetail(string $designation): array
    {
        $num = '(\d[\d ]*(?:,\d+)?)';
        if (! preg_match('/ · '.$num.' × '.$num.' m(?: × '.$num.' m)?$/u', $designation, $m)) {
            return [];
        }
        $f = fn ($v) => (float) str_replace([' ', ','], ['', '.'], $v);

        return ['nombre' => $f($m[1]), 'longueur' => $f($m[2]), 'largeur' => isset($m[3]) ? $f($m[3]) : ''];
    }

    /** Short form shown in lists and on documents (2026-12-10): « Mètre Linéaire » -> ml; the other units stay as they are. */
    public static function short(?string $unit): string
    {
        return match (self::key($unit)) {
            'metre lineaire' => 'ml',
            'metre carre' => 'm²',
            'metre cube' => 'm³',
            default => trim((string) $unit),
        };
    }

    /** « 10 × 6 m = 60 ml » for a line typed as pieces x length, « 60 ml » for a plain quantity. */
    public static function qtyText(object $line, ?string $unit): string
    {
        $q = rtrim(rtrim(number_format((float) $line->quantity, 3, ',', ' '), '0'), ',');
        $u = trim($q.' '.self::short($unit));
        $d = self::detail($line);

        return $d ? $d.' = '.$u : $u;
    }

    /** « 10 × 6 kg = 60 kg » (quantity × weight of one unit = total weight) for a line bought by weight, null without a weight (2026-12-15). */
    public static function poidsText($quantity, $poids): ?string
    {
        $q = (float) $quantity;
        $p = (float) $poids;
        if ($q <= 0 || $p <= 0) {
            return null;
        }
        $n = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, ',', ' '), '0'), ',');

        return $n($q).' × '.$n($p).' kg = '.$n($q * $p).' kg';
    }

    /** same key = same unit */
    public static function key(?string $u): string
    {
        $k = Str::lower(Str::ascii(trim((string) $u)));

        return self::ALIASES[$k] ?? $k;
    }

    public static function options(?string $current = null): array
    {
        $out = [];
        foreach (self::STANDARD as $u) {
            $out[self::key($u)] = $u;
        }
        // the product being edited keeps its own spelling, in place of the standard name
        $current = trim((string) $current);
        if ($current !== '') {
            $out[self::key($current)] = $current;
        }
        $used = Product::query()->whereNotNull('unit')->where('unit', '!=', '')
            ->distinct()->orderBy('unit')->limit(100)->pluck('unit')->all();
        foreach ($used as $u) {
            $u = trim((string) $u);
            if ($u !== '') {
                $out[self::key($u)] ??= $u;
            }
        }

        return array_values($out);
    }
}
