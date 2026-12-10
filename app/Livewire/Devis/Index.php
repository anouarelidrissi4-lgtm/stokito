<?php
namespace App\Livewire\Devis;

use App\Livewire\Concerns\RequiresPermission;
use App\Models\Devis;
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
        return \App\Models\Devis::class;
    }

    public string $search = '';

    public string $numeroSearch = '';

    public string $dateStart = '';

    public string $dateEnd = '';

    /** also list the quotes already turned into a delivery note or an invoice */
    public bool $transferes = false;

    public function updating($name): void
    {
        if (in_array($name, ['dateStart', 'dateEnd', 'transferes'], true)) {
            $this->resetPage();
        }
    }

    public function resetFilters(): void
    {
        $this->resetFiltresDocuments();
        $this->reset(['search', 'numeroSearch', 'transferes']);
        $this->showToday();
        $this->resetPage();
    }

    protected function filters(): array
    {
        return ['search' => $this->search, 'numeroSearch' => $this->numeroSearch, 'dateStart' => $this->dateStart, 'dateEnd' => $this->dateEnd, 'transferes' => $this->transferes] + $this->filtresDocuments();
    }

    public function mount()
    {
        $this->requirePermission('devis_consulter');
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function searchByNumero()
    {
        $this->resetPage();
    }

    public function resetNumeroSearch()
    {
        $this->numeroSearch = '';
        $this->resetPage();
    }

    public function delete($id)
    {
        $this->requirePermission('devis_supprimer');
        if (\App\Support\Tenant::tryDelete(Devis::findOrFail($id))) {
            session()->flash('success', 'Devis supprimé.');
        }
    }

    // --- deposit invoice (2026-12-04) ---
    public ?int $acompteDevisId = null;

    public string $acompteMode = 'percent';

    public $acompteValeur = 30;

    public function openAcompte($id): void
    {
        $this->requirePermission('devis_valider');
        $devis = Devis::findOrFail($id);
        $this->resetErrorBag();
        if ($refus = \App\Support\Acompte::refus($devis)) {
            session()->flash('error', $refus);

            return;
        }
        $this->acompteDevisId = $devis->id;
        $this->acompteMode = 'percent';
        $this->acompteValeur = 30;
    }

    public function creerAcompte()
    {
        $this->requirePermission('devis_valider');
        $devis = Devis::findOrFail($this->acompteDevisId);
        $valeur = (float) str_replace([' ', ','], ['', '.'], (string) $this->acompteValeur);
        if ($this->acompteMode === 'percent' && ($valeur <= 0 || $valeur > 100)) {
            $this->addError('acompteValeur', 'Indiquez un pourcentage entre 1 et 100.');

            return;
        }
        $montant = $this->acompteMode === 'percent' ? round((float) $devis->total_ttc * $valeur / 100, 2) : $valeur;
        try {
            $facture = \App\Support\Acompte::creer($devis, $montant);
        } catch (\InvalidArgumentException $e) {
            $this->addError('acompteValeur', $e->getMessage());

            return;
        }
        $this->acompteDevisId = null;
        session()->flash('success', 'Facture d’acompte '.$facture->numero.' créée.');

        return $this->redirect(route('factures.index'), navigate: true);
    }

    public function convertToFacture($id)
    {
        $this->requirePermission('devis_valider');
        $devis = Devis::findOrFail($id);

        return $this->redirect(route('factures.create').'?devis='.$devis->id, navigate: true);
    }

    /** « Valider le devis » without a delivery note (2026-12-10): the quote is accepted and stays in the list. */
    public function accepter($id)
    {
        $this->requirePermission('devis_valider');
        $devis = Devis::findOrFail($id);
        if (in_array($devis->status, ['draft', 'sent'], true)) {
            $devis->update(['status' => 'accepted']);
            session()->flash('success', 'Devis '.$devis->numero.' validé.');
        }
    }

    public function convertToBonLivraison($id)
    {
        $this->requirePermission('devis_valider');
        $devis = Devis::with('items')->findOrFail($id);
        if ($devis->bonLivraisons()->exists() || $devis->facturesDefinitives()->exists()) {
            session()->flash('error', 'Ce devis a déjà un bon de livraison ou une facture.');

            return;
        }

        // "Valider en bon de livraison" (2026-11-25): the quote becomes accepted, then the BL is created
        $bl = \Illuminate\Support\Facades\DB::transaction(function () use ($devis) {
            if (in_array($devis->status, ['draft', 'sent'], true)) {
                $devis->update(['status' => 'accepted']);
            }

            return $devis->toBonLivraison();
        });

        session()->flash('success', 'Bon de livraison '.$bl->numero.' cree a partir du devis.');
        return $this->redirect(route('bon-livraisons.index'), navigate: true);
    }

    /** Copy a quote (lines included) as a new draft dated today, then open it (2026-11-25). */
    public function duplicate($id)
    {
        $this->requirePermission('devis_creer');
        $src = Devis::with('items')->findOrFail($id);
        $copy = \Illuminate\Support\Facades\DB::transaction(function () use ($src) {
            $days = $src->date && $src->valid_until ? max(1, $src->date->diffInDays($src->valid_until)) : 30;
            $new = $src->replicate(['numero', 'sent_at']);
            $new->numero = \App\Support\Tenant::nextNumero(Devis::class, 'DEV-');
            $new->date = today();
            $new->valid_until = today()->addDays($days);
            $new->status = 'draft';
            $new->sent_at = null;
            $new->save();
            foreach ($src->items as $item) {
                $line = $item->replicate();
                $line->devis_id = $new->id;
                $line->save();
            }

            return $new;
        });
        session()->flash('success', 'Devis '.$src->numero.' dupliqué : '.$copy->numero.'.');

        return $this->redirect(route('devis.edit', $copy->id), navigate: true);
    }

    public function render()
    {
        $devisList = \App\Support\SalesLists::devis($this->filters())->paginate(...$this->scrollPage());

        $acompteDevis = $this->acompteDevisId ? \App\Models\Devis::find($this->acompteDevisId) : null;

        return view('livewire.devis.index', $this->optionsFiltres() + ['acompteDevis' => $acompteDevis, 'acompteDisponible' => $acompteDevis ? \App\Support\Acompte::disponible($acompteDevis) : 0, 'details' => $this->detailsFor(\App\Models\Devis::class), 'devisList' => $devisList, 'totals' => \App\Support\SalesLists::totals('devis', $this->filters()), 'printUrl' => route('devis.print', array_filter($this->filters()))])
            ->layout('layouts.app');
    }
}
