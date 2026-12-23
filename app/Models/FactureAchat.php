<?php

namespace App\Models;

use App\Models\Concerns\ScopedToDemoMode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Facture d'achat (2026-11-28): see App\Support\FacturesAchat. */
class FactureAchat extends Model
{
    use ScopedToDemoMode;
    use \App\Models\Concerns\HasMagasin;
    use Concerns\Corbeille;

    protected $table = 'factures_achat';

    protected $fillable = [
        'numero', 'numero_fournisseur', 'fournisseur_id', 'date', 'due_date', 'tva_rate', 'remise_type', 'remise_value',
        'total_ht', 'total_ttc', 'montant_paye', 'status', 'stock_entre', 'document_path', 'notes', 'chantier_id',
    ];

    protected static function booted(): void
    {
        // brought back from the trash: its orders and payments are linked again and a direct invoice puts its goods in the stock again
        static::restored(function (FactureAchat $f) {
            $r = json_decode((string) $f->retour_json, true) ?: [];
            if (! empty($r['commandes'])) {
                CommandeFournisseur::whereIn('id', $r['commandes'])->update(['facture_achat_id' => $f->id]);
            }
            if (! empty($r['reglements'])) {
                ReglementFournisseur::whereIn('id', $r['reglements'])->update(['facture_achat_id' => $f->id]);
            }
            if (! empty($r['stock'])) {
                \App\Support\FacturesAchat::entrerStock($f);
            }
            $f->newQueryWithoutScopes()->whereKey($f->id)->update(['retour_json' => null]);
            $f->refreshStatus();
        });
    }

    protected $casts = [
        'date' => 'date',
        'due_date' => 'date',
        'stock_entre' => 'boolean',
    ];

    public const STATUTS = ['non_payee' => 'Non payée', 'partielle' => 'Partiellement payée', 'payee' => 'Payée'];

    public function fournisseur(): BelongsTo
    {
        return $this->belongsTo(Fournisseur::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(FactureAchatItem::class);
    }

    /** the purchase orders this invoice bills */
    public function commandes(): HasMany
    {
        return $this->hasMany(CommandeFournisseur::class);
    }

    public function reglements(): HasMany
    {
        return $this->hasMany(ReglementFournisseur::class);
    }

    public function montantBrutHt(): float
    {
        return (float) $this->items()->sum('total');
    }

    public function montantRemise(): float
    {
        $brut = $this->montantBrutHt();

        return $this->remise_type === 'percent'
            ? round($brut * ((float) $this->remise_value) / 100, 2)
            : min((float) $this->remise_value, $brut);
    }

    public function recalculateTotals(): void
    {
        $ht = round($this->montantBrutHt() - $this->montantRemise(), 2);
        $this->update(['total_ht' => $ht, 'total_ttc' => round($ht * (1 + (float) $this->tva_rate / 100), 2)]);
    }

    /** paid amount and status from the payments linked to the invoice */
    public function refreshStatus(): void
    {
        $paye = round((float) $this->reglements()->sum('montant'), 2);
        $ttc = (float) $this->total_ttc;
        $status = $paye <= 0 ? 'non_payee' : ($paye + 0.004 >= $ttc ? 'payee' : 'partielle');
        $this->update(['montant_paye' => $paye, 'status' => $status]);
    }

    public function resteAPayer(): float
    {
        return max(0, round((float) $this->total_ttc - (float) $this->montant_paye, 2));
    }

    public function enRetard(): bool
    {
        return $this->status !== 'payee' && $this->due_date && $this->due_date->lt(today());
    }
}
