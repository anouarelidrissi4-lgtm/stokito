<?php

namespace App\Support;

use App\Models\AvoirClient;
use App\Models\BonLivraison;
use App\Models\CaissePaiement;
use App\Models\CaisseTicket;
use App\Models\CommandeFournisseur;
use App\Models\Depense;
use App\Models\Facture;
use App\Models\FactureAchat;
use App\Models\ReglementClient;
use Illuminate\Support\Carbon;

/** Sales, cash in, purchases and expenses of any period chosen on the dashboard (2026-12-04). */
class PeriodStats
{
    public const PERIODS = ['jour' => 'Aujourd’hui', 'hier' => 'Hier', '7j' => '7 derniers jours', 'mois' => 'Ce mois', 'mois_dernier' => 'Mois dernier', 'annee' => 'Cette année', 'perso' => 'Dates au choix'];

    /** @return array{0: string, 1: Carbon, 2: Carbon} period key, first day, last day */
    public static function range(?string $key, ?string $du = null, ?string $au = null): array
    {
        $key = isset(self::PERIODS[$key]) ? $key : 'jour';
        $today = now()->startOfDay();
        $date = fn ($d) => $d && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) ? Carbon::parse($d)->startOfDay() : null;
        [$from, $to] = match ($key) {
            'hier' => [$today->copy()->subDay(), $today->copy()->subDay()],
            '7j' => [$today->copy()->subDays(6), $today],
            'mois' => [$today->copy()->startOfMonth(), $today],
            'mois_dernier' => [$today->copy()->subMonthNoOverflow()->startOfMonth(), $today->copy()->subMonthNoOverflow()->endOfMonth()->startOfDay()],
            'annee' => [$today->copy()->startOfYear(), $today],
            'perso' => [$date($du) ?? $today, $date($au) ?? $today],
            default => [$today, $today],
        };

        return $from->gt($to) ? [$key, $to, $from] : [$key, $from, $to];
    }

    public static function compute(Carbon $from, Carbon $to): array
    {
        $a = $from->toDateString();
        $b = $to->toDateString();
        $in = fn ($q, string $col = 'date') => $q->whereDate($col, '>=', $a)->whereDate($col, '<=', $b);
        $tickets = $in(CaisseTicket::query(), 'created_at');

        // a delivery note counts until it is invoiced, then its invoice does; till invoices are already in the tickets
        $ventes = (float) $in(Facture::horsCaisse())->sum('total_ttc')
            + (float) $in(BonLivraison::whereDoesntHave('facture'))->sum('total') - Acompte::surBonsDeLaPeriode($a, $b) /* deposits already counted as invoices */
            + (float) (clone $tickets)->sum('total_ttc')
            - (float) $in(AvoirClient::query())->sum('montant')
            - (float) $in(\App\Models\BonRetour::whereHas('bonLivraison', fn ($q) => $q->whereDoesntHave('facture')))->sum('total');

        $encaisse = (float) $in(ReglementClient::query())->sum('montant')
            + (float) CaissePaiement::whereIn('ticket_id', (clone $tickets)->select('id'))->sum('montant');

        $achats = (float) $in(CommandeFournisseur::whereNull('facture_achat_id')->where('status', 'received'))->sum('total')
            + (float) $in(FactureAchat::query())->sum('total_ttc');

        $depenses = (float) $in(Depense::query())->sum('montant_ttc');

        return ['ventes' => round($ventes, 2), 'encaisse' => round($encaisse, 2), 'achats' => round($achats, 2), 'depenses' => round($depenses, 2)];
    }
}
