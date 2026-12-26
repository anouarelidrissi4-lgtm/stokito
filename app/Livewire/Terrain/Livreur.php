<?php

namespace App\Livewire\Terrain;

use App\Livewire\Concerns\PageTerrain;
use App\Support\Fmt;
use App\Support\Prevente;
use Livewire\Component;

/** The livreur's phone: orders to load, orders to deliver, money collected today. Refreshes by itself. */
class Livreur extends Component
{
    use PageTerrain;

    public const ROLE = 'livreur';

    /** the order whose « Livrer » panel is open */
    public ?int $ouverte = null;

    /** order line id => quantity delivered */
    public array $quantites = [];

    public $montant = '';

    public string $mode = 'especes';

    public string $cheque = '';

    public string $motif = '';

    public bool $refus = false;

    public function charger(int $id): void
    {
        $this->faire(fn () => 'Commande '.Prevente::charger(auth()->user(), $id)->numero.' chargée.');
    }

    public function decharger(int $id): void
    {
        $this->faire(fn () => 'Commande '.Prevente::decharger(auth()->user(), $id)->numero.' remise à charger.');
        $this->fermer();
    }

    public function livraison(int $id, bool $refus = false): void
    {
        $c = Prevente::pour(auth()->user())->with('items')->where('status', 'chargee')->find($id);
        if (! $c) {
            $this->erreur = 'Cette commande a changé entre-temps. La liste est à jour.';

            return;
        }
        $this->fermer();
        $this->ouverte = $c->id;
        $this->refus = $refus;
        $this->quantites = $c->items->mapWithKeys(fn ($i) => [$i->id => (float) $i->quantity])->all();
        $this->montant = (float) $c->total;
    }

    public function fermer(): void
    {
        $this->reset(['ouverte', 'quantites', 'montant', 'mode', 'cheque', 'motif', 'refus']);
    }

    public function livrer(): void
    {
        $montant = str_replace([' ', "\u{00A0}", ','], ['', '', '.'], (string) $this->montant);
        if ($montant !== '' && ! is_numeric($montant)) {
            $this->erreur = 'Vérifiez le montant reçu.';

            return;
        }
        if ($this->ouverte && $this->faire(function () use ($montant) {
            $bl = Prevente::livrer(auth()->user(), $this->ouverte, $this->quantites, (float) $montant, $this->mode, mb_substr($this->cheque, 0, 50));

            return 'Livrée ('.$bl->numero.'). Reçu : '.Fmt::money((float) $montant).'.';
        })) {
            $this->fermer();
        }
    }

    public function refuser(): void
    {
        if ($this->ouverte && $this->faire(fn () => 'Commande '.Prevente::refuser(auth()->user(), $this->ouverte, mb_substr($this->motif, 0, 200))->numero.' : refus enregistré, ramenez la marchandise.')) {
            $this->fermer();
        }
    }

    public function render()
    {
        $moi = auth()->user();
        $q = fn (string $st) => Prevente::pour($moi)->with(['client', 'items.product'])->where('status', $st)->orderByRaw('date_prevue is null, date_prevue')->orderBy('id')->get();
        $auj = now()->startOfDay();

        return view('livewire.terrain.livreur', [
            'aCharger' => $q('attente'),
            'chargees' => $q('chargee'),
            'livrees' => Prevente::pour($moi)->with(['client', 'bonLivraison.reglements'])->where('livreur_id', $moi->id)->where('status', 'livree')
                ->whereHas('bonLivraison', fn ($b) => $b->whereDate('date', $auj->toDateString()))->latest('updated_at')->get(),
            'encaisse' => Prevente::encaisse($moi->id, $auj, $auj),
            'vehicule' => Prevente::vehicule($moi->id),
        ])->layout('layouts.terrain');
    }
}
