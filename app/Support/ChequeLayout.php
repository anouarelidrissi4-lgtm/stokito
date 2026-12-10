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
        'chiffres' => ['x' => 132, 'y' => 25, 'w' => 37],
        'lettres1' => ['x' => 9, 'y' => 37, 'w' => 138],
        'lettres2' => ['x' => 9, 'y' => 46, 'w' => 138],
        'beneficiaire' => ['x' => 31, 'y' => 25, 'w' => 89],
        'lieu' => ['x' => 23, 'y' => 59, 'w' => 60],
        'date' => ['x' => 133, 'y' => 11, 'w' => 36],
    ];

    /**
     * Moroccan cheques (2026-12-10): size and starting positions of each bank, taken from the FastCheque models
     * (figures top right, the words on two lines with the first one after « la somme de », « à l'ordre de »,
     * then « à ... le ... » on the last line). Banks not listed keep DEFAUT. A first test on plain paper is still worth it.
     */
    public const MODELES_MA = [
        // Banque Populaire
        ['re' => '/populaire|chaabi|bcp/iu', 'largeur' => 173, 'hauteur' => 79, 'champs' => [
            'chiffres' => ['x' => 129.5, 'y' => 2, 'w' => 31.8],
            'lettres1' => ['x' => 41.4, 'y' => 15, 'w' => 96.6],
            'lettres2' => ['x' => 11, 'y' => 21.4, 'w' => 127],
            'beneficiaire' => ['x' => 22, 'y' => 30, 'w' => 137.6],
            'lieu' => ['x' => 68, 'y' => 37, 'w' => 39.7],
            'date' => ['x' => 118, 'y' => 37, 'w' => 36],
        ]],
        // Attijariwafa bank
        ['re' => '/attijari|wafa/iu', 'largeur' => 176, 'hauteur' => 80, 'champs' => [
            'chiffres' => ['x' => 116, 'y' => 9, 'w' => 47.6],
            'lettres1' => ['x' => 41.4, 'y' => 12, 'w' => 95.2],
            'lettres2' => ['x' => 11, 'y' => 18.4, 'w' => 125.7],
            'beneficiaire' => ['x' => 25, 'y' => 28.5, 'w' => 137.6],
            'lieu' => ['x' => 73, 'y' => 36.5, 'w' => 39.7],
            'date' => ['x' => 119, 'y' => 36.5, 'w' => 36],
        ]],
        // Bank of Africa (BMCE)
        ['re' => '/bmce|africa/iu', 'largeur' => 172, 'hauteur' => 77, 'champs' => [
            'chiffres' => ['x' => 120, 'y' => 5.5, 'w' => 37],
            'lettres1' => ['x' => 41.4, 'y' => 12, 'w' => 91.3],
            'lettres2' => ['x' => 11, 'y' => 18.4, 'w' => 121.7],
            'beneficiaire' => ['x' => 25, 'y' => 27, 'w' => 132.3],
            'lieu' => ['x' => 84, 'y' => 32.5, 'w' => 34.4],
            'date' => ['x' => 120, 'y' => 32.5, 'w' => 36],
        ]],
        // CIH Bank
        ['re' => '/cih/iu', 'largeur' => 175, 'hauteur' => 79, 'champs' => [
            'chiffres' => ['x' => 124, 'y' => 0.2, 'w' => 45],
            'lettres1' => ['x' => 39.4, 'y' => 9, 'w' => 99.2],
            'lettres2' => ['x' => 9, 'y' => 15.3, 'w' => 129.6],
            'beneficiaire' => ['x' => 22, 'y' => 24, 'w' => 137.6],
            'lieu' => ['x' => 89, 'y' => 33, 'w' => 39.7],
            'date' => ['x' => 137, 'y' => 33, 'w' => 36],
        ]],
        // Credit Agricole du Maroc
        ['re' => '/agricole/iu', 'largeur' => 175, 'hauteur' => 80, 'champs' => [
            'chiffres' => ['x' => 129, 'y' => 5, 'w' => 45],
            'lettres1' => ['x' => 44.4, 'y' => 13, 'w' => 97.9],
            'lettres2' => ['x' => 14, 'y' => 18.9, 'w' => 128.3],
            'beneficiaire' => ['x' => 27, 'y' => 27.5, 'w' => 137.6],
            'lieu' => ['x' => 77.5, 'y' => 33, 'w' => 39.7],
            'date' => ['x' => 132, 'y' => 33, 'w' => 36],
        ]],
        // Saham Bank
        ['re' => '/saham|soci[eé]t[eé] g/iu', 'largeur' => 172, 'hauteur' => 81, 'champs' => [
            'chiffres' => ['x' => 120, 'y' => 5.5, 'w' => 37],
            'lettres1' => ['x' => 41.4, 'y' => 10, 'w' => 91.3],
            'lettres2' => ['x' => 11, 'y' => 16.4, 'w' => 121.7],
            'beneficiaire' => ['x' => 22, 'y' => 25.5, 'w' => 132.3],
            'lieu' => ['x' => 68, 'y' => 32.5, 'w' => 37],
            'date' => ['x' => 118, 'y' => 32.5, 'w' => 36],
        ]],
        // BMCI
        ['re' => '/bmci/iu', 'largeur' => 176, 'hauteur' => 80, 'champs' => [
            'chiffres' => ['x' => 120, 'y' => 9, 'w' => 47.6],
            'lettres1' => ['x' => 35.4, 'y' => 12, 'w' => 95.2],
            'lettres2' => ['x' => 5, 'y' => 18.4, 'w' => 125.7],
            'beneficiaire' => ['x' => 25, 'y' => 28.5, 'w' => 137.6],
            'lieu' => ['x' => 73, 'y' => 36.5, 'w' => 39.7],
            'date' => ['x' => 119, 'y' => 36.5, 'w' => 36],
        ]],
        // Credit du Maroc
        ['re' => '/cr[eé]dit du maroc/iu', 'largeur' => 174, 'hauteur' => 80, 'champs' => [
            'chiffres' => ['x' => 130, 'y' => 4, 'w' => 31.8],
            'lettres1' => ['x' => 53.3, 'y' => 14, 'w' => 86],
            'lettres2' => ['x' => 11, 'y' => 20.8, 'w' => 128.3],
            'beneficiaire' => ['x' => 32.5, 'y' => 30.5, 'w' => 129.6],
            'lieu' => ['x' => 106, 'y' => 37, 'w' => 34.4],
            'date' => ['x' => 130.5, 'y' => 37, 'w' => 36],
        ]],
        // Al Barid Bank
        ['re' => '/barid/iu', 'largeur' => 173, 'hauteur' => 79, 'champs' => [
            'chiffres' => ['x' => 119, 'y' => 7, 'w' => 45],
            'lettres1' => ['x' => 40.4, 'y' => 15, 'w' => 96.6],
            'lettres2' => ['x' => 10, 'y' => 21.4, 'w' => 127],
            'beneficiaire' => ['x' => 22, 'y' => 30, 'w' => 137.6],
            'lieu' => ['x' => 89, 'y' => 37, 'w' => 39.7],
            'date' => ['x' => 134, 'y' => 37, 'w' => 36],
        ]],
        // Bank Assafa
        ['re' => '/assafa|safa/iu', 'largeur' => 176, 'hauteur' => 80, 'champs' => [
            'chiffres' => ['x' => 116, 'y' => 8, 'w' => 47.6],
            'lettres1' => ['x' => 41.4, 'y' => 12, 'w' => 95.2],
            'lettres2' => ['x' => 11, 'y' => 18.4, 'w' => 125.7],
            'beneficiaire' => ['x' => 25, 'y' => 28.5, 'w' => 137.6],
            'lieu' => ['x' => 73, 'y' => 35.5, 'w' => 39.7],
            'date' => ['x' => 119, 'y' => 35.5, 'w' => 36],
        ]],
    ];

    /**
     * French cheques (2026-12-10): one form for every bank, standard NF K11-111 (175 x 80 mm, CMC7 line at the bottom).
     * The size is the one given for the standard; the positions are only a starting point (the paid text of the norm and
     * the CFONB sheet were not readable), so they stay « approximatives » until a French client shares a real one.
     */
    public const MODELE_FR = ['largeur' => 175, 'hauteur' => 80, 'champs' => self::DEFAUT, 'norme' => true];

    /** is the company of the signed-in user French? (the Moroccan bank models must not apply to its banks) */
    protected static function france(): bool
    {
        try {
            return strtoupper((string) \App\Models\Societe::current()->country_code) === 'FR';
        } catch (\Throwable) {
            return false;
        }
    }

    /** French cheques look the same whatever the bank: the layout validated for any French bank serves the others */
    protected static function modeleFrance(): array
    {
        $banques = array_map('mb_strtolower', Banks::LIST['FR']);
        try {
            $f = \App\Models\ChequeFormat::where('statut', 'valide')
                ->whereRaw('lower(banque) in ('.implode(',', array_fill(0, count($banques), '?')).')', $banques)
                ->latest('valide_at')->first();
        } catch (\Throwable) {
            $f = null;
        }

        return $f ? ['largeur' => (float) $f->largeur, 'hauteur' => (float) $f->hauteur, 'champs' => $f->champs, 'norme' => true] : self::MODELE_FR;
    }

    /** the model of a bank (size + positions), or null when we do not know it */
    public static function modele(string $banque = ''): ?array
    {
        $banque = trim($banque);
        if ($banque === '') {
            return null;
        }
        if ($partage = self::formatPartage($banque)) {
            return $partage;
        }
        if (self::france()) {
            return self::modeleFrance();
        }
        foreach (self::MODELES_MA as $m) {
            if (preg_match($m['re'], $banque)) {
                return $m;
            }
        }

        return preg_match('/(^|[^a-z])bp([^a-z]|$)/iu', $banque) ? self::MODELES_MA[0] : null;
    }

    /** the layout the owner validated for this bank (sent by a client), if any */
    protected static function formatPartage(string $banque): ?array
    {
        try {
            $f = \App\Models\ChequeFormat::where('statut', 'valide')->whereRaw('lower(banque) = ?', [mb_strtolower($banque)])->latest('valide_at')->first();
        } catch (\Throwable) {
            return null;
        }

        return $f ? ['largeur' => (float) $f->largeur, 'hauteur' => (float) $f->hauteur, 'champs' => $f->champs, 'verifie' => true] : null;
    }

    /** verifie (validated by the owner), norme (French standard, size sure), approximatif (FastCheque numbers) or generique (nothing known) */
    public static function statutFormat(string $banque): string
    {
        $m = self::modele($banque);
        if ($m === null) {
            return 'generique';
        }

        return ($m['verifie'] ?? false) ? 'verifie' : (($m['norme'] ?? false) ? 'norme' : 'approximatif');
    }

    /** the starting positions of a bank's cheque */
    public static function defaut(string $banque = ''): array
    {
        return self::modele($banque)['champs'] ?? self::DEFAUT;
    }

    /** width and height of a bank's cheque */
    public static function taille(string $banque = ''): array
    {
        $m = self::modele($banque);

        return $m ? [(float) $m['largeur'], (float) $m['hauteur']] : [self::LARGEUR, self::HAUTEUR];
    }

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
    public static function champs(?array $saved, float $largeur = self::LARGEUR, float $hauteur = self::HAUTEUR, string $banque = ''): array
    {
        $out = [];
        foreach (self::defaut($banque) as $k => $d) {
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

    /**
     * A drawn cheque around the zones, for the screen and « Aperçu PDF » only (never printed on a real cheque).
     * The labels follow the zones, so the picture stays right when they are moved.
     */
    public static function decor(array $c, float $largeur, float $hauteur, ?string $currency, string $banque): array
    {
        $out = [];
        $bloc = function (float $x, float $y, float $w, float $h, string $fond = 'transparent', string $bord = '0') use (&$out) {
            $out[] = ['type' => 'bloc', 'x' => round(max(0, $x), 1), 'y' => round(max(0, $y), 1), 'w' => round($w, 1), 'h' => round($h, 1), 'fond' => $fond, 'bord' => $bord];
        };
        $texte = function (float $x, float $y, string $t, float $taille = 2.4, string $couleur = '#52525b', bool $gras = false, array $plus = []) use (&$out) {
            $out[] = ['type' => 'texte', 'x' => round(max(0, $x), 1), 'y' => round(max(0, $y), 1), 'texte' => $t, 'taille' => $taille, 'couleur' => $couleur, 'gras' => $gras] + $plus;
        };

        // frame, header and watermark
        $bloc(0, 0, $largeur, 2.2, '#ffcc00');
        $texte(8, 7, 'CHÈQUE', 5, '#18181b', true, ['espace' => 0.12]);
        $texte(8, 14, mb_substr($banque, 0, 45), 2.8, '#3f3f46');
        $texte($largeur * 0.27, $hauteur * 0.46, 'SPÉCIMEN', 15, '#f6d5d2', true, ['angle' => -11]);

        // one dashed box per zone
        foreach (['date', 'beneficiaire', 'lettres1', 'lettres2', 'lieu', 'chiffres'] as $k) {
            $bloc($c[$k]['x'] - 1, $c[$k]['y'] - 1.4, $c[$k]['w'] + 2, 6.4, 'transparent', $k === 'chiffres' ? '1px solid #18181b' : '1px dashed #d4a900');
        }
        $texte($c['date']['x'] - 12, $c['date']['y'] + 0.6, 'DATE');
        $texte($c['beneficiaire']['x'] - 23, $c['beneficiaire']['y'] - 1, 'PAYEZ À');
        $texte($c['beneficiaire']['x'] - 23, $c['beneficiaire']['y'] + 2.4, 'L’ORDRE DE');
        $short = ['MAD' => 'DH', 'EUR' => '€', 'CHF' => 'CHF', 'XOF' => 'F CFA', 'XAF' => 'F CFA', 'TND' => 'DT', 'DZD' => 'DA'][strtoupper((string) $currency)] ?? 'DH';
        $texte($c['chiffres']['x'] - 9, $c['chiffres']['y'] + 0.3, $short, 3.2, '#18181b', true);
        $texte($c['lettres1']['x'] + $c['lettres1']['w'] + 4, $c['lettres1']['y'] + 0.6, mb_strtoupper(Countries::words($currency ?: 'MAD')[1]));
        $texte($c['lieu']['x'] - 15, $c['lieu']['y'] + 0.6, 'FAIT À');
        $bloc($largeur - 55, $hauteur - 10, 46, 0.35, '#18181b');
        $texte($largeur - 40, $hauteur - 7.5, 'Signature');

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
