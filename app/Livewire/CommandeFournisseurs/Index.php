<?php
namespace App\Livewire\CommandeFournisseurs;

use App\Livewire\Concerns\RequiresPermission;
use App\Models\CommandeFournisseur;
use Livewire\Component;

class Index extends Component
{
    use \App\Livewire\Concerns\DeletesSelection;
    use \App\Livewire\Concerns\FiltresDocuments;

    use \App\Livewire\Concerns\ScrollsList, RequiresPermission;
    use \App\Livewire\Concerns\TogglesDetails;

    /** BL-ACHAT: the same page lists either the purchase orders or the supplier delivery notes */
    #[\Livewire\Attributes\Locked]
    public bool $bl = false;

    public string $search = '';

    public string $dateStart = '';

    public string $dateEnd = '';

    public string $statut = '';

    public const FILTRES = ['' => 'Tous', 'draft' => 'Brouillon', 'ordered' => 'Commandé', 'received' => 'Reçu'];

    public function updating($name): void
    {
        if (in_array($name, ['search', 'dateStart', 'dateEnd', 'statut'], true)) {
            $this->resetPage();
        }
    }

    public function resetFilters(): void
    {
        $this->resetFiltresDocuments();
        $this->reset(['search', 'dateStart', 'dateEnd', 'statut']);
        $this->resetPage();
    }

    protected function query()
    {
        $day = fn ($v) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;
        $s = trim($this->search);
        $numero = trim($this->numero);

        return CommandeFournisseur::query()
            ->where('est_bl', $this->bl)
            ->when($s !== '', fn ($q) => $q->where(fn ($w) => $w->where('numero', 'like', "%{$s}%")->orWhereHas('fournisseur', fn ($f) => $f->where('name', 'like', "%{$s}%"))))
            ->when((int) $this->clientId, fn ($q, $id) => $q->where('fournisseur_id', $id))
            ->when((int) $this->productId, fn ($q, $id) => $q->whereHas('items', fn ($i) => $i->where('product_id', $id)))
            ->when($numero !== '', fn ($q) => $q->where(fn ($w) => $w->where('numero', 'like', "%{$numero}%")->orWhere('reference_fournisseur', 'like', "%{$numero}%")))
            ->when($day($this->dateStart), fn ($q, $d) => $q->whereDate('date', '>=', $d))
            ->when($day($this->dateEnd), fn ($q, $d) => $q->whereDate('date', '<=', $d))
            ->when(in_array($this->statut, ['draft', 'ordered', 'received'], true), fn ($q) => $q->where('status', $this->statut));
    }

    public function mount()
    {
        $this->requirePermission('gestion_commandes_fournisseurs');
        $this->bl = $this->bl || request()->routeIs('bl-achats.*');
    }

    /** « Transformer en bon de livraison » on a purchase order */
    public function transformer($id)
    {
        $this->requirePermission('gestion_commandes_fournisseurs');
        $commande = CommandeFournisseur::where('est_bl', false)->whereNull('facture_achat_id')->findOrFail($id);
        $ancien = $commande->numero;
        $commande->transformerEnBl();
        session()->flash('success', $ancien.' est devenu le bon de livraison '.$commande->numero.'.');

        return $this->redirect(route('bl-achats.index'), navigate: true);
    }

    public function delete($id)
    {
        if (\App\Support\Tenant::tryDelete(CommandeFournisseur::findOrFail($id))) {
            session()->flash('success', $this->bl ? 'Bon de livraison supprimé.' : 'Commande supprimée.');
        }
    }

    public function markReceived($id)
    {
        $commande = CommandeFournisseur::with('items')->findOrFail($id);
        $commande->markReceived();
        session()->flash('success', 'Commande marquée comme reçue - stock mis à jour.');
    }

    protected function forgetSelection(): void
    {
    }

    public function render()
    {
        $commandes = $this->query()->with(['fournisseur', 'factureAchat', 'reglements', 'items.product'])->latest('date')->latest('id')->paginate(...$this->scrollPage());
        $totals = [$this->query()->count(), \App\Support\Fmt::money($this->query()->sum('total'))];

        return view('livewire.commande-fournisseurs.index', $this->optionsAchats() + ['totals' => $totals, 'details' => $this->detailsFor(\App\Models\CommandeFournisseur::class, ['fournisseur', 'items.product', 'factureAchat']), 'commandes' => $commandes])
            ->layout('layouts.app');
    }
}
