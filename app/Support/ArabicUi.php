<?php

namespace App\Support;

/**
 * Arabic interface for the screens whose texts are still written in French in the
 * views and components (2026-12-20). When the locale is "ar", the HTML sent to the
 * browser (full pages and Livewire updates) has its visible French texts replaced
 * from lang/ar_ui.php: whole text nodes and a few attributes (placeholder, title,
 * aria-label, alt, confirm messages, button values). Only exact matches are replaced,
 * so user data (product names, clients, notes) and form values are never touched.
 */
class ArabicUi
{
    private static ?array $dict = null;

    /** Dictionary file, lang/ar_ui.php by default. */
    public static ?string $path = null;

    /** Attributes whose value is a visible text. */
    private const ATTRS = ['placeholder', 'title', 'aria-label', 'alt', 'wire:confirm', 'data-confirm', 'data-title', 'label'];

    /** Alpine/JS attributes where quoted string literals may be visible texts. */
    private const JS_ATTRS = ['x-text', 'x-html', ':title', ':placeholder', ':aria-label', 'x-bind:title', 'x-bind:placeholder', 'x-on:click', '@click', 'onclick', 'onsubmit', 'x-data'];

    private const TAG = '~(<!--.*?-->|<[a-zA-Z/!][^"\'>]*(?:(?:"[^"]*"|\'[^\']*\')[^"\'>]*)*>)~s';

    public static function dict(): array
    {
        return self::$dict ??= require (self::$path ?? lang_path('ar_ui.php'));
    }

    public static function html(string $html): string
    {
        if ($html === '' || ! preg_match('/[A-Za-zÀ-ÿ]{2}/u', $html)) {
            return $html;
        }
        $parts = preg_split(self::TAG, $html, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        if ($parts === false) {
            return $html;
        }
        $skip = null; // inside <script>, <style>, <textarea>
        foreach ($parts as $i => $part) {
            if ($part[0] === '<' && preg_match('~^<(/?)([a-zA-Z][\w:-]*)~', $part, $m)) {
                $name = strtolower($m[2]);
                if ($skip !== null) {
                    if ($m[1] === '/' && $name === $skip) {
                        $skip = null;
                    }
                    continue;
                }
                if ($m[1] === '' && in_array($name, ['script', 'style', 'textarea'], true) && ! str_ends_with($part, '/>')) {
                    $skip = $name;
                }
                if ($m[1] === '') {
                    $parts[$i] = self::tag($part, $name);
                }
                continue;
            }
            if ($skip === 'script' && $part[0] !== '<') {
                $parts[$i] = self::script($part);
                continue;
            }
            if ($skip !== null || $part[0] === '<') {
                continue;
            }
            $parts[$i] = self::textNode($part);
        }

        return implode('', $parts);
    }

    /** Livewire update response: translate each component's rendered HTML only. */
    public static function livewireJson(string $json): string
    {
        $data = json_decode($json, true);
        if (! is_array($data) || ! isset($data['components']) || ! is_array($data['components'])) {
            return $json;
        }
        $changed = false;
        foreach ($data['components'] as $k => $c) {
            if (isset($c['effects']['html']) && is_string($c['effects']['html'])) {
                $new = self::html($c['effects']['html']);
                if ($new !== $c['effects']['html']) {
                    $data['components'][$k]['effects']['html'] = $new;
                    $changed = true;
                }
            }
        }

        // notifications sent with the response (stk-toast, stk-confirm)
        foreach ($data['components'] as $k => $c) {
            foreach (($c['effects']['dispatches'] ?? []) as $j => $d) {
                foreach ((array) ($d['params'] ?? []) as $p => $v) {
                    if (is_string($v) && $p !== 'type' && ($ar = self::lookup($v)) !== null) {
                        $data['components'][$k]['effects']['dispatches'][$j]['params'][$p] = $ar;
                        $changed = true;
                    }
                }
            }
        }

        return $changed ? json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : $json;
    }

    /** Fixed texts written by the layout's own scripts (notifications). */
    private const SCRIPT_TEXTS = [
        "'Tout est enregistré. Vous pouvez continuer.'" => "'تم حفظ كل شيء. يمكنك المتابعة.'",
        "'Action non autorisée pour votre compte.'" => "'إجراء غير مسموح لحسابك.'",
        "'Une erreur est survenue (' + f.status + '). Réessayez ou contactez le support.'" => "'حدث خطأ (' + f.status + '). أعد المحاولة أو تواصل مع الدعم.'",
        'aria-label="Fermer"' => 'aria-label="إغلاق"',
    ];

    private static function script(string $js): string
    {
        foreach (self::SCRIPT_TEXTS as $fr => $ar) {
            if (str_contains($js, $fr)) {
                $js = str_replace($fr, $ar, $js);
            }
        }

        return $js;
    }

    private static function textNode(string $raw): string
    {
        if (! preg_match('/[A-Za-zÀ-ÿ]{2}/u', $raw)) {
            return $raw;
        }
        $text = html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $ar = self::lookup($text);
        if ($ar === null) {
            return $raw;
        }
        preg_match('/^\s*/u', $raw, $lead);
        preg_match('/\s*$/u', $raw, $trail);

        return $lead[0].htmlspecialchars($ar, ENT_NOQUOTES, 'UTF-8', false).$trail[0];
    }

    private static function tag(string $tag, string $name): string
    {
        if (! preg_match('/[A-Za-zÀ-ÿ]{2}/u', $tag)) {
            return $tag;
        }
        $isButtonInput = $name === 'input' && preg_match('/\stype\s*=\s*["\']?(submit|button|reset)\b/i', $tag);

        return preg_replace_callback('/(\s)([@:\w.-]+)(\s*=\s*)("([^"]*)"|\'([^\']*)\')/u', function ($m) use ($isButtonInput) {
            $attr = strtolower($m[2]);
            $quote = $m[4][0];
            $val = $quote === '"' ? $m[5] : ($m[6] ?? '');
            if (in_array($attr, self::ATTRS, true) || ($attr === 'value' && $isButtonInput)) {
                $ar = self::lookup(html_entity_decode($val, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                if ($ar !== null) {
                    return $m[1].$m[2].$m[3].$quote.htmlspecialchars($ar, ENT_QUOTES, 'UTF-8', false).$quote;
                }

                return $m[0];
            }
            if (in_array($attr, self::JS_ATTRS, true) || str_starts_with($attr, 'x-on:') || str_starts_with($attr, '@')) {
                $new = self::jsLiterals($val);

                return $new === $val ? $m[0] : $m[1].$m[2].$m[3].$quote.$new.$quote;
            }

            return $m[0];
        }, $tag) ?? $tag;
    }

    /** Replace quoted JS string literals ('…' or &#039;…&#039; or &quot;…&quot;) that are known texts. */
    private static function jsLiterals(string $val): string
    {
        return preg_replace_callback("/(&#0?39;|&apos;|'|&quot;)((?:(?!\\1)[^\\\\'\"<>{}])+?)\\1/u", function ($m) {
            $text = html_entity_decode($m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if (! preg_match('/[A-Za-zÀ-ÿ]{2}/u', $text) || ! str_contains($text, ' ') && mb_strlen($text) < 4) {
                return $m[0];
            }
            $ar = self::lookup($text, false);

            return $ar === null ? $m[0] : $m[1].htmlspecialchars($ar, ENT_QUOTES, 'UTF-8', false).$m[1];
        }, $val) ?? $val;
    }

    /** Exact text → Arabic; then "+ x", "x :", "x (3)", "12 x", "Label : value", "a · b", and the patterns. */
    public static function lookup(string $text, bool $patterns = true, int $depth = 0): ?string
    {
        $t = trim(preg_replace('/\s+/u', ' ', $text));
        if ($t === '' || mb_strlen($t) > 600 || $depth > 3) {
            return null;
        }
        $exact = self::dict()['exact'];
        if (isset($exact[$t])) {
            return $exact[$t];
        }
        // "+ Nouveau", "← Retour", "· x", "Date :", "Supprimer ?", "Chargement…"
        if (preg_match('/^(\+\s*|←\s*|·\s*)?(.*?)(\s*(?:\?|:|\*|…|\.\.\.|\.)\s*)?$/u', $t, $m) && $m[2] !== '' && $m[2] !== $t) {
            $ar = $exact[$m[2]] ?? $exact[mb_strtoupper(mb_substr($m[2], 0, 1)).mb_substr($m[2], 1)] ?? null;
            if ($ar !== null) {
                $suffix = trim($m[3] ?? '');
                $suffix = match ($suffix) { '?' => '؟', '*' => ' *', default => $suffix };

                return trim(($m[1] ?? '').$ar.$suffix);
            }
        }
        // "À encaisser (9)"
        if (preg_match('/^(.+?) \((\d[\d\s,.]*)\)$/u', $t, $m) && ($ar = self::lookup($m[1], false, $depth + 1)) !== null) {
            return $ar.' ('.$m[2].')';
        }
        // "300 barre", "150,00 / jour"
        if (preg_match('/^([-+−]?\d[\d\s\x{00a0}\x{202f},.]*)\s+(\D.*)$/u', $t, $m) && ($ar = self::lookup($m[2], false, $depth + 1)) !== null) {
            return $m[1].' '.$ar;
        }
        // "Dépense : Loyer", "SIRET / N° TVA : 001…"
        if (preg_match('/^([^:]{2,60}?) ?: (.+)$/u', $t, $m) && ($ar = self::lookup($m[1], false, $depth + 1)) !== null) {
            return $ar.': '.(self::lookup($m[2], false, $depth + 1) ?? $m[2]);
        }
        // "16/12/2026 · Commandé", "Présent — 01/12"
        foreach ([' · ', ' — '] as $sep) {
            if (str_contains($t, $sep)) {
                $hit = false;
                $parts = array_map(function ($p) use (&$hit, $depth) {
                    $ar = self::lookup($p, true, $depth + 1);
                    $hit = $hit || $ar !== null;

                    return $ar ?? $p;
                }, explode($sep, $t));
                if ($hit) {
                    return implode($sep, $parts);
                }
            }
        }
        // an Arabic validation message with a French field name: «désignation» إلزامي.
        if (str_contains($t, '«') && preg_match('/[\x{0600}-\x{06FF}]/u', $t)) {
            $hit = false;
            $out = preg_replace_callback('/«\s*([^«»]+?)\s*»/u', function ($m) use (&$hit, $depth) {
                $ar = self::lookup($m[1], false, $depth + 1);
                $hit = $hit || $ar !== null;

                return '«'.($ar ?? $m[1]).'»';
            }, $t);
            if ($hit) {
                return $out;
            }
        }
        if (! $patterns) {
            return null;
        }
        foreach (self::dict()['patterns'] as $rx => $ar) {
            if (! preg_match($rx, $t, $m)) {
                continue;
            }
            $vals = [];
            foreach (array_slice($m, 1) as $v) {
                $tr = self::lookup($v, false, $depth + 1);
                // a capture that is itself French text means the pattern caught a sentence, not a value
                if ($tr === null && preg_match('/(^|[\s(])[a-zà-ÿ’\']{4,}/u', $v) && ! preg_match('/[«"]/u', $ar)) {
                    continue 2;
                }
                $vals[] = $tr ?? $v;
            }
            $n = 0;

            return preg_replace_callback('/§/u', function () use (&$n, $vals) {
                return $vals[$n++] ?? '';
            }, $ar);
        }

        return null;
    }
}
