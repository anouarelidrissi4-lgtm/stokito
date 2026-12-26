<?php

namespace App\Livewire\CommandesClients;

use App\Livewire\Concerns\RequiresPermission;
use App\Models\CommandeClient;
use Livewire\Component;

class Index extends Component
{
    use \App\Livewire\Concerns\DeletesSelection;
    use \App\Livewire\Concerns\FiltresDocuments;
    use \App\Livewire\Concerns\OpensOnToday;   // opens on today's orders, other days with Du / Au (2026-12-10)

    use RequiresPermission, \App\Livewire\Concerns\ScrollsList;
    use \App\Livewire\Concerns\TogglesDetails;

    public string $search = '';

    public string $statut = 'attente';

    public string $dateStart = '';

    public string $dateEnd = '';

    public function resetFilters(): void
    {
        $this->resetFiltresDocuments();
        $this->reset(['search', 'statut']);
        $this->showToday();
        $this->resetPage();
    }

    protected function query()
    {
        $day = fn ($v) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;
        $s = trim($this->search);
        $numero = trim($this->numero);

        return CommandeClient::query()
            ->when($this->statut !== 'toutes', fn ($q) => $q->where('status', $this->statut))
            ->when($s !== '', fn ($q) => $q->where(fn ($w) => \App\Support\SalesLists::whereClient($w->where('numero', 'like', "%{$s}%"), $s)))
            ->when((int) $this->clientId, fn ($q, $id) => $q->where('client_id', $id))
            ->when((int) $this->productId, fn ($q, $id) => $q->whereHas('items', fn ($i) => $i->where('product_id', $id)))
            ->when($numero !== '', fn ($q) => $q->where('numero', 'like', "%{$numero}%"))
            ->when($day($this->dateStart), fn ($q, $d) => $q->whereDate('date', '>=', $d))
            ->when($day($this->dateEnd), fn ($q, $d) => $q->whereDate('date', '<=', $d));
    }

    public function mount(): void
    {
        $this->requirePermission('bl_consulter');
    }

    public function updating($name): void
    {
        if (in_array($name, ['search', 'statut', 'dateStart', 'dateEnd'], true)) {
            $this->resetPage();
        }
    }

    public function changer(int $id, string $status): void
    {
        $this->requirePermission('bl_creer');
        abort_unless(in_array($status, ['attente', 'annulee', 'livree'], true), 422);
        $c = CommandeClient::findOrFail($id);
        if ($c->status === 'chargee') {   // in the livreur's vehicle: he delivers it or records the refusal
            session()->flash('error', 'Cette commande est chargée chez le livreur.');

            return;
        }
        $c->update(['status' => $status]);
    }

    public function supprimer(int $id): void
    {
        $this->requirePermission('bl_supprimer');
        CommandeClient::findOrFail($id)->delete();
        session()->flash('success', 'Commande supprimée.');
    }

    protected function forgetSelection(): void
    {
    }

    public function render()
    {
        return view('livewire.commandes-clients.index', $this->optionsFiltres() + [
            'commandes' => $this->query()->with(['client', 'bonLivraison', 'items.product'])->latest('date')->latest('id')->paginate(...$this->scrollPage()),
            'details' => $this->detailsFor(CommandeClient::class),
            'totals' => [$this->query()->count(), \App\Support\Fmt::money($this->query()->sum('total'))],
        ])->layout('layouts.app');
    }
}
