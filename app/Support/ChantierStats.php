<?php

namespace App\Support;

use App\Models\Chantier;
use App\Models\Depense;
use App\Models\Employe;
use App\Models\EmployePresence;
use App\Models\Facture;
use App\Models\FactureAchat;
use App\Models\ChantierSortie;

/**
 * What a chantier brings in and costs (2026-12-23), all excluding VAT.
 *  - sales: invoices tagged with the chantier, drafts left out (a down-payment invoice and the final one, which deducts it, add up)
 *  - costs: purchase invoices + expenses (TTC minus VAT) + workers' days ticked on the chantier
 *  - worker's day = daily rate; weekly pay ÷ 6, monthly pay ÷ 26 (same bases as Paie)
 */
class ChantierStats
{
    public static function dailyRate(Employe $e): float
    {
        $taux = (float) $e->taux;

        return match ($e->type_paie) {
            'mois' => $taux / Paie::JOURS_MOIS,
            'semaine' => $taux / Paie::JOURS_SEMAINE,
            default => $taux,
        };
    }

    /** @return array{rows: list<array>, total: float} one row per worker */
    public static function mainOeuvre(int $chantierId): array
    {
        $rows = [];
        $total = 0.0;
        $presences = EmployePresence::where('chantier_id', $chantierId)->whereIn('statut', ['P', 'D'])->get()->groupBy('employe_id');
        $employes = Employe::whereIn('id', $presences->keys())->get()->keyBy('id');
        foreach ($presences as $employeId => $list) {
            $e = $employes[$employeId] ?? null;
            if (! $e) {
                continue;
            }
            $jours = $list->where('statut', 'P')->count() + 0.5 * $list->where('statut', 'D')->count();
            $rate = self::dailyRate($e);
            $cout = round($jours * $rate, 2);
            $rows[] = ['nom' => $e->nom, 'poste' => (string) $e->poste, 'jours' => $jours, 'tarif' => round($rate, 2), 'cout' => $cout];
            $total += $cout;
        }
        usort($rows, fn ($a, $b) => strcmp($a['nom'], $b['nom']));

        return ['rows' => $rows, 'total' => round($total, 2)];
    }

    /** Everything the chantier page and the PDF report show. SORTIES-AND-REPORT (2026-12-23) */
    public static function report(Chantier $c): array
    {
        return [
            's' => self::totals($c),
            'factures' => Facture::with('client')->where('chantier_id', $c->id)->where('status', '!=', 'brouillon')->orderByDesc('date')->get(),
            'achats' => FactureAchat::with('fournisseur')->where('chantier_id', $c->id)->orderByDesc('date')->get(),
            'depenses' => Depense::where('chantier_id', $c->id)->orderByDesc('date')->get(),
            'mo' => self::mainOeuvre($c->id),
            'sorties' => ChantierSortie::with('product')->where('chantier_id', $c->id)->orderByDesc('date')->orderByDesc('id')->get(),
        ];
    }

    public static function totals(Chantier $c): array
    {
        $rev = Facture::where('chantier_id', $c->id)->where('status', '!=', 'brouillon')
            ->selectRaw('COALESCE(SUM(total_ht),0) as ht, COALESCE(SUM(total_ttc),0) as ttc, COALESCE(SUM(montant_paye),0) as paye')->first();
        $achats = (float) FactureAchat::where('chantier_id', $c->id)->sum('total_ht');
        $depenses = (float) Depense::where('chantier_id', $c->id)->selectRaw('COALESCE(SUM(montant_ttc - montant_tva),0) as ht')->value('ht');
        $mo = self::mainOeuvre($c->id)['total'];
        $sorties = round((float) ChantierSortie::where('chantier_id', $c->id)->selectRaw('COALESCE(SUM(quantity * cout_unitaire),0) as t')->value('t'), 2);

        $couts = round($achats + $depenses + $mo + $sorties, 2);
        $revenus = round((float) $rev->ht, 2);
        $budget = $c->budget !== null ? (float) $c->budget : null;
        $pct = $budget && $budget > 0 ? round($couts / $budget * 100, 1) : null;

        return [
            'revenus_ht' => $revenus, 'revenus_ttc' => round((float) $rev->ttc, 2), 'encaisse' => round((float) $rev->paye, 2),
            'reste' => round((float) $rev->ttc - (float) $rev->paye, 2),
            'achats' => round($achats, 2), 'depenses' => round($depenses, 2), 'main_oeuvre' => $mo, 'sorties' => $sorties, 'couts' => $couts,
            'marge' => round($revenus - $couts, 2),
            'budget' => $budget, 'budget_pct' => $pct,
            'alerte' => $pct === null ? null : ($pct > 100 ? 'depasse' : ($pct >= 90 ? 'proche' : null)),
        ];
    }
}
