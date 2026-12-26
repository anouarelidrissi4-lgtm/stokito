<?php

namespace App\Livewire\Terrain;

use App\Livewire\Concerns\PageTerrain;
use App\Models\Client;
use App\Models\CommandeClient;
use App\Models\Product;
use App\Models\User;
use App\Support\Prevente;
use App\Support\SalesLists;
use Livewire\Component;

/** The prévendeur's phone: take an order, follow his orders and his commission. */
class Prevendeur extends Component
{
    use PageTerrain;

    public const ROLE = 'prevendeur';

    public string $onglet = 'commander';

    public $client_id = '';

    public bool $nouveau = false;

    public string $nom = '';

    public string $telephone = '';

    public string $adresse = '';

    public function ouvrir(string $onglet): void
    {
        $this->onglet = in_array($onglet, ['commander', 'commandes'], true) ? $onglet : 'commander';
    }

    public function ajouterClient(): void
    {
        $this->validate(['nom' => 'required|string|max:120', 'telephone' => 'required|string|max:40', 'adresse' => 'nullable|string|max:255'],
            [], ['nom' => 'nom', 'telephone' => 'téléphone', 'adresse' => 'adresse']);
        $c = Client::create(['name' => trim($this->nom), 'phone' => trim($this->telephone), 'address' => trim($this->adresse) ?: null]);
        $this->client_id = $c->id;
        $this->reset(['nom', 'telephone', 'adresse', 'nouveau']);
        $this->ok = 'Client ajouté.';
    }

    /** @param array $panier product id => quantity; the prices are always read again here */
    public function envoyer(array $panier, bool $gros = false, string $notes = '', string $prevue = ''): bool
    {
        $prevue = preg_match('/^\d{4}-\d{2}-\d{2}$/', $prevue) && strtotime($prevue) ? $prevue : null;
        $client = $this->client_id ? $this->clients()->find((int) $this->client_id) : null;
        $ok = $this->faire(function () use ($panier, $gros, $notes, $prevue, $client) {
            $c = Prevente::commander(auth()->user(), $client, $panier, $gros, mb_substr($notes, 0, 500), $prevue);

            return 'Commande '.$c->numero.' envoyée au livreur.';
        });
        if ($ok) {
            $this->client_id = '';
            $this->onglet = 'commandes';
        }

        return $ok;
    }

    /** an order not loaded yet can still be withdrawn by the one who took it */
    public function annuler(int $id): void
    {
        $n = CommandeClient::whereKey($id)->where('prevendeur_id', auth()->id())->where('status', 'attente')->update(['status' => 'annulee']);
        $n ? $this->ok = 'Commande annulée.' : $this->erreur = 'Cette commande est déjà chargée ou livrée.';
    }

    /** the customers of the company, without the accounts of the vendeurs */
    private function clients()
    {
        return Client::whereNotIn('id', User::where('project_id', auth()->user()->project_id)->whereNotNull('client_id')->pluck('client_id'));
    }

    public function render()
    {
        $data = ['clients' => [], 'produits' => [], 'commandes' => collect(), 'livrees' => collect(), 'enCours' => 0];
        if ($this->onglet === 'commander') {
            $reserves = Prevente::reserves();
            $data['clients'] = $this->clients()->orderBy('name')->get(['id', 'name', 'prenom', 'phone', 'address'])
                ->map(fn ($c) => ['id' => $c->id, 'label' => SalesLists::clientLabel($c), 'sub' => trim($c->phone.' · '.$c->address, ' ·'), 'search' => (string) $c->phone])->all();
            // only what a prévendeur may know: no purchase price, no margin
            $data['produits'] = Product::orderBy('name')->get(['id', 'name', 'reference', 'barcode', 'unit', 'stock_qty', 'sale_price', 'wholesale_price'])
                ->map(fn ($p) => ['id' => $p->id, 'n' => $p->name, 'r' => trim($p->reference.' '.$p->barcode), 'u' => (string) $p->unit, 's' => Prevente::disponible($p, $reserves), 'p' => Prevente::prix($p), 'g' => Prevente::prix($p, true)])->all();
        } else {
            [$du, $au] = Prevente::mois(null);
            $data['livrees'] = Prevente::livrees($du, $au, auth()->id());
            $data['commandes'] = CommandeClient::with(['client', 'items.product'])->where('prevendeur_id', auth()->id())->latest('id')->limit(60)->get();
            $data['enCours'] = CommandeClient::where('prevendeur_id', auth()->id())->whereIn('status', ['attente', 'chargee'])->count();
        }

        return view('livewire.terrain.prevendeur', $data)->layout('layouts.terrain');
    }
}
