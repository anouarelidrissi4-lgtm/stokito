<?php

namespace App\Models;

use App\Models\Concerns\ScopedToDemoMode;
use Illuminate\Database\Eloquent\Model;

/** A store of the company (2026-12-20). See App\Support\Magasins. */
class Magasin extends Model
{
    use ScopedToDemoMode;

    protected $fillable = ['name', 'address', 'phone', 'is_default', 'actif'];

    protected $casts = ['is_default' => 'boolean', 'actif' => 'boolean'];

    protected static function booted(): void
    {
        static::saved(fn () => \App\Support\Magasins::flush());
        static::deleted(fn () => \App\Support\Magasins::flush());
    }
}
