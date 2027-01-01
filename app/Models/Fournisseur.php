<?php
namespace App\Models;

use App\Models\Concerns\ScopedToDemoMode;
use Illuminate\Database\Eloquent\Model;

class Fournisseur extends Model
{
    use ScopedToDemoMode;
    use Concerns\Corbeille;

    protected $fillable = ['name', 'ice', 'rc', 'forme_juridique', 'phone', 'email', 'address', 'solde_ouverture', 'solde_ouverture_date'];

    protected $casts = ['solde_ouverture_date' => 'date'];

    public function commandes()
    {
        return $this->hasMany(CommandeFournisseur::class);
    }

    public function facturesAchat()
    {
        return $this->hasMany(FactureAchat::class);
    }

    public function reglements()
    {
        return $this->hasMany(ReglementFournisseur::class);
    }

    public function avoirs()
    {
        return $this->hasMany(AvoirFournisseur::class);
    }

    public function chequesEffets()
    {
        return $this->hasMany(ChequeEffetFournisseur::class);
    }

    public function operations()
    {
        return $this->hasMany(FournisseurOperation::class);
    }

    /** lines typed by hand in the ledger: what we owe him minus what we paid */
    public function soldeOperations(): float
    {
        return (float) $this->operations()->selectRaw("coalesce(sum(case when sens = 'debit' then montant else -montant end), 0) as total")->value('total');
    }

    public function solde(): float
    {
        // an invoiced purchase order is counted through its purchase invoice, never twice (2026-11-28)
        $totalCommandes = (float) $this->commandes()->whereNull('facture_achat_id')->sum('total') + (float) $this->facturesAchat()->sum('total_ttc');
        $totalRegle = $this->reglements()->sum('montant');
        $totalAvoirs = $this->avoirs()->sum('montant');

        // plus what we already owed him before using the app (2026-12-15)
        return (float) $this->solde_ouverture + (float) $totalCommandes - (float) $totalRegle - (float) $totalAvoirs + $this->soldeOperations();
    }
}
