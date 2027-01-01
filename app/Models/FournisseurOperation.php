<?php

namespace App\Models;

use App\Models\Concerns\ScopedToDemoMode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** One line typed by hand in a supplier's ledger. It changes what we owe him, never the stock or the till. */
class FournisseurOperation extends Model
{
    use ScopedToDemoMode;
    use SoftDeletes;

    protected $fillable = ['fournisseur_id', 'date', 'libelle', 'montant', 'sens'];

    protected $casts = ['date' => 'date', 'montant' => 'decimal:2'];
}
