<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FactureAchatItem extends Model
{
    protected $fillable = ['nombre', 'longueur', 'largeur', 'facture_achat_id', 'product_id', 'quantity', 'unit_price', 'total'];

    public function factureAchat(): BelongsTo
    {
        return $this->belongsTo(FactureAchat::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
