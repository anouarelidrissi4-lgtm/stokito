<?php

namespace App\Support;

/**
 * An amount written out in French, for cheques (2026-12-08). Computed, never guessed: the same figures
 * always give the same words. ICU spells the number; the French rules it misses are added here.
 */
class MontantEnLettres
{
    public static function format(float $montant, ?string $currency): string
    {
        $base = strtoupper((string) $currency) === 'TND' ? 1000 : 100;
        [$one, $many, $sub] = Countries::words($currency ?: 'MAD');
        if (! $sub) {
            $base = 1;   // CFA francs have no subdivision
        }
        $minor = (int) round($montant * $base);
        $units = intdiv($minor, $base);
        $rest = $minor % $base;

        $unite = $units > 1 ? $many : $one;
        // « un million de dirhams », « deux millions d’euros »
        if ($units >= 1000000 && $units % 1000000 === 0) {
            $unite = (preg_match('/^[aeiouh]/iu', $unite) ? 'd’' : 'de ').$unite;
        }
        $out = self::nombre($units).' '.$unite;
        if ($rest) {
            $out .= ' et '.self::nombre($rest).' '.($rest > 1 ? $sub : rtrim($sub, 's'));
        }

        return mb_strtoupper(mb_substr($out, 0, 1)).mb_substr($out, 1);
    }

    public static function nombre(int $n): string
    {
        $s = (new \NumberFormatter('fr', \NumberFormatter::SPELLOUT))->format($n);
        $s = str_replace("\u{00AD}", '', $s);

        // « million » and « milliard » are nouns: quatre-vingts millions, deux cents millions
        $s = preg_replace('/quatre-vingt (?=milli)/u', 'quatre-vingts ', $s);

        return preg_replace('/((?:deux|trois|quatre|cinq|six|sept|huit|neuf) cent) (?=milli)/u', '$1s ', $s);
    }
}
