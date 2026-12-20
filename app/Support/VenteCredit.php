<?php

namespace App\Support;

use App\Models\BonLivraison;
use App\Models\Client;
use App\Models\Product;
use App\Models\ReglementClient;
use App\Models\Societe;
use Illuminate\Support\Facades\DB;

/**
 * Selling on credit from the till (2026-12-04). The sale becomes a delivery note, delivered at once, that the
 * customer owes: it never creates a till ticket, so the secured till records (and their rules) are not touched.
 */
class VenteCredit
{
    /** The till cart (prices incl. VAT) as delivery-note lines (prices excl. VAT, like every document). */
    public static function lignes(array $cart): array
    {
        return array_map(function (array $l) {
            $rate = round((float) ($l['tva_rate'] ?? 0), 2);
            $qty = round((float) $l['quantity'], 3);
            $pu = round(round((float) $l['prix_unitaire_ttc'], 2) / (1 + $rate / 100), 2);
            $remise = min(100, max(0, round((float) ($l['remise_pct'] ?? 0), 2)));
            $dims = ! empty($l['dims']) && (float) ($l['nombre'] ?? 0) > 0 && (float) ($l['longueur'] ?? 0) > 0
                && abs(round((float) $l['nombre'] * (float) $l['longueur'] * ((float) ($l['largeur'] ?? 0) ?: 1), 2) - $qty) < 0.005;

            return [
                'product_id' => $l['product_id'] ?? null,
                'quantity' => $qty,
                'unit_price' => $pu,
                'remise_type' => 'percent',
                'remise_value' => $remise,
                'tva_rate' => $rate,
                'total' => round($qty * $pu * (1 - $remise / 100), 2),
                'nombre' => $dims ? (float) $l['nombre'] : null,
                'longueur' => $dims ? (float) $l['longueur'] : null,
                'largeur' => $dims && (float) ($l['largeur'] ?? 0) > 0 ? (float) $l['largeur'] : null,
            ];
        }, array_values($cart));
    }

    /** What the delivery note will total, VAT included. */
    public static function total(array $cart): float
    {
        return DocTotals::compute(array_map(fn ($l) => [$l['total'], $l['tva_rate']], self::lignes($cart)), 0.0)['ttc'];
    }

    /** $offline (caisse hors ligne, 2026-12-16): offline_uuid + offline_at (Carbon) of a sale made without internet. */
    public static function enregistrer(array $cart, ?Client $client, float $acompte = 0, string $mode = 'especes', ?string $echeance = null, array $offline = []): BonLivraison
    {
        $cart = array_values(array_filter($cart, fn ($l) => (float) ($l['quantity'] ?? 0) > 0));
        if (! $cart) {
            throw new CaisseException('Le ticket est vide.');
        }
        if (! $client) {
            throw new CaisseException('Choisissez le client : une vente à crédit doit être au nom de quelqu’un.');
        }
        foreach ($cart as $l) {
            if (empty($l['product_id']) || (float) $l['prix_unitaire_ttc'] < 0) {
                throw new CaisseException('Vérifiez les lignes du ticket.');
            }
        }
        $total = self::total($cart);
        $acompte = round($acompte, 2);
        if ($total <= 0) {
            throw new CaisseException('Le total doit être positif.');
        }
        if ($acompte < 0 || $acompte - $total > 0.004) {
            throw new CaisseException('Le montant payé tout de suite doit être entre 0 et '.Fmt::money($total).'.');
        }
        if (! isset(SalesLists::MODES[$mode])) {
            throw new CaisseException('Mode de règlement inconnu.');
        }
        // a sale made without internet already happened: the goods are gone, refusing it would only lose the record
        if (Societe::current()->stock_verification && ! $offline) {
            $wanted = [];
            foreach ($cart as $l) {
                $wanted[$l['product_id']] = ($wanted[$l['product_id']] ?? 0) + (float) $l['quantity'];
            }
            foreach (Product::whereIn('id', array_keys($wanted))->get() as $p) {
                if ($wanted[$p->id] > (float) $p->stock_actif) {
                    throw new CaisseException('Stock insuffisant pour « '.$p->name.' » (disponible : '.$p->stock_actif.').');
                }
            }
        }

        $jour = isset($offline['offline_at']) ? $offline['offline_at']->toDateString() : now()->toDateString();
        $bl = DB::transaction(function () use ($cart, $client, $acompte, $mode, $echeance, $offline, $jour) {
            $lignes = self::lignes($cart);
            $rates = array_column($lignes, 'tva_rate');
            $bl = BonLivraison::create([
                'client_id' => $client->id,
                'numero' => Tenant::nextNumero(BonLivraison::class, 'BL-'),
                'date' => $jour,
                'show_prices' => true,
                'status' => 'delivered',
                'tva_rate' => max($rates),
                'sans_tva' => false,
                'remise_type' => 'percent',
                'remise_value' => 0,
                'total' => 0,
            ]);
            if ($offline) {
                $bl->forceFill(['offline_uuid' => $offline['offline_uuid'], 'offline_at' => $offline['offline_at']])->save();
            }
            foreach ($lignes as $line) {
                abort_unless(Product::whereKey($line['product_id'])->exists(), 404);
                $bl->items()->create($line);
            }
            $bl->recalculateTotals();
            if ($acompte > 0) {
                ReglementClient::create([
                    'client_id' => $client->id,
                    'bon_livraison_id' => $bl->id,
                    'montant' => $acompte,
                    'date' => $jour,
                    'mode' => $mode,
                    'date_echeance' => in_array($mode, SalesLists::MODES_PAPIER, true) ? ($echeance ?: null) : null,
                    'notes' => 'Règlement du bon de livraison '.$bl->numero,
                ])->applyEffects();
            }

            return $bl;
        });

        StockSync::bonLivraison($bl->fresh());
        if (Chargement::enabled()) {
            Chargement::syncFromBl($bl->fresh());
        }

        return $bl->fresh();
    }
}
