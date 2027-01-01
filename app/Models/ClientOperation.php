<?php

namespace App\Models;

use App\Models\Concerns\ScopedToDemoMode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** One line typed by hand in a customer's ledger. It changes what he owes, never the stock or the till. */
class ClientOperation extends Model
{
    use ScopedToDemoMode;
    use SoftDeletes;

    protected $fillable = ['client_id', 'date', 'libelle', 'montant', 'sens'];

    protected $casts = ['date' => 'date', 'montant' => 'decimal:2'];
}
