<?php

namespace App\Models;

use App\Models\Concerns\ScopedToDemoMode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Goods taken out of stock for a chantier; the stock movement (reference_type 'chantier_sortie') is made by the chantier page. */
class ChantierSortie extends Model
{
    use ScopedToDemoMode;

    protected $table = 'chantier_sorties';

    protected $fillable = ['chantier_id', 'product_id', 'quantity', 'cout_unitaire', 'date', 'notes'];

    protected $casts = ['date' => 'date', 'quantity' => 'decimal:3', 'cout_unitaire' => 'decimal:2'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function getCoutAttribute(): float
    {
        return round((float) $this->quantity * (float) $this->cout_unitaire, 2);
    }
}
