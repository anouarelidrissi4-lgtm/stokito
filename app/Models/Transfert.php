<?php

namespace App\Models;

use App\Models\Concerns\ScopedToDemoMode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Goods moved from one store to another (2026-12-20). The total stock of the company does not change. */
class Transfert extends Model
{
    use ScopedToDemoMode;

    protected $guarded = [];

    protected $casts = ['date' => 'date'];

    public function items(): HasMany
    {
        return $this->hasMany(TransfertItem::class);
    }

    public function from(): BelongsTo
    {
        return $this->belongsTo(Magasin::class, 'from_magasin_id');
    }

    public function to(): BelongsTo
    {
        return $this->belongsTo(Magasin::class, 'to_magasin_id');
    }
}
