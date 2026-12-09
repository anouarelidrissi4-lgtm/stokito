<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A product line of a loading slip; always reached through its (tenant-scoped) BonDeChargement. */
class BonChargementLigne extends Model
{
    protected $table = 'bon_chargement_lignes';

    protected $fillable = ['product_id', 'designation', 'unite', 'quantite_commandee', 'quantite_chargee', 'position', 'detail'];

    protected $casts = ['quantite_commandee' => 'float', 'quantite_chargee' => 'float'];

    /** 0 loaded = non chargé · less than asked = incomplet · exactly = complet · more = surchargé (owner, 2026-12-09) */
    public const STATUTS = ['a_charger' => 'Non chargé', 'partiel' => 'Incomplet', 'charge' => 'Complet', 'surcharge' => 'Surchargé'];

    public static function statutPour(float $charge, float $demande): string
    {
        if ($charge <= 0) {
            return 'a_charger';
        }

        return $charge + 0.0001 < $demande ? 'partiel' : ($charge > $demande + 0.0001 ? 'surcharge' : 'charge');
    }

    public function statut(): string
    {
        return self::statutPour((float) $this->quantite_chargee, (float) $this->quantite_commandee);
    }

    /** the line has what was asked (exactly or more) */
    public function estComplete(): bool
    {
        return in_array($this->statut(), ['charge', 'surcharge'], true);
    }

    public function bonDeChargement(): BelongsTo
    {
        return $this->belongsTo(BonDeChargement::class);
    }
}
