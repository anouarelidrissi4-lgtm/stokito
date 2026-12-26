<?php

namespace App\Support;

use App\Models\BonLivraison;
use App\Models\BonRetour;
use App\Models\BonRetourItem;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Goods returns: stock comes back, and the customer owes that much less (2026-12-04). */
class Retours
{
    /** Why this delivery note cannot take a return, or null. */
    public static function refus(BonLivraison $bl): ?string
    {
        if ($bl->facture) {
            return 'Ce bon est déjà facturé : faites un avoir sur la facture '.$bl->facture->numero.'.';
        }
        if ($bl->status !== 'delivered') {
            return 'Ce bon n’est pas encore marqué « Livré » : modifiez-le directement.';
        }

        return null;
    }

    /** Quantity already returned, per delivery-note line id. */
    public static function dejaRetourne(BonLivraison $bl): array
    {
        return BonRetourItem::whereIn('bon_retour_id', BonRetour::where('bon_livraison_id', $bl->id)->select('id'))
            ->get()->groupBy('bon_livraison_item_id')->map(fn ($g) => round((float) $g->sum('quantity'), 2))->all();
    }

    /** @param array $quantites [delivery-note line id => quantity brought back] */
    public static function enregistrer(BonLivraison $bl, array $quantites, ?string $motif, string $date): BonRetour
    {
        if ($refus = self::refus($bl)) {
            throw new InvalidArgumentException($refus);
        }

        return DB::transaction(function () use ($bl, $quantites, $motif, $date) {
            $bl->load('items');
            $deja = self::dejaRetourne($bl);
            // the document discount is shared between the lines, so a return gives back what was really charged
            $base = $bl->montantApresLignes();
            $facteur = $base > 0 ? ($base - $bl->montantRemiseGlobale()) / $base : 0;
            $lignes = [];
            $tout = true;
            foreach ($bl->items as $item) {
                $q = round((float) str_replace(',', '.', (string) ($quantites[$item->id] ?? 0)), 2);
                $reste = round((float) $item->quantity - ($deja[$item->id] ?? 0), 2);
                if ($q < 0 || $q - $reste > 0.004) {
                    throw new InvalidArgumentException('Quantité trop grande : il reste '.Fmt::qty($reste).' à retourner sur « '.($item->product->name ?? '?').' ».');
                }
                if ($reste - $q > 0.004) {
                    $tout = false;
                }
                if ($q <= 0) {
                    continue;
                }
                $net = (float) $item->quantity > 0 ? $item->net() / (float) $item->quantity * $facteur : 0;
                $lignes[] = ['bon_livraison_item_id' => $item->id, 'product_id' => $item->product_id, 'quantity' => $q,
                    'unit_price' => round($net, 2), 'tva_rate' => (float) ($item->tva_rate ?? $bl->tva_rate ?? 0), 'total' => round($net * $q, 2)];
            }
            if (! $lignes) {
                throw new InvalidArgumentException('Indiquez au moins une quantité retournée.');
            }
            $t = DocTotals::compute(array_map(fn ($l) => [$l['total'], $l['tva_rate']], $lignes), 0.0);
            // everything came back: give back exactly what is left of the bill, no rounding cent left over
            $ttc = $tout ? round((float) $bl->total - (float) BonRetour::where('bon_livraison_id', $bl->id)->sum('total'), 2) : $t['ttc'];

            $retour = BonRetour::create(['client_id' => $bl->client_id, 'bon_livraison_id' => $bl->id,
                'numero' => Tenant::nextNumero(BonRetour::class, 'RET-'), 'date' => $date, 'motif' => trim((string) $motif) ?: null,
                'total_ht' => $t['ht'], 'total' => $ttc]);
            $retour->forceFill(['magasin_id' => $bl->magasin_id])->save();   // the goods go back where they left
            foreach ($lignes as $l) {
                $retour->items()->create($l);
                if ($bl->created_at && $bl->created_at->lt(StockSync::SINCE)) {
                    continue;   // older delivery notes never took stock out
                }
                if ($bl->sans_stock) {
                    continue;   // « Non » at the stock question: nothing left, nothing comes back
                }
                \App\Support\Magasins::bump((int) $l['product_id'], (float) $l['quantity'], $bl->magasin_id);
                StockMovement::create(['product_id' => $l['product_id'], 'type' => 'entry', 'quantity' => $l['quantity'], 'magasin_id' => $bl->magasin_id,
                    'reference_type' => 'bon_retour', 'reference_id' => $retour->id, 'date' => $date, 'notes' => 'Retour '.$retour->numero.' (BL '.$bl->numero.')']);
            }

            return $retour;
        });
    }

    public static function supprimer(BonRetour $retour): void
    {
        DB::transaction(function () use ($retour) {
            foreach (StockMovement::where('reference_type', 'bon_retour')->where('reference_id', $retour->id)->get() as $m) {
                \App\Support\Magasins::reverse($m);
                $m->delete();
            }
            $retour->delete();
        });
    }
}
