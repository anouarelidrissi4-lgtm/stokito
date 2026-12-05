<?php

namespace App\Livewire\Concerns;

use App\Models\Product;
use App\Support\Units;

/**
 * Products sold by the linear or square metre (2026-12-03): the line takes a number of pieces and a length (and a
 * width), and the quantity is their product. Typing a quantity directly stays possible: the number of pieces is
 * then cleared, so that a document never shows a detail that does not match its quantity.
 */
trait HasLineDimensions
{
    /** A product has just been put on the line: take its length / width, one piece. */
    protected function fillDimensions($index): void
    {
        $product = Product::find($this->items[$index]['product_id'] ?? 0);
        $dims = $product ? Units::dimensions($product->unit) : 0;

        $this->items[$index]['nombre'] = $dims ? 1 : '';
        $this->items[$index]['longueur'] = $dims && (float) $product->longueur > 0 ? (float) $product->longueur : '';
        $this->items[$index]['largeur'] = $dims === 2 && (float) $product->largeur > 0 ? (float) $product->largeur : '';

        $this->quantityFromDimensions($index);
    }

    protected function quantityFromDimensions($index): void
    {
        $item = $this->items[$index];
        $product = Product::find($item['product_id'] ?? 0);
        $dims = $product ? Units::dimensions($product->unit) : 0;
        $n = (float) ($item['nombre'] ?? 0);
        $long = (float) ($item['longueur'] ?? 0);
        $large = (float) ($item['largeur'] ?? 0);

        if ($dims && $n > 0 && $long > 0 && ($dims === 1 || $large > 0)) {
            $this->items[$index]['quantity'] = round($n * $long * ($dims === 2 ? $large : 1), 2);
        }
    }

    /** Forms with a « Longueur » column (2026-12-05): « Quantité » counts the pieces once a length is given. */
    protected function quantityCountsPieces(): bool
    {
        return false;
    }

    /** true when nothing else has to be computed */
    private function updatedPieces($index, string $field): bool
    {
        $long = (float) ($this->items[$index]['longueur'] ?? 0);
        $n = (float) ($this->items[$index]['nombre'] ?? 0);

        if ($field === 'longueur' && $long > 0 && $n <= 0) {
            // the figure already in « Quantité » becomes the number of pieces
            $this->items[$index]['nombre'] = (float) ($this->items[$index]['quantity'] ?? 0) ?: 1;
        } elseif ($field === 'longueur' && $long <= 0 && $n > 0) {
            $this->items[$index]['quantity'] = $n;          // length removed: the same figure stays in « Quantité »
            $this->items[$index]['nombre'] = '';

            return true;
        } elseif ($field === 'nombre' && $long > 0 && $n <= 0) {
            $this->items[$index]['quantity'] = 0;           // emptied: never keep the old total silently

            return true;
        }

        return false;
    }

    /** Called by updatedItems for every field the user changes on a line. */
    protected function updatedDimension($index, string $field): void
    {
        if ($this->quantityCountsPieces() && $this->updatedPieces($index, $field)) {
            return;
        }
        if (in_array($field, ['nombre', 'longueur', 'largeur'], true)) {
            $this->quantityFromDimensions($index);
        } elseif ($field === 'quantity') {
            $this->items[$index]['nombre'] = '';
        }
    }

    /** Same barcode scanned again: one more piece (or one more unit). */
    protected function oneMorePiece($index): void
    {
        if ((float) ($this->items[$index]['nombre'] ?? 0) > 0 && (float) ($this->items[$index]['longueur'] ?? 0) > 0) {
            $this->items[$index]['nombre'] = (float) $this->items[$index]['nombre'] + 1;
            $this->quantityFromDimensions($index);

            return;
        }
        $this->items[$index]['quantity'] = (float) $this->items[$index]['quantity'] + 1;
    }

    /** Line fields of a saved document line. */
    protected function dimensionsOf(object $line): array
    {
        $v = fn ($x) => $x !== null ? (float) $x : '';

        return ['nombre' => $v($line->nombre), 'longueur' => $v($line->longueur), 'largeur' => $v($line->largeur)];
    }

    /** What is saved: the detail only when it really gives the saved quantity. */
    protected function dimensionsForSave(array $item): array
    {
        $n = (float) ($item['nombre'] ?? 0);
        $long = (float) ($item['longueur'] ?? 0);
        $large = (float) ($item['largeur'] ?? 0);
        $ok = $n > 0 && $long > 0
            && abs(round($n * $long * ($large > 0 ? $large : 1), 2) - (float) ($item['quantity'] ?? 0)) < 0.005;

        return ['nombre' => $ok ? $n : null, 'longueur' => $ok ? $long : null, 'largeur' => $ok && $large > 0 ? $large : null];
    }
}
