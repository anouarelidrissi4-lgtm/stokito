<?php

namespace App\Livewire\FacturesAchat;

use App\Livewire\Concerns\RequiresPermission;
use App\Models\FactureAchat;
use App\Support\Fmt;
use Livewire\Component;

/** Liste des factures d'achat (2026-11-28): search, period, payment status, totals. */
class Index extends Component
{
    use \App\Livewire\Concerns\DeletesSelection;
    use \App\Livewire\Concerns\FiltresDocuments;

    use RequiresPermission, \App\Livewire\Concerns\ScrollsList;
    use \App\Livewire\Concerns\TogglesDetails;

    public string $search = '';

    public string $dateStart = '';

    public string $dateEnd = '';

    public string $statut = '';            // '' all, non_payee, partielle, payee, retard

    public const FILTRES = ['' => 'Toutes', 'non_payee' => 'Non payées', 'partielle' => 'Partiellement payées', 'payee' => 'Payées', 'retard' => 'Échéance passée'];

    public function mount(): void
    {
        $this->requirePermission('gestion_commandes_fournisseurs');
        $this->dateEnd = now()->format('Y-m-d');   // « Au » = today until the user changes it
    }

    public function updating($name): void
    {
        if (in_array($name, ['search', 'dateStart', 'dateEnd', 'statut'], true)) {
            $this->resetPage();
        }
    }

    public function resetFilters(): void
    {
        $this->resetFiltresDocuments();
        $this->reset(['search', 'dateStart', 'statut']);
        $this->dateEnd = now()->format('Y-m-d');
        $this->resetPage();
    }

    public function delete($id): void
    {
        $this->requirePermission('gestion_commandes_fournisseurs');
        $f = FactureAchat::findOrFail($id);
        if ($msg = \App\Support\FacturesAchat::supprimer($f)) {
            session()->flash('error', $msg);

            return;
        }
        session()->flash('success', 'Facture d’achat '.$f->numero.' supprimée.');
    }

    protected function query()
    {
        $d = fn ($v) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;
        $s = trim($this->search);

        return FactureAchat::query()->with(['fournisseur', 'commandes', 'items.product'])
            ->when($s !== '', fn ($q) => $q->where(fn ($w) => $w->where('numero', 'like', "%{$s}%")->orWhere('numero_fournisseur', 'like', "%{$s}%")
                ->orWhereHas('fournisseur', fn ($f) => $f->where('name', 'like', "%{$s}%"))
                ->orWhereHas('commandes', fn ($c) => $c->where('numero', 'like', "%{$s}%"))))
            ->when($d($this->dateStart), fn ($q, $v) => $q->whereDate('date', '>=', $v))
            ->when($d($this->dateEnd), fn ($q, $v) => $q->whereDate('date', '<=', $v))
            ->when((int) $this->clientId, fn ($q, $id) => $q->where('fournisseur_id', $id))
            ->when((int) $this->productId, fn ($q, $id) => $q->whereHas('items', fn ($i) => $i->where('product_id', $id)))
            ->when(trim($this->numero), fn ($q, $n) => $q->where(fn ($w) => $w->where('numero', 'like', "%{$n}%")->orWhere('numero_fournisseur', 'like', "%{$n}%")))
            ->when(in_array($this->statut, ['non_payee', 'partielle', 'payee'], true), fn ($q) => $q->where('status', $this->statut))
            ->when($this->statut === 'retard', fn ($q) => $q->where('status', '!=', 'payee')->whereNotNull('due_date')->whereDate('due_date', '<', today()));
    }

    protected function forgetSelection(): void
    {
    }

    public function render()
    {
        $all = $this->query()->get(['id', 'total_ttc', 'montant_paye']);
        $ttc = (float) $all->sum('total_ttc');
        $paye = (float) $all->sum('montant_paye');

        return view('livewire.factures-achat.index', $this->optionsAchats() + ['details' => $this->detailsFor(\App\Models\FactureAchat::class, ['fournisseur', 'items.product', 'commandes']), 
            'factures' => $this->query()->latest('date')->latest('id')->paginate(...$this->scrollPage()),
            'totals' => ['Factures' => $all->count(), 'Total TTC' => Fmt::money($ttc), 'Payé' => Fmt::money($paye), 'Reste à payer' => Fmt::money(max(0, $ttc - $paye))],
        ])->layout('layouts.app');
    }
}
