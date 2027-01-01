<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name', 'first_name', 'last_name', 'login', 'email', 'password',
    'role', 'status', 'permissions', 'project_id',
])]
#[Hidden(['password', 'remember_token', 'verify_code', 'two_factor_secret', 'two_factor_recovery', 'pin_code'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'verify_expires_at' => 'datetime',
            'password' => 'hashed',
            'is_demo' => 'boolean',
            'is_superadmin' => 'boolean',
            'permissions' => 'array',
            'last_seen_at' => 'datetime',
            'ui_prefs' => 'array',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
            'commission_pct' => 'float',
        ];
    }

    /** what to show to identify the account: the email, else the number */
    public function identifiant(): string
    {
        return $this->email ?: ($this->phone ? '+'.$this->phone : '');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isDemo(): bool
    {
        return (bool) $this->is_demo;
    }

    public function isSuperAdmin(): bool
    {
        return (bool) $this->is_superadmin;
    }

    public function isActive(): bool
    {
        return ($this->status ?? 'active') === 'active';
    }

    /**
     * Granular permission check. Admins always pass (their role already
     * grants full access); for non-admins this looks at the stored
     * "permissions" list, matching the checklist on the Utilisateur form.
     */
    public function hasPermission(string $key): bool
    {
        // a company can have the Copilot hidden altogether (2026-12-20)
        if ($key === 'copilot' && $this->project?->hide_copilot) {
            return false;
        }

        if ($this->isAdmin() || $this->isSuperAdmin()) {
            return true;
        }

        // field staff only use their own page (module « Prévente & Livraison », 2026-12-26)
        if ($this->terrain_role) {
            return false;
        }

        // deleting is for the administrator only, whatever rights were ticked on the user (2026-12-14)
        if (str_ends_with($key, '_supprimer')) {
            return false;
        }

        return in_array($key, $this->permissions ?? [], true);
    }

    public function rappels()
    {
        return $this->hasMany(Rappel::class);
    }
}
