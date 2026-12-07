<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Project extends Model
{
    protected $fillable = ['name', 'is_active', 'country_code', 'contact_phone', 'signup_source', 'plan', 'plan_ends_at', 'plan_period', 'plan_trial'];

    protected static function booted(): void
    {
        // no automatic trial since 2026-12-07: the superadmin grants Premium by hand (Inscriptions › Gérer)
        static::creating(function (Project $p) {
            $p->plan = $p->plan ?: 'free';
        });
    }

    protected $casts = [
        'is_active' => 'boolean',
        'plan_ends_at' => 'datetime',
        'plan_trial' => 'boolean',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function societe(): HasOne
    {
        return $this->hasOne(Societe::class);
    }
}
