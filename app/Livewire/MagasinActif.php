<?php

namespace App\Livewire;

use App\Support\Magasins;
use Livewire\Component;

/** « Magasin actif » in the top bar (2026-12-20): only shown when the company has two stores or more. */
class MagasinActif extends Component
{
    public function choisir(int $id)
    {
        Magasins::setActive($id);
        \App\Support\InventaireDraft::forget();   // a count in progress belongs to the store it was started in
        $this->skipRender();

        return $this->redirect(request()->header('Referer') ?: route('dashboard'));
    }

    public function render()
    {
        return view('livewire.magasin-actif', ['magasins' => Magasins::choices(), 'actif' => Magasins::activeId()]);
    }
}
