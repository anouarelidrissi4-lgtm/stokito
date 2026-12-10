<?php

namespace App\Support;

use App\Models\BonRetour;
use App\Models\CommandeClient;
use App\Models\Societe;

/** PDF of a customer order and of a goods return, on the same template as the other documents (2026-12-04). */
class OrderPdf
{
    public static function data(CommandeClient|BonRetour $doc): array
    {
        $doc->loadMissing(['client', 'items.product']);
        $groups = DocTotals::compute($doc->items->map(fn ($i) => [(float) $i->total, (float) $i->tva_rate])->all(), 0.0)['groups'];
        $isReturn = $doc instanceof BonRetour;

        return [
            'title' => $isReturn ? 'Bon de retour' : 'Commande client',
            'sansTva' => ! collect($groups)->contains(fn ($g) => $g['rate'] > 0),
            'numero' => $doc->numero,
            'date' => $doc->date->format('d/m/Y'),
            'dueDate' => null,
            'status' => null,
            'partyLabel' => 'Client',
            'party' => $doc->client,
            'items' => $doc->items->map(fn ($i) => ['name' => $i->product->name ?? '-', 'unit' => \App\Support\Units::short($i->product->unit ?? ''), 'quantity' => $i->quantity,
                'unit_price' => $i->unit_price, 'tva_rate' => $i->tva_rate, 'total' => $i->total]),
            'showPrices' => true,
            'totals' => ['brut' => $doc->total_ht, 'remise' => 0, 'ht' => $doc->total_ht, 'tva_rate' => $groups[0]['rate'] ?? 0, 'groups' => $groups, 'ttc' => $doc->total],
            'notes' => $isReturn ? $doc->motif : $doc->notes,
            'objet' => $isReturn ? 'Retour sur le bon de livraison '.$doc->bonLivraison?->numero
                : ($doc->date_prevue ? 'Livraison prévue le '.$doc->date_prevue->format('d/m/Y') : null),
        ];
    }

    public static function pdf(CommandeClient|BonRetour $doc): \Barryvdh\DomPDF\PDF
    {
        return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.document', ['societe' => Societe::current()] + self::data($doc));
    }
}
