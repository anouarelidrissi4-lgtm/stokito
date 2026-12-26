<?php

namespace App\Models;

use App\Models\Concerns\ScopedToDemoMode;
use Illuminate\Database\Eloquent\Model;

/** What a customer ordered and has not received yet. No stock or balance effect until it is delivered. */
class CommandeClient extends Model
{
    use ScopedToDemoMode;
    use Concerns\Corbeille;

    public const STATUTS = ['attente' => 'En attente', 'chargee' => 'Chargée', 'livree' => 'Livrée', 'annulee' => 'Annulée'];

    /** « Chargée » only exists with the module « Prévente & Livraison » */
    public static function statuts(): array
    {
        return \App\Support\Prevente::enabled() ? self::STATUTS : array_diff_key(self::STATUTS, ['chargee' => 1]);
    }

    protected $table = 'commandes_clients';

    protected $fillable = ['client_id', 'bon_livraison_id', 'numero', 'date', 'date_prevue', 'status', 'notes', 'total_ht', 'total'];

    protected $casts = ['date' => 'date', 'date_prevue' => 'date', 'chargee_le' => 'datetime', 'commission_pct' => 'float', 'prevendeur_id' => 'integer', 'livreur_id' => 'integer'];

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
