<?php

namespace App\Support;

use App\Models\AvoirClient;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Collection;

/** Credit notes taken off the sales figures of the dashboard and of Copilot (2026-12-05). */
class AvoirsVentes
{
    /** Credit notes dated from $du to $au included. Those of a redone invoice are left out together with it. */
    public static function periode(string $du, ?string $au = null): Collection
    {
        return AvoirClient::with(['facture', 'client'])->whereDate('date', '>=', $du)
            ->when($au, fn ($q) => $q->whereDate('date', '<=', $au))
            ->whereDoesntHave('facture', fn ($q) => $q->whereHas('remplacement'))
            ->get();
    }

    public static function ttc(Collection $avoirs): float
    {
        return round((float) $avoirs->sum('montant'), 2);
    }

    /** Without VAT: the credit note's own VAT lines, else the share of its invoice, else the company's usual rate. */
    public static function ht(Collection $avoirs): float
    {
        $taux = (float) (\App\Models\Societe::current()->tva_rate_default ?? 0);

        return round((float) $avoirs->sum(function (AvoirClient $a) use ($taux) {
            if ($lignes = AvoirDocument::lines($a)) {
                return array_sum(array_column($lignes, 'base'));
            }
            $f = $a->facture;

            return $f && (float) $f->total_ttc > 0
                ? (float) $a->montant * (float) $f->total_ht / (float) $f->total_ttc
                : (float) $a->montant / (1 + $taux / 100);
        }), 2);
    }

    /** Purchase value of the goods these credit notes put back into stock: it comes off the cost of sales. */
    public static function coutRetourne(Collection $avoirs): float
    {
        $mouvements = StockMovement::where('reference_type', AvoirStock::TYPE)->whereIn('reference_id', $avoirs->pluck('id'))->get();
        $prix = Product::whereIn('id', $mouvements->pluck('product_id'))->pluck('purchase_price', 'id');

        return round((float) $mouvements->sum(fn ($m) => (float) $m->quantity * (float) ($prix[$m->product_id] ?? 0)), 2);
    }
}
