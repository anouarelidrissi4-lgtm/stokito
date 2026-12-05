<?php

namespace App\Livewire\CommandesClients;

use App\Livewire\Concerns\RequiresPermission;
use App\Models\CommandeClient;
use Livewire\Component;

class Index extends Component
{
    use \App\Livewire\Concerns\DeletesSelection;

    use RequiresPermission, \App\Livewire\Concerns\ScrollsList;

    public string $search = '';

    public string $statut = 'attente';

    public function mount(): void
    {
        $this->requirePermission('bl_consulter');
    }

    public function updating($name): void
    {
        if (in_array($name, ['search', 'statut'], true)) {
            $this->resetPage();
        }
    }

    public function changer(int $id, string $status): void
    {
        $this->requirePermission('bl_creer');
        abort_unless(in_array($status, ['attente', 'annulee', 'livree'], true), 422);
        CommandeClient::findOrFail($id)->update(['status' => $status]);
    }

    public function supprimer(int $id): void
    {
        $this->requirePermission('bl_supprimer');
        CommandeClient::findOrFail($id)->delete();
        session()->flash('success', 'Commande supprimée.');
    }

    public function render()
    {
        $s = trim($this->search);

        return view('livewire.commandes-clients.index', [
            'commandes' => CommandeClient::with(['client', 'bonLivraison'])
                ->when($this->statut !== 'toutes', fn ($q) => $q->where('status', $this->statut))
                ->when($s !== '', fn ($q) => $q->where(fn ($w) => \App\Support\SalesLists::whereClient($w->where('numero', 'like', "%{$s}%"), $s)))
                ->latest('date')->latest('id')->paginate(...$this->scrollPage()),
        ])->layout('layouts.app');
    }
}
