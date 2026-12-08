<?php

namespace App\Models;

use App\Models\Concerns\ScopedToDemoMode;
use Illuminate\Database\Eloquent\Model;

class ChequeModele extends Model
{
    use ScopedToDemoMode;

    protected $table = 'cheque_modeles';

    protected $fillable = ['banque', 'largeur', 'hauteur', 'champs', 'papier', 'decalage_x', 'decalage_y', 'photo_path'];

    protected $casts = [
        'champs' => 'array', 'largeur' => 'float', 'hauteur' => 'float', 'decalage_x' => 'float', 'decalage_y' => 'float',
    ];
}
