<?php

namespace App\Support;

use App\Models\AvoirClient;
use App\Models\BonRetour;
use App\Models\Facture;
use App\Models\Product;
use App\Models\StockMovement;
use InvalidArgumentException;

/**
 * Goods that come back with a customer credit note (2026-12-05). Only what the invoice (or its delivery note)
 * really took out of stock can come back, less what already came back.
 */
class AvoirStock
{
    public const TYPE = 'avoir_client';

    /** @return array<int, float> product id => quantity that can still come back on this invoice */
    public static function retournable(Facture $f, ?int $exceptId = null): array
    {
        if ($f->caisse_ticket_id) {
            return [];   // a till sale is undone by cancelling its ticket, which already puts the goods back
        }
        $sorti = self::quantites($f->bon_livraison_id ? 'bon_livraison' : 'facture', [$f->bon_livraison_id ?: $f->id], 'exit');
        $facture = $f->items()->whereNotNull('product_id')->get()->groupBy('product_id')->map(fn ($g) => (float) $g->sum('quantity'));
        $retours = $f->bon_livraison_id
            ? self::quantites('bon_retour', BonRetour::where('bon_livraison_id', $f->bon_livraison_id)->pluck('id')->all(), 'entry')
            : [];
        $avoirs = self::quantites(self::TYPE, $f->avoirs()->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))->pluck('id')->all(), 'entry');

        $out = [];
        foreach ($sorti as $pid => $q) {
            // the invoice's own lines are already net of returns made on the delivery note before invoicing
            $reste = round(min($q - ($retours[$pid] ?? 0), (float) ($facture[$pid] ?? 0)) - ($avoirs[$pid] ?? 0), 2);
            if ($reste > 0) {
                $out[$pid] = $reste;
            }
        }

        return $out;
    }

    /**
     * VAT-included value of the goods coming back, at what this invoice charged (line and document discounts included).
     *
     * @param array<int, float> $quantites [product id => quantity]
     * @return array{ttc: float, taux: array<int, float>} the amount and the VAT rates of these goods
     */
    public static function valeur(Facture $f, array $quantites): array
    {
        $items = $f->items()->whereNull('acompte_facture_id')->get();
        $brut = (float) $items->sum('total');
        $facteur = $brut > 0 ? ($brut - $f->montantRemise()) / $brut : 0;
        $parProduit = $items->whereNotNull('product_id')->groupBy('product_id');

        $lignes = [];
        $taux = [];
        foreach ($quantites as $pid => $q) {
            $groupe = $parProduit->get($pid);
            $vendu = $groupe ? (float) $groupe->sum('quantity') : 0;
            if ($vendu <= 0) {
                continue;
            }
            // the same article on several lines: each line gives back the same share
            foreach ($groupe as $item) {
                $rate = $f->sans_tva ? 0.0 : (float) ($item->tva_rate ?? $f->tva_rate ?? 0);
                $lignes[] = [(float) $item->total * $q / $vendu * $facteur, $rate];
                $taux[DocTotals::key($rate)] = $rate;
            }
        }

        return ['ttc' => DocTotals::compute($lignes, 0.0)['ttc'], 'taux' => array_values($taux)];
    }

    /** @return array<int, float> product id => quantity this credit note put back */
    public static function de(AvoirClient $avoir): array
    {
        return self::quantites(self::TYPE, [$avoir->id], 'entry');
    }

    /**
     * Checks the quantities typed in the form.
     *
     * @param array $saisie [product id => quantity as typed]
     * @return array<int, float>
     */
    public static function verifier(Facture $f, array $saisie, ?int $exceptId = null): array
    {
        $max = self::retournable($f, $exceptId);
        $out = [];
        foreach ($saisie as $pid => $valeur) {
            $q = str_replace(',', '.', trim((string) $valeur));
            if ($q === '') {
                continue;
            }
            if (! is_numeric($q) || (float) $q < 0) {
                throw new InvalidArgumentException('Quantité à remettre en stock invalide.');
            }
            $q = round((float) $q, 2);
            if ($q <= 0) {
                continue;
            }
            if ($q - ($max[(int) $pid] ?? 0) > 0.004) {
                $nom = Product::find($pid)?->name ?? '?';
                throw new InvalidArgumentException('Quantité trop grande pour « '.$nom.' » : '.Fmt::qty($max[(int) $pid] ?? 0).' au maximum.');
            }
            $out[(int) $pid] = $q;
        }
        if (! $out) {
            throw new InvalidArgumentException('Indiquez au moins une quantité à remettre en stock, ou décochez la case.');
        }

        return $out;
    }

    /** Replaces what this credit note had put back by $quantites (an empty array only takes it out again). */
    public static function appliquer(AvoirClient $avoir, array $quantites): void
    {
        self::annuler($avoir);
        foreach ($quantites as $pid => $q) {
            Product::whereKey($pid)->increment('stock_qty', $q);
            StockMovement::create([
                'product_id' => $pid, 'type' => 'entry', 'quantity' => $q,
                'reference_type' => self::TYPE, 'reference_id' => $avoir->id,
                'date' => $avoir->date->toDateString(),
                'notes' => 'Avoir '.$avoir->numero.($avoir->facture ? ' (facture '.$avoir->facture->numero.')' : ''),
            ]);
        }
    }

    /** $garder: the credit note goes to the trash, keep what it put back so that it can be put back again */
    public static function annuler(AvoirClient $avoir, bool $garder = false): void
    {
        if ($garder && ($q = self::de($avoir))) {
            \Illuminate\Support\Facades\DB::table('avoirs_clients')->where('id', $avoir->id)->update(['retour_json' => json_encode($q)]);
        }
        foreach (StockMovement::where('reference_type', self::TYPE)->where('reference_id', $avoir->id)->get() as $m) {
            Product::whereKey($m->product_id)->decrement('stock_qty', $m->quantity);
            $m->delete();
        }
    }

    /** Puts back the goods a credit note had put into stock before it went to the trash. */
    public static function retablir(AvoirClient $avoir): void
    {
        $json = \Illuminate\Support\Facades\DB::table('avoirs_clients')->where('id', $avoir->id)->value('retour_json');
        $q = $json ? array_map('floatval', (array) json_decode($json, true)) : [];
        if ($q) {
            self::appliquer($avoir->fresh(), $q);
        }
        \Illuminate\Support\Facades\DB::table('avoirs_clients')->where('id', $avoir->id)->update(['retour_json' => null]);
    }

    /** Has a credit note of this invoice put goods back into stock? */
    public static function existePourFacture(int $factureId): bool
    {
        return StockMovement::where('reference_type', self::TYPE)
            ->whereIn('reference_id', AvoirClient::where('facture_id', $factureId)->select('id'))->exists();
    }

    /** Has a credit note put goods of this delivery note back into stock? */
    public static function existePourBl(int $blId): bool
    {
        return StockMovement::where('reference_type', self::TYPE)
            ->whereIn('reference_id', AvoirClient::whereIn('facture_id', Facture::where('bon_livraison_id', $blId)->select('id'))->select('id'))
            ->exists();
    }

    private static function quantites(string $type, array $ids, string $sens): array
    {
        if (! $ids) {
            return [];
        }

        return StockMovement::where('reference_type', $type)->whereIn('reference_id', $ids)->where('type', $sens)
            ->get()->groupBy('product_id')->map(fn ($g) => round((float) $g->sum('quantity'), 2))->all();
    }
}
