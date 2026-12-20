<?php

namespace App\Models;

use App\Models\Concerns\ScopedToDemoMode;
use Illuminate\Database\Eloquent\Model;

/** Goods a customer brought back from a delivery note that is not invoiced (an invoiced one needs a credit note). */
class BonRetour extends Model
{
    use ScopedToDemoMode;
    use \App\Models\Concerns\HasMagasin;

    protected $table = 'bons_retour';

    protected $fillable = ['client_id', 'bon_livraison_id', 'numero', 'date', 'motif', 'total_ht', 'total'];

    protected $casts = ['date' => 'date'];

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function bonLivraison()
    {
        return $this->belongsTo(BonLivraison::class);
    }

    public function items()
    {
        return $this->hasMany(BonRetourItem::class);
    }
}
