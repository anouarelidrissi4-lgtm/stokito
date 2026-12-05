<?php

namespace App\Livewire\Concerns;

use App\Models\CommandeFournisseur;
use App\Models\Product;

/**
 * Goods bought by weight (2026-12-05): the line takes the weight of one unit (kg per ML, per bar...) and the price
 * of a kilo, and the unit price is their product. Typing the unit price directly stays possible: the price per kilo
 * is then cleared, so that an order never shows a detail that does not match its price.
 * The two columns appear only for a company that has at least one product with a weight.
 */
trait HasLineWeight
{
    protected function usesWeight(): bool
    {
        return collect($this->items)->contains(fn ($i) => (float) ($i['poids'] ?? 0) > 0)
            || Product::where('poids', '>', 0)->exists();
    }

    /** The last order that bought this product, the one being edited left aside. */
    protected function lastPurchase(int $productId): ?array
    {
        $order = CommandeFournisseur::query()
            ->whereHas('items', fn ($q) => $q->where('product_id', $productId))
            ->when($this->commande, fn ($q) => $q->where('id', '!=', $this->commande->id))
            ->with('fournisseur')
            ->orderByDesc('date')->orderByDesc('id')
            ->first();
        if (! $order) {
            return null;
        }
        $line = $order->items()->where('product_id', $productId)->orderByDesc('id')->first();

        return [
            'fournisseur' => $order->fournisseur->name ?? '-',
            'date' => $order->date->format('d/m/Y'),
            'unit_price' => (float) $line->unit_price,
            'poids' => (float) $line->poids,
        ];
    }

    /** A product has just been put on the line: its weight (sheet, else last order) and price per kilo. */
    protected function fillWeight($index): void
    {
        $product = Product::find($this->items[$index]['product_id'] ?? 0);
        $poids = (float) ($product->poids ?? 0);
        if ($product && $poids <= 0) {
            $poids = (float) ($this->lastPurchase($product->id)['poids'] ?? 0);
        }
        $kilo = (float) ($product->prix_achat_kg ?? 0);

        $this->items[$index]['poids'] = $poids > 0 ? $poids : '';
        $this->items[$index]['prix_achat_kg'] = $kilo > 0 ? $kilo : '';
        $this->unitPriceFromWeight($index);
    }

    protected function unitPriceFromWeight($index): void
    {
        $poids = (float) ($this->items[$index]['poids'] ?? 0);
        $kilo = (float) ($this->items[$index]['prix_achat_kg'] ?? 0);
        if ($poids > 0 && $kilo > 0) {
            $this->items[$index]['unit_price'] = round($poids * $kilo, 2);
        }
    }

    /** Called by updatedItems for every field the user changes on a line. */
    protected function updatedWeight($index, string $field): void
    {
        if (in_array($field, ['poids', 'prix_achat_kg'], true)) {
            $this->unitPriceFromWeight($index);
        } elseif ($field === 'unit_price') {
            $this->items[$index]['prix_achat_kg'] = '';
        }
    }

    /** Line fields of a saved order line. */
    protected function weightOf(object $line): array
    {
        $v = fn ($x) => $x !== null ? (float) $x : '';

        return ['poids' => $v($line->poids), 'prix_achat_kg' => $v($line->prix_achat_kg)];
    }

    /** What is saved: the price per kilo only when it really gives the saved unit price. */
    protected function weightForSave(array $item): array
    {
        $poids = (float) ($item['poids'] ?? 0);
        $kilo = (float) ($item['prix_achat_kg'] ?? 0);
        $ok = $poids > 0 && $kilo > 0 && abs(round($poids * $kilo, 2) - (float) ($item['unit_price'] ?? 0)) < 0.005;

        return ['poids' => $poids > 0 ? $poids : null, 'prix_achat_kg' => $ok ? $kilo : null];
    }
}
