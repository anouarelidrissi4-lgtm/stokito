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

    /** « Utilisateur » filter: the admin sees what one employee created (2026-12-15) */
    public $userId = '';

    public function updatedFiltresDocuments($name): void
    {
        if (in_array($name, ['clientId', 'productId', 'numero', 'tarif', 'userId'], true)) {
            $this->forgetSelection();
            $this->resetPage();
        }
    }

    protected function filtresDocuments(): array
    {
        return ['clientId' => $this->clientId, 'productId' => $this->productId, 'numero' => $this->numero, 'tarif' => $this->tarif, 'userId' => $this->userId];
    }

    protected function resetFiltresDocuments(): void
    {
        $this->reset(['clientId', 'productId', 'numero', 'tarif', 'userId']);
    }

    /** the same pickers with suppliers in the first one */
    protected function optionsAchats(): array
    {
        return ['clientOptions' => \App\Models\Fournisseur::orderBy('name')->get()->map(fn ($f) => ['id' => $f->id, 'label' => $f->name,
            'sub' => implode(' · ', array_filter([$f->phone, $f->ice])), 'search' => trim($f->phone.' '.$f->ice)])->values()]
            + ['productOptions' => $this->optionsFiltres()['productOptions']];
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
