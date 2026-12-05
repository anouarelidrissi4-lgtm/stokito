<?php

namespace App\Livewire\Concerns;

/**
 * A list on one page (2026-12-05): the first rows, then as many again each time the bottom is reached
 * (<x-scroll-more :list="..."/>). Used instead of Livewire's page numbers.
 */
trait ScrollsList
{
    public int $shown = 50;

    public function loadMore(): void
    {
        $this->shown += 50;
    }

    /** a changed search or filter starts again from the top (same name as in Livewire's pagination) */
    public function resetPage($pageName = 'page'): void
    {
        $this->shown = 50;
    }

    /** arguments of paginate(): one page that holds everything shown so far */
    protected function scrollPage(): array
    {
        return [max(50, $this->shown), ['*'], 'page', 1];
    }
}
