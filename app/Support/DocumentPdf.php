<?php

namespace App\Support;

use App\Models\Devis;
use App\Models\Facture;

/** Builds the PDF of a quote / an invoice (used by the download routes and by the email). 2026-11-24 */
class DocumentPdf
{
    /** view data of one quote (2026-11-27: shared by the single and the multi-document PDF) */
    public static function devisData(Devis $devis): array
    {
        $devis->loadMissing(['client', 'items.product']);

        return [
            'title' => 'Devis',
            'sansTva' => (bool) $devis->sans_tva,
            'numero' => $devis->numero,
            'magasin' => \App\Support\Magasins::pdfLabel($devis),
            'date' => $devis->date->format('d/m/Y'),
            'creeLe' => $devis->created_at,
            'dueDate' => null,
            'validUntil' => optional($devis->valid_until)->format('d/m/Y'),
            'status' => $devis->status,
            'partyLabel' => 'Client',
            'party' => $devis->client?->surDocument(),
            'items' => $devis->items->map(fn ($i) => [
                'name' => ($i->product->name ?? '-').(($d = \App\Support\Units::detail($i)) ? ' · '.$d : ''),
                'unit' => \App\Support\Units::short($i->product->unit ?? ''),
                'quantity' => $i->quantity,
                'unit_price' => $i->unit_price,
                'tva_rate' => $i->tva_rate ?? $devis->tva_rate,
                'total' => $i->total,
            ]),
            'showPrices' => true,
            'totals' => [
                'brut' => $devis->montantBrutHt(),
                'remise' => $devis->montantRemise(),
                'ht' => $devis->total_ht,
                'tva_rate' => $devis->tva_rate,
                'groups' => $devis->vatTotals()['groups'],
                'ttc' => $devis->total_ttc,
            ],
            'notes' => $devis->notes,
            'objet' => $devis->objet,
        ];
    }

    public static function devis(Devis $devis): \Barryvdh\DomPDF\PDF
    {
        return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.document', ['societe' => \App\Models\Societe::current()] + self::devisData($devis));
    }

    /** view data of one invoice */
    public static function factureData(Facture $facture): array
    {
        $facture->loadMissing(['client', 'items.product']);
        $societe = \App\Models\Societe::current();

        return [
            'title' => 'Facture',
            'docTitle' => $facture->isAcompte() ? 'Facture d’acompte' : null,
            'sansTva' => (bool) $facture->sans_tva,
            'numero' => $facture->numero,
            'magasin' => \App\Support\Magasins::pdfLabel($facture),
            'date' => $facture->date->format('d/m/Y'),
            'creeLe' => $facture->created_at,
            'dueDate' => optional($facture->due_date)->format('d/m/Y'),
            'status' => str_replace('_', ' ', $facture->status),
            'showHeader' => $societe->facture_type !== 'sans_entete',
            'partyLabel' => 'Client',
            'party' => $facture->client?->surDocument(),
            'items' => $facture->items->map(fn ($i) => [
                'name' => (($i->product->name ?? $i->designation ?? '-').($societe->show_ref_facture && ($i->product->reference ?? null) ? ' ('.$i->product->reference.')' : '').($i->remiseLabel() ? ' · '.$i->remiseLabel() : '')).(($d = \App\Support\Units::detail($i)) ? ' · '.$d : ''),
                'unit' => \App\Support\Units::short($i->product->unit ?? ''),
                'quantity' => $i->quantity,
                'unit_price' => $i->unit_price,
                'tva_rate' => $i->tva_rate ?? $facture->tva_rate,
                'total' => $i->total,
            ]),
            'showPrices' => true,
            'totals' => [
                'brut' => $facture->montantBrutHt(),
                'remise' => $facture->montantRemise(),
                'acompte' => $facture->acompteDeduit(),
                'ht' => $facture->total_ht,
                'tva_rate' => $facture->tva_rate,
                'groups' => $facture->vatTotals()['groups'],
                'ttc' => $facture->total_ttc,
            ],
            'notes' => $facture->notes,
            'objet' => $facture->objet,
            // « CHEQUE N° 1133509 » under the amount in words, like the Bendib model (2026-12-15)
            'paiements' => $facture->reglements()->orderBy('date')->orderBy('id')->get()
                ->map(fn ($r) => mb_strtoupper($r->modeLabel()).($r->numero_cheque ? ' N° '.$r->numero_cheque : '').($r->banque ? ' · '.$r->banque : ''))->unique()->values()->all(),
            'facture' => $facture,
            'devisRef' => $facture->devis?->numero,
        ];
    }

    public static function facture(Facture $facture): \Barryvdh\DomPDF\PDF
    {
        if (FactureEntete::enabled()) {
            return FactureEntete::pdf([$facture]);
        }

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.document', ['societe' => \App\Models\Societe::current()] + self::factureData($facture));
    }

    /** view data of one customer credit note; $lines = AvoirDocument::lines() (2026-12-03) */
    public static function avoirData(\App\Models\AvoirClient $avoir, array $lines): array
    {
        $facture = $avoir->facture;
        $societe = \App\Models\Societe::current();
        $full = AvoirDocument::isFull($facture, (float) $avoir->montant);
        $label = trim((string) $avoir->motif) ?: ($full ? 'Annulation de la facture '.$facture->numero : 'Avoir sur la facture '.$facture->numero);
        $ht = round(array_sum(array_column($lines, 'base')), 2);

        return [
            'title' => 'Avoir',
            'sansTva' => (bool) $facture->sans_tva,
            'numero' => $avoir->numero,
            'magasin' => \App\Support\Magasins::pdfLabel($avoir),
            'date' => $avoir->date->format('d/m/Y'),
            'creeLe' => $avoir->created_at,
            'dueDate' => null,
            'status' => null,
            'showHeader' => $societe->facture_type !== 'sans_entete',
            'partyLabel' => 'Client',
            'party' => $avoir->client?->surDocument(),
            'items' => array_map(fn ($l) => [
                'name' => $label,
                'unit' => '',
                'quantity' => 1,
                'unit_price' => $l['base'],
                'tva_rate' => $l['rate'],
                'total' => $l['base'],
            ], $lines),
            'showPrices' => true,
            'totals' => ['brut' => $ht, 'remise' => 0, 'ht' => $ht, 'tva_rate' => $lines[0]['rate'], 'groups' => $lines, 'ttc' => (float) $avoir->montant],
            'notes' => $avoir->notes,
            'objet' => 'Avoir sur la facture '.$facture->numero.' du '.$facture->date->format('d/m/Y'),
        ];
    }

    public static function avoir(\App\Models\AvoirClient $avoir, array $lines): \Barryvdh\DomPDF\PDF
    {
        return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.document', ['societe' => \App\Models\Societe::current()] + self::avoirData($avoir, $lines));
    }

    /** several quotes / invoices in one PDF, one per page (2026-11-27) */
    public static function many(string $type, $docs): \Barryvdh\DomPDF\PDF
    {
        $societe = \App\Models\Societe::current();
        if ($type === 'facture' && FactureEntete::enabled($societe)) {
            return FactureEntete::pdf($docs, $societe);
        }
        $data = collect($docs)->map(fn ($d) => match ($type) {
            'devis' => self::devisData($d), 'facture' => self::factureData($d), default => self::bonLivraisonData($d),
        })->all();

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.documents', ['societe' => $societe, 'docs' => $data,
            'showHeader' => $type === 'facture' ? $societe->facture_type !== 'sans_entete' : true]);
    }

    /** one purchase order (2026-12-08, was in the route) */
    public static function commandeFournisseur(\App\Models\CommandeFournisseur $commande): \Barryvdh\DomPDF\PDF
    {
        $commande->loadMissing(['fournisseur', 'items.product']);
        $societe = \App\Models\Societe::current();

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.document', [
            'societe' => $societe,
            'title' => $commande->est_bl ? 'Bon de livraison fournisseur' : 'Bon de commande',
            'sansTva' => (bool) $commande->sans_tva,
            'numero' => $commande->numero,
            'magasin' => \App\Support\Magasins::pdfLabel($commande),
            'date' => $commande->date->format('d/m/Y'),
            'dueDate' => null,
            'status' => $commande->status,
            'partyLabel' => 'Fournisseur',
            'party' => $commande->fournisseur,
            'items' => $commande->items->map(fn ($i) => [
                'name' => ($i->product->name ?? '-').(($d = \App\Support\Units::detail($i)) ? ' · '.$d : ''),
                'unit' => \App\Support\Units::short($i->product->unit ?? ''),
                'quantity' => $i->quantity,
                'poids_text' => \App\Support\Units::poidsText($i->quantity, $i->poids ?? null),
                'unit_price' => $i->unit_price,
                'total' => $i->total,
            ]),
            'showPrices' => true,
            'totals' => [
                'brut' => $commande->montantBrutHt(),
                'remise' => $commande->montantRemise(),
                'ht' => $commande->total_ht,
                'tva_rate' => $commande->tva_rate,
                'ttc' => $commande->total,
            ],
            'notes' => null,
        ]);
    }

    /** view data of one delivery note (2026-11-27, was in the route) */
    public static function bonLivraisonData(\App\Models\BonLivraison $bl, bool $sansPrix = false): array
    {
        $prices = $bl->show_prices && ! $sansPrix;   // "BL sans prix": quantities only (2026-11-27)
        $bl->loadMissing(['client', 'items.product']);
        $societe = \App\Models\Societe::current();

        return [
            'title' => 'Bon de Livraison',
            'sansTva' => (bool) $bl->sans_tva,
            'numero' => $bl->numero,
            'magasin' => \App\Support\Magasins::pdfLabel($bl),
            'date' => $bl->date->format('d/m/Y'),
            'dueDate' => null,
            'status' => $bl->status,
            'partyLabel' => 'Client',
            'party' => $bl->client?->surDocument(),
            'credit' => $prices && $societe->show_credit_bl && $bl->client?->surDocument() ? $bl->client->creditSurBl($bl) : null,
            'items' => $bl->items->map(fn ($i) => [
                'name' => (($i->product->name ?? '-').($societe->show_ref_bl && ($i->product->reference ?? null) ? ' ('.$i->product->reference.')' : '').($prices && $i->remiseLabel() ? ' · '.$i->remiseLabel() : '')).(($d = \App\Support\Units::detail($i)) ? ' · '.$d : ''),
                'unit' => \App\Support\Units::short($i->product->unit ?? ''),
                'quantity' => $i->quantity,
                'unit_price' => $i->unit_price,
                'tva_rate' => $i->tva_rate ?? $bl->tva_rate,
                'remise' => $prices ? ($i->remiseLabel() ?: '') : '',
                'total' => $i->unit_price !== null ? $i->net() : null,
            ]),
            'showPrices' => $prices,
            'totals' => $prices ? [
                'brut' => $bl->montantApresLignes(),      // lines already net of their own discount
                'remise' => $bl->montantRemiseGlobale(),
                'ht' => $bl->total_ht,
                'tva_rate' => $bl->tva_rate,
                'groups' => $bl->vatTotals()['groups'],
                'ttc' => $bl->total,
            ] + (($sit = $bl->situationPaiement())['paye'] > 0.009 || isset($sit['retour']) ? $sit : []) : null,   // paid / still due (2026-12-04)
            'notes' => null,
        ];
    }

    public static function bonLivraison(\App\Models\BonLivraison $bl, bool $sansPrix = false): \Barryvdh\DomPDF\PDF
    {
        return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.document', ['societe' => \App\Models\Societe::current()] + self::bonLivraisonData($bl, $sansPrix));
    }

    /** several delivery notes in one PDF, one per page */
    public static function bonLivraisons($bls, bool $sansPrix = false): \Barryvdh\DomPDF\PDF
    {
        return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.documents', [
            'societe' => \App\Models\Societe::current(),
            'docs' => collect($bls)->map(fn ($bl) => self::bonLivraisonData($bl, $sansPrix))->all(),
        ]);
    }
}
