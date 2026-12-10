<?php

namespace App\Livewire\Cheques;

use App\Models\ChequeFormat;
use App\Models\Project;
use Livewire\Component;

/** Superadmin « Formats de chèques » (2026-12-10): the layouts sent by the clients; the valid one is used by everybody. */
class Formats extends Component
{
    public function boot(): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);
    }

    protected function same(string $banque)
    {
        return ChequeFormat::whereRaw('lower(banque) = ?', [mb_strtolower($banque)]);
    }

    public function valider(int $id): void
    {
        $f = ChequeFormat::findOrFail($id);
        abort_unless($f->statut === 'en_attente', 422);
        $this->same($f->banque)->where('statut', 'valide')->update(['statut' => 'remplace']);
        $f->update(['statut' => 'valide', 'valide_at' => now()]);
        session()->flash('success', 'Format validé pour '.$f->banque.' : tous les clients le reçoivent comme point de départ.');
    }

    public function refuser(int $id): void
    {
        $f = ChequeFormat::findOrFail($id);
        abort_unless($f->statut === 'en_attente', 422);
        $f->update(['statut' => 'refuse']);
    }

    public function retirer(int $id): void
    {
        $f = ChequeFormat::findOrFail($id);
        abort_unless($f->statut === 'valide', 422);
        $f->update(['statut' => 'retire']);
        session()->flash('success', 'Format retiré : '.$f->banque.' revient au format approximatif.');
    }

    public function render()
    {
        return view('livewire.cheques.formats', [
            'attente' => ChequeFormat::where('statut', 'en_attente')->oldest()->get(),
            'valides' => ChequeFormat::where('statut', 'valide')->orderBy('banque')->get(),
            'projets' => Project::pluck('name', 'id'),
        ])->layout('layouts.app');
    }
}
