<?php

namespace App\Livewire\Utilisateurs;

use App\Models\User;
use App\Support\Permissions;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Validate;
use Livewire\Component;

class Form extends Component
{
    public ?User $user = null;

    #[Validate('required|string|max:255')]
    public $first_name = '';

    #[Validate('required|string|max:255')]
    public $last_name = '';

    #[Validate('required|string|max:255')]
    public $login = '';

    #[Validate('nullable|email|max:255')]
    public $email = '';

    public $password = '';

    #[Validate('required|in:active,inactive')]
    public $status = 'active';

    public array $permissions = [];

    /** 4-digit till code (2027-01-01): never read back, only replaced or removed */
    public $pin_code = '';

    public bool $retirer_code = false;

    public bool $a_un_code = false;

    public function mount($userId = null)
    {
        abort_if(auth()->user()->isSuperAdmin() && ! auth()->user()->project_id, 403);
        abort_unless(auth()->user()->isAdmin() || auth()->user()->hasPermission('gestion_utilisateurs'), 403);

        if ($userId) {
            $this->user = $this->scopedUser($userId);
            $this->first_name = $this->user->first_name ?? '';
            $this->last_name = $this->user->last_name ?? '';
            $this->login = $this->user->login ?? '';
            $this->email = $this->user->email;
            $this->status = $this->user->status ?? 'active';
            $this->permissions = $this->user->permissions ?? [];
            $this->a_un_code = (bool) $this->user->pin_code;
        }
    }

    /**
     * Fetch a user, guaranteeing it belongs to the current admin's own project
     * and is never the global superadmin account.
     */
    protected function scopedUser($id): User
    {
        return User::where('id', $id)
            ->where('project_id', auth()->user()->project_id)
            ->where('is_superadmin', false)
            ->firstOrFail();
    }

    public function toggleAllPermissions(): void
    {
        if (count($this->permissions) === count(Permissions::ALL)) {
            $this->permissions = [];
        } else {
            $this->permissions = Permissions::keys();
        }
    }

    public function save()
    {
        abort_if(auth()->user()?->is_demo, 403, 'Action desactivee dans la demo.');
        $this->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'login' => 'required|string|max:255|unique:users,login,'.($this->user?->id),
            'email' => ($this->user?->phone ? 'nullable' : 'required').'|email|max:255|unique:users,email,'.($this->user?->id),
            'status' => 'required|in:active,inactive',
            'password' => $this->user ? 'nullable|min:8' : 'required|min:8',
            'pin_code' => 'nullable|digits:4',
        ]);

        if ($this->user && $this->user->id === auth()->id() && $this->status === 'inactive') {
            $this->addError('status', 'Vous ne pouvez pas désactiver votre propre compte.');

            return;
        }

        $data = [
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'name' => trim($this->first_name.' '.$this->last_name),
            'login' => $this->login,
            'email' => $this->email ?: null,
            'status' => $this->status,
            'permissions' => $this->permissions,
            // Always force the current admin's own project - never trust client input for this.
            'project_id' => auth()->user()->project_id,
        ];

        if ($this->password) {
            $data['password'] = Hash::make($this->password);
        }

        if ($this->user) {
            $this->user->update($data);
            $compte = $this->user;
        } else {
            $data['role'] = 'user';
            $compte = User::create($data);
        }

        // the code of an administrator is set by an administrator only
        if (auth()->user()->isAdmin() || ! $compte->isAdmin()) {
            if ($this->retirer_code) {
                \App\Support\CodeCaisse::definir($compte, null);
            } elseif ((string) $this->pin_code !== '') {
                \App\Support\CodeCaisse::definir($compte, (string) $this->pin_code);
            }
        }

        session()->flash('success', 'Utilisateur enregistré.');

        return $this->redirect(route('utilisateurs.index'), navigate: true);
    }

    public function render()
    {
        return view('livewire.utilisateurs.form', [
            'permissionColumns' => Permissions::columns(),
        ])->layout('layouts.app');
    }
}
