<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/**
 * Arabic text in the PDFs (2026-12-24). dompdf cannot join Arabic letters nor write right to left, so product and
 * client names in Arabic came out as « ?????? ». This joins the letters (presentation forms), puts the words in visual
 * order and wraps the Arabic parts in DejaVu Sans (which has those glyphs). Text without Arabic is only escaped.
 */
class PdfText
{
    /** letter => [isolated, final, initial, medial] (0 = form does not exist) */
    private const FORMS = [
        0x621 => [0xFE80, 0, 0, 0], 0x622 => [0xFE81, 0xFE82, 0, 0], 0x623 => [0xFE83, 0xFE84, 0, 0], 0x624 => [0xFE85, 0xFE86, 0, 0],
        0x625 => [0xFE87, 0xFE88, 0, 0], 0x626 => [0xFE89, 0xFE8A, 0xFE8B, 0xFE8C], 0x627 => [0xFE8D, 0xFE8E, 0, 0],
        0x628 => [0xFE8F, 0xFE90, 0xFE91, 0xFE92], 0x629 => [0xFE93, 0xFE94, 0, 0], 0x62A => [0xFE95, 0xFE96, 0xFE97, 0xFE98],
        0x62B => [0xFE99, 0xFE9A, 0xFE9B, 0xFE9C], 0x62C => [0xFE9D, 0xFE9E, 0xFE9F, 0xFEA0], 0x62D => [0xFEA1, 0xFEA2, 0xFEA3, 0xFEA4],
        0x62E => [0xFEA5, 0xFEA6, 0xFEA7, 0xFEA8], 0x62F => [0xFEA9, 0xFEAA, 0, 0], 0x630 => [0xFEAB, 0xFEAC, 0, 0],
        0x631 => [0xFEAD, 0xFEAE, 0, 0], 0x632 => [0xFEAF, 0xFEB0, 0, 0], 0x633 => [0xFEB1, 0xFEB2, 0xFEB3, 0xFEB4],
        0x634 => [0xFEB5, 0xFEB6, 0xFEB7, 0xFEB8], 0x635 => [0xFEB9, 0xFEBA, 0xFEBB, 0xFEBC], 0x636 => [0xFEBD, 0xFEBE, 0xFEBF, 0xFEC0],
        0x637 => [0xFEC1, 0xFEC2, 0xFEC3, 0xFEC4], 0x638 => [0xFEC5, 0xFEC6, 0xFEC7, 0xFEC8], 0x639 => [0xFEC9, 0xFECA, 0xFECB, 0xFECC],
        0x63A => [0xFECD, 0xFECE, 0xFECF, 0xFED0], 0x641 => [0xFED1, 0xFED2, 0xFED3, 0xFED4], 0x642 => [0xFED5, 0xFED6, 0xFED7, 0xFED8],
        0x643 => [0xFED9, 0xFEDA, 0xFEDB, 0xFEDC], 0x644 => [0xFEDD, 0xFEDE, 0xFEDF, 0xFEE0], 0x645 => [0xFEE1, 0xFEE2, 0xFEE3, 0xFEE4],
        0x646 => [0xFEE5, 0xFEE6, 0xFEE7, 0xFEE8], 0x647 => [0xFEE9, 0xFEEA, 0xFEEB, 0xFEEC], 0x648 => [0xFEED, 0xFEEE, 0, 0],
        0x649 => [0xFEEF, 0xFEF0, 0, 0], 0x64A => [0xFEF1, 0xFEF2, 0xFEF3, 0xFEF4],
        // letters used for Darija / Persian: پ چ ڤ گ
        0x67E => [0xFB56, 0xFB57, 0xFB58, 0xFB59], 0x686 => [0xFB7A, 0xFB7B, 0xFB7C, 0xFB7D], 0x6A4 => [0xFB6A, 0xFB6B, 0xFB6C, 0xFB6D],
        0x6AF => [0xFB92, 0xFB93, 0xFB94, 0xFB95],
    ];

    /** lam + alef: alef variant => [isolated, final] */
    private const LAM_ALEF = [0x627 => [0xFEFB, 0xFEFC], 0x623 => [0xFEF7, 0xFEF8], 0x625 => [0xFEF9, 0xFEFA], 0x622 => [0xFEF5, 0xFEF6]];

    public static function hasArabic(?string $s): bool
    {
        return $s !== null && preg_match('/\p{Arabic}/u', $s) === 1;
    }

    /** safe HTML for a Blade {!! !!}: escaped, Arabic joined and in visual order */
    public static function html(?string $s): HtmlString
    {
        $s = (string) $s;
        if (! self::hasArabic($s)) {
            return new HtmlString(e($s));
        }
        // runs: Arabic words (and the spaces between two of them) versus the rest
        preg_match_all('/[\x{0600}-\x{06FF}\x{FB50}-\x{FDFF}\x{FE70}-\x{FEFF}]+(?:\s+[\x{0600}-\x{06FF}\x{FB50}-\x{FDFF}\x{FE70}-\x{FEFF}]+)*|[^\x{0600}-\x{06FF}\x{FB50}-\x{FDFF}\x{FE70}-\x{FEFF}]+/u', $s, $m);
        $runs = [];
        foreach ($m[0] as $run) {
            $ar = self::hasArabic($run);
            $runs[] = ['ar' => $ar, 'text' => $run];
        }
        // paragraph direction = first strong character
        $rtl = $runs[0]['ar'] || (preg_match('/^[\s\d\p{P}]*$/u', $runs[0]['text']) && isset($runs[1]) && $runs[1]['ar']);
        $out = [];
        foreach ($runs as $r) {
            $out[] = $r['ar']
                ? '<span style="font-family: DejaVu Sans, Helvetica, Arial, sans-serif; font-size: 1.15em;">'.e(self::reverse(self::shape($r['text']))).'</span>'
                : e($r['text']);
        }
        if ($rtl) {
            $out = array_reverse($out);
        }

        return new HtmlString(implode('', $out));
    }

    /** join the letters of one Arabic run (logical order in, logical order out, presentation forms) */
    public static function shape(string $run): string
    {
        $cps = array_map('mb_ord', mb_str_split($run));
        $n = count($cps);
        $isMark = fn ($c) => ($c >= 0x64B && $c <= 0x65F) || $c === 0x670;
        $dual = fn ($c) => isset(self::FORMS[$c]) && self::FORMS[$c][2] !== 0;
        $joins = fn ($c) => isset(self::FORMS[$c]) && $c !== 0x621;   // can be joined to by the letter before it
        $res = [];
        for ($i = 0; $i < $n; $i++) {
            $c = $cps[$i];
            if (! isset(self::FORMS[$c])) {
                $res[] = $c;   // digits, spaces, marks, other letters: unchanged

                continue;
            }
            // previous / next letter, marks are skipped
            $p = $i - 1;
            while ($p >= 0 && $isMark($cps[$p])) {
                $p--;
            }
            $q = $i + 1;
            while ($q < $n && $isMark($cps[$q])) {
                $q++;
            }
            $prevJoin = $p >= 0 && $dual($cps[$p]);
            if ($c === 0x644 && $q < $n && isset(self::LAM_ALEF[$cps[$q]])) {
                $res[] = self::LAM_ALEF[$cps[$q]][$prevJoin ? 1 : 0];
                $i = $q;   // the alef is part of the ligature

                continue;
            }
            $nextJoin = $dual($c) && $q < $n && $joins($cps[$q]);
            [$iso, $fin, $ini, $med] = self::FORMS[$c];
            if ($prevJoin && $nextJoin && $med) {
                $res[] = $med;
            } elseif ($prevJoin && $fin) {
                $res[] = $fin;
            } elseif ($nextJoin && $ini) {
                $res[] = $ini;
            } else {
                $res[] = $iso;
            }
        }

        return implode('', array_map('mb_chr', $res));
    }

    /** visual order of an RTL run: letters reversed, digits and Latin pieces inside it keep their reading order */
    private static function reverse(string $s): string
    {
        $parts = preg_split('/([0-9A-Za-z.,\-\/]+)/u', $s, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        $parts = array_reverse($parts);

        return implode('', array_map(fn ($p) => preg_match('/^[0-9A-Za-z.,\-\/]+$/', $p) ? $p : implode('', array_reverse(mb_str_split($p))), $parts));
    }
}
