<?php
namespace App\Livewire\Factures;

use App\Livewire\Concerns\RequiresPermission;
use App\Models\Facture;
use Livewire\Component;

class Index extends Component
{
    use \App\Livewire\Concerns\ScrollsList, RequiresPermission;
    use \App\Livewire\Concerns\TogglesDetails;
    use \App\Livewire\Concerns\SendsDocument;
    use \App\Livewire\Concerns\OpensOnToday;
    use \App\Livewire\Concerns\FiltresDocuments;

    protected function sendModelClass(): string
    {
        return \App\Models\Facture::class;
    }

    public string $search = '';
    public string $dateStart = '';
    public string $dateEnd = '';

    public array $selected = [];
    public bool $selectAll = false;

    public function mount()
    {
        $this->requirePermission('factures_consulter');
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->resetFiltresDocuments();
        $this->reset(['search']);
        $this->showToday();
        $this->forgetSelection();
        $this->resetPage();
    }

    protected function forgetSelection(): void
    {
        $this->selected = [];
        $this->selectAll = false;
    }

    public function updatedSelectAll($value): void
    {
        if ($value) {
            $this->selected = $this->filteredQuery()->pluck('id')->map(fn ($id) => (string) $id)->toArray();
        } else {
            $this->selected = [];
        }
    }

    public function delete($id)
    {
        $this->requirePermission('factures_supprimer');
        $facture = Facture::findOrFail($id);
        if ($facture->estEmise()) {
            session()->flash('error', 'Une facture émise ne se supprime pas : faites un avoir pour la corriger ou l’annuler.');

            return;
        }
        if (\App\Support\Tenant::tryDelete($facture)) {
            session()->flash('success', 'Facture supprimée.');
        }
    }

    public function deleteSelected(): void
    {
        $this->requirePermission('factures_supprimer');
        if (empty($this->selected)) {
            return;
        }

        // one by one: a delete through the query skips the model events, so the stock was never given back (2026-12-05)
        $supprimees = 0;
        $emises = 0;
        // newest first: a final invoice goes before the deposit invoice it deducts
        foreach (Facture::whereIn('id', $this->selected)->orderByDesc('id')->get() as $facture) {
            if ($facture->estEmise()) {
                $emises++;

                continue;
            }
            $supprimees += \App\Support\Tenant::tryDelete($facture) ? 1 : 0;
        }
        if ($supprimees) {
            session()->flash('success', $supprimees.' facture(s) supprimée(s).');
        }
        if ($emises) {
            session()->flash('error', $emises.' facture(s) émise(s) conservée(s) : elles se corrigent par un avoir.');
        }
        $this->selected = [];
        $this->selectAll = false;
    }

    protected function filters(): array
    {
        return ['search' => $this->search, 'dateStart' => $this->dateStart, 'dateEnd' => $this->dateEnd] + $this->filtresDocuments();
    }

    protected function filteredQuery()
    {
        return \App\Support\SalesLists::factures($this->filters());
    }

    public function updating($name): void
    {
        if (in_array($name, ['dateStart', 'dateEnd'], true)) {
            $this->resetPage();
        }
    }

    /** opens "Ajouter une facture" already filled with this invoice's lines (nothing saved, no number used) */
    public function duplicate($id)
    {
        $f = Facture::with('items')->findOrFail($id);
        $url = \App\Support\SalesLists::prefillUrl(\App\Livewire\Factures\Form::class, 'factures.create', $f,
            ['avecTva' => ! $f->sans_tva, 'tva_rate' => $f->tva_rate, 'remise_type' => $f->remise_type ?? 'percent', 'remise_value' => $f->remise_value ?? 0,
             'adresse_livraison' => (string) $f->adresse_livraison, 'nature_operation' => (string) $f->nature_operation],
            'Copie de '.$f->numero.' : vérifiez puis enregistrez (nouveau numéro).');

        return $this->redirect($url, navigate: true);
    }

    public function render()
    {
        return view('livewire.factures.index', $this->optionsFiltres() + ['details' => $this->detailsFor(\App\Models\Facture::class), 'factures' => $this->filteredQuery()->paginate(...$this->scrollPage()), 'totals' => \App\Support\SalesLists::totals('factures', $this->filters()), 'printUrl' => route('factures.print', array_filter($this->filters()))])
            ->layout('layouts.app');
    }
}
