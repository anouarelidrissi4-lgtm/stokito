<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CommandeClientItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['commande_client_id', 'product_id', 'nombre', 'longueur', 'largeur', 'quantity', 'unit_price', 'tva_rate', 'total'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
