<?php
namespace App\Livewire\AvoirsClients;

use App\Livewire\Concerns\RequiresPermission;
use App\Models\AvoirClient;
use App\Models\Client;
use App\Models\Facture;
use App\Support\AvoirDocument;
use App\Support\DocTotals;
use App\Support\Fmt;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination, RequiresPermission;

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

    public function mount()
    {
        $this->requirePermission('gestion_avoirs_clients');
        if (request()->routeIs('avoirs-clients.create')) {
            $this->create();
        }
        $this->date = now()->format('Y-m-d');
    }

    public function create()
    {
        $this->reset(['editingId', 'client_id', 'facture_id', 'tva_rate', 'montant', 'motif', 'notes']);
        $this->resetErrorBag();
        $this->date = now()->format('Y-m-d');
        $this->montant = 0;
        $this->showModal = true;
    }

    public function edit($id)
    {
        $avoir = AvoirClient::findOrFail($id);
        $this->resetErrorBag();
        $this->editingId = $avoir->id;
        $this->client_id = $avoir->client_id;
        $this->facture_id = $avoir->facture_id;
        $this->tva_rate = $avoir->tva_rate === null ? '' : DocTotals::key($avoir->tva_rate);
        $this->date = $avoir->date->format('Y-m-d');
        $this->montant = $avoir->montant;
        $this->motif = $avoir->motif;
        $this->notes = $avoir->notes;
        $this->showModal = true;
    }

    public function updatedClientId(): void
    {
        $this->facture_id = null;
        $this->tva_rate = '';
    }

    public function updatedFactureId(): void
    {
        $this->tva_rate = '';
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

    public function save()
    {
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
        if ($this->editingId) {
            $avoir = AvoirClient::findOrFail($this->editingId);
            $previous = $avoir->facture_id;
            $avoir->update($data);
        } else {
            $data['numero'] = \App\Support\Tenant::nextNumero(AvoirClient::class, 'AVC-');
            AvoirClient::create($data);
        }

        foreach (array_unique(array_filter([$previous, $facture?->id])) as $id) {
            Facture::find($id)?->refreshStatus();
        }

        $this->showModal = false;
        session()->flash('success', 'Avoir enregistré.');
    }

    public function delete($id)
    {
        $avoir = AvoirClient::findOrFail($id);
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
            ->paginate(10);

        $factures = $this->showModal && $this->client_id
            ? Facture::where('client_id', $this->client_id)->latest('date')->latest('id')->limit(100)->get()
            : collect();
        $choisie = $this->showModal ? $this->factureChoisie() : null;

        return view('livewire.avoirs-clients.index', [
            'avoirs' => $avoirs,
            'clients' => Client::orderBy('name')->get(),
            'factures' => $factures,
            'taux' => $choisie && AvoirDocument::needsRate($choisie, (float) $this->montant) ? AvoirDocument::rates($choisie) : [],
            'creditable' => $choisie ? AvoirDocument::creditable($choisie, $this->editingId) : null,
        ])->layout('layouts.app');
    }
}
