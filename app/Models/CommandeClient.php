<?php

namespace App\Models;

use App\Models\Concerns\ScopedToDemoMode;
use Illuminate\Database\Eloquent\Model;

/** What a customer ordered and has not received yet. No stock or balance effect until it is delivered. */
class CommandeClient extends Model
{
    use ScopedToDemoMode;
    use Concerns\Corbeille;

    public const STATUTS = ['attente' => 'En attente', 'livree' => 'Livrée', 'annulee' => 'Annulée'];

    protected $table = 'commandes_clients';

    protected $fillable = ['client_id', 'bon_livraison_id', 'numero', 'date', 'date_prevue', 'status', 'notes', 'total_ht', 'total'];

    protected $casts = ['date' => 'date', 'date_prevue' => 'date'];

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
        return $this->hasMany(CommandeClientItem::class);
    }
}
