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
     * The « TVA » box of the document (Morocco, 2026-12-02). Unchecked: the document carries no VAT and the
     * customer pays the same price, so unit prices switch from HT to the former TTC amount (and back).
     * Each line keeps its rate in the form so that checking the box again restores it.
     */
    public bool $avecTva = true;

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

    /** Rate that applies to a product on this document: nothing when the VAT box is unchecked. */
    protected function appliedRate(Product $product): float
    {
        return $this->avecTva ? $this->productRate($product) : 0.0;
    }

    public function updatedAvecTva(): void
    {
        $products = Product::whereIn('id', collect($this->items)->pluck('product_id')->filter()->all())->get()->keyBy('id');

        // overall TTC / HT ratio, so that a discount given as an amount stays worth the same
        $ht = $ttc = 0.0;
        foreach ($this->items as $item) {
            $net = $this->ligneTotal($item);
            $k = 1 + $this->keptRate($item) / 100;
            $ht += $this->avecTva ? $net / $k : $net;
            $ttc += $this->avecTva ? $net : $net * $k;
        }
        $ratio = $ht > 0 ? $ttc / $ht : 1;

        foreach ($this->items as $index => $item) {
            $k = 1 + $this->keptRate($item) / 100;
            $price = (float) ($item['unit_price'] ?? 0);
            if ($this->avecTva) {
                $price = round($price / $k, 2);
            } else {
                // the exact catalogue price when the line still carries it (no rounding drift)
                $p = $products[$item['product_id'] ?? 0] ?? null;
                $exact = collect([$p?->sale_price, $p?->wholesale_price])->filter(fn ($c) => $c !== null)
                    ->first(fn ($c) => abs(round((float) $c / $k, 2) - $price) < 0.005);
                $price = $exact !== null ? (float) $exact : round($price * $k, 2);
            }
            $this->items[$index]['unit_price'] = $price;
            if (($item['remise_type'] ?? 'percent') === 'fixed' && (float) ($item['remise_value'] ?? 0) > 0) {
                $this->items[$index]['remise_value'] = round($this->avecTva ? $item['remise_value'] / $k : $item['remise_value'] * $k, 2);
            }
        }

        if (($this->remise_type ?? 'percent') === 'fixed' && (float) $this->remise_value > 0) {
            $this->remise_value = round($this->avecTva ? $this->remise_value / $ratio : $this->remise_value * $ratio, 2);
        }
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

    /** Default rate for a new document: 0 when the company is under the VAT franchise (art. 293 B CGI). */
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

        return DocTotals::compute($lines, (float) $remise);
    }

    /** Suggested rates for the line input (free value still allowed). */
    public function vatRateOptions(): array
    {
        $c = \App\Support\Countries::for(Societe::current());

        return $c['rates'] ?? [$c['vat'], 0];
    }
}
