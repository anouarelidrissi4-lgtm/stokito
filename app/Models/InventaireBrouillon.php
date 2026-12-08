<?php

namespace App\Models;

use App\Models\Concerns\ScopedToDemoMode;
use Illuminate\Database\Eloquent\Model;

class InventaireBrouillon extends Model
{
    use ScopedToDemoMode;

    protected $table = 'inventaire_brouillons';

    protected $fillable = ['user_id', 'counted', 'seen', 'notes'];

    protected $casts = ['counted' => 'array', 'seen' => 'array'];
}
