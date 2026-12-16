<?php

namespace App\Livewire\Traites;

use App\Livewire\Concerns\RequiresPermission;
use App\Models\ChequeEffetFournisseur;
use App\Models\ReglementClient;
use App\Support\SalesLists;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Traites (effets de commerce), 2026-12-16: the bills received from customers and the ones given to suppliers, in one
 * list by due date. They come from the payments recorded as « Effet »; nothing is entered twice.
 */
class Index extends Component
{
    use RequiresPermission;

    public const STATUTS = ['attente' => 'À échoir', 'regles' => 'Réglées', 'tous' => 'Toutes'];

    public const SENS = ['tous' => 'Tous', 'clients' => 'Clients (reçues)', 'fournisseurs' => 'Fournisseurs (données)'];

    #[Url(as: 'voir', except: 'attente')]
    public string $statut = 'attente';

    #[Url(as: 'sens', except: 'tous')]
    public string $sens = 'tous';

    public string $search = '';

    public function mount(): void
    {
        $this->requirePermission('gestion_reglements_clients');
    }

    public function regler(string $sens, int $id): void
    {
        $this->requirePermission('gestion_reglements_clients');
        if ($sens === 'clients') {
            ReglementClient::where('mode', 'effet')->findOrFail($id)->update(['encaisse_le' => now()->toDateString()]);
            session()->flash('success', 'Traite marquée comme encaissée.');
        } else {
            ChequeEffetFournisseur::where('type', 'effet')->findOrFail($id)->update(['status' => 'encaisse']);
            session()->flash('success', 'Traite marquée comme payée.');
        }
    }

    public function annuler(string $sens, int $id): void
    {
        $this->requirePermission('gestion_reglements_clients');
        if ($sens === 'clients') {
            ReglementClient::where('mode', 'effet')->findOrFail($id)->update(['encaisse_le' => null]);
        } else {
            ChequeEffetFournisseur::where('type', 'effet')->findOrFail($id)->update(['status' => 'en_attente']);
        }
        session()->flash('success', 'Remise dans « À échoir ».');
    }

    /** every traite as one row, whatever its side: [sens, id, echeance, tiers, ref, montant, etat, date_reglee, imprimer] */
    protected function lignes(): \Illuminate\Support\Collection
    {
        $s = trim($this->search);
        $rows = collect();

        if ($this->sens !== 'fournisseurs') {
            $q = ReglementClient::query()->where('mode', 'effet')->with('client')
                ->when($s !== '', fn ($q) => $q->where(fn ($w) => SalesLists::whereClient($w->where('numero_cheque', 'like', "%{$s}%")
                    ->orWhere('banque', 'like', "%{$s}%")->orWhere('tireur', 'like', "%{$s}%"), $s)));
            foreach ($q->get() as $r) {
                $rows->push([
                    'sens' => 'clients', 'id' => $r->id, 'echeance' => $r->date_echeance,
                    'tiers' => SalesLists::clientLabel($r->client),
                    'ref' => implode(' · ', array_filter([$r->numero_cheque ? 'n° '.$r->numero_cheque : null, $r->banque, $r->tireur, $r->documentNumero()])),
                    'montant' => (float) $r->montant, 'etat' => $r->encaisse_le ? 'regle' : 'attente', 'date_reglee' => $r->encaisse_le,
                    'imprimer' => route('traites.ecrire', array_filter([
                        'client' => $r->client_id, 'montant' => (float) $r->montant, 'echeance' => $r->date_echeance?->format('Y-m-d'),
                        'numero' => $r->numero_cheque, 'banque' => $r->banque,
                    ])),
                ]);
            }
        }

        if ($this->sens !== 'clients') {
            $q = ChequeEffetFournisseur::query()->where('type', 'effet')->with('fournisseur')
                ->when($s !== '', fn ($q) => $q->where(fn ($w) => $w->where('numero_cheque', 'like', "%{$s}%")->orWhere('banque', 'like', "%{$s}%")
                    ->orWhereHas('fournisseur', fn ($f) => $f->where('name', 'like', "%{$s}%"))));
            foreach ($q->get() as $c) {
                $rows->push([
                    'sens' => 'fournisseurs', 'id' => $c->id, 'echeance' => $c->date_echeance,
                    'tiers' => $c->fournisseur->name ?? '—',
                    'ref' => implode(' · ', array_filter([$c->numero_cheque ? 'n° '.$c->numero_cheque : null, $c->compteLabel()])),
                    'montant' => (float) $c->montant,
                    'etat' => $c->status === 'encaisse' ? 'regle' : ($c->status === 'rejete' ? 'rejete' : 'attente'), 'date_reglee' => null,
                    'imprimer' => null,
                ]);
            }
        }

        return $rows->filter(fn ($r) => match ($this->statut) {
            'attente' => $r['etat'] === 'attente',
            'regles' => $r['etat'] === 'regle',
            default => true,
        })->sort(function ($a, $b) {
            if (($a['echeance'] === null) !== ($b['echeance'] === null)) {
                return $a['echeance'] === null ? 1 : -1;   // without a due date at the end
            }

            return ($a['echeance']?->timestamp ?? 0) <=> ($b['echeance']?->timestamp ?? 0);
        })->values();
    }

    public function render()
    {
        $today = now()->startOfDay();
        $tous = $this->lignes();
        $attente = fn ($sens) => $tous->where('etat', 'attente')->where('sens', $sens);
        $stats = [
            'clients' => [$attente('clients')->count(), $attente('clients')->sum('montant')],
            'fournisseurs' => [$attente('fournisseurs')->count(), $attente('fournisseurs')->sum('montant')],
            'retard' => $tous->where('etat', 'attente')->filter(fn ($r) => $r['echeance'] && $r['echeance']->lt($today))->count(),
        ];

        return view('livewire.traites.index', ['rows' => $tous->take(300), 'total' => $tous->count(), 'stats' => $stats, 'today' => $today])->layout('layouts.app');
    }
}
