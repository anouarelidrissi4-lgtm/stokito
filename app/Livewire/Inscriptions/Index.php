<?php

namespace App\Livewire\Inscriptions;

use App\Models\Project;
use App\Models\User;
use App\Support\Plans;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Superadmin: every company that signed up, with its activity (2026-11-24). Reads raw tables, demo excluded.
 * 2026-11-28: « Gérer » panel per company: plan (Free / Pro / Premium) until any date, trial flag, account on/off,
 * email confirmed by hand, last time seen in the app, documents made.
 */
class Index extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $periode = 'all'; // 7 | 30 | 90 | all

    #[Url]
    public bool $actifs = false;

    /** company opened in the « Gérer » panel (?gerer=ID opens it from the Projets page) */
    #[Url(as: 'gerer')]
    public ?int $gererId = null;

    public string $mPlan = 'free';

    public ?string $mUntil = null;

    public bool $mTrial = false;

    public function mount(): void
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);
        if ($this->gererId) {
            $this->gerer($this->gererId);
        }
    }

    public function updating($name): void
    {
        if (in_array($name, ['search', 'periode', 'actifs'], true)) {
            $this->resetPage();
        }
    }

    public function gerer(int $id): void
    {
        $p = Project::findOrFail($id);
        $this->gererId = $p->id;
        $this->mPlan = Plans::effective($p);
        $this->mTrial = $this->mPlan !== 'free' && (bool) $p->plan_trial;
        $this->mUntil = ($this->mPlan !== 'free' && $p->plan_ends_at) ? $p->plan_ends_at->format('Y-m-d') : now()->addMonths(3)->format('Y-m-d');
        $this->resetValidation();
    }

    public function fermer(): void
    {
        $this->gererId = null;
    }

    /** +1 month, +3 months, +1 year: from the current end date if the plan still runs, else from today */
    public function duree(int $months): void
    {
        $p = Project::findOrFail($this->gererId);
        $base = ($p->plan_ends_at && $p->plan_ends_at->isFuture() && Plans::effective($p) === $this->mPlan) ? $p->plan_ends_at->copy() : now();
        $this->mUntil = $base->addMonths($months)->format('Y-m-d');
    }

    public function enregistrerPlan(): void
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);
        $rules = ['mPlan' => 'required|in:'.implode(',', array_keys(Plans::LABELS))];
        if ($this->mPlan !== 'free') {                      // Free has no end date
            $rules['mUntil'] = 'required|date|after_or_equal:today';
        }
        $this->validate($rules, ['mUntil.required' => 'Choisissez jusqu’à quelle date.', 'mUntil.after_or_equal' => 'La date doit être aujourd’hui ou plus tard.'],
            ['mUntil' => 'date de fin']);
        $p = Project::findOrFail($this->gererId);
        if ($this->mPlan === 'free') {
            $p->forceFill(['plan' => 'free', 'plan_ends_at' => null, 'plan_period' => null, 'plan_trial' => false])->save();
        } else {
            $until = Carbon::parse($this->mUntil)->endOfDay();
            $p->forceFill(['plan' => $this->mPlan, 'plan_ends_at' => $until, 'plan_trial' => $this->mTrial,
                'plan_period' => now()->diffInMonths($until) >= 11 ? 'annee' : 'trimestre'])->save();
        }
        session()->flash('success', $p->name.' : plan '.Plans::LABELS[$this->mPlan].($this->mPlan !== 'free' ? ($this->mTrial ? ' (essai)' : '').' jusqu’au '.Carbon::parse($this->mUntil)->format('d/m/Y') : '').'.');
    }

    public function basculerCompte(): void
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);
        $p = Project::findOrFail($this->gererId);
        $p->forceFill(['is_active' => ! $p->is_active])->save();
        session()->flash('success', $p->name.' : compte '.($p->is_active ? 'réactivé' : 'désactivé (plus de connexion possible)').'.');
    }

    public function confirmerEmail(int $userId): void
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);
        $u = User::where('project_id', $this->gererId)->where('is_demo', false)->findOrFail($userId);
        $u->forceFill(['email_verified_at' => now()])->save();
        session()->flash('success', 'Email de '.$u->name.' marqué comme confirmé.');
    }

    protected function base()
    {
        $count = fn ($table) => DB::table($table)->whereColumn("{$table}.project_id", 'p.id')->where("{$table}.is_demo", false)->selectRaw('count(*)');
        $first = fn ($col) => DB::table('users')->whereColumn('users.project_id', 'p.id')->where('users.is_demo', false)
            ->orderByRaw("users.role = 'admin' desc")->orderBy('users.id')->limit(1)->select("users.{$col}");

        return DB::table('projects as p')
            ->where('p.name', '!=', 'Demo')
            ->whereNotExists(fn ($q) => $q->from('users')->whereColumn('users.project_id', 'p.id')->where('users.is_demo', true))
            ->select('p.id', 'p.name', 'p.country_code', 'p.contact_phone', 'p.signup_source', 'p.is_active', 'p.created_at', 'p.plan', 'p.plan_ends_at', 'p.plan_trial')
            ->selectSub(DB::table('societe')->whereColumn('societe.project_id', 'p.id')->where('societe.is_demo', false)->limit(1)->select('societe.name'), 'societe')
            ->selectSub($first('name'), 'admin_name')
            ->selectSub($first('email'), 'admin_email')
            ->selectSub($first('email_verified_at'), 'verified_at')
            ->selectSub(DB::table('users')->whereColumn('users.project_id', 'p.id')->where('users.is_demo', false)->selectRaw('max(users.last_seen_at)'), 'last_seen')
            ->selectSub($count('products'), 'nb_products')
            ->selectSub($count('clients'), 'nb_clients')
            ->selectSub($count('devis'), 'nb_devis')
            ->selectSub($count('factures'), 'nb_factures')
            ->selectSub(DB::table('factures')->whereColumn('factures.project_id', 'p.id')->where('factures.is_demo', false)->selectRaw('max(factures.created_at)'), 'last_facture')
            ->selectSub(DB::table('devis')->whereColumn('devis.project_id', 'p.id')->where('devis.is_demo', false)->selectRaw('max(devis.created_at)'), 'last_devis');
    }

    /** everything the « Gérer » panel shows */
    protected function details(int $id): ?array
    {
        $p = Project::find($id);
        if (! $p) {
            return null;
        }
        $n = fn ($t) => DB::table($t)->where('project_id', $p->id)->where('is_demo', false)->count();
        $users = User::where('project_id', $p->id)->where('is_demo', false)->orderByRaw("role = 'admin' desc")->orderBy('id')->get();
        $docs = collect(['devis', 'bon_livraisons', 'factures', 'commande_fournisseurs', 'caisse_tickets'])
            ->map(fn ($t) => DB::table($t)->where('project_id', $p->id)->where('is_demo', false)->max('created_at'))->filter()->max();

        return [
            'project' => $p,
            'societe' => DB::table('societe')->where('project_id', $p->id)->where('is_demo', false)->value('name'),
            'users' => $users,
            'effectif' => Plans::effective($p),
            'counts' => ['Produits' => $n('products'), 'Clients' => $n('clients'), 'Devis' => $n('devis'), 'Bons de livraison' => $n('bon_livraisons'),
                'Factures' => $n('factures'), 'Bons de commande' => $n('commande_fournisseurs'), 'Tickets de caisse' => $n('caisse_tickets')],
            'lastSeen' => $users->pluck('last_seen_at')->filter()->max(),
            'lastDoc' => $docs ? Carbon::parse($docs) : null,
            'whatsapp' => $p->contact_phone ? \App\Support\Relance::phone($p->contact_phone, $p->country_code ?: 'MA') : null,
        ];
    }

    public function render()
    {
        $all = DB::query()->fromSub($this->base(), 'x');
        $stats = (clone $all)->selectRaw("count(*) as total,
            sum(created_at >= ?) as d7, sum(created_at >= ?) as d30,
            sum(nb_devis + nb_factures > 0) as actifs, sum(verified_at is not null) as verifies,
            sum(signup_source = 'self') as self", [now()->subDays(7), now()->subDays(30)])->first();
        $pays = (clone $all)->selectRaw('coalesce(country_code, \'MA\') as cc, count(*) as n')->groupBy('cc')->orderByDesc('n')->pluck('n', 'cc');

        $rows = (clone $all)
            ->when($this->periode !== 'all', fn ($q) => $q->where('created_at', '>=', now()->subDays((int) $this->periode)))
            ->when($this->actifs, fn ($q) => $q->whereRaw('nb_devis + nb_factures > 0'))
            ->when(trim($this->search) !== '', function ($q) {
                $t = '%'.trim($this->search).'%';
                $q->where(fn ($w) => $w->where('name', 'like', $t)->orWhere('societe', 'like', $t)->orWhere('admin_email', 'like', $t)->orWhere('admin_name', 'like', $t));
            })
            ->orderByDesc('created_at')->paginate(25);

        return view('livewire.inscriptions.index', [
            'rows' => $rows, 'stats' => $stats, 'pays' => $pays,
            'g' => $this->gererId ? $this->details($this->gererId) : null,
        ])->layout('layouts.app');
    }
}
