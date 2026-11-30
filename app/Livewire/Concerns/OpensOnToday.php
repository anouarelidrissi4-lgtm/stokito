<?php

namespace App\Livewire\Concerns;

/**
 * Document lists (Devis, Bons de livraison, Factures) open on today's documents (2026-11-30).
 * Other days are reached with the Du / Au dates, or « Voir tout ». The component has $dateStart and $dateEnd.
 */
trait OpensOnToday
{
    public function mountOpensOnToday(): void
    {
        $this->showToday();
    }

    protected function showToday(): void
    {
        $this->dateStart = $this->dateEnd = now()->format('Y-m-d');
    }

    public function showAll(): void
    {
        $this->reset(['dateStart', 'dateEnd']);
        $this->forgetSelection();
        $this->resetPage();
    }

    /** overridden by a list that ticks rows server side: hidden rows must not stay selected */
    protected function forgetSelection(): void
    {
    }

    // a date picked on the other side of the range frees that side instead of giving an empty list
    public function updatedDateStart(): void
    {
        $this->forgetSelection();
        if ($this->dateStart !== '' && $this->dateEnd !== '' && $this->dateStart > $this->dateEnd) {
            $this->dateEnd = '';
        }
    }

    public function updatedDateEnd(): void
    {
        $this->forgetSelection();
        if ($this->dateStart !== '' && $this->dateEnd !== '' && $this->dateEnd < $this->dateStart) {
            $this->dateStart = '';
        }
    }
}
