<?php

namespace App\Livewire\Concerns;

/**
 * Supplier documents: « Prix U. TTC » typed on a line. The line keeps the price before VAT (stock and
 * purchase price stay HT), worked out with the document's rate.
 */
trait SaisitAchatTtc
{
    public function tauxAchat(): float
    {
        if (property_exists($this, 'avecTva') && ! $this->avecTva) {
            return 0.0;
        }

        return max(0.0, (float) $this->tva_rate);
    }

    public function setPrixAchatTtc(int $index, $value): void
    {
        if (! isset($this->items[$index]) || ! is_numeric($value)) {
            return;
        }
        $this->items[$index]['unit_price'] = round(max(0, (float) $value) / (1 + $this->tauxAchat() / 100), 2);
        $this->updatedItems($this->items[$index]['unit_price'], $index.'.unit_price');
    }
}
