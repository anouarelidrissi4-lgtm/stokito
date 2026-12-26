<?php
namespace App\Models;

use App\Models\Concerns\ScopedToDemoMode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class BonLivraison extends Model
{
    use ScopedToDemoMode;
    use \App\Models\Concerns\HasMagasin;
    use Concerns\Corbeille;
    use Concerns\HasVatLines;

    protected static function booted(): void
    {
        // give the stock back before the document disappears (see App\Support\StockSync)
        static::deleting(fn ($doc) => \App\Support\StockSync::bonLivraison($doc, true));
        // same for the returns made by credit notes on the invoice of this delivery note
        static::deleting(function ($doc) {
            \App\Models\AvoirClient::whereIn('facture_id', Facture::where('bon_livraison_id', $doc->id)->select('id'))->get()
                ->each(fn ($a) => \App\Support\AvoirStock::annuler($a, true));
        });
        // brought back from the trash: the goods leave the stock again, with the returns of its credit notes
        static::restored(function ($doc) {
            \App\Support\StockSync::bonLivraison($doc);
            \App\Models\AvoirClient::whereIn('facture_id', Facture::where('bon_livraison_id', $doc->id)->select('id'))->get()
                ->each(fn ($a) => \App\Support\AvoirStock::retablir($a));
        });
    }

    protected $fillable = [
        'tarif_gros',
        'sans_tva',
        'sans_stock',
        'client_id', 'devis_id', 'numero', 'date',
        'show_prices', 'status', 'total',
        'total_ht', 'tva_rate', 'remise_type', 'remise_value',
    ];

    protected $casts = [
        'tarif_gros' => 'boolean',
        'sans_tva' => 'boolean',
        'sans_stock' => 'boolean',
        'date' => 'date',
        'show_prices' => 'boolean',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function devis(): BelongsTo
    {
        return $this->belongsTo(Devis::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(BonLivraisonItem::class);
    }

    public function facture(): HasOne
    {
        return $this->hasOne(Facture::class)->orderByDesc('id');   // the latest one: a cancelled invoice can be redone
    }

    /** goods brought back (2026-12-04) */
    public function retours(): HasMany
    {
        return $this->hasMany(BonRetour::class);
    }

    public function montantRetour(): float
    {
        return (float) ($this->relationLoaded('retours') ? $this->retours->sum('total') : $this->retours()->sum('total'));
    }

    /** payments received on this delivery note (2026-11-26) */
    public function reglements(): HasMany
    {
        return $this->hasMany(ReglementClient::class);
    }

    public function montantRegle(): float
    {
        return (float) $this->reglements()->sum('montant');
    }

    public function resteAPayer(): float
    {
        return max(0.0, round((float) $this->total - $this->montantRetour() - $this->montantRegle(), 2));
    }

    /** Paid and still due as the customer sees it: through the invoice once there is one (2026-12-04). */
    public function situationPaiement(): array
    {
        if ($f = $this->facture) {
            return ['paye' => round((float) $f->montant_paye, 2), 'reste' => max(0.0, round($f->resteAPayer(), 2))];
        }
        $paye = $this->relationLoaded('reglements') ? (float) $this->reglements->sum('montant') : $this->montantRegle();

        $retour = $this->montantRetour();

        return ['paye' => round($paye, 2), 'reste' => max(0.0, round((float) $this->total - $retour - $paye, 2))]
            + ($retour > 0.009 ? ['retour' => round($retour, 2)] : []);
    }

    /** its automatic loading slip */
    public function chargementAuto(): HasOne
    {
        return $this->hasOne(BonDeChargement::class, 'bon_livraison_id');
    }

    public function bonsDeChargement(): BelongsToMany
    {
        return $this->belongsToMany(BonDeChargement::class, 'bon_chargement_items')
            ->withTimestamps();
    }

    public function montantBrutHt(): float
    {
        return (float) $this->items->sum(fn ($i) => (float) $i->quantity * (float) ($i->unit_price ?? 0));
    }

    /** Sum of the lines' own discounts (2026-11-27). */
    public function montantRemiseLignes(): float
    {
        return (float) $this->items->sum(fn ($i) => $i->remiseMontant());
    }

    /** Lines after their own discounts ("Sous-total"). */
    public function montantApresLignes(): float
    {
        return round($this->montantBrutHt() - $this->montantRemiseLignes(), 2);
    }

    /** Document discount ("Remise"), applied after the lines' discounts. */
    public function montantRemiseGlobale(): float
    {
        $base = $this->montantApresLignes();

        if ($this->remise_type === 'percent') {
            return round($base * ((float) $this->remise_value) / 100, 2);
        }

        return min((float) $this->remise_value, $base);
    }

    /** Lines' discounts + document discount. */
    public function montantRemise(): float
    {
        return $this->montantRemiseLignes() + $this->montantRemiseGlobale();
    }

    public function recalculateTotals(): void
    {
        $this->load('items');
        $totalHt = $this->montantApresLignes() - $this->montantRemiseGlobale();
        $totalTtc = $this->vatTotals()['ttc'];

        $this->update(['total_ht' => $totalHt, 'total' => $totalTtc]);
    }
}
