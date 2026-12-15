<?php

namespace App\Livewire\Concerns;

use App\Models\Product;
use App\Models\Societe;
use App\Support\DocTotals;

/**
 * Per-line VAT for the devis / bon de livraison / facture forms (2026-11-24).
 * $this->tva_rate stays the document's default rate; each line carries its own 'tva_rate'.
 */
trait HasLineVat
{
    /**
     * The « TVA » box of the document (Morocco, 2026-12-02). Unchecked: the VAT leaves the calculation, so unit
     * prices stay the HT ones and the customer pays the HT amount (owner, 2026-12-02: 120 TTC becomes 100).
     * Each line keeps its rate in the form so that checking the box again restores it.
     */
    public bool $avecTva = true;

    /** Morocco (where the « TVA » box exists): a new document starts with the box unchecked, always (owner, 2026-12-15). */
    protected function defaultAvecTva(): bool
    {
        return \App\Support\Plans::currency() !== 'MAD';
    }

    public function lineRate(array $item): float
    {
        return $this->avecTva ? $this->keptRate($item) : 0.0;
    }

    /** The line's own rate, whether or not the document shows VAT. */
    protected function keptRate(array $item): float
    {
        $r = $item['tva_rate'] ?? '';

        return (float) ($r === '' || $r === null ? $this->tva_rate : $r);
    }

    /** Rate for a product line: the product's own rate, else the document default. */
    protected function productRate(Product $product): float
    {
        return $product->tva_rate !== null ? (float) $product->tva_rate : (float) $this->tva_rate;
    }

    /** Catalogue price (TTC) as shown under a line: without its VAT when the box is unchecked. */
    public function prixCatalogue(Product $product, float $ttc): float
    {
        return $this->avecTva ? $ttc : round($ttc / (1 + $this->productRate($product) / 100), 2);
    }

    /** A document opened without VAT: give its lines their product's rate back, in case the box is checked again. */
    protected function restoreLineRates(): void
    {
        if ($this->avecTva) {
            return;
        }
        $this->tva_rate = $this->defaultVatRate();
        $products = Product::whereIn('id', collect($this->items)->pluck('product_id')->filter()->all())->get()->keyBy('id');
        foreach ($this->items as $index => $item) {
            $p = $products[$item['product_id'] ?? 0] ?? null;
            $this->items[$index]['tva_rate'] = $p ? $this->productRate($p) : (float) $this->tva_rate;
        }
    }

    /** Default rate for a new document: 0 when the company is under the VAT franchise (art. L. 223-3 CIBS, ex-293 B CGI). */
    protected function defaultVatRate(): float
    {
        $s = Societe::current();

        return $s->tva_franchise ? 0.0 : (float) $s->tva_rate_default;
    }

    public function getVatProperty(): array
    {
        $lines = collect($this->items)->map(fn ($i) => [
            method_exists($this, 'ligneTotal') ? $this->ligneTotal($i) : (float) ($i['quantity'] ?? 0) * (float) ($i['unit_price'] ?? 0),
            $this->lineRate($i),
        ])->all();

        $remise = method_exists($this, 'getRemiseGlobaleProperty') ? $this->remiseGlobale : $this->montantRemise;

        return DocTotals::compute($lines, (float) $remise, method_exists($this, 'lignesFixes') ? $this->lignesFixes() : []);
    }

    /** Suggested rates for the line input (free value still allowed). */
    public function vatRateOptions(): array
    {
        $c = \App\Support\Countries::for(Societe::current());

        return $c['rates'] ?? [$c['vat'], 0];
    }
}
