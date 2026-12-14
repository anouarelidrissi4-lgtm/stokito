<?php
namespace App\Models;

use App\Models\Concerns\ScopedToDemoMode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReglementClient extends Model
{
    use ScopedToDemoMode;
    use Concerns\Corbeille;

    protected $table = 'reglements_clients';

    protected $fillable = [
        'client_id', 'facture_id', 'bon_livraison_id', 'tresorerie_compte_id',
        'montant', 'date', 'mode', 'numero_cheque', 'banque', 'tireur', 'date_echeance', 'notes', 'encaisse_le',
    ];

    protected $casts = [
        'date' => 'date',
        'date_echeance' => 'date',
        'encaisse_le' => 'date',
    ];

    protected static function booted(): void
    {
        // a deleted payment leaves no treasury entry behind and the invoice goes back to unpaid (2026-11-26)
        static::restored(fn (ReglementClient $r) => $r->applyEffects());
        static::deleted(function (ReglementClient $r) {
            MouvementBancaire::where('reference_type', 'reglement_client')->where('reference_id', $r->id)->delete();
            if ($r->facture_id && ($f = Facture::find($r->facture_id))) {
                $f->refreshStatus();
            }
        });
    }

    /** customer cheques and bills not cashed yet whose due date is within $days days (overdue included) (2026-12-04) */
    public static function aEncaisser(int $days = 7)
    {
        return static::query()->whereIn('mode', \App\Support\SalesLists::MODES_PAPIER)->whereNull('encaisse_le')
            ->whereNotNull('date_echeance')->whereDate('date_echeance', '<=', now()->addDays($days)->toDateString());
    }

    /** undo applyEffects() before an edit (the invoice status is refreshed again by applyEffects) */
    public function removeEffects(): void
    {
        MouvementBancaire::where('reference_type', 'reglement_client')->where('reference_id', $this->id)->delete();
    }

    /** the observation typed by the user (the automatic "Règlement du bon de livraison …" text is not one) */
    public function observation(): ?string
    {
        $n = trim((string) $this->notes);

        return $n === '' || str_starts_with($n, 'Règlement du bon de livraison ') ? null : $n;
    }

    public function modeLabel(): string
    {
        return \App\Support\SalesLists::MODES[$this->mode] ?? ucfirst((string) $this->mode);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function facture(): BelongsTo
    {
        return $this->belongsTo(Facture::class);
    }

    public function bonLivraison(): BelongsTo
    {
        return $this->belongsTo(BonLivraison::class);
    }

    /** the document it pays: invoice first, else delivery note */
    public function documentNumero(): ?string
    {
        return $this->facture?->numero ?? $this->bonLivraison?->numero;
    }

    public function tresorerieCompte(): BelongsTo
    {
        return $this->belongsTo(TresorerieCompte::class, 'tresorerie_compte_id');
    }

    /**
     * Logs the cash-in movement on the chosen account and refreshes the invoice status.
     */
    public function applyEffects(): void
    {
        if ($this->tresorerie_compte_id) {
            MouvementBancaire::create([
                'tresorerie_compte_id' => $this->tresorerie_compte_id,
                'type' => 'entry',
                'montant' => $this->montant,
                'date' => $this->date,
                'reference_type' => 'reglement_client',
                'reference_id' => $this->id,
                'description' => 'Reglement client #'.$this->client_id,
            ]);
        }

        if ($this->facture_id) {
            $this->facture->refreshStatus();
        }
    }
}
