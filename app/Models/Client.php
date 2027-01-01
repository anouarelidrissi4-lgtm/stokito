<?php
namespace App\Models;

use App\Models\Concerns\ScopedToDemoMode;
use Illuminate\Database\Eloquent\Model;

class Client extends Model
{
    use ScopedToDemoMode;
    use Concerns\Corbeille;

    protected $fillable = ['code', 'name', 'prenom', 'ice', 'rc', 'forme_juridique', 'phone', 'email', 'address', 'credit_limit', 'solde_ouverture', 'solde_ouverture_date'];

    protected $casts = ['solde_ouverture_date' => 'date'];

    // client code CL-0001, CL-0002… per company, given automatically when left empty (2026-11-25)
    protected static function booted(): void
    {
        static::creating(function (self $c) {
            if (blank($c->code)) {
                $c->code = static::nextCode($c->project_id, (bool) $c->is_demo);
            }
        });
    }

    public const COMPTOIR = 'Client comptoir';

    /** The one record behind every document saved « sans client ». */
    public static function comptoirId(): int
    {
        return static::where('name', self::COMPTOIR)->orderBy('id')->value('id')
            ?: static::create(['name' => self::COMPTOIR])->id;
    }

    /** What a printed document shows: no client at all for « sans client ». */
    public function surDocument(): ?self
    {
        return $this->name === self::COMPTOIR ? null : $this;
    }

    public static function nextCode(?int $projectId, bool $isDemo): string
    {
        $max = static::withoutGlobalScopes()->where('project_id', $projectId)->where('is_demo', $isDemo)
            ->where('code', 'like', 'CL-%')->pluck('code')
            ->map(fn ($code) => (int) preg_replace('/\D/', '', substr($code, 3)))->max() ?? 0;

        return 'CL-'.str_pad((string) ($max + 1), 4, '0', STR_PAD_LEFT);
    }

    /** "Prénom Nom" when a first name is set, else the name (company name). */
    public function getFullNameAttribute(): string
    {
        return trim(($this->prenom ? $this->prenom.' ' : '').$this->name);
    }

    public function devis()
    {
        return $this->hasMany(Devis::class);
    }

    public function bonLivraisons()
    {
        return $this->hasMany(BonLivraison::class);
    }

    public function factures()
    {
        return $this->hasMany(Facture::class);
    }

    public function reglements()
    {
        return $this->hasMany(ReglementClient::class);
    }

    public function avoirs()
    {
        return $this->hasMany(AvoirClient::class);
    }

    public function operations()
    {
        return $this->hasMany(ClientOperation::class);
    }

    /** lines typed by hand in the ledger: what he owes minus what he paid */
    public function soldeOperations(): float
    {
        return (float) $this->operations()->selectRaw("coalesce(sum(case when sens = 'debit' then montant else -montant end), 0) as total")->value('total');
    }

    public function solde(): float
    {
        $totalFactures = $this->factures()->whereNull('caisse_ticket_id')->sum('total_ttc');
        // delivery notes not invoiced yet are owed too; once invoiced they count through their invoice (2026-11-26)
        $totalFactures += $this->bonLivraisons()->whereDoesntHave('facture')->sum('total');
        $totalRegle = $this->reglements()->sum('montant');
        $totalAvoirs = $this->avoirs()->sum('montant');

        // plus what was already owed before using the app (2026-12-04)
        // goods brought back on delivery notes still to invoice (once invoiced, the invoice is already net)
        $totalRetours = BonRetour::where('client_id', $this->id)->whereHas('bonLivraison', fn ($q) => $q->whereDoesntHave('facture'))->sum('total');

        // a delivery note still to invoice is owed in full: its deposits are already counted as invoices (2026-12-04)
        $totalAcomptes = array_sum(\App\Support\Acompte::surBonsNonFactures((int) $this->id));

        return (float) $this->solde_ouverture + (float) $totalFactures - (float) $totalRegle - (float) $totalAvoirs - (float) $totalRetours - (float) $totalAcomptes + $this->soldeOperations();
    }

    /**
     * The customer's account as printed on one delivery note: what he owed before it, this note, what he paid until
     * his next one, and what he owed then. So the « nouveau » of a note is the « ancien » of the next one, and on the
     * latest note « nouveau » is the balance shown everywhere else.
     *
     * @return array{ancien: float, bon: float, verse: float, nouveau: float}
     */
    public function creditSurBl(BonLivraison $bl): array
    {
        $plusTard = $this->bonLivraisons()->with(['facture', 'retours'])->where('id', '>', $bl->id)->orderBy('id')->get();
        $fin = $plusTard->first()?->created_at;
        $valeur = fn (BonLivraison $b) => $b->facture ? (float) $b->facture->total_ttc : (float) $b->total - $b->montantRetour();

        $verse = 0.0;
        $apres = 0.0;   // money that came in from the next note on
        foreach ([$this->reglements(), $this->avoirs()] as $q) {
            $verse += (float) (clone $q)->where('created_at', '>=', $bl->created_at)->when($fin, fn ($x) => $x->where('created_at', '<', $fin))->sum('montant');
            $apres += $fin ? (float) (clone $q)->where('created_at', '>=', $fin)->sum('montant') : 0.0;
        }
        $duPlusTard = $plusTard->sum($valeur) + (float) $this->factures()->whereNull('caisse_ticket_id')->whereNull('bon_livraison_id')
            ->where('created_at', '>', $bl->created_at)->sum('total_ttc');

        // lines typed by hand follow their own date, not the day they were typed
        $suivant = $plusTard->first();
        foreach ($this->operations()->whereDate('date', '>', $bl->date->toDateString())->get() as $op) {
            if ($op->sens === 'debit') {
                $duPlusTard += (float) $op->montant;
            } elseif ($suivant && $op->date->gte($suivant->date)) {
                $apres += (float) $op->montant;
            } else {
                $verse += (float) $op->montant;
            }
        }

        $bon = round($valeur($bl), 2);
        $nouveau = round($this->solde() - $duPlusTard + $apres, 2);
        $ancien = round($nouveau - $bon + $verse, 2);

        // « + 0.0 » so that a rounding never prints « -0,00 »
        return ['ancien' => $ancien + 0.0, 'bon' => $bon, 'verse' => round($verse, 2), 'nouveau' => $nouveau + 0.0];
    }

    public function isOverCreditLimit(): bool
    {
        return $this->credit_limit !== null
            && $this->credit_limit > 0
            && $this->solde() > (float) $this->credit_limit;
    }
}
