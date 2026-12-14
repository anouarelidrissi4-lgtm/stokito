<?php

namespace App\Support;

use App\Models\BonLivraison;
use App\Models\Devis;
use App\Models\Facture;
use App\Models\FactureItem;
use App\Models\Societe;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Deposit invoices (2026-12-04). A deposit invoice is a normal invoice of type "acompte", made from a quote,
 * with one line per VAT rate. The final invoice of that quote carries the same amounts as negative lines,
 * so every total (VAT, balance, turnover) stays right without special cases.
 */
class Acompte
{
    /** Deposit invoices of a quote. */
    public static function duDevis(int $devisId)
    {
        return Facture::where('devis_id', $devisId)->where('type', 'acompte')->orderBy('id')->get();
    }

    /** What is left of a deposit once its credit notes are taken off. */
    public static function net(Facture $acompte): float
    {
        return max(0.0, round((float) $acompte->total_ttc - (float) $acompte->avoirs()->sum('montant'), 2));
    }

    /** Why this quote cannot take a new deposit invoice, or null. */
    public static function refus(Devis $devis): ?string
    {
        if ($devis->status === 'rejected') {
            return 'Ce devis est refusé.';
        }
        if ((float) $devis->total_ttc <= 0) {
            return 'Ce devis est vide.';
        }
        if (self::dejaFacture($devis)) {
            return 'Ce devis est déjà facturé : un acompte se demande avant la facture finale.';
        }

        return null;
    }

    public static function dejaFacture(Devis $devis): bool
    {
        return $devis->facturesDefinitives()->exists()
            || $devis->bonLivraisons()->whereHas('facture')->exists();
    }

    /** What can still be asked as a deposit on this quote. */
    public static function disponible(Devis $devis): float
    {
        $demande = self::duDevis($devis->id)->sum(fn ($f) => self::net($f));

        return max(0.0, round((float) $devis->total_ttc - $demande, 2));
    }

    /** Creates the deposit invoice for $montant (TTC) of the quote. */
    public static function creer(Devis $devis, float $montant): Facture
    {
        if ($refus = self::refus($devis)) {
            throw new InvalidArgumentException($refus);
        }
        $montant = round($montant, 2);
        if ($montant <= 0) {
            throw new InvalidArgumentException('Indiquez un montant supérieur à zéro.');
        }
        $reste = self::disponible($devis);
        if ($montant > $reste + 0.005) {
            throw new InvalidArgumentException('Le maximum possible sur ce devis est '.Fmt::money($reste).'.');
        }
        if (! Plans::canCreateFacture()) {
            throw new InvalidArgumentException(Plans::factureLimitMessage());
        }

        $total = (float) $devis->total_ttc;
        $part = $montant / $total;
        $pct = rtrim(rtrim(number_format($part * 100, 2, ',', ''), '0'), ',');
        $groups = $devis->vatTotals()['groups'];
        $label = 'Acompte de '.$pct.' % sur le devis '.$devis->numero.' du '.$devis->date->format('d/m/Y');

        $lignes = [];
        foreach ($groups as $g) {
            $rate = $devis->sans_tva ? 0.0 : (float) $g['rate'];
            // one rate: split the amount asked; several: the same share of each rate's base
            $base = count($groups) === 1 ? round($montant / (1 + $rate / 100), 2) : round((float) $g['base'] * $part, 2);
            if ($base <= 0) {
                continue;
            }
            $lignes[] = [
                'product_id' => null,
                'designation' => $label.(count($groups) > 1 ? ' (TVA '.DocTotals::label($rate).' %)' : ''),
                'quantity' => 1,
                'unit_price' => $base,
                'remise_type' => 'percent',
                'remise_value' => 0,
                'tva_rate' => $rate,
                'total' => $base,
            ];
        }

        return DB::transaction(function () use ($devis, $lignes) {
            $facture = Facture::create([
                'type' => 'acompte',
                'client_id' => $devis->client_id,
                'devis_id' => $devis->id,
                'numero' => Tenant::nextNumero(Facture::class, 'FAC-'),
                'date' => now()->format('Y-m-d'),
                'due_date' => now()->format('Y-m-d'),
                'tva_rate' => $devis->sans_tva ? 0 : $devis->tva_rate,
                'sans_tva' => (bool) $devis->sans_tva,
                'status' => 'envoyee',
                'objet' => 'Acompte sur le devis '.$devis->numero,
                'nature_operation' => Societe::current()->nature_operation_default ?: null,
                'remise_type' => 'percent',
                'remise_value' => 0,
            ]);
            foreach ($lignes as $l) {
                $facture->items()->create($l);
            }
            $facture->recalculateTotals();
            if (in_array($devis->status, ['draft', 'sent'], true)) {
                $devis->update(['status' => 'accepted']);
            }

            return $facture->fresh();
        });
    }

    /** Deposit invoices of a quote that no final invoice has taken off yet. */
    public static function enAttente(int $devisId)
    {
        return self::duDevis($devisId)->filter(fn ($f) => self::net($f) > 0
            && ! FactureItem::where('acompte_facture_id', $f->id)->whereHas('facture')->exists())->values();
    }

    /** The negative lines the final invoice of this quote must carry. */
    public static function deductions(?int $devisId, $clientId, ?Facture $remplacee = null): array
    {
        if (! $devisId) {
            return [];
        }
        $lignes = [];
        $acomptes = self::enAttente($devisId);
        if ($remplacee) {
            // also those of the cancelled invoice this one replaces
            $reprises = $remplacee->items()->whereNotNull('acompte_facture_id')->pluck('acompte_facture_id')->all();
            $acomptes = self::duDevis($devisId)->filter(fn ($f) => self::net($f) > 0
                && ($acomptes->contains('id', $f->id) || in_array($f->id, $reprises)))->values();
        }
        foreach ($acomptes as $acompte) {
            if ((int) $acompte->client_id !== (int) $clientId) {
                continue;
            }
            $facteur = self::net($acompte) / (float) $acompte->total_ttc;
            foreach ($acompte->items()->get() as $item) {
                $lignes[] = [
                    'designation' => 'Acompte déjà facturé : facture '.$acompte->numero.' du '.$acompte->date->format('d/m/Y'),
                    'acompte_facture_id' => $acompte->id,
                    'quantity' => -1,
                    'unit_price' => round((float) $item->total * $facteur, 2),
                    'tva_rate' => (float) $item->tva_rate,
                ];
            }
        }

        return $lignes;
    }

    /** Same, for every delivery note not invoiced yet and dated in this period (dashboard sales). */
    public static function surBonsDeLaPeriode(string $du, string $au): float
    {
        $bls = BonLivraison::whereNotNull('devis_id')->whereNotNull('client_id')->whereDoesntHave('facture')
            ->whereDate('date', '>=', $du)->whereDate('date', '<=', $au)->pluck('client_id', 'id');

        return round((float) $bls->unique()->sum(fn ($clientId) => array_sum(array_intersect_key(self::surBonsNonFactures((int) $clientId), $bls->all()))), 2);
    }

    /**
     * A delivery note not invoiced yet is owed in full, but its deposits are already owed through their own
     * invoices: this is what to take off, per delivery note id (customer balance and ledger).
     */
    public static function surBonsNonFactures(int $clientId): array
    {
        $out = [];
        $bls = BonLivraison::where('client_id', $clientId)->whereNotNull('devis_id')->whereDoesntHave('facture')->orderBy('id')->get();
        $vus = [];
        foreach ($bls as $bl) {
            if (isset($vus[$bl->devis_id])) {
                continue;
            }
            $vus[$bl->devis_id] = true;
            $m = self::enAttente($bl->devis_id)->where('client_id', $clientId)->sum(fn ($f) => self::net($f));
            if ($m > 0) {
                $out[$bl->id] = round(min($m, (float) $bl->total), 2);
            }
        }

        return $out;
    }
}
