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
        // coming back from saving a document dated another day: open on that day so that it is visible
        if ($day = session('list_day')) {
            $this->dateStart = $this->dateEnd = $day;
        }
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

    // « Du » picks one day (2026-11-30); « Au » then stretches it into a period
    public function updatedDateStart(): void
    {
        $this->forgetSelection();
        if ($this->dateStart !== '') {
            $this->dateEnd = $this->dateStart;
        }
    }

    // an « Au » earlier than « Du » frees « Du » instead of giving an empty list

    public function updatedDateEnd(): void
    {
        $this->forgetSelection();
        if ($this->dateStart !== '' && $this->dateEnd !== '' && $this->dateEnd < $this->dateStart) {
            $this->dateStart = '';
        }
    }
}
