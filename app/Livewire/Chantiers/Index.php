<?php

namespace App\Livewire\Chantiers;

use App\Livewire\Concerns\RequiresPermission;
use App\Models\Chantier;
use App\Models\Client;
use App\Support\ChantierStats;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;

/** List of chantiers with what each one brings in and costs (2026-12-23). */
class Index extends Component
{
    use RequiresPermission;

    #[Url]
    public string $filtre = 'en_cours';

    public bool $showModal = false;

    public ?int $editId = null;

    public string $nom = '';
    public $client_id = '';
    public string $adresse = '';
    public $date_debut = '';
    public $date_fin = '';
    public $budget = '';
    public string $statut = 'en_cours';
    public string $notes = '';

    public function mount(): void
    {
        $this->requirePermission('chantiers');
        if (! in_array($this->filtre, ['en_cours', 'termine', 'tout'], true)) {
            $this->filtre = 'en_cours';
        }
    }

    public function create(): void
    {
        $this->resetForm();
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $c = Chantier::findOrFail($id);
        $this->resetForm();
        $this->editId = $c->id;
        $this->nom = $c->nom;
        $this->client_id = $c->client_id ?? '';
        $this->adresse = (string) $c->adresse;
        $this->date_debut = $c->date_debut?->format('Y-m-d') ?? '';
        $this->date_fin = $c->date_fin?->format('Y-m-d') ?? '';
        $this->budget = $c->budget !== null ? (string) $c->budget : '';
        $this->statut = $c->statut;
        $this->notes = (string) $c->notes;
        $this->showModal = true;
    }

    protected function resetForm(): void
    {
        $this->resetErrorBag();
        $this->reset(['editId', 'nom', 'client_id', 'adresse', 'date_debut', 'date_fin', 'budget', 'notes']);
        $this->statut = 'en_cours';
    }

    public function save(): void
    {
        $this->validate([
            'nom' => 'required|string|max:150',
            'client_id' => 'nullable|integer',
            'adresse' => 'nullable|string|max:255',
            'date_debut' => 'nullable|date',
            'date_fin' => 'nullable|date|after_or_equal:date_debut',
            'budget' => 'nullable|numeric|min:0|max:999999999',
            'statut' => 'required|in:'.implode(',', array_keys(Chantier::STATUTS)),
            'notes' => 'nullable|string|max:2000',
        ], [], ['nom' => 'nom', 'date_fin' => 'date de fin']);
        if ($this->client_id && ! Client::find($this->client_id)) {
            $this->addError('client_id', 'Client introuvable.');

            return;
        }
        $c = $this->editId ? Chantier::findOrFail($this->editId) : new Chantier();
        $c->fill([
            'nom' => trim($this->nom), 'client_id' => $this->client_id ?: null, 'adresse' => trim($this->adresse) ?: null,
            'date_debut' => $this->date_debut ?: null, 'date_fin' => $this->date_fin ?: null,
            'budget' => $this->budget !== '' && $this->budget !== null ? round((float) $this->budget, 2) : null,
            'statut' => $this->statut, 'notes' => trim($this->notes) ?: null,
        ])->save();
        $this->showModal = false;
        session()->flash('success', 'Chantier enregistré.');
        $this->editId = null;
    }

    public function delete(int $id): void
    {
        $c = Chantier::findOrFail($id);
        if (\App\Models\ChantierSortie::where('chantier_id', $c->id)->exists()) {
            $this->addError('delete', 'Ce chantier a des sorties de stock : supprimez-les d’abord (le stock sera remis).');

            return;
        }
        DB::transaction(function () use ($c) {
            // what was tagged stays, without a chantier
            foreach (['depenses', 'factures', 'factures_achat', 'employe_presences'] as $table) {
                DB::table($table)->where('project_id', $c->project_id)->where('chantier_id', $c->id)->update(['chantier_id' => null]);
            }
            $c->delete();
        });
        session()->flash('success', 'Chantier supprimé.');
    }

    public function render()
    {
        $rows = Chantier::with('client')->when($this->filtre !== 'tout', fn ($q) => $q->where('statut', $this->filtre))->orderBy('nom')->get()
            ->map(fn ($c) => ['c' => $c, 's' => ChantierStats::totals($c)]);

        return view('livewire.chantiers.index', [
            'rows' => $rows,
            'tot' => ['revenus' => $rows->sum(fn ($r) => $r['s']['revenus_ht']), 'couts' => $rows->sum(fn ($r) => $r['s']['couts']), 'marge' => $rows->sum(fn ($r) => $r['s']['marge'])],
            'clients' => $this->showModal ? Client::orderBy('name')->get(['id', 'name']) : collect(),
            'currency' => \App\Models\Societe::current()->currency ?? '',
        ])->layout('layouts.app');
    }
}
