<?php

namespace App\Livewire\Inventaire;

use App\Livewire\Concerns\RequiresPermission;
use App\Models\Inventaire;
use App\Support\InventaireDraft;
use Livewire\Component;

/** History of stock counts (inventaires). */
class Index extends Component
{
    use \App\Livewire\Concerns\ScrollsList, RequiresPermission;

    public function mount()
    {
        $this->requirePermission('inventaire');
    }

    public function render()
    {
        return view('livewire.inventaire.index', [
            'draft' => InventaireDraft::get(),
            'inventaires' => Inventaire::with('user')->latest('date')->latest('id')->paginate(...$this->scrollPage()),
        ])->layout('layouts.app');
    }
}
