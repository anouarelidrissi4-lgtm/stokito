<?php

namespace App\Support;

use App\Models\Facture;
use App\Models\Societe;
use Illuminate\Support\Facades\Storage;

/**
 * « Facture sur papier à en-tête » (2026-12-27): a company with its own invoice design (Yordis). The waves, logo,
 * watermark and legal footer are one background picture (societe.facture_fond_path); only the figures are written
 * on it, at the places of the company's own model. Delivery notes and purchase orders are not concerned.
 */
class FactureEntete
{
    public static function enabled(?Societe $societe = null): bool
    {
        $p = ($societe ?? Societe::current())->facture_fond_path;

        return $p && Storage::disk('public')->exists($p);
    }

    /** @param  iterable<Facture>  $factures */
    public static function pdf(iterable $factures, ?Societe $societe = null): \Barryvdh\DomPDF\PDF
    {
        $societe ??= Societe::current();
        // the folder where dompdf keeps the measures of the fonts
        if (! is_dir(storage_path('fonts'))) {
            @mkdir(storage_path('fonts'), 0775, true);
        }

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.facture_entete', self::vue($factures, $societe))
            ->setPaper('a4')->setOption('isFontSubsettingEnabled', true);
    }

    /** @param  iterable<Facture>  $factures */
    public static function vue(iterable $factures, Societe $societe): array
    {
        $cachet = self::cachet($societe);
        $taille = $cachet ? @getimagesize($cachet) : false;

        return [
            'fond' => 'data:image/png;base64,'.base64_encode(Storage::disk('public')->get($societe->facture_fond_path)),
            'cachet' => $cachet,
            'cachetRatio' => $taille && $taille[1] ? $taille[0] / $taille[1] : 1.5,
            'docs' => collect($factures)->map(fn (Facture $f) => self::data($f, $societe))->all(),
        ];
    }

    /** The stamp of the invoice: its own picture when the company has one, else the one of the delivery notes. */
    public static function cachet(Societe $societe): ?string
    {
        $p = $societe->facture_cachet_path;
        if ($p && Storage::disk('public')->exists($p)) {
            return 'data:image/png;base64,'.base64_encode(Storage::disk('public')->get($p));
        }

        return $societe->cachetDataUri();
    }

    public static function data(Facture $f, Societe $societe): array
    {
        $f->loadMissing(['client', 'items.product']);
        $n2 = fn ($v) => number_format((float) $v, 2, ',', ' ');
        $total = fn ($v) => number_format((float) $v, 2, ',', '');

        $lignes = $f->items->map(function ($i) use ($n2) {
            $qte = (float) $i->quantity;
            $pu = (float) $i->unit_price;
            // a discount on the line: the price shown is the one that gives the total
            if ($qte > 0 && abs($qte * $pu - (float) $i->total) > 0.01) {
                $pu = (float) $i->total / $qte;
            }
            $unite = Units::short($i->product->unit ?? '');
            $detail = Units::detail($i);

            return [
                'desc' => trim(($i->product->name ?? $i->designation ?? '-').($detail ? ' · '.$detail : '')),
                'qte' => Fmt::qty($i->quantity).(in_array(mb_strtolower($unite), ['', 'unité', 'unite', 'pièce', 'piece'], true) ? '' : ' '.$unite),
                'pu' => $n2($pu),
                'total' => $n2($i->total),
            ];
        })->values()->all();

        $ht = (float) $f->total_ht;
        $ttc = (float) $f->total_ttc;
        $taux = $f->sans_tva ? 0 : (float) $f->tva_rate;
        $mixte = count($f->vatTotals()['groups'] ?? []) > 1;
        $totaux = [];
        if ((float) $f->montantRemise() > 0.004) {
            $totaux[] = ['REMISE', $total($f->montantRemise())];
        }
        if ((float) $f->acompteDeduit() > 0.004) {
            $totaux[] = ['ACOMPTE DÉDUIT', $total($f->acompteDeduit())];
        }
        $totaux[] = ['TOTAL HT', $total($ht)];
        $totaux[] = [$mixte ? 'TAUX TV' : 'TAUX TV '.DocTotals::label($taux).' %', $total($ttc - $ht)];
        $totaux[] = ['TOTALE TTC', $total($ttc)];

        $c = $f->client?->surDocument();
        $chiffres = preg_replace('/\D/', '', preg_replace('/^[A-Za-z]+-/', '', (string) $f->numero));

        return [
            'titre' => $f->isAcompte() ? 'FACTURE D’ACOMPTE N°' : 'FACTURE N°',
            'numero' => str_pad($chiffres, 5, '0', STR_PAD_LEFT).'/'.$f->date->format('Y'),
            'date' => $f->date->format('d/m/Y'),
            'client' => [
                'nom' => mb_strtoupper(trim((string) ($c?->full_name ?: $c?->name))),
                'adresse' => mb_strtoupper(trim((string) $c?->address)),
                'tel' => trim((string) $c?->phone),
                'ice' => trim((string) $c?->ice),
            ],
            'pages' => self::pages($lignes, count($totaux)),
            'totaux' => $totaux,
            'lettres' => self::enLettres($ttc, $societe->currency ?: 'MAD'),
        ];
    }

    /**
     * The model has 7 lines. The last page holds the totals and the amount in words above the green wave;
     * longer invoices continue on pages of 14 lines.
     *
     * @return array<int, array{lignes: array, fin: bool}>
     */
    public static function pages(array $lignes, int $totaux = 3): array
    {
        $max = 12 - $totaux;   // 9 lines with the three usual totals
        $pages = [];
        while (count($lignes) > $max) {
            $pages[] = ['lignes' => array_splice($lignes, 0, min(14, count($lignes) - 1)), 'fin' => false];
        }
        $pages[] = ['lignes' => array_pad($lignes, min(7, $max), null), 'fin' => true];

        return $pages;
    }

    public static function enLettres(float $montant, string $devise = 'MAD'): string
    {
        if (! class_exists(\NumberFormatter::class)) {
            return '';
        }
        $nf = new \NumberFormatter('fr', \NumberFormatter::SPELLOUT);
        $montant = round(abs($montant), 2);
        $entier = (int) floor($montant);
        $cts = (int) round(($montant - $entier) * 100);
        [$un, $plusieurs, $sous] = Countries::words($devise);

        return $nf->format($entier).' '.($entier > 1 ? $plusieurs : $un).($sous && $cts ? ' et '.$nf->format($cts).' '.$sous : '');
    }
}
