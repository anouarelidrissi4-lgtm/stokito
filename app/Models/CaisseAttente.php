<?php

namespace App\Models;

use App\Models\Concerns\ScopedToDemoMode;
use Illuminate\Database\Eloquent\Model;

/** A till cart put on hold. */
class CaisseAttente extends Model
{
    use ScopedToDemoMode;

    protected $table = 'caisse_attentes';

    protected $fillable = ['user_id', 'client_id', 'label', 'cart', 'total'];

    protected $casts = ['cart' => 'array'];
}
