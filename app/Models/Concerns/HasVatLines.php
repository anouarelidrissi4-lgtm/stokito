<?php

namespace App\Models\Concerns;

/** VAT breakdown of a sales document (devis, bon de livraison, facture). A line without its own rate uses the document's. */
trait HasVatLines
{
    public function vatTotals(): array
    {
        $row = fn ($i) => [
            (float) ($i->total ?? ((float) $i->quantity * (float) ($i->unit_price ?? 0))),
            (float) ($i->tva_rate ?? $this->tva_rate ?? 0),
        ];
        [$fixed, $normal] = $this->items()->get()->partition(fn ($i) => $i->acompte_facture_id !== null);
        $lines = $normal->map($row)->values()->all();

        $remise = method_exists($this, 'montantRemiseGlobale') ? $this->montantRemiseGlobale() : $this->montantRemise();

        return \App\Support\DocTotals::compute($lines, (float) $remise, $fixed->map($row)->values()->all());
    }
}
