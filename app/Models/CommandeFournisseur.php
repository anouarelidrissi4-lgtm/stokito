<?php
namespace App\Models;

use App\Models\Concerns\ScopedToDemoMode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CommandeFournisseur extends Model
{
    use ScopedToDemoMode;
    use \App\Models\Concerns\HasMagasin;
    use Concerns\Corbeille;

    protected $fillable = [
        'sans_tva', 'est_bl', 'bc_numero',
        'fournisseur_id', 'facture_achat_id', 'numero', 'reference_fournisseur', 'date', 'status', 'total',
        'total_ht', 'tva_rate', 'remise_type', 'remise_value',
    ];

    protected $casts = [
        'sans_tva' => 'boolean',
        'est_bl' => 'boolean',
        'date' => 'date',
    ];

    protected static function booted(): void
    {
        // a deleted received order takes its goods back out of the stock
        static::deleted(fn (CommandeFournisseur $cf) => \App\Support\StockSync::commandeFournisseur($cf, deleting: true));
        // brought back from the trash: a received order puts its goods in the stock again
        static::restored(fn (CommandeFournisseur $cf) => \App\Support\StockSync::commandeFournisseur($cf));
    }

    /** BL-ACHAT (2026-12-29): a supplier's delivery note is a purchase order that is always received, with its own list */
    public const PREFIXE_BL = 'BLF-';

    public function libelle(): string
    {
        return $this->est_bl ? 'Bon de livraison' : 'Bon de commande';
    }

    /**
     * The order becomes a delivery note: same lines, payments and stock movement, so the goods are never counted twice.
     * An order not received yet is received now.
     */
    public function transformerEnBl(): void
    {
        if ($this->est_bl || $this->facture_achat_id) {
            return;
        }
        \Illuminate\Support\Facades\DB::transaction(function () {
            $this->update(['est_bl' => true, 'bc_numero' => $this->numero,
                'numero' => \App\Support\Tenant::nextNumero(self::class, self::PREFIXE_BL)]);
            if ($this->status !== 'received') {
                $this->markReceived();
            } elseif (\App\Models\StockMovement::where('reference_type', 'commande_fournisseur')->where('reference_id', $this->id)->exists()) {
                \App\Models\StockMovement::where('reference_type', 'commande_fournisseur')->where('reference_id', $this->id)
                    ->update(['notes' => $this->libelle().' '.$this->numero]);
            }
        });
    }

    public function fournisseur(): BelongsTo
    {
        return $this->belongsTo(Fournisseur::class);
    }

    /** the purchase invoice that bills this order (2026-11-28) */
    public function factureAchat(): BelongsTo
    {
        return $this->belongsTo(FactureAchat::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(CommandeFournisseurItem::class);
    }

    public function reglements(): HasMany
    {
        return $this->hasMany(ReglementFournisseur::class);
    }

    public function avoirs(): HasMany
    {
        return $this->hasMany(AvoirFournisseur::class);
    }

    public function montantBrutHt(): float
    {
        return (float) $this->items()->sum('total');
    }

    public function montantRemise(): float
    {
        $brut = $this->montantBrutHt();

        if ($this->remise_type === 'percent') {
            return round($brut * ((float) $this->remise_value) / 100, 2);
        }

        return min((float) $this->remise_value, $brut);
    }

    public function recalculateTotals(): void
    {
        $brutHt = $this->montantBrutHt();
        $remise = $this->remise_type === 'percent'
            ? round($brutHt * ((float) $this->remise_value) / 100, 2)
            : min((float) $this->remise_value, $brutHt);

        $totalHt = $brutHt - $remise;
        $totalTtc = $totalHt * (1 + $this->tva_rate / 100);

        $this->update(['total_ht' => $totalHt, 'total' => $totalTtc]);
    }

    public function markReceived(): void
    {
        if ($this->status === 'received') {
            return; // already in stock: never add the goods twice
        }
        $this->update(['status' => 'received']);
        \App\Support\StockSync::commandeFournisseur($this);
        $this->applyPurchasePrices();
    }

    /**
     * « Prix d'achat » of the product sheet follows the latest received order (2026-12-07).
     * $before: [product_id => price] the order already had when received, so that saving it again does not put an
     * old price back over one typed since on the product.
     */
    public function applyPurchasePrices(array $before = []): void
    {
        if ($this->status !== 'received') {
            return;
        }
        foreach ($this->items()->orderBy('id')->get() as $item) {
            $price = (float) $item->unit_price;
            if ($price <= 0 || (isset($before[$item->product_id]) && abs($before[$item->product_id] - $price) < 0.005)) {
                continue;
            }
            $newer = self::where('status', 'received')->where('id', '!=', $this->id)
                ->where(fn ($q) => $q->whereDate('date', '>', $this->date)
                    ->orWhere(fn ($w) => $w->whereDate('date', $this->date)->where('id', '>', $this->id)))
                ->whereHas('items', fn ($q) => $q->where('product_id', $item->product_id))
                ->exists();
            if ($newer) {
                continue;
            }
            $values = ['purchase_price' => $price];
            // bought by weight: the sheet computes its price from these two, so they follow too
            if ((float) $item->prix_achat_kg > 0 && (float) $item->poids > 0) {
                $values += ['prix_achat_kg' => $item->prix_achat_kg, 'poids' => $item->poids];
            }
            Product::find($item->product_id)?->update($values);
        }
    }
}
