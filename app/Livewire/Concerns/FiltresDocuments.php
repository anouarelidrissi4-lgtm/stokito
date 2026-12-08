<?php

namespace App\Livewire\Concerns;

use App\Models\Client;
use App\Models\Product;

/** Client / product / number / price-list filters of the quote, delivery note and invoice lists (2026-12-08). */
trait FiltresDocuments
{
    public $clientId = '';

    public $productId = '';

    public string $numero = '';

    public string $tarif = '';

    public function updatedFiltresDocuments($name): void
    {
        if (in_array($name, ['clientId', 'productId', 'numero', 'tarif'], true)) {
            $this->forgetSelection();
            $this->resetPage();
        }
    }

    protected function filtresDocuments(): array
    {
        return ['clientId' => $this->clientId, 'productId' => $this->productId, 'numero' => $this->numero, 'tarif' => $this->tarif];
    }

    protected function resetFiltresDocuments(): void
    {
        $this->reset(['clientId', 'productId', 'numero', 'tarif']);
    }

    protected function optionsFiltres(): array
    {
        return [
            'clientOptions' => Client::orderBy('name')->get()->map(fn ($c) => ['id' => $c->id, 'label' => \App\Support\SalesLists::clientLabel($c),
                'sub' => implode(' · ', array_filter([$c->code, $c->phone])), 'search' => trim($c->code.' '.$c->phone.' '.$c->ice)])->values(),
            'productOptions' => Product::orderBy('name')->get(['id', 'name', 'reference'])->map(fn ($p) => ['id' => $p->id, 'label' => $p->name,
                'sub' => (string) $p->reference, 'search' => (string) $p->reference])->values(),
        ];
    }
}
