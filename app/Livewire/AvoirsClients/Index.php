<?php
namespace App\Livewire\AvoirsClients;

use App\Livewire\Concerns\RequiresPermission;
use App\Models\AvoirClient;
use App\Models\Client;
use App\Models\Facture;
use App\Models\Product;
use App\Support\AvoirDocument;
use App\Support\AvoirStock;
use App\Support\DocTotals;
use App\Support\Fmt;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Livewire\Attributes\Validate;
use Livewire\Component;

class Index extends Component
{
    use \App\Livewire\Concerns\DeletesSelection;

    use \App\Livewire\Concerns\ScrollsList, RequiresPermission;

    public string $search = '';

    public bool $showModal = false;

    public ?int $editingId = null;

    #[Validate('required|exists:clients,id')]
    public $client_id = '';

    public $facture_id = null;

    public $tva_rate = '';

    #[Validate('required|date')]
    public $date;

    #[Validate('required|numeric|min:0.01')]
    public $montant = 0;

    public $motif = '';

    public $notes = '';

    /** the goods come back: put them into stock (2026-12-05) */
    public bool $retour_stock = false;

    /** [product id => quantity coming back] */
    public array $retour = [];

    /** what « Calculer le montant » found */
    public string $infoMontant = '';

    public function mount()
    {
        $this->requirePermission('gestion_avoirs_clients');
        if (request()->routeIs('avoirs-clients.create')) {
            $this->create();
            if ($facture = Facture::find((int) request()->query('facture'))) {
                $this->client_id = $facture->client_id;
                $this->facture_id = $facture->id;
            }
        }
        $this->date = now()->format('Y-m-d');
    }

    public function create()
    {
        $this->reset(['editingId', 'client_id', 'facture_id', 'tva_rate', 'montant', 'motif', 'notes', 'retour_stock', 'retour', 'infoMontant']);
        $this->resetErrorBag();
        $this->date = now()->format('Y-m-d');
        $this->montant = 0;
        $this->showModal = true;
    }

    public function edit($id)
    {
        $avoir = AvoirClient::findOrFail($id);
        if ($this->fige($avoir)) {
            return;
        }
        $this->resetErrorBag();
        $this->editingId = $avoir->id;
        $this->client_id = $avoir->client_id;
        $this->facture_id = $avoir->facture_id;
        $this->tva_rate = $avoir->tva_rate === null ? '' : DocTotals::key($avoir->tva_rate);
        $this->date = $avoir->date->format('Y-m-d');
        $this->montant = $avoir->montant;
        $this->motif = $avoir->motif;
        $this->notes = $avoir->notes;
        $this->retour = AvoirStock::de($avoir);
        $this->retour_stock = $this->retour !== [];
        $this->infoMontant = '';
        $this->showModal = true;
    }

    public function updatedClientId(): void
    {
        $this->facture_id = null;
        $this->tva_rate = '';
        $this->reset(['retour_stock', 'retour', 'infoMontant']);
    }

    /** typing a quantity fills the amount (2026-12-14) */
    public function updatedRetour(): void
    {
        if (array_sum(array_map('floatval', $this->retour)) > 0) {
            // start from zero so that an amount worked out for other quantities never stays behind
            $this->montant = 0;
            $this->tva_rate = '';
            $this->calculerMontant();
        }
    }

    public function updatedFactureId(): void
    {
        $this->tva_rate = '';
        $this->reset(['retour_stock', 'retour', 'infoMontant']);
    }

    /** fill the amount with what the invoice charged for the quantities coming back */
    public function calculerMontant(): void
    {
        $facture = $this->factureChoisie();
        if (! $facture) {
            return;
        }
        $this->resetErrorBag(['retour', 'montant', 'tva_rate']);
        $this->infoMontant = '';
        try {
            $quantites = AvoirStock::verifier($facture, $this->retour, $this->editingId);
        } catch (InvalidArgumentException $e) {
            $this->addError('retour', $e->getMessage());

            return;
        }

        $valeur = AvoirStock::valeur($facture, $quantites);
        $reste = AvoirDocument::creditable($facture, $this->editingId);
        $montant = $valeur['ttc'];
        $limite = $montant > $reste + 0.02;
        // above what is left, or a rounding cent away from it: take exactly what is left
        if ($limite || abs($reste - $montant) <= 0.02) {
            $montant = $reste;
        }
        if ($montant <= 0) {
            $this->addError('retour', 'Il n’y a rien à créditer pour ces quantités sur cette facture.');

            return;
        }
        $unTaux = AvoirDocument::needsRate($facture, (float) $montant);
        if ($unTaux && count($valeur['taux']) > 1) {
            $this->addError('retour', 'Ces articles ont des taux de TVA différents : faites un avoir par taux.');

            return;
        }

        $this->montant = $montant;
        $this->tva_rate = $unTaux ? DocTotals::key($valeur['taux'][0]) : '';
        $this->infoMontant = 'Montant TTC calculé : '.Fmt::money($montant)
            .($limite ? ' (limité à ce qui reste à créditer sur cette facture).' : '.');
    }

    /** every article that can still come back */
    public function toutRemettre(): void
    {
        if ($facture = $this->factureChoisie()) {
            $this->retour = AvoirStock::retournable($facture, $this->editingId);
        }
    }

    /** fill the amount with everything that can still be credited on the chosen invoice */
    public function reprendreFacture(): void
    {
        if ($facture = $this->factureChoisie()) {
            $this->montant = AvoirDocument::creditable($facture, $this->editingId);
        }
    }

    private function factureChoisie(): ?Facture
    {
        return $this->facture_id && $this->client_id
            ? Facture::where('client_id', $this->client_id)->find($this->facture_id)
            : null;
    }

    private function fige(AvoirClient $avoir): bool
    {
        if (! ($suite = $avoir->facture?->remplacement)) {
            return false;
        }
        session()->flash('error', 'La facture '.$avoir->facture->numero.' a été refaite ('.$suite->numero.') : son avoir ne se modifie plus et ne se supprime pas.');

        return true;
    }

    public function save()
    {
        if ($this->editingId && $this->fige(AvoirClient::findOrFail($this->editingId))) {
            $this->showModal = false;

            return;
        }
        $this->validate();

        $rate = null;
        $facture = null;
        if ($this->facture_id) {
            $facture = $this->factureChoisie();
            if (! $facture) {
                $this->addError('facture_id', 'Cette facture n’appartient pas à ce client.');

                return;
            }
            $reste = AvoirDocument::creditable($facture, $this->editingId);
            if (round((float) $this->montant, 2) > $reste + 0.005) {
                $this->addError('montant', 'Il reste au maximum '.Fmt::money($reste).' à créditer sur cette facture.');

                return;
            }
            if (AvoirDocument::needsRate($facture, (float) $this->montant)) {
                $allowed = array_map(fn ($r) => DocTotals::key($r), AvoirDocument::rates($facture));
                if ($this->tva_rate === '' || ! in_array(DocTotals::key($this->tva_rate), $allowed, true)) {
                    $this->addError('tva_rate', 'Cette facture a plusieurs taux de TVA : choisissez celui de la partie créditée.');

                    return;
                }
                $rate = (float) $this->tva_rate;
            }
        }

        $quantites = [];
        if ($this->retour_stock) {
            if (! $facture) {
                $this->addError('retour', 'Choisissez la facture concernée.');

                return;
            }
            try {
                $quantites = AvoirStock::verifier($facture, $this->retour, $this->editingId);
            } catch (InvalidArgumentException $e) {
                $this->addError('retour', $e->getMessage());

                return;
            }
        }

        $data = [
            'client_id' => $this->client_id,
            'facture_id' => $facture?->id,
            'tva_rate' => $rate,
            'date' => $this->date,
            'montant' => $this->montant,
            'motif' => $this->motif,
            'notes' => $this->notes,
        ];

        $previous = null;
        DB::transaction(function () use ($data, $quantites, &$previous) {
            if ($this->editingId) {
                $avoir = AvoirClient::findOrFail($this->editingId);
                $previous = $avoir->facture_id;
                $avoir->update($data);
            } else {
                $data['numero'] = \App\Support\Tenant::nextNumero(AvoirClient::class, 'AVC-');
                $avoir = AvoirClient::create($data);
            }
            AvoirStock::appliquer($avoir->fresh(), $quantites);
        });

        foreach (array_unique(array_filter([$previous, $facture?->id])) as $id) {
            Facture::find($id)?->refreshStatus();
        }

        $this->showModal = false;
        session()->flash('success', $quantites ? 'Avoir enregistré, marchandise remise en stock.' : 'Avoir enregistré.');
    }

    public function delete($id)
    {
        $avoir = AvoirClient::findOrFail($id);
        if ($this->fige($avoir)) {
            return;
        }
        $factureId = $avoir->facture_id;
        if (\App\Support\Tenant::tryDelete($avoir)) {
            if ($factureId) {
                Facture::find($factureId)?->refreshStatus();
            }
            session()->flash('success', 'Avoir supprimé.');
        }
    }

    public function render()
    {
        $avoirs = AvoirClient::query()
            ->with(['client', 'facture'])
            ->when($this->search, fn ($q) => $q->where('numero', 'like', "%{$this->search}%")
                ->orWhereHas('client', fn ($q2) => $q2->where('name', 'like', "%{$this->search}%")))
            ->latest('date')
            ->paginate(...$this->scrollPage());

        $factures = $this->showModal && $this->client_id
            ? Facture::where('client_id', $this->client_id)->latest('date')->latest('id')->limit(100)->get()
            : collect();
        $choisie = $this->showModal ? $this->factureChoisie() : null;

        $retournable = $choisie ? AvoirStock::retournable($choisie, $this->editingId) : [];
        // a line already ticked stays visible even if it can no longer come back, so that it can be cleared
        $ids = array_unique(array_merge(array_keys($retournable), array_keys($this->retour)));
        $lignesRetour = $choisie && $ids
            ? Product::whereIn('id', $ids)->orderBy('name')->get()->map(function ($p) use ($retournable, $choisie) {
                $q = max(0.0, min((float) ($this->retour[$p->id] ?? 0), (float) ($retournable[$p->id] ?? 0)));

                // selling price and line total (VAT included) at what the invoice charged, discounts included (2026-12-14)
                return ['id' => $p->id, 'nom' => $p->name, 'max' => $retournable[$p->id] ?? 0, 'unite' => \App\Support\Units::short($p->unit),
                    'prix' => AvoirStock::valeur($choisie, [$p->id => 1.0])['ttc'], 'total' => $q > 0 ? AvoirStock::valeur($choisie, [$p->id => $q])['ttc'] : 0.0];
            })->all()
            : [];
        $totalRetour = array_sum(array_column($lignesRetour, 'total'));
        $enStock = \App\Models\StockMovement::where('reference_type', AvoirStock::TYPE)
            ->whereIn('reference_id', $avoirs->getCollection()->pluck('id'))->pluck('reference_id')->flip()->all();

        return view('livewire.avoirs-clients.index', [
            'avoirs' => $avoirs,
            'lignesRetour' => $lignesRetour,
            'totalRetour' => $totalRetour,
            'choisie' => $choisie,
            'enStock' => $enStock,
            'clients' => Client::orderBy('name')->get(),
            'factures' => $factures,
            'taux' => $choisie && AvoirDocument::needsRate($choisie, (float) $this->montant) ? AvoirDocument::rates($choisie) : [],
            'creditable' => $choisie ? AvoirDocument::creditable($choisie, $this->editingId) : null,
        ])->layout('layouts.app');
    }
}
