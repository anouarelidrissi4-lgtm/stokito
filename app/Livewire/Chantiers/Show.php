<?php

namespace App\Livewire\Chantiers;

use App\Livewire\Concerns\RequiresPermission;
use App\Models\Chantier;
use App\Models\Depense;
use App\Models\Facture;
use App\Models\FactureAchat;
use App\Support\ChantierStats;
use Livewire\Component;

/** One chantier: what it brings in, what it costs, and the lines behind the figures (2026-12-23). */
class Show extends Component
{
    use RequiresPermission;

    public int $chantierId;

    public function mount(int $chantier): void
    {
        $this->requirePermission('chantiers');
        $this->chantierId = Chantier::findOrFail($chantier)->id;
    }

    public function render()
    {
        $c = Chantier::with('client')->findOrFail($this->chantierId);

        return view('livewire.chantiers.show', [
            'c' => $c,
            's' => ChantierStats::totals($c),
            'factures' => Facture::with('client')->where('chantier_id', $c->id)->where('status', '!=', 'brouillon')->orderByDesc('date')->get(),
            'achats' => FactureAchat::with('fournisseur')->where('chantier_id', $c->id)->orderByDesc('date')->get(),
            'depenses' => Depense::where('chantier_id', $c->id)->orderByDesc('date')->get(),
            'mo' => ChantierStats::mainOeuvre($c->id),
            'currency' => \App\Models\Societe::current()->currency ?? '',
        ])->layout('layouts.app');
    }
}
