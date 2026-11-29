<?php

namespace App\Livewire\Concerns;

/** Eye button of the sales lists: opens the document's details under its row (2026-11-28). */
trait TogglesDetails
{
    /** ids of the documents whose details are open */
    public array $openDetails = [];

    public function toggleDetails(int $id): void
    {
        $this->openDetails = in_array($id, $this->openDetails, true)
            ? array_values(array_diff($this->openDetails, [$id]))
            : [...$this->openDetails, $id];
    }

    /** open documents with what the details panel shows (same scopes as the list: company + demo mode) */
    protected function detailsFor(string $model, array $with = ['client', 'items.product'])
    {
        if (! $this->openDetails) {
            return collect();
        }

        return $model::with($with)->whereIn('id', $this->openDetails)->get()->keyBy('id');
    }
}
