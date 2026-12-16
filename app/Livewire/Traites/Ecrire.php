<?php

namespace App\Livewire\Traites;

use App\Livewire\Concerns\RequiresPermission;
use App\Models\Client;
use App\Models\Societe;
use App\Support\Plans;
use Livewire\Component;

/**
 * « Écrire une traite » (2026-12-16): a plain form (no state to keep, so it is a GET form) that prints the traite as a PDF.
 * The values can come prefilled from the query string (a traite received from a customer, or the customer's page).
 */
class Ecrire extends Component
{
    use RequiresPermission;

    public function mount(): void
    {
        $this->requirePermission('gestion_reglements_clients');
    }

    public function render()
    {
        if (! Plans::premium()) {
            return view('livewire.traites.locked')->layout('layouts.app');
        }
        $q = request()->query();
        $client = ! empty($q['client']) ? Client::find((int) $q['client']) : null;
        $societe = Societe::current();
        $clients = Client::orderBy('name')->get(['id', 'name', 'prenom', 'address', 'ice'])
            ->map(fn ($c) => ['id' => $c->id, 'nom' => trim($c->name.' '.($c->prenom ?? '')), 'adresse' => (string) $c->address, 'ice' => (string) $c->ice])->values();
        $pick = fn ($k, $default = '') => is_string($q[$k] ?? null) ? $q[$k] : $default;

        return view('livewire.traites.ecrire', [
            'clients' => $clients,
            'v' => [
                'client_id' => $client?->id,
                'tire' => $client ? trim($client->name.' '.($client->prenom ?? '')) : $pick('tire'),
                'adresse' => $client ? (string) $client->address : $pick('adresse'),
                'ice' => $client ? (string) $client->ice : $pick('ice'),
                'montant' => $pick('montant'),
                'echeance' => $pick('echeance'),
                'numero' => $pick('numero'),
                'banque' => $pick('banque'),
                'lieu' => $pick('lieu', (string) $societe->city),
                'date' => $pick('date', now()->format('Y-m-d')),
                'motif' => $pick('motif'),
            ],
        ])->layout('layouts.app');
    }
}
