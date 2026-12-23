<?php

namespace App\Models;

use App\Models\Concerns\ScopedToDemoMode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A site (chantier) the company works on: sales, purchases, expenses and workers' days are tagged with it. */
class Chantier extends Model
{
    use ScopedToDemoMode;

    public const STATUTS = ['en_cours' => 'En cours', 'termine' => 'Terminé'];

    protected $table = 'chantiers';

    protected $fillable = ['nom', 'client_id', 'adresse', 'date_debut', 'date_fin', 'budget', 'statut', 'notes'];

    protected $casts = ['date_debut' => 'date', 'date_fin' => 'date', 'budget' => 'decimal:2'];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /** id of a chantier of this company, or null: never trust a posted id */
    public static function ownId($id): ?int
    {
        return $id ? static::whereKey((int) $id)->value('id') : null;
    }
}
