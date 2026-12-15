<?php

namespace App\Livewire\Clients;

use App\Livewire\Concerns\RequiresPermission;
use App\Models\Client;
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
        $this->requirePermission('gestion_clients');
    }

    protected function partyKind(): string
    {
        return 'client';
    }

    protected function partyQuery()
    {
        return \App\Models\Client::query();
    }

    public string $code = '';
    public string $name = '';
    public string $prenom = '';
    public string $ice = '';
    public string $rc = '';
    public string $forme_juridique = '';
    public string $phone = '';
    public string $email = '';
    public string $address = '';
    public $credit_limit = null;
    public $solde_ouverture = null;
    public $solde_ouverture_date = null;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        $this->resetForm();
        // shown in the form, can be changed; given again at save time if left empty
        $u = auth()->user();
        $this->code = Client::nextCode($u->project_id, (bool) $u->is_demo);
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $c = Client::findOrFail($id);
        $this->editingId = $c->id;
        $this->code = (string) $c->code;
        $this->name = $c->name;
        $this->prenom = (string) $c->prenom;
        $this->ice = (string) $c->ice;
        $this->rc = (string) $c->rc;
        $this->forme_juridique = (string) $c->forme_juridique;
        $this->phone = (string) $c->phone;
        $this->email = (string) $c->email;
        $this->address = (string) $c->address;
        $this->credit_limit = $c->credit_limit;
        $this->solde_ouverture = (float) $c->solde_ouverture != 0.0 ? (float) $c->solde_ouverture : null;
        $this->solde_ouverture_date = $c->solde_ouverture_date?->format('Y-m-d');
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->code = trim($this->code);
        $this->validate([
            'code' => ['nullable', 'string', 'max:50', \App\Support\Tenant::unique('clients', 'code', $this->editingId)],
            'name' => 'required|string|max:255',
            'prenom' => 'nullable|string|max:100',
            'ice' => 'nullable|string|max:50',
            'rc' => 'nullable|string|max:60',
            'forme_juridique' => 'nullable|string|max:60',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'credit_limit' => 'nullable|numeric|min:0',
            'solde_ouverture' => 'nullable|numeric|between:-999999999,999999999',
            'solde_ouverture_date' => 'nullable|date',
        ], [], ['code' => 'code client', 'name' => 'nom', 'prenom' => 'prénom', 'solde_ouverture' => 'solde d’ouverture', 'solde_ouverture_date' => 'date du solde']);

        Client::updateOrCreate(['id' => $this->editingId], [
            'code' => $this->code !== '' ? $this->code : ($this->editingId ? Client::find($this->editingId)?->code : null),
            'name' => $this->name,
            'prenom' => trim($this->prenom) ?: null,
            'ice' => $this->ice ?: null,
            'rc' => $this->rc ?: null,
            'forme_juridique' => $this->forme_juridique ?: null,
            'phone' => $this->phone ?: null,
            'email' => $this->email ?: null,
            'address' => $this->address ?: null,
            'credit_limit' => $this->credit_limit ?: null,
            'solde_ouverture' => round((float) $this->solde_ouverture, 2),
            'solde_ouverture_date' => (float) $this->solde_ouverture != 0.0 ? ($this->solde_ouverture_date ?: now()->toDateString()) : null,
        ]);

        $this->showModal = false;
        $this->resetForm();
        session()->flash('success', 'Client enregistré.');
    }

    public function delete(int $id): void
    {
        $model = Client::findOrFail($id);
        // the database would erase these together with it (2026-12-05)
        foreach (['devis', 'bon_livraisons', 'factures', 'avoirs_clients', 'reglements_clients', 'commandes_clients', 'bons_retour'] as $table) {
            if (\Illuminate\Support\Facades\DB::table($table)->where('client_id', $model->id)->exists()) {
                session()->flash('error', 'Suppression impossible : ce client a des documents (devis, BL, factures, avoirs, règlements). Ils seraient effacés avec lui.');

                return;
            }
        }
        if (\App\Support\Tenant::tryDelete($model)) {
            session()->flash('success', 'Client supprimé.');
        }
    }

    public function resetForm(): void
    {
        $this->editingId = null;
        $this->companyResults = [];
        $this->companyMsg = '';
        $this->code = '';
        $this->name = '';
        $this->prenom = '';
        $this->ice = '';
        $this->rc = '';
        $this->forme_juridique = '';
        $this->phone = '';
        $this->email = '';
        $this->address = '';
        $this->credit_limit = null;
        $this->solde_ouverture = null;
        $this->solde_ouverture_date = null;
        $this->resetValidation();
    }

    /** search on name, first name, code, phone, email and company id (also used by the print page) */
    public static function searchQuery(string $search)
    {
        return Client::query()
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$search}%")
                ->orWhere('prenom', 'like', "%{$search}%")
                ->orWhere('code', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('ice', 'like', "%{$search}%")))
            ->orderBy('name')->orderBy('prenom');
    }

    public function render()
    {
        return view('livewire.clients.index', [
            'clients' => static::searchQuery(trim($this->search))->paginate(...$this->scrollPage()),
        ])->layout('layouts.app');
    }
}
