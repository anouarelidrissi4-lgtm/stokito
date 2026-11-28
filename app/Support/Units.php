<?php

namespace App\Support;

use App\Models\Product;
use Illuminate\Support\Str;

/**
 * Units offered in the product forms (2026-11-28): a list to pick from instead of free text.
 * The company's own units keep their spelling (an existing « piece » is not doubled by « pièce », nor « M3 » by « m³ »),
 * standard units come first in this order, the company's other units after them.
 */
class Units
{
    public const STANDARD = ['pièce', 'unité', 'kg', 'g', 'tonne', 'm', 'ml', 'm²', 'm³', 'litre', 'barre', 'feuille', 'rouleau',
        'boîte', 'carton', 'paquet', 'sac', 'bidon', 'pot', 'lot', 'palette', 'heure', 'jour', 'forfait'];

    public static function key(?string $u): string
    {
        return Str::lower(Str::ascii(trim((string) $u)));
    }

    /** The company's spelling of a unit (« pièce » → « piece » if that is what its products use), for the default value of a new product. */
    public static function normalize(string $unit): string
    {
        foreach (self::options() as $o) {
            if (self::key($o) === self::key($unit)) {
                return $o;
            }
        }

        return $unit;
    }

    public static function options(?string $current = null): array
    {
        $used = Product::query()->whereNotNull('unit')->where('unit', '!=', '')
            ->distinct()->orderBy('unit')->limit(100)->pluck('unit')->all();
        $spelling = [];
        foreach (array_merge($used, [$current]) as $u) {
            $u = trim((string) $u);
            if ($u !== '' && ! isset($spelling[self::key($u)])) {
                $spelling[self::key($u)] = $u;
            }
        }
        $out = [];
        foreach (self::STANDARD as $u) {
            $out[self::key($u)] = $spelling[self::key($u)] ?? $u;
        }
        foreach ($spelling as $k => $u) {
            $out[$k] ??= $u;
        }

        return array_values($out);
    }
}
