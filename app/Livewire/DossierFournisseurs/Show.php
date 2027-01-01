<?php
namespace App\Livewire\DossierFournisseurs;

use App\Livewire\Concerns\RequiresPermission;
use App\Models\Fournisseur;
use Livewire\Component;

class Show extends Component
{
    use RequiresPermission;

    public Fournisseur $fournisseur;

    public bool $opOpen = false;

    public string $opDate = '';

    public string $opLibelle = '';

    public $opMontant = null;

    public string $opSens = 'debit';

    public function toggleOperation(): void
    {
        $this->opOpen = ! $this->opOpen;
        $this->opDate = $this->opDate ?: now()->format('Y-m-d');
        $this->resetValidation();
    }

    public function addOperation(): void
    {
        $this->requirePermission('gestion_reglements_fournisseurs');
        $data = $this->validate([
            'opDate' => 'required|date',
            'opLibelle' => 'required|string|max:150',
            'opMontant' => 'required|numeric|min:0.01|max:999999999',
            'opSens' => 'required|in:debit,credit',
        ], [], ['opDate' => 'date', 'opLibelle' => 'détail', 'opMontant' => 'montant', 'opSens' => 'type']);
        $this->fournisseur->operations()->create([
            'date' => $data['opDate'], 'libelle' => trim($data['opLibelle']), 'montant' => round((float) $data['opMontant'], 2), 'sens' => $data['opSens'],
        ]);
        // the panel stays open: a page of the notebook is typed line after line
        $this->reset('opLibelle', 'opMontant');
    }

    public function deleteOperation(int $id): void
    {
        $this->requirePermission('gestion_reglements_fournisseurs');
        $this->fournisseur->operations()->findOrFail($id)->delete();
    }

    public function mount($fournisseurId)
    {
        $this->requirePermission('dossier_fournisseur');
        $this->fournisseur = Fournisseur::findOrFail($fournisseurId);
    }

    public function render()
    {
        return view('livewire.dossier-fournisseurs.show', [
            'ledger' => \App\Support\GrandLivre::fournisseur($this->fournisseur),
            'commandes' => $this->fournisseur->commandes()->latest('date')->take(10)->get(),
            'facturesAchat' => $this->fournisseur->facturesAchat()->latest('date')->take(10)->get(),
            'reglements' => $this->fournisseur->reglements()->latest('date')->take(10)->get(),
            'avoirs' => $this->fournisseur->avoirs()->latest('date')->take(10)->get(),
            'cheques' => $this->fournisseur->chequesEffets()->latest('date_echeance')->take(10)->get(),
        ])->layout('layouts.app');
    }
}
