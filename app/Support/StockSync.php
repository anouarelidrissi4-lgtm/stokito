<?php

namespace App\Support;

use App\Models\BonLivraison;
use App\Models\CommandeFournisseur;
use App\Models\Facture;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;

/**
 * Sales take products out of stock (added 2026-11-22, owner decision):
 *  - a bon de livraison when it is "Livré" (delivered);
 *  - a facture created WITHOUT a BL (a facture made from a BL never touches stock,
 *    the BL already did).
 * sync() first gives back what this document took before, then takes the current
 * lines again, so editing / un-delivering / deleting a document always leaves the
 * stock right. Documents created before the go-live date are never touched, so the
 * stock of existing clients is not reduced a second time for old sales.
 */
class StockSync
{
    public const SINCE = '2026-11-22 00:00:00';

    public static function bonLivraison(BonLivraison $bl, bool $deleting = false): void
    {
        self::sync('bon_livraison', $bl, ! $deleting && $bl->status === 'delivered' && ! $bl->sans_stock, $bl->items()->get());
    }

    public static function facture(Facture $f, bool $deleting = false): void
    {
        self::sync('facture', $f, ! $deleting && ! $f->bon_livraison_id && ! $f->caisse_ticket_id && ! $f->sans_stock, $f->items()->get());
    }

    /**
     * Purchases put products into stock: a bon de commande when it is « Reçue » (2026-12-07). Same rule as sales:
     * take back what this order added before, then add its current lines. An order that was already received but
     * has no movement (before 2026-11-24) is left alone: its goods were counted by hand.
     */
    public static function commandeFournisseur(CommandeFournisseur $cf, bool $wasReceived = false, bool $deleting = false): void
    {
        DB::transaction(function () use ($cf, $wasReceived, $deleting) {
            $movements = StockMovement::where('reference_type', 'commande_fournisseur')->where('reference_id', $cf->id)->get();
            if ($wasReceived && $movements->isEmpty()) {
                return;
            }
            $date = $movements->first()?->date ?? now();
            foreach ($movements as $m) {
                \App\Support\Magasins::reverse($m);
                $m->delete();
            }

            if ($deleting || $cf->status !== 'received') {
                return;
            }

            foreach ($cf->items()->get() as $item) {
                if (! $item->product_id || (float) $item->quantity <= 0) {
                    continue;
                }
                \App\Support\Magasins::bump($item->product_id, (float) $item->quantity, $cf->magasin_id);
                StockMovement::create([
                    'product_id' => $item->product_id, 'type' => 'entry', 'quantity' => $item->quantity,
                    'reference_type' => 'commande_fournisseur', 'reference_id' => $cf->id,
                    'date' => $date, 'notes' => 'Bon de commande '.$cf->numero, 'magasin_id' => $cf->magasin_id,
                ]);
            }
        });
    }

    protected static function sync(string $type, $doc, bool $active, $items): void
    {
        if (! $doc->exists || ($doc->created_at && $doc->created_at->lt(self::SINCE))) {
            return;
        }

        DB::transaction(function () use ($type, $doc, $active, $items) {
            foreach (StockMovement::where('reference_type', $type)->where('reference_id', $doc->id)->get() as $m) {
                \App\Support\Magasins::reverse($m);
                $m->delete();
            }

            if (! $active) {
                return;
            }

            foreach ($items as $item) {
                if (! $item->product_id || (float) $item->quantity <= 0) {
                    continue;
                }
                \App\Support\Magasins::bump($item->product_id, -(float) $item->quantity, $doc->magasin_id);
                StockMovement::create([
                    'product_id' => $item->product_id, 'type' => 'exit', 'quantity' => $item->quantity,
                    'reference_type' => $type, 'reference_id' => $doc->id, 'magasin_id' => $doc->magasin_id,
                    'date' => optional($doc->date)->toDateString() ?? now()->toDateString(),
                    'notes' => ($type === 'facture' ? 'Facture ' : 'BL ').$doc->numero,
                ]);
            }
        });
    }
}
