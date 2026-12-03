<?php

namespace App\Support;

use App\Models\AvoirClient;
use App\Models\Facture;

/**
 * A customer credit note as a document (2026-12-03). It always refers to an invoice and its VAT comes from that invoice:
 * the whole invoice = the invoice's own breakdown; a part of it = one rate (asked only when the invoice has several).
 */
class AvoirDocument
{
    /** VAT rates of the invoice, as floats. */
    public static function rates(Facture $facture): array
    {
        if ($facture->sans_tva) {
            return [0.0];
        }

        return array_values(array_map(fn ($g) => (float) $g['rate'], $facture->vatTotals()['groups'])) ?: [(float) $facture->tva_rate];
    }

    public static function isFull(Facture $facture, float $montant): bool
    {
        return abs($montant - (float) $facture->total_ttc) < 0.005;
    }

    public static function needsRate(Facture $facture, float $montant): bool
    {
        return ! self::isFull($facture, $montant) && count(self::rates($facture)) > 1;
    }

    /** What can still be credited on this invoice (leaving one credit note aside when it is being edited). */
    public static function creditable(Facture $facture, ?int $exceptId = null): float
    {
        $done = (float) $facture->avoirs()->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))->sum('montant');

        return max(0.0, round((float) $facture->total_ttc - $done, 2));
    }

    /**
     * VAT lines of the credit note: [['rate' =>, 'base' =>, 'tva' =>], …], or null when it cannot be printed
     * (no invoice linked, or a partial credit on a multi-rate invoice without a chosen rate).
     */
    public static function lines(AvoirClient $avoir): ?array
    {
        $facture = $avoir->facture;
        if (! $facture) {
            return null;
        }

        $montant = round((float) $avoir->montant, 2);
        if ($facture->sans_tva) {
            return [['rate' => 0.0, 'base' => $montant, 'tva' => 0.0]];
        }

        $rates = self::rates($facture);
        if (self::isFull($facture, $montant) && count($rates) > 1) {
            return $facture->vatTotals()['groups'];
        }

        $rate = $avoir->tva_rate !== null ? (float) $avoir->tva_rate : (count($rates) === 1 ? $rates[0] : null);
        if ($rate === null) {
            return null;
        }
        $base = round($montant / (1 + $rate / 100), 2);

        return [['rate' => $rate, 'base' => $base, 'tva' => round($montant - $base, 2)]];
    }
}
