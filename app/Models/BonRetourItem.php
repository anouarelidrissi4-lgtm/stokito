<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BonRetourItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['bon_retour_id', 'bon_livraison_item_id', 'product_id', 'quantity', 'unit_price', 'tva_rate', 'total'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
