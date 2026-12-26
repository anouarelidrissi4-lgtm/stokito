<?php

namespace App\Livewire\Equipe;

use App\Models\BonLivraison;
use App\Models\Client;
use App\Models\CommandeClient;
use App\Models\Product;
use App\Models\ReglementClient;
use App\Models\Societe;
use App\Models\User;
use App\Support\Fmt;
use App\Support\Magasins;
use App\Support\PhoneLogin;
use App\Support\Prevente;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;

/** « Équipe terrain » (2026-12-26): the boss follows his prévendeurs, livreurs and vendeurs, and what is left at the end of the month. */
class Index extends Component
{
    #[Url]
    public string $mois = '';

    public bool $showModal = false;

    public ?int $membreId = null;

    public string $nom = '';

    public string $telephone = '';

    public string $role = 'prevendeur';

    public $pct = '';

    public string $motDePasse = '';

    public bool $actif = true;

    /** what to send to a member just created, or whose password changed */
    public ?array $acces = null;

    public function boot(): void
    {
        $u = auth()->user();
        abort_unless($u && $u->isAdmin() && Prevente::enabled($u), 403);
    }

    public function mount(): void
    {
        $this->mois = Prevente::mois($this->mois)[0]->format('Y-m');
    }

    public function decaler(int $n): void
    {
        $this->mois = Prevente::mois($this->mois)[0]->addMonthsNoOverflow($n > 0 ? 1 : -1)->format('Y-m');
    }

    // ---------------------------------------------------------------- the members

    private function membre(int $id): User
    {
        return User::where('project_id', auth()->user()->project_id)->whereNotNull('terrain_role')->findOrFail($id);
    }

    /** easy to read and to dictate: no 0/o, 1/l/i */
    private function nouveauMotDePasse(): string
    {
        $abc = 'abcdefghjkmnpqrstuvwxyz23456789';

        return implode('', array_map(fn () => $abc[random_int(0, strlen($abc) - 1)], range(1, 8)));
    }

    public function nouveau(string $role = 'prevendeur'): void
    {
        $this->reset(['membreId', 'nom', 'telephone', 'pct', 'acces']);
        $this->resetValidation();
        $this->role = isset(Prevente::ROLES[$role]) ? $role : 'prevendeur';
        $this->actif = true;
        $this->motDePasse = $this->nouveauMotDePasse();
        $this->showModal = true;
    }

    public function modifier(int $id): void
    {
        $u = $this->membre($id);
        $this->resetValidation();
        $this->acces = null;
        $this->membreId = $u->id;
        $this->nom = (string) $u->name;
        $this->telephone = $u->phone ? '+'.$u->phone : '';
        $this->role = $u->terrain_role;
        $this->pct = $u->commission_pct !== null ? (float) $u->commission_pct : '';
        $this->motDePasse = '';
        $this->actif = $u->isActive();
        $this->showModal = true;
    }

    public function enregistrer(): void
    {
        $pays = Societe::current()->country_code ?: 'MA';
        $this->pct = str_replace(',', '.', trim((string) $this->pct));
        $this->validate([
            'nom' => 'required|string|max:120',
            'telephone' => ['required', 'string', 'max:40', function ($a, $v, $fail) use ($pays) {
                $n = PhoneLogin::normalize($v, $pays);
                if (! $n) {
                    $fail('Numéro de téléphone incomplet.');
                } elseif (User::where(fn ($q) => $q->where('phone', $n)->orWhere('login', $n))->when($this->membreId, fn ($q, $id) => $q->where('id', '!=', $id))->exists()) {
                    $fail('Un compte Stokito existe déjà avec ce numéro.');
                }
            }],
            'role' => ['required', Rule::in(array_keys(Prevente::ROLES))],
            'pct' => [Rule::requiredIf($this->role === 'prevendeur'), 'nullable', 'numeric', 'min:0', 'max:100'],
            'motDePasse' => ($this->membreId ? 'nullable' : 'required').'|string|min:8|max:60',
        ], [], ['nom' => 'nom', 'telephone' => 'téléphone', 'role' => 'rôle', 'pct' => 'commission', 'motDePasse' => 'mot de passe']);

        $numero = PhoneLogin::normalize($this->telephone, $pays);
        $u = $this->membreId ? $this->membre($this->membreId) : new User;
        DB::transaction(function () use ($u, $numero) {
            $nom = trim($this->nom);
            $u->forceFill(['name' => $nom, 'first_name' => $u->first_name ?: $nom, 'last_name' => $u->last_name ?: $nom, 'phone' => $numero, 'login' => $numero, 'terrain_role' => $this->role,
                'commission_pct' => $this->role === 'prevendeur' ? (float) $this->pct : null, 'status' => $this->actif ? 'active' : 'inactive', 'permissions' => []]);
            if (! $u->exists) {
                // the boss gives the number and the password himself: no code to confirm
                $u->forceFill(['project_id' => auth()->user()->project_id, 'role' => 'user', 'is_demo' => false, 'phone_verified_at' => now()]);
            }
            if ($this->motDePasse !== '') {
                $u->password = Hash::make($this->motDePasse);
            }
            // a vendeur buys his loading from the shop: he needs a customer account for his BL
            if ($this->role === 'vendeur' && ! ($u->client_id && Client::find($u->client_id))) {
                $u->client_id = Client::create(['name' => $nom.' (vendeur)', 'phone' => '+'.$numero])->id;
            }
            $u->save();
        });

        $this->acces = null;
        if ($this->motDePasse !== '') {
            $message = "Bonjour {$u->name}, voici votre accès Stokito :\n".route('login')."\nNuméro : +{$numero}\nMot de passe : {$this->motDePasse}";
            $this->acces = ['nom' => $u->name, 'message' => $message, 'wa' => 'https://wa.me/'.$numero.'?text='.rawurlencode($message)];
        }
        $this->showModal = false;
        $this->motDePasse = '';
        session()->flash('success', 'Membre enregistré.');
    }

    // ---------------------------------------------------------------- the orders

    /** gives an order that is not loaded yet to a livreur (also one typed at the office) */
    public function attribuer(int $id, $livreurId): void
    {
        $l = $livreurId ? Prevente::equipe('livreur', true)->firstWhere('id', (int) $livreurId) : null;
        abort_if($livreurId && ! $l, 404);
        $n = CommandeClient::whereKey($id)->where('status', 'attente')->update(['livreur_id' => $l?->id]);
        session()->flash($n ? 'success' : 'error', $n ? 'Commande attribuée.' : 'Cette commande est déjà chargée.');
    }

    public function render()
    {
        [$du, $au] = Prevente::mois($this->mois);
        $equipe = Prevente::equipe();
        $auj = now()->startOfDay();
        $livrees = Prevente::livrees($du, $au)->groupBy('prevendeur_id');
        $prises = CommandeClient::whereNotNull('prevendeur_id')->whereDate('date', '>=', $du->toDateString())->whereDate('date', '<=', $au->toDateString())
            ->selectRaw('prevendeur_id, count(*) as n, sum(total) as t')->groupBy('prevendeur_id')->get()->keyBy('prevendeur_id');
        $statuts = CommandeClient::whereIn('status', ['attente', 'chargee'])->whereNotNull('livreur_id')->selectRaw('livreur_id, status, count(*) as n')->groupBy('livreur_id', 'status')->get();

        $prevendeurs = $equipe->where('terrain_role', 'prevendeur')->keyBy('id');
        $lignesP = $prevendeurs->keys()->merge($livrees->keys())->merge($prises->keys())->unique()->map(function ($id) use ($prevendeurs, $equipe, $livrees, $prises) {
            $u = $prevendeurs[$id] ?? $equipe->firstWhere('id', $id);
            $l = $livrees[$id] ?? collect();

            return ['id' => $id, 'u' => $u, 'nom' => $u?->name ?? 'Compte supprimé', 'prises' => (int) ($prises[$id]->n ?? 0), 'prises_total' => (float) ($prises[$id]->t ?? 0),
                'livrees' => $l->count(), 'livrees_total' => (float) $l->sum('montant_net'), 'commission' => (float) $l->sum('commission')];
        })->values();

        $lignesL = $equipe->where('terrain_role', 'livreur')->map(fn ($u) => ['u' => $u,
            'a_charger' => (int) ($statuts->where('livreur_id', $u->id)->firstWhere('status', 'attente')->n ?? 0),
            'chargees' => (int) ($statuts->where('livreur_id', $u->id)->firstWhere('status', 'chargee')->n ?? 0),
            'livrees' => CommandeClient::where('livreur_id', $u->id)->where('status', 'livree')->whereHas('bonLivraison', fn ($q) => $q->whereDate('date', '>=', $du->toDateString())->whereDate('date', '<=', $au->toDateString()))->count(),
            'jour' => Prevente::encaisse($u->id, $auj, $auj), 'mois' => Prevente::encaisse($u->id, $du, $au), 'vehicule' => Prevente::vehicule($u->id)])->values();

        $lignesV = $equipe->where('terrain_role', 'vendeur')->map(function ($u) use ($du, $au) {
            $c = $u->client_id ? Client::find($u->client_id) : null;
            $bl = $c ? BonLivraison::where('client_id', $c->id)->whereDate('date', '>=', $du->toDateString())->whereDate('date', '<=', $au->toDateString()) : null;

            return ['u' => $u, 'client' => $c, 'bl' => $bl ? (clone $bl)->count() : 0, 'total' => $bl ? (float) $bl->sum('total') : 0.0,
                'regle' => $c ? (float) ReglementClient::where('client_id', $c->id)->whereDate('date', '>=', $du->toDateString())->whereDate('date', '<=', $au->toDateString())->sum('montant') : 0.0,
                'solde' => $c ? $c->solde() : 0.0];
        })->values();

        $reserves = Prevente::reserves();

        return view('livewire.equipe.index', [
            'du' => $du, 'estCeMois' => $du->isSameMonth(now()),
            'resultat' => Prevente::resultat($du, $au),
            'prevendeurs' => $lignesP, 'livreurs' => $lignesL, 'vendeurs' => $lignesV,
            'livreursActifs' => $equipe->where('terrain_role', 'livreur')->where('status', 'active')->values(), 'noms' => $equipe->pluck('name', 'id'),
            'enCours' => CommandeClient::with('client')->whereIn('status', ['attente', 'chargee'])->orderBy('id')->limit(200)->get(),
            'faibles' => Product::whereNotNull('stock_alert_threshold')->orderBy('name')->get(['id', 'name', 'reference', 'unit', 'stock_qty', 'stock_alert_threshold'])
                ->map(fn ($p) => ['p' => $p, 'dispo' => max(0.0, round((float) $p->stock_qty - ($reserves[$p->id] ?? 0), 3))])
                ->filter(fn ($x) => $x['dispo'] <= (float) $x['p']->stock_alert_threshold)->sortBy('dispo')->take(30)->values(),
            'devise' => Societe::current()->currency === 'MAD' ? 'DH' : (string) Societe::current()->currency,
        ])->layout('layouts.app');
    }
}
