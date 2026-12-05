<?php
namespace App\Models;

use App\Models\Concerns\ScopedToDemoMode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AvoirClient extends Model
{
    use ScopedToDemoMode;

    protected $table = 'avoirs_clients';

    protected static function booted(): void
    {
        // take back out what this credit note had put into stock (see App\Support\AvoirStock)
        static::deleting(fn ($avoir) => \App\Support\AvoirStock::annuler($avoir));
    }

    protected $fillable = [
        'client_id', 'facture_id', 'numero', 'date', 'montant', 'tva_rate', 'motif', 'notes',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function facture(): BelongsTo
    {
        return $this->belongsTo(Facture::class);
    }
}
