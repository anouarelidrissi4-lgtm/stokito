<?php

namespace App\Livewire\ChequesClients;

use App\Livewire\Concerns\RequiresPermission;
use App\Models\ReglementClient;
use App\Support\SalesLists;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Cheques and bills received from customers: what has to be cashed, and when (2026-12-04). */
class Index extends Component
{
    use RequiresPermission, \App\Livewire\Concerns\ScrollsList;

    public const FILTRES = ['attente' => 'À encaisser', 'encaisses' => 'Encaissés', 'tous' => 'Tous'];

    #[Url(as: 'voir', except: 'attente')]
    public string $statut = 'attente';

    public string $search = '';

    public function mount(): void
    {
        $this->requirePermission('gestion_reglements_clients');
    }

    public function updating($name): void
    {
        if (in_array($name, ['search', 'statut'], true)) {
            $this->resetPage();
        }
    }

    public function encaisser(int $id): void
    {
        $this->requirePermission('gestion_reglements_clients');
        ReglementClient::whereIn('mode', SalesLists::MODES_PAPIER)->findOrFail($id)->update(['encaisse_le' => now()->toDateString()]);
        session()->flash('success', 'Marqué comme encaissé.');
    }

    public function annuler(int $id): void
    {
        $this->requirePermission('gestion_reglements_clients');
        ReglementClient::whereIn('mode', SalesLists::MODES_PAPIER)->findOrFail($id)->update(['encaisse_le' => null]);
        session()->flash('success', 'Remis dans « À encaisser ».');
    }

    protected function query()
    {
        $s = trim($this->search);

        return ReglementClient::query()->with(['client', 'facture', 'bonLivraison'])->whereIn('mode', SalesLists::MODES_PAPIER)
            ->when($this->statut === 'attente', fn ($q) => $q->whereNull('encaisse_le'))
            ->when($this->statut === 'encaisses', fn ($q) => $q->whereNotNull('encaisse_le'))
            ->when($s !== '', fn ($q) => $q->where(fn ($w) => SalesLists::whereClient($w->where('numero_cheque', 'like', "%{$s}%")
                ->orWhere('banque', 'like', "%{$s}%")->orWhere('tireur', 'like', "%{$s}%"), $s)));
    }

    public function render()
    {
        $retard = ReglementClient::aEncaisser(-1);

        return view('livewire.cheques-clients.index', [
            // without a due date at the end, then the most urgent first
            'cheques' => $this->query()->orderByRaw('date_echeance IS NULL')->orderBy('date_echeance')->orderBy('id')->paginate(...$this->scrollPage()),
            'total' => (float) $this->query()->sum('montant'),
            'nbRetard' => (clone $retard)->count(),
            'totalRetard' => (float) $retard->sum('montant'),
        ])->layout('layouts.app');
    }
}
