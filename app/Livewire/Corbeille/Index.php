<?php

namespace App\Livewire\Corbeille;

use App\Models\AvoirClient;
use App\Models\AvoirFournisseur;
use App\Models\ChequeEffetFournisseur;
use App\Models\Client;
use App\Models\CommandeFournisseur;
use App\Models\FactureAchat;
use App\Models\Fournisseur;
use App\Models\Product;
use App\Models\ReglementFournisseur;
use App\Models\BonLivraison;
use App\Models\CommandeClient;
use App\Models\Devis;
use App\Models\Facture;
use App\Models\ReglementClient;
use App\Models\User;
use Livewire\Component;

/** What was deleted (sales, purchases, customers, suppliers, products). Only an admin sees it and brings things back (2026-12-14). */
class Index extends Component
{
    public const TYPES = [
        'devis' => ['Devis', Devis::class],
        'bl' => ['Bon de livraison', BonLivraison::class],
        'facture' => ['Facture', Facture::class],
        'commande' => ['Commande client', CommandeClient::class],
        'avoir' => ['Avoir client', AvoirClient::class],
        'reglement' => ['Règlement client', ReglementClient::class],
        'achat' => ['Bon de commande / livraison', CommandeFournisseur::class],
        'facture_achat' => ['Facture d’achat', FactureAchat::class],
        'reglement_f' => ['Règlement fournisseur', ReglementFournisseur::class],
        'avoir_f' => ['Avoir fournisseur', AvoirFournisseur::class],
        'cheque_f' => ['Chèque / effet fournisseur', ChequeEffetFournisseur::class],
        'client' => ['Client', Client::class],
        'fournisseur' => ['Fournisseur', Fournisseur::class],
        'produit' => ['Produit', Product::class],
        'depense' => ['Dépense', \App\Models\Depense::class],
        'categorie' => ['Catégorie', \App\Models\Category::class],
        'compte' => ['Compte trésorerie', \App\Models\TresorerieCompte::class],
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
        session()->flash('success', self::TYPES[$type][0].' '.($doc->numero ?? $doc->name ?? '').' remis en place.');
    }

    public function render()
    {
        $rows = collect();
        foreach (self::TYPES as $key => [$label, $classe]) {
            if ($this->type !== '' && $this->type !== $key) {
                continue;
            }
            $tiers = in_array($key, ['devis', 'bl', 'facture', 'commande', 'avoir', 'reglement'], true) ? 'client'
                : (in_array($key, ['achat', 'facture_achat', 'reglement_f', 'avoir_f', 'cheque_f'], true) ? 'fournisseur' : null);
            $q = $classe::onlyTrashed()->when($tiers, fn ($w) => $w->with($tiers));
            foreach ($q->latest('deleted_at')->limit(200)->get() as $d) {
                $nom = match ($key) {
                    'client' => \App\Support\SalesLists::clientLabel($d),
                    'fournisseur', 'produit', 'categorie', 'compte' => (string) $d->name,
                    'depense' => (string) $d->libelle,
                    default => $d->numero ?? $d->numero_cheque ?? ('#'.$d->id),
                };
                $autre = $tiers === 'client' ? ($d->client ? \App\Support\SalesLists::clientLabel($d->client) : '—')
                    : ($tiers === 'fournisseur' ? ($d->fournisseur->name ?? '—') : ($key === 'produit' ? ($d->reference ?? '—') : '—'));
                $rows->push([
                    'type' => $key, 'label' => $label, 'id' => $d->id,
                    'numero' => $nom,
                    'client' => $autre,
                    'montant' => $tiers ? (float) ($d->total_ttc ?? $d->total ?? $d->montant ?? 0) : ($key === 'depense' ? (float) $d->montant_ttc : 0.0),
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
