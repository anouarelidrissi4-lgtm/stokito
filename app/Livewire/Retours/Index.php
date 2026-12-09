<?php

namespace App\Livewire\Retours;

use App\Livewire\Concerns\RequiresPermission;
use App\Models\BonLivraison;
use App\Models\BonRetour;
use App\Support\Retours;
use InvalidArgumentException;
use Livewire\Component;

class Index extends Component
{
    use \App\Livewire\Concerns\DeletesSelection;

    use RequiresPermission, \App\Livewire\Concerns\ScrollsList;

    public string $search = '';

    public ?int $blId = null;          // the delivery note being returned from

    public array $quantites = [];

    public string $motif = '';

    public string $date = '';

    public function mount(): void
    {
        $this->requirePermission('bl_consulter');
        $this->date = now()->format('Y-m-d');
        if ($id = (int) request()->query('bl')) {
            $this->choisir($id);
        }
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function choisir(int $id): void
    {
        $this->requirePermission('bl_creer');
        $this->resetErrorBag();
        $bl = BonLivraison::with('facture')->findOrFail($id);
        if ($refus = Retours::refus($bl)) {
            $this->addError('bl', $refus);

            return;
        }
        $this->blId = $bl->id;
        $this->quantites = [];
        $this->motif = '';
    }

    public function fermer(): void
    {
        $this->blId = null;
        $this->resetErrorBag();
    }

    public function enregistrer(): void
    {
        $this->requirePermission('bl_creer');
        $this->resetErrorBag();
        $this->validate(['date' => 'required|date', 'motif' => 'nullable|string|max:255']);
        try {
            $r = Retours::enregistrer(BonLivraison::with('facture')->findOrFail($this->blId), $this->quantites, $this->motif, $this->date);
        } catch (InvalidArgumentException $e) {
            $this->addError('retour', $e->getMessage());

            return;
        }
        $this->blId = null;
        session()->flash('success', 'Retour '.$r->numero.' enregistré : le stock et le compte du client sont à jour.');
    }

    public function supprimer(int $id): void
    {
        $this->requirePermission('bl_supprimer');
        $r = BonRetour::with('bonLivraison.facture')->findOrFail($id);
        if ($r->bonLivraison?->facture) {
            session()->flash('error', 'Le bon de livraison est facturé : ce retour ne peut plus être supprimé.');

            return;
        }
        Retours::supprimer($r);
        session()->flash('success', 'Retour supprimé : le stock est corrigé.');
    }

    public function render()
    {
        $s = trim($this->search);
        $bl = $this->blId ? BonLivraison::with(['client', 'items.product'])->find($this->blId) : null;

        return view('livewire.retours.index', [
            'retours' => BonRetour::with(['client', 'bonLivraison', 'items.product'])
                ->when($s !== '', fn ($q) => $q->where(fn ($w) => \App\Support\SalesLists::whereClient($w->where('numero', 'like', "%{$s}%"), $s)))
                ->latest('date')->latest('id')->paginate(...$this->scrollPage()),
            'bl' => $bl,
            'deja' => $bl ? Retours::dejaRetourne($bl) : [],
            'bls' => $bl ? collect() : BonLivraison::with('client')->where('status', 'delivered')->whereDoesntHave('facture')->latest('id')->limit(300)->get(),
        ])->layout('layouts.app');
    }
}
