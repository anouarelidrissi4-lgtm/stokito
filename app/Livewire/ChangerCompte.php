<?php

namespace App\Livewire;

use App\Models\User;
use App\Support\Impersonation;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

/**
 * « Changer de compte » in the top bar, for the superadmin only (2026-12-07): jump into a client account, from one
 * client to another, or back to their own account, without logging out.
 */
class ChangerCompte extends Component
{
    public bool $charge = false;

    public string $q = '';

    public function mount(): void
    {
        $this->admin();
    }

    /** the list is only read once the menu is opened */
    public function charger(): void
    {
        $this->charge = true;
    }

    public function entrer(int $projectId)
    {
        $admin = $this->admin();
        $u = Impersonation::userOf($projectId);
        abort_unless($u && $projectId !== (int) $admin->project_id, 404);
        if (Impersonation::active()) {
            Impersonation::stop();
        }
        Impersonation::start($u);
        $this->skipRender();

        return $this->redirect(route('dashboard'));
    }

    public function revenir()
    {
        abort_unless(Impersonation::active(), 403);
        Impersonation::stop();
        $this->skipRender();

        return $this->redirect(route('dashboard'));
    }

    protected function admin(): User
    {
        $admin = Impersonation::admin();
        abort_unless((bool) $admin, 403);

        return $admin;
    }

    protected function comptes()
    {
        $admin = $this->admin();
        $q = trim($this->q);

        return DB::table('projects as p')
            ->join('users as u', fn ($j) => $j->on('u.project_id', '=', 'p.id')->where('u.is_demo', false)->where('u.is_superadmin', false))
            ->when($admin->project_id, fn ($w) => $w->where('p.id', '!=', $admin->project_id))
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('p.name', 'like', "%$q%")->orWhere('u.name', 'like', "%$q%")
                ->orWhere('u.email', 'like', "%$q%")->orWhere('p.contact_phone', 'like', "%$q%")))
            ->groupBy('p.id', 'p.name', 'p.contact_phone')
            ->select('p.id', 'p.name', 'p.contact_phone', DB::raw('max(u.last_seen_at) as vu'))
            ->orderByDesc('vu')->orderByDesc('p.id')->limit(50)->get();
    }

    public function render()
    {
        $dedans = Impersonation::active();

        return view('livewire.changer-compte', [
            'dedans' => $dedans,
            'courant' => $dedans ? (int) auth()->user()->project_id : null,
            'comptes' => $this->charge ? $this->comptes() : collect(),
        ]);
    }
}
