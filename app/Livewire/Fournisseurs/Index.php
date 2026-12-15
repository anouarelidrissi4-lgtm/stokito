<?php

namespace App\Livewire\Fournisseurs;

use App\Livewire\Concerns\RequiresPermission;
use App\Models\Fournisseur;
use Livewire\Component;

class Index extends Component
{
    use \App\Livewire\Concerns\LooksUpCompany;

    use \App\Livewire\Concerns\DeletesSelection;

    use \App\Livewire\Concerns\ImportsParties;

    use \App\Livewire\Concerns\ScrollsList, RequiresPermission;

    #[\Livewire\Attributes\Url(as: 'q', except: '')]
    public string $search = '';
    public bool $showModal = false;
    public ?int $editingId = null;

    public function mount()
    {
        $this->requirePermission('gestion_fournisseurs');
    }

    protected function partyKind(): string
    {
        return 'fournisseur';
    }

    protected function partyQuery()
    {
        return \App\Models\Fournisseur::query();
    }

    public string $name = '';
    public string $ice = '';
    public string $rc = '';
    public string $forme_juridique = '';
    public string $phone = '';
    public string $email = '';
    public string $address = '';
    public $solde_ouverture = null;
    public $solde_ouverture_date = null;

    public function create(): void
    {
        $this->resetForm();
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $f = Fournisseur::findOrFail($id);
        $this->editingId = $f->id;
        $this->name = $f->name;
        $this->ice = (string) $f->ice;
        $this->rc = (string) $f->rc;
        $this->forme_juridique = (string) $f->forme_juridique;
        $this->phone = (string) $f->phone;
        $this->email = (string) $f->email;
        $this->address = (string) $f->address;
        $this->solde_ouverture = (float) $f->solde_ouverture != 0.0 ? (float) $f->solde_ouverture : null;
        $this->solde_ouverture_date = $f->solde_ouverture_date?->format('Y-m-d');
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->validate([
            'name' => 'required|string|max:255',
            'ice' => 'nullable|string|max:50',
            'rc' => 'nullable|string|max:60',
            'forme_juridique' => 'nullable|string|max:60',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'solde_ouverture' => 'nullable|numeric|between:-999999999,999999999',
            'solde_ouverture_date' => 'nullable|date',
        ], [], ['solde_ouverture' => 'solde d’ouverture', 'solde_ouverture_date' => 'date du solde']);

        Fournisseur::updateOrCreate(['id' => $this->editingId], [
            'name' => $this->name,
            'ice' => $this->ice ?: null,
            'rc' => $this->rc ?: null,
            'forme_juridique' => $this->forme_juridique ?: null,
            'phone' => $this->phone ?: null,
            'email' => $this->email ?: null,
            'address' => $this->address ?: null,
            'solde_ouverture' => round((float) $this->solde_ouverture, 2),
            'solde_ouverture_date' => (float) $this->solde_ouverture != 0.0 ? ($this->solde_ouverture_date ?: now()->toDateString()) : null,
        ]);

        $this->showModal = false;
        $this->resetForm();
        session()->flash('success', 'Fournisseur enregistré.');
    }

    public function delete(int $id): void
    {
        $model = Fournisseur::findOrFail($id);
        // the database would erase these together with it (2026-12-05)
        foreach (['commande_fournisseurs', 'factures_achat', 'reglements_fournisseurs', 'avoirs_fournisseurs', 'cheques_effets_fournisseurs'] as $table) {
            if (\Illuminate\Support\Facades\DB::table($table)->where('fournisseur_id', $model->id)->exists()) {
                session()->flash('error', 'Suppression impossible : ce fournisseur a des documents (bons de commande, factures d’achat, règlements). Ils seraient effacés avec lui.');

                return;
            }
        }
        if (\App\Support\Tenant::tryDelete($model)) {
            session()->flash('success', 'Fournisseur supprimé.');
        }
    }

    public function resetForm(): void
    {
        $this->editingId = null;
        $this->companyResults = [];
        $this->companyMsg = '';
        $this->name = '';
        $this->ice = '';
        $this->rc = '';
        $this->forme_juridique = '';
        $this->phone = '';
        $this->email = '';
        $this->address = '';
        $this->solde_ouverture = null;
        $this->solde_ouverture_date = null;
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.fournisseurs.index', [
            'fournisseurs' => Fournisseur::when($this->search, fn ($q) => $q->where('name', 'like', "%{$this->search}%"))
                ->orderBy('name')
                ->paginate(...$this->scrollPage()),
        ])->layout('layouts.app');
    }
}
