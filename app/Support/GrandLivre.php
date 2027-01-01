<?php

namespace App\Support;

use App\Models\Client;
use App\Models\Fournisseur;
use Illuminate\Support\Carbon;

/**
 * Grand livre client (2026-11-27): every sale and every payment of one customer, with a running balance.
 * Same totals as Client::solde(): invoices (not till tickets) + delivery notes not invoiced, minus payments and credit notes.
 * Balance = débit - crédit: a customer who owes money has a positive balance, like Soldes clients (2026-11-27).
 */
class GrandLivre
{
    /** Same for a supplier (2027-01-01): purchases, payments, credit notes and lines typed by hand. Same total as Fournisseur::solde(). */
    public static function fournisseur(Fournisseur $f): array
    {
        $rows = [];
        $add = function ($date, string $element, ?string $ref, float $debit, float $credit, string $kind, int $id, int $sort, ?string $detail = null) use (&$rows) {
            $rows[] = compact('date', 'element', 'ref', 'debit', 'credit', 'kind', 'id', 'sort', 'detail');
        };
        if ((float) $f->solde_ouverture != 0.0) {
            $o = (float) $f->solde_ouverture;
            $add($f->solde_ouverture_date ?? $f->created_at?->copy()->startOfDay(), 'Solde d’ouverture', '—', $o > 0 ? $o : 0.0, $o < 0 ? -$o : 0.0, 'ouverture', $f->id, -1);
        }
        foreach ($f->commandes()->whereNull('facture_achat_id')->get() as $c) {
            $add($c->date, $c->est_bl ? 'Bon de livraison' : 'Bon de commande', $c->numero, (float) $c->total, 0.0, 'commande', $c->id, 0);
        }
        foreach ($f->facturesAchat()->get() as $a) {
            $add($a->date, 'Facture d’achat', $a->numero, (float) $a->total_ttc, 0.0, 'facture_achat', $a->id, 0);
        }
        foreach ($f->reglements()->get() as $r) {
            $detail = trim(implode(' · ', array_filter([$r->numero_cheque ? 'n° '.$r->numero_cheque : null, $r->banque]))) ?: null;
            $add($r->date, 'Règlement '.$r->modeLabel(), '—', 0.0, (float) $r->montant, 'reglement', $r->id, 1, $detail);
        }
        foreach ($f->avoirs()->get() as $a) {
            $add($a->date, 'Avoir', $a->numero, 0.0, (float) $a->montant, 'avoir', $a->id, 2);
        }
        foreach ($f->operations()->get() as $op) {
            $add($op->date, $op->libelle, '—', $op->sens === 'debit' ? (float) $op->montant : 0.0, $op->sens === 'credit' ? (float) $op->montant : 0.0, 'operation', $op->id, 0);
        }

        usort($rows, fn ($x, $y) => [($x['date']?->format('Y-m-d') ?? ''), $x['sort'], $x['id']] <=> [($y['date']?->format('Y-m-d') ?? ''), $y['sort'], $y['id']]);

        $balance = 0.0;
        foreach ($rows as &$row) {
            $balance += $row['debit'] - $row['credit'];
            $row['balance'] = round($balance, 2);
        }
        unset($row);

        $debits = array_sum(array_column($rows, 'debit'));
        $credits = array_sum(array_column($rows, 'credit'));

        return [
            'rows' => $rows,
            'report' => 0.0,
            'hasReport' => false,
            'documents' => count(array_filter($rows, fn ($r) => in_array($r['kind'], ['commande', 'facture_achat'], true))),
            'debits' => round($debits, 2),
            'credits' => round($credits, 2),
            'soldePeriode' => round($debits - $credits, 2),
            'soldeComptable' => round($f->solde(), 2),
        ];
    }

    public static function client(Client $client, ?string $from = null, ?string $to = null, bool $hidePaid = false): array
    {
        $rows = [];
        $hiddenFactures = [];
        $hiddenBls = [];

        // what was owed before using the app comes first (2026-12-04)
        if ((float) $client->solde_ouverture != 0.0) {
            $o = (float) $client->solde_ouverture;
            $rows[] = ['date' => $client->solde_ouverture_date ?? $client->created_at?->copy()->startOfDay(), 'element' => 'Solde d’ouverture', 'ref' => '—',
                'debit' => $o > 0 ? $o : 0.0, 'credit' => $o < 0 ? -$o : 0.0, 'kind' => 'ouverture', 'id' => $client->id, 'sort' => -1];
        }
        foreach ($client->factures()->whereNull('caisse_ticket_id')->get() as $f) {
            $paid = $f->resteAPayer() <= 0.009;
            if ($hidePaid && $paid) {
                $hiddenFactures[] = $f->id;

                continue;
            }
            $rows[] = ['date' => $f->date, 'element' => 'Facture', 'ref' => $f->numero, 'debit' => (float) $f->total_ttc, 'credit' => 0.0, 'kind' => 'facture', 'id' => $f->id, 'sort' => 0];
        }
        foreach ($client->bonLivraisons()->whereDoesntHave('facture')->get() as $b) {
            $paid = (float) $b->total > 0 && $b->resteAPayer() <= 0.009;
            if ($hidePaid && $paid) {
                $hiddenBls[] = $b->id;

                continue;
            }
            $rows[] = ['date' => $b->date, 'element' => 'Bon de livraison', 'ref' => $b->numero, 'debit' => (float) $b->total, 'credit' => 0.0, 'kind' => 'bl', 'id' => $b->id, 'sort' => 0];
        }
        // deposits of delivery notes still to invoice: the note shows the whole sale, take off what is already invoiced
        foreach (Acompte::surBonsNonFactures((int) $client->id) as $blId => $montant) {
            if ($hidePaid && in_array($blId, $hiddenBls, true)) {
                continue;
            }
            $b = \App\Models\BonLivraison::find($blId);
            $rows[] = ['date' => $b->date, 'element' => 'Acompte déjà facturé', 'ref' => $b->numero, 'debit' => 0.0, 'credit' => (float) $montant, 'kind' => 'acompte', 'id' => $blId, 'sort' => 2];
        }
        foreach ($client->reglements()->with(['facture', 'bonLivraison'])->get() as $r) {
            if ($hidePaid && (($r->facture_id && in_array($r->facture_id, $hiddenFactures, true)) || (! $r->facture_id && $r->bon_livraison_id && in_array($r->bon_livraison_id, $hiddenBls, true)))) {
                continue;
            }
            $pre = fn ($p, $n) => preg_match('/^'.$p.'/i', (string) $n) ? $n : $p.' '.$n;   // no "FAC FAC-00006"
            $ref = $r->facture ? $pre('FAC', $r->facture->numero) : ($r->bonLivraison ? $pre('BL', $r->bonLivraison->numero) : '—');
            $rows[] = ['date' => $r->date, 'element' => 'Règlement '.$r->modeLabel(), 'ref' => $ref, 'debit' => 0.0, 'credit' => (float) $r->montant, 'kind' => 'reglement', 'id' => $r->id, 'sort' => 1,
                'detail' => trim(implode(' · ', array_filter([$r->numero_cheque ? 'n° '.$r->numero_cheque : null, $r->banque]))) ?: null];
        }
        foreach (\App\Models\BonRetour::where('client_id', $client->id)->whereHas('bonLivraison', fn ($q) => $q->whereDoesntHave('facture'))->get() as $t) {
            if ($hidePaid && in_array($t->bon_livraison_id, $hiddenBls, true)) {
                continue;
            }
            $rows[] = ['date' => $t->date, 'element' => 'Bon de retour', 'ref' => $t->numero, 'debit' => 0.0, 'credit' => (float) $t->total, 'kind' => 'retour', 'id' => $t->id, 'sort' => 2];
        }
        foreach ($client->avoirs()->get() as $a) {
            if ($hidePaid && $a->facture_id && in_array($a->facture_id, $hiddenFactures, true)) {
                continue;
            }
            $rows[] = ['date' => $a->date, 'element' => 'Avoir', 'ref' => $a->numero, 'debit' => 0.0, 'credit' => (float) $a->montant, 'kind' => 'avoir', 'id' => $a->id, 'sort' => 2];
        }

        // lines typed by hand: old debts and old payments of the notebook (2027-01-01)
        foreach ($client->operations()->get() as $op) {
            $rows[] = ['date' => $op->date, 'element' => $op->libelle, 'ref' => '—', 'debit' => $op->sens === 'debit' ? (float) $op->montant : 0.0,
                'credit' => $op->sens === 'credit' ? (float) $op->montant : 0.0, 'kind' => 'operation', 'id' => $op->id, 'sort' => 0];
        }

        usort($rows, fn ($x, $y) => [($x['date']?->format('Y-m-d') ?? ''), $x['sort'], $x['id']] <=> [($y['date']?->format('Y-m-d') ?? ''), $y['sort'], $y['id']]);

        $from = $from ? Carbon::parse($from)->startOfDay() : null;
        $to = $to ? Carbon::parse($to)->endOfDay() : null;
        $report = 0.0;
        $period = [];
        foreach ($rows as $row) {
            $d = $row['date'];
            if ($from && $d && $d->lt($from)) {
                $report += $row['debit'] - $row['credit'];

                continue;
            }
            if ($to && $d && $d->gt($to)) {
                continue;
            }
            $period[] = $row;
        }
        $balance = $report;
        foreach ($period as &$row) {
            $balance += $row['debit'] - $row['credit'];
            $row['balance'] = round($balance, 2);
        }
        unset($row);

        $debits = array_sum(array_column($period, 'debit'));
        $credits = array_sum(array_column($period, 'credit'));

        return [
            'rows' => $period,
            'report' => round($report, 2),
            'hasReport' => $from !== null,
            'documents' => count(array_filter($period, fn ($r) => in_array($r['kind'], ['facture', 'bl'], true))),
            'debits' => round($debits, 2),
            'credits' => round($credits, 2),
            'soldePeriode' => round($report + $debits - $credits, 2),
            'soldeComptable' => round($client->solde(), 2),
        ];
    }
}
