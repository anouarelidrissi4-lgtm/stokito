<?php

namespace App\Livewire\Caisse;

use App\Models\CaisseAttente;
use App\Models\Client;
use App\Support\CaisseException;
use App\Support\VenteCredit;

/** "Vente à crédit" and "Suspendre" on the till screen (2026-12-04). */
trait CreditEtAttente
{
    public bool $creditOpen = false;

    public $acompte = '';

    public string $acompteMode = 'especes';

    public string $acompteEcheance = '';

    public ?int $lastBlId = null;

    public function openCredit(): void
    {
        if (! $this->cart || ! auth()->user()->hasPermission('bl_creer')) {
            return;
        }
        $this->resetErrorBag();
        $this->acompte = '';
        $this->acompteMode = 'especes';
        $this->acompteEcheance = '';
        $this->payOpen = false;
        $this->creditOpen = true;
    }

    public function vendreACredit(): void
    {
        self::guard();
        self::guard('bl_creer');
        $this->resetErrorBag();
        try {
            $bl = VenteCredit::enregistrer($this->cartForTicket(), $this->client_id ? Client::find($this->client_id) : null,
                (float) str_replace(',', '.', (string) $this->acompte), $this->acompteMode, $this->acompteEcheance ?: null);
        } catch (CaisseException $e) {
            $this->addError('credit', $e->getMessage());

            return;
        }
        $this->reset(['cart', 'client_id', 'pay', 'payOpen', 'search', 'creditOpen', 'acompte']);
        $this->dispatch('pos-search', q: '');
        $this->lastTicketId = null;
        $this->lastBlId = $bl->id;
        $this->ticketFini();
    }

    public function suspendre(): void
    {
        self::guard();
        if (! $this->cart) {
            return;
        }
        $client = $this->client_id ? Client::find($this->client_id) : null;
        CaisseAttente::create([
            'user_id' => auth()->id(),
            'client_id' => $client?->id,
            'label' => mb_substr($client ? $client->full_name : $this->cart[0]['designation'], 0, 150),
            'cart' => $this->cart,
            'total' => $this->totals['total_ttc'],
        ]);
        $this->reset(['cart', 'client_id', 'pay', 'payOpen']);
        session()->flash('success', 'Vente mise en attente.');
    }

    public function reprendre(int $id): void
    {
        self::guard();
        if ($this->aConfirmer()) {
            return;
        }
        if ($this->cart) {
            $this->addError('attente', 'Terminez ou suspendez d’abord le ticket en cours.');

            return;
        }
        $a = CaisseAttente::findOrFail($id);
        $this->cart = array_values($a->cart);
        $this->client_id = $a->client_id && Client::find($a->client_id) ? $a->client_id : '';
        $this->lastTicketId = null;
        $this->lastBlId = null;
        $a->delete();
    }

    public function supprimerAttente(int $id): void
    {
        self::guard();
        CaisseAttente::findOrFail($id)->delete();
    }
}
