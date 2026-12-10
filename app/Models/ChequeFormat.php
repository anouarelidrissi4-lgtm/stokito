<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A cheque layout sent by a client; once the owner validates it, it is the starting layout of that bank for everybody. */
class ChequeFormat extends Model
{
    public const STATUTS = ['en_attente' => 'En attente', 'valide' => 'Validé', 'refuse' => 'Refusé', 'remplace' => 'Remplacé', 'retire' => 'Retiré'];

    protected $table = 'cheque_formats';

    protected $fillable = ['banque', 'largeur', 'hauteur', 'champs', 'statut', 'projet_source', 'user_id', 'valide_at'];

    protected $casts = ['champs' => 'array', 'largeur' => 'float', 'hauteur' => 'float', 'valide_at' => 'datetime'];
}
