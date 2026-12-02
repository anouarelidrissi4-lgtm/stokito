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
        // coming back from saving a document dated another day: start the period there so that it is visible
        if ($day = session('list_day')) {
            $this->dateStart = $day;
            $this->dateEnd = max($day, $this->dateEnd);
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

    // « Au » stays on today until the user changes it (2026-12-02): picking « Du » never moves it
    public function updatedDateStart(): void
    {
        $this->forgetSelection();
        if ($this->dateStart !== '' && $this->dateEnd === '') {   // after « Voir tout »
            $this->dateEnd = now()->format('Y-m-d');
        }
    }

    // never touch « Du » here (2026-12-02): a date typed on the keyboard arrives digit by digit
    // (« 20 » is first the 2nd), so an « Au » that looks earlier than « Du » may be unfinished.
    // SalesLists::dates() ignores « Du » while that is the case.
    public function updatedDateEnd(): void
    {
        $this->forgetSelection();
    }
}
