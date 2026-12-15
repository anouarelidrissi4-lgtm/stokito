<?php
namespace App\Livewire\FournisseurReports;

use App\Livewire\Concerns\RequiresPermission;
use App\Models\Fournisseur;
use Livewire\Component;

class Index extends Component
{
    use \App\Livewire\Concerns\ScrollsList, RequiresPermission;

    public string $search = '';

    /** tous / debiteur (the supplier owes us) / crediteur (we owe him) (2026-12-15) */
    public string $solde = 'tous';

    public function mount()
    {
        $this->requirePermission('soldes_fournisseurs');
    }

    public function render()
    {
        $fournisseurs = Fournisseur::query()
            ->when($this->search, fn ($q) => $q->where('name', 'like', "%{$this->search}%"))
            ->when($this->solde !== 'tous', fn ($q) => $q->whereIn('id', \App\Support\SalesLists::filtreSolde(Fournisseur::query()->when($this->search, fn ($w) => $w->where('name', 'like', "%{$this->search}%"))->get(), $this->solde, true)->pluck('id')))
            ->orderBy('name')
            ->paginate(...$this->scrollPage());

        $fournisseurs->getCollection()->transform(function ($fournisseur) {
            $fournisseur->solde_calcule = $fournisseur->solde();

            return $fournisseur;
        });

        return view('livewire.fournisseur-reports.index', ['fournisseurs' => $fournisseurs])
            ->layout('layouts.app');
    }
}
