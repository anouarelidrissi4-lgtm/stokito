<?php

namespace App\Livewire\Corbeille;

use App\Models\AvoirClient;
use App\Models\BonLivraison;
use App\Models\CommandeClient;
use App\Models\Devis;
use App\Models\Facture;
use App\Models\ReglementClient;
use App\Models\User;
use Livewire\Component;

/** What was deleted from the sales documents. Only an admin sees it and brings things back (2026-12-14). */
class Index extends Component
{
    public const TYPES = [
        'devis' => ['Devis', Devis::class],
        'bl' => ['Bon de livraison', BonLivraison::class],
        'facture' => ['Facture', Facture::class],
        'commande' => ['Commande client', CommandeClient::class],
        'avoir' => ['Avoir client', AvoirClient::class],
        'reglement' => ['Règlement client', ReglementClient::class],
    ];

    public string $type = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->isAdmin() && auth()->user()->project_id, 403);
    }

    public function restaurer(string $type, int $id): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
        $classe = self::TYPES[$type][1] ?? null;
        if (! $classe || ! ($doc = $classe::onlyTrashed()->find($id))) {
            return;
        }
        \Illuminate\Support\Facades\DB::transaction(fn () => $doc->restore());
        session()->flash('success', self::TYPES[$type][0].' '.($doc->numero ?? '').' remis en place.');
    }

    public function render()
    {
        $rows = collect();
        foreach (self::TYPES as $key => [$label, $classe]) {
            if ($this->type !== '' && $this->type !== $key) {
                continue;
            }
            $q = $classe::onlyTrashed()->with('client');
            foreach ($q->latest('deleted_at')->limit(200)->get() as $d) {
                $rows->push([
                    'type' => $key, 'label' => $label, 'id' => $d->id,
                    'numero' => $d->numero ?? ('#'.$d->id),
                    'client' => $d->client ? \App\Support\SalesLists::clientLabel($d->client) : '—',
                    'montant' => (float) ($d->total_ttc ?? $d->total ?? $d->montant ?? 0),
                    'par' => $d->deleted_by,
                    'le' => $d->deleted_at,
                ]);
            }
        }
        $rows = $rows->sortByDesc('le')->values()->take(300);
        $noms = User::where('project_id', auth()->user()->project_id)->pluck('name', 'id');

        return view('livewire.corbeille.index', ['rows' => $rows, 'noms' => $noms, 'types' => self::TYPES])->layout('layouts.app');
    }
}
