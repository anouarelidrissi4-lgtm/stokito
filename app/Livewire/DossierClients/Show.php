<?php

namespace App\Livewire\DossierClients;

use App\Livewire\Concerns\RequiresPermission;
use App\Models\Client;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Grand livre client (2026-11-27), same layout as the user's former software. */
class Show extends Component
{
    use RequiresPermission;

    public Client $client;

    #[Url(as: 'du')]
    public string $from = '';

    #[Url(as: 'au')]
    public string $to = '';

    #[Url(as: 'payes')]
    public bool $hidePaid = false;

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
        $this->requirePermission('gestion_reglements_clients');
        $data = $this->validate([
            'opDate' => 'required|date',
            'opLibelle' => 'required|string|max:150',
            'opMontant' => 'required|numeric|min:0.01|max:999999999',
            'opSens' => 'required|in:debit,credit',
        ], [], ['opDate' => 'date', 'opLibelle' => 'détail', 'opMontant' => 'montant', 'opSens' => 'type']);
        $this->client->operations()->create([
            'date' => $data['opDate'], 'libelle' => trim($data['opLibelle']), 'montant' => round((float) $data['opMontant'], 2), 'sens' => $data['opSens'],
        ]);
        if ($this->to !== '' && $data['opDate'] > $this->to) {
            $this->to = $data['opDate'];
        }
        // the panel stays open: a page of the notebook is typed line after line
        $this->reset('opLibelle', 'opMontant');
    }

    public function deleteOperation(int $id): void
    {
        $this->requirePermission('gestion_reglements_clients');
        $this->client->operations()->findOrFail($id)->delete();
    }

    public function mount($clientId)
    {
        $this->requirePermission('dossier_client');
        $this->client = Client::findOrFail($clientId);
        if ($this->to === '') {   // « Au » = today unless the address already carries one
            $this->to = now()->format('Y-m-d');
        }
    }

    public function resetFilters(): void
    {
        $this->from = '';
        $this->to = now()->format('Y-m-d');
        $this->hidePaid = false;
    }

    public function render()
    {
        $from = $this->validDate($this->from);
        $to = $this->validDate($this->to);

        return view('livewire.dossier-clients.show', [
            'ledger' => \App\Support\GrandLivre::client($this->client, $from, $to, $this->hidePaid),
            'pdfUrl' => route('dossier-clients.pdf', array_filter(['clientId' => $this->client->id, 'du' => $from, 'au' => $to, 'payes' => $this->hidePaid ? 1 : null])),
        ])->layout('layouts.app');
    }

    private function validDate(string $d): ?string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) ? $d : null;
    }
}
