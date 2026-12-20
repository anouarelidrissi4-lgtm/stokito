<?php

namespace App\Support;

use App\Models\CommandeFournisseur;
use App\Models\FactureAchat;
use App\Models\ReglementFournisseur;
use App\Models\StockMovement;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Factures d'achat (2026-11-28), mirror of the sales side (BL → facture):
 *  - made from received purchase orders of one supplier: lines copied, no stock change (the order already brought the goods in);
 *    the orders and their payments move to the invoice;
 *  - typed directly: its lines enter the stock (StockMovement « facture_achat »), taken back out on edit or delete;
 *  - supplier balance = orders not invoiced + purchase invoices − payments − credit notes (Fournisseur::solde).
 */
class FacturesAchat
{
    /** received purchase orders not invoiced yet */
    public static function facturables()
    {
        return CommandeFournisseur::query()->where('status', 'received')->whereNull('facture_achat_id');
    }

    /** invoice lines from purchase orders */
    public static function lignes(Collection $commandes): array
    {
        $out = [];
        foreach ($commandes as $c) {
            $f = self::facteurTtc($c);
            foreach ($c->items as $i) {
                $out[] = ['product_id' => $i->product_id, 'quantity' => (float) $i->quantity, 'unit_price' => round((float) $i->unit_price / $f, 2)]
                    + ($i->nombre !== null ? ['nombre' => (float) $i->nombre, 'longueur' => (float) $i->longueur,
                        'largeur' => $i->largeur !== null ? (float) $i->largeur : ''] : []);
            }
        }

        return $out;
    }

    /** VAT rate of the company, 0 under the franchise */
    private static function tauxSociete(): float
    {
        $s = \App\Models\Societe::current();

        if ($s->tva_franchise) {
            return 0.0;
        }
        $rate = (float) ($s->tva_rate_default ?? 0);

        // Morocco: 20 % even if the company default was left at 0
        return $rate > 0 ? $rate : (strtoupper((string) $s->currency) === 'MAD' ? 20.0 : 0.0);
    }

    /**
     * A purchase order without VAT is the final price paid to the supplier: the invoice made from it keeps that total with the VAT
     * inside (10 sans TVA -> HT 8,33 + TVA 1,67 = 10 TTC), so its lines are divided by 1 + rate (2026-12-15).
     */
    private static function facteurTtc($commande): float
    {
        $taux = $commande->sans_tva ? self::tauxSociete() : 0.0;

        return $taux > 0 ? 1 + $taux / 100 : 1.0;
    }

    /** [tva_rate, remise_type, remise_value]: the order's own values, or the discounts added up for several orders */
    public static function tvaRemise(Collection $commandes): array
    {
        $first = $commandes->first();
        $taux = self::tauxSociete();
        $tva = $taux > 0 && $commandes->contains(fn ($c) => $c->sans_tva) ? $taux : (float) ($first->tva_rate ?? 20);
        if ($commandes->count() === 1) {
            $value = (float) ($first->remise_value ?? 0);
            if (($first->remise_type ?: 'percent') === 'fixed') {
                $value = round($value / self::facteurTtc($first), 2);
            }

            return [$tva, $value > 0 ? ($first->remise_type ?: 'percent') : 'fixed', $value];
        }

        return [$tva, 'fixed', round((float) $commandes->sum(fn ($c) => $c->montantRemise() / self::facteurTtc($c)), 2)];
    }

    public static function lierCommandes(FactureAchat $f, array $ids): void
    {
        $ids = self::facturables()->whereIn('id', $ids)->where('fournisseur_id', $f->fournisseur_id)->pluck('id');
        if ($ids->isEmpty()) {
            return;
        }
        CommandeFournisseur::whereIn('id', $ids)->update(['facture_achat_id' => $f->id]);
        ReglementFournisseur::whereIn('commande_fournisseur_id', $ids)->whereNull('facture_achat_id')->update(['facture_achat_id' => $f->id]);
    }

    public static function entrerStock(FactureAchat $f): void
    {
        foreach ($f->items()->with('product')->get() as $i) {
            if (! $i->product) {
                continue;
            }
            \App\Support\Magasins::bump((int) $i->product_id, (float) $i->quantity, $f->magasin_id);
            StockMovement::create(['product_id' => $i->product_id, 'type' => 'entry', 'quantity' => $i->quantity,
                'reference_type' => 'facture_achat', 'reference_id' => $f->id, 'date' => $f->date ?? now(), 'magasin_id' => $f->magasin_id,
                'notes' => 'Facture d’achat '.$f->numero]);
        }
        $f->update(['stock_entre' => true]);
    }

    /** takes back out what a direct invoice put in stock (before an edit or a delete) */
    public static function sortirStock(FactureAchat $f): void
    {
        if (! $f->stock_entre) {
            return;
        }
        foreach (StockMovement::with('product')->where('reference_type', 'facture_achat')->where('reference_id', $f->id)->get() as $m) {
            if ($m->product) {
                \App\Support\Magasins::reverse($m);
            }
            $m->delete();
        }
        $f->update(['stock_entre' => false]);
    }

    /** Deletes the invoice. Refused while it has payments of its own (not coming from an order): delete them first. */
    public static function supprimer(FactureAchat $f): ?string
    {
        $propres = $f->reglements()->whereNull('commande_fournisseur_id')->count();
        if ($propres > 0) {
            return 'Cette facture a '.$propres.' règlement(s) : supprimez-les d’abord (Modifier › Règlements).';
        }
        DB::transaction(function () use ($f) {
            // remember the links and the stock, so that the trash can give them back (2026-12-15)
            $f->newQueryWithoutScopes()->whereKey($f->id)->update(['retour_json' => json_encode([
                'commandes' => CommandeFournisseur::where('facture_achat_id', $f->id)->pluck('id')->all(),
                'reglements' => ReglementFournisseur::where('facture_achat_id', $f->id)->pluck('id')->all(),
                'stock' => (bool) $f->stock_entre,
            ])]);
            self::sortirStock($f);
            CommandeFournisseur::where('facture_achat_id', $f->id)->update(['facture_achat_id' => null]);
            ReglementFournisseur::where('facture_achat_id', $f->id)->update(['facture_achat_id' => null]);
            $f->delete();
        });

        return null;
    }
}
