<?php
namespace App\Livewire\CommandeFournisseurs;

use App\Livewire\Concerns\RequiresPermission;
use App\Models\CommandeFournisseur;
use Livewire\Component;

class Index extends Component
{
    use \App\Livewire\Concerns\DeletesSelection;

    use \App\Livewire\Concerns\ScrollsList, RequiresPermission;
    use \App\Livewire\Concerns\TogglesDetails;

    public string $search = '';

    public function mount()
    {
        $this->requirePermission('gestion_commandes_fournisseurs');
    }

    public function delete($id)
    {
        if (\App\Support\Tenant::tryDelete(CommandeFournisseur::findOrFail($id))) {
            session()->flash('success', 'Commande supprimée.');
        }
    }

    public function markReceived($id)
    {
        $commande = CommandeFournisseur::with('items')->findOrFail($id);
        $commande->markReceived();
        session()->flash('success', 'Commande marquée comme reçue - stock mis à jour.');
    }

    public function render()
    {
        $commandes = CommandeFournisseur::query()
            ->with(['fournisseur', 'factureAchat'])
            ->when($this->search, fn ($q) => $q->where('numero', 'like', "%{$this->search}%")
                ->orWhereHas('fournisseur', fn ($q2) => $q2->where('name', 'like', "%{$this->search}%")))
            ->latest('date')
            ->paginate(...$this->scrollPage());

        return view('livewire.commande-fournisseurs.index', ['details' => $this->detailsFor(\App\Models\CommandeFournisseur::class, ['fournisseur', 'items.product', 'factureAchat']), 'commandes' => $commandes])
            ->layout('layouts.app');
    }
}
