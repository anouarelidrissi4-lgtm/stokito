<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * One typed line becomes a cheque (2026-12-08): « attijari 15k Atlas Transport fin du mois ».
 * Plain rules, no AI: instant, free, and it never guesses an amount when two numbers could be it.
 */
class ChequeSaisie
{
    /** short names people type => what the bank's full name contains */
    protected const ALIAS = [
        'attijari' => 'attijari', 'wafa' => 'attijari', 'bp' => 'populaire', 'chaabi' => 'populaire', 'banque populaire' => 'populaire',
        'cih' => 'cih', 'bmce' => 'bank of africa', 'boa' => 'bank of africa', 'barid' => 'barid', 'saham' => 'saham', 'sgma' => 'saham',
        'bmci' => 'bmci', 'cdm' => 'credit du maroc', 'credit du maroc' => 'credit du maroc', 'credit agricole' => 'credit agricole', 'cfg' => 'cfg',
        'bnp' => 'bnp', 'societe generale' => 'societe generale', 'credit mutuel' => 'credit mutuel', 'lcl' => 'lcl',
    ];

    protected const DATE = '(aujourd[\'’ ]?hui|lyouma?|demain|ghdd?a|ghedda|a[kq]h[ei]r\s+(?:ch?har|chhar)|fin\s+(?:du\s+|de\s+)?mois|dans\s+\d{1,3}\s*(?:jours?|j)|\d{1,2}[\/-]\d{1,2}(?:[\/-]\d{2,4})?)';

    /** @return array{banque?: string, montant?: float, beneficiaire?: string, date?: string, echeance?: string, numero?: string, motif?: string, problemes: string[]} */
    public static function parse(string $saisie, array $banques, array $beneficiaires, ?Carbon $today = null): array
    {
        $today = ($today ?? now())->copy()->startOfDay();
        $s = ' '.trim(preg_replace('/\s+/u', ' ', str_replace(["\u{00A0}", "\u{202F}"], ' ', $saisie))).' ';
        $out = ['problemes' => []];
        $take = function (string $regex) use (&$s): ?array {
            if (! preg_match($regex, $s, $m)) {
                return null;
            }
            $s = preg_replace($regex, ' ', $s, 1);

            return $m;
        };

        if ($m = $take('/(?<=\s)(?:motif|pay[eé] pour)\s*:?\s*(.+?)\s*$/iu')) {
            $out['motif'] = trim($m[1]);
        }
        if ($m = $take('/(?<=\s)(?:ch[eè]que\s+)?(?:n[°º]|n°\.|num[eé]ro|num)\s*:?\s*(\d{1,12})(?=\s)/iu')) {
            $out['numero'] = $m[1];
        }
        foreach (['echeance' => '(?:[eé]ch[eé]ance|ech)\s*:?\s*', 'date' => '(?:(?:date|le)\s*:?\s*)?'] as $key => $prefix) {
            if ($m = $take('/(?<=\s)'.$prefix.self::DATE.'(?=\s)/iu')) {
                if ($d = self::date($m[1], $today)) {
                    $out[$key] = $d;
                } else {
                    $out['problemes'][] = 'Date impossible : « '.$m[1].' ».';
                }
            }
        }

        // the bank, by its full name or the short one people use
        $norm = fn (string $v) => trim(preg_replace('/[^a-z0-9]+/', ' ', Str::lower(Str::ascii($v))));
        $names = [];
        foreach ($banques as $b) {
            $names[$norm($b)] = $b;
            $names[$norm(preg_replace('/\(.*?\)/u', '', $b))] = $b;
        }
        foreach (self::ALIAS as $alias => $needle) {
            foreach ($banques as $b) {
                if (str_contains($norm($b), $needle)) {
                    $names[$alias] ??= $b;
                    break;
                }
            }
        }
        uksort($names, fn ($a, $b) => strlen($b) <=> strlen($a));
        $words = preg_split('/\s+/u', trim($s), -1, PREG_SPLIT_NO_EMPTY);
        foreach ($names as $name => $bank) {
            $n = count(explode(' ', (string) $name));
            for ($i = 0; $i + $n <= count($words); $i++) {
                if ($norm(implode(' ', array_slice($words, $i, $n))) === (string) $name) {
                    $out['banque'] = $bank;
                    array_splice($words, $i, $n);
                    if (isset($words[$i]) && in_array($norm($words[$i]), ['bank', 'cheque'], true)) {
                        array_splice($words, $i, 1);
                    }
                    break 2;
                }
            }
        }
        $s = ' '.implode(' ', $words).' ';

        // the amount: 15000 · 15 000,50 · 15.000 · 15k · 1,5k, with or without the currency
        $regex = '/(?<![\p{L}\d.,])(\d{1,3}(?:[ .]\d{3})+|\d+)(?:[,.](\d{1,3}))?(\s?k|\s+mille)?(\s?(?:dhs?|dirhams?|mad|€|euros?|eur|dt|da|f ?cfa))?(?![\p{L}\d])/iu';
        preg_match_all($regex, $s, $all, PREG_SET_ORDER);
        $sure = array_values(array_filter($all, fn ($m) => trim(($m[3] ?? '').($m[4] ?? '')) !== ''));
        $pick = count($sure) === 1 ? $sure[0] : (count($all) === 1 ? $all[0] : null);
        if ($pick) {
            $value = (float) (str_replace([' ', '.'], '', $pick[1]).'.'.($pick[2] ?? '0'));
            $out['montant'] = round(trim($pick[3] ?? '') !== '' ? $value * 1000 : $value, 3);
            $s = preg_replace('/(?<![\p{L}\d.,])'.preg_quote($pick[0], '/').'(?![\p{L}\d])/u', ' ', $s, 1);
        } elseif ($all) {
            $out['problemes'][] = 'Plusieurs nombres : ajoutez « dh » après le montant.';
        }

        // what is left is the name on the cheque
        $rest = trim(preg_replace('/\s+/u', ' ', $s), " \t,;:.-");
        do {
            $before = $rest;
            $rest = trim(preg_replace('/^(?:ch[eè]que|[aà] l[\'’ ]ordre de|ordre de|pour|[aà]|de|le)(?=\s|$)|(?<=\s)(?:ch[eè]que|le|[aà]|pour|date)$/iu', '', $rest), " \t,;:.-");
        } while ($rest !== $before);

        if ($rest !== '' && ! ($out['problemes'] && ! $pick && $all)) {
            $wanted = $norm($rest);
            $exact = collect($beneficiaires)->first(fn ($b) => $norm($b) === $wanted);
            $close = strlen($wanted) >= 3 ? collect($beneficiaires)->filter(fn ($b) => str_contains(' '.$norm($b).' ', ' '.$wanted.' ')) : collect();
            $out['beneficiaire'] = $exact ?? ($close->count() === 1 ? $close->first() : $rest);
        }

        return $out;
    }

    protected static function date(string $v, Carbon $today): ?string
    {
        $v = Str::lower($v);
        if (str_starts_with($v, 'aujourd') || str_starts_with($v, 'lyoum')) {
            return $today->toDateString();
        }
        if ($v === 'demain' || str_starts_with($v, 'gh')) {
            return $today->copy()->addDay()->toDateString();
        }
        if (str_starts_with($v, 'fin') || preg_match('/^a[kq]h/', $v)) {
            return $today->copy()->endOfMonth()->toDateString();
        }
        if (str_starts_with($v, 'dans')) {
            return $today->copy()->addDays((int) preg_replace('/\D+/', '', $v))->toDateString();
        }
        $p = preg_split('/[\/-]/', $v);
        $year = isset($p[2]) ? (int) (strlen($p[2]) === 2 ? '20'.$p[2] : $p[2]) : $today->year;
        if (! checkdate((int) $p[1], (int) $p[0], $year)) {
            return null;
        }
        $d = Carbon::create($year, (int) $p[1], (int) $p[0]);
        // « 15/01 » typed in December means next January
        if (! isset($p[2]) && $d->lt($today->copy()->subDays(60))) {
            $d->addYear();
        }

        return $d->toDateString();
    }
}
