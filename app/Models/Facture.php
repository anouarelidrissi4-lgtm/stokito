<?php
namespace App\Models;

use App\Models\Concerns\ScopedToDemoMode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Facture extends Model
{
    use ScopedToDemoMode;
    use \App\Models\Concerns\HasMagasin;
    use Concerns\Corbeille;
    use Concerns\HasVatLines;

    protected static function booted(): void
    {
        // give the stock back before the document disappears (see App\Support\StockSync)
        static::deleting(fn ($doc) => \App\Support\StockSync::facture($doc, true));
        // an invoice that took the goods out itself: its sale is undone, so are the returns of its credit notes
        static::deleting(function ($doc) {
            if (! $doc->bon_livraison_id && ! $doc->caisse_ticket_id) {
                $doc->avoirs()->get()->each(fn ($a) => \App\Support\AvoirStock::annuler($a, true));
            }
        });
        // brought back from the trash: its sale is counted again
        static::restored(function ($doc) {
            \App\Support\StockSync::facture($doc);
            if (! $doc->bon_livraison_id && ! $doc->caisse_ticket_id) {
                $doc->avoirs()->get()->each(fn ($a) => \App\Support\AvoirStock::retablir($a));
            }
            $doc->refreshStatus();
        });
    }

    protected $fillable = [
        'tarif_gros',
        'sans_tva',
        'sans_stock',
        'type', 'client_id', 'bon_livraison_id', 'devis_id', 'caisse_ticket_id', 'numero', 'date', 'due_date',
        'total_ht', 'tva_rate', 'total_ttc', 'montant_paye', 'status', 'sent_at', 'relance_niveau', 'relance_at', 'notes', 'objet', 'adresse_livraison', 'nature_operation',
        'remise_type', 'remise_value', 'remplace_facture_id', 'chantier_id',
    ];

    protected $casts = [
        'tarif_gros' => 'boolean',
        'sans_tva' => 'boolean',
        'sans_stock' => 'boolean',
        'date' => 'date',
        'due_date' => 'date',
        'sent_at' => 'datetime',
        'relance_at' => 'datetime',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function devis(): BelongsTo
    {
        return $this->belongsTo(Devis::class);
    }

    public function bonLivraison(): BelongsTo
    {
        return $this->belongsTo(BonLivraison::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(FactureItem::class);
    }

    public function reglements(): HasMany
    {
        return $this->hasMany(ReglementClient::class);
    }

    public function avoirs(): HasMany
    {
        return $this->hasMany(AvoirClient::class);
    }

    /**
     * An issued invoice (left the draft state, sent, paid or credited) is never deleted: it is corrected
     * by a credit note, and the numbering stays complete (2026-12-05).
     */
    public function estEmise(): bool
    {
        return $this->status !== 'brouillon' || $this->sent_at !== null
            || $this->reglements()->exists() || $this->avoirs()->exists();
    }

    /** The invoice made again from the same delivery note, if this one was cancelled and redone. */
    public function remplacement(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Facture::class, 'remplace_facture_id');
    }

    /**
     * Its delivery note may be invoiced again: fully credited, the goods stayed with the customer
     * (none was put back into stock) and it was not redone already (2026-12-05).
     */
    public function peutEtreRefacturee(): bool
    {
        return $this->bon_livraison_id && ! $this->isAcompte() && (float) $this->total_ttc > 0
            && (float) $this->avoirs()->sum('montant') >= (float) $this->total_ttc - 0.005
            && ! $this->remplacement()->exists()
            && ! \App\Support\AvoirStock::existePourFacture($this->id);
    }

    /** Sales figures count a redone invoice once: the cancelled one is left out. */
    public function scopeNonRemplacees($q)
    {
        return $q->whereNotIn($q->getModel()->getTable().'.id',
            Facture::query()->whereNotNull('remplace_facture_id')->select('remplace_facture_id'));
    }

    public function isAcompte(): bool
    {
        return $this->type === 'acompte';
    }

    /** Lines of goods and services (deducted deposits left aside). */
    public function montantBrutHt(): float
    {
        return (float) $this->items()->whereNull('acompte_facture_id')->sum('total');
    }

    /** HT already invoiced as deposits and taken off this invoice (positive number). */
    public function acompteDeduit(): float
    {
        return -1 * (float) $this->items()->whereNotNull('acompte_facture_id')->sum('total');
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

        $totalHt = $brutHt - $remise - $this->acompteDeduit();
        $totalTtc = $this->vatTotals()['ttc'];

        $this->update(['total_ht' => $totalHt, 'total_ttc' => $totalTtc]);
    }

    /** Invoices that are not the paper copy of a till ticket (the ticket is already counted in the sales). */
    public function scopeHorsCaisse($q)
    {
        return $q->whereNull($q->getModel()->getTable().'.caisse_ticket_id');
    }

    public function caisseTicket()
    {
        return $this->belongsTo(CaisseTicket::class, 'caisse_ticket_id');
    }

    public function refreshStatus(): void
    {
        $paye = $this->reglements()->sum('montant');
        if ($this->caisse_ticket_id) {
            $paye = max((float) $paye, (float) $this->total_ttc); // paid at the till
        }
        $avoirs = $this->avoirs()->sum('montant');
        $this->montant_paye = $paye;

        $reste = (float) $this->total_ttc - (float) $paye - (float) $avoirs;

        if ($reste <= 0.01) {
            $this->status = 'payee';
        } elseif ($paye > 0) {
            $this->status = 'partiellement_payee';
        } elseif ($this->due_date && $this->due_date->isPast()) {
            $this->status = 'en_retard';
        } elseif (in_array($this->status, ['payee', 'partiellement_payee'], true)) {
            $this->status = 'envoyee';   // its payments were deleted (2026-11-26)
        }

        $this->save();
    }

    public function resteAPayer(): float
    {
        return (float) $this->total_ttc - (float) $this->montant_paye - (float) $this->avoirs()->sum('montant');
    }
}
