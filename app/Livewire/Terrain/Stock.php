<?php

namespace App\Livewire\Terrain;

use App\Livewire\Concerns\PageTerrain;
use App\Models\Product;
use App\Support\Prevente;
use Livewire\Component;

/** The phone of a vendeur with his own vehicle: the stock of the shop, quantities only (no price at all). */
class Stock extends Component
{
    use PageTerrain;

    public const ROLE = 'vendeur';

    public function render()
    {
        $reserves = Prevente::reserves();

        return view('livewire.terrain.stock', [
            'produits' => Product::orderBy('name')->get(['id', 'name', 'reference', 'barcode', 'unit', 'stock_qty'])
                ->map(fn ($p) => ['id' => $p->id, 'n' => $p->name, 'r' => trim($p->reference.' '.$p->barcode), 'u' => (string) $p->unit, 's' => Prevente::disponible($p, $reserves)])->all(),
        ])->layout('layouts.terrain');
    }
}
