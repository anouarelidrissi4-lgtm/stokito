<?php
namespace App\Livewire\Societe;

use App\Models\Societe;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithFileUploads;

class Edit extends Component
{
    use WithFileUploads;

    public Societe $societe;

    #[Validate('required|string|max:255')]
    public $name;

    public $country = 'Maroc';

    public $country_code = 'MA';

    public $city = '';

    public $address = '';

    public $phone = '';

    public $phone2 = '';

    public $activite = '';

    public $rib = '';

    public $fax = '';

    public $email = '';

    public $ice = '';

    public $identifiant_fiscal = '';

    public $registre_commerce = '';

    public $patente = '';

    public $cnss = '';

    public $conditions_paiement = '';

    public $assurance_pro = '';

    public $currency = 'MAD';

    public $tva_rate_default = 20;

    public $qty_decimals = 2;

    public $price_decimals = 2;

    public $stock_threshold_default = 0;

    public $facture_type = 'avec_entete';

    public $pdf_color = '#ffcc00';
    public $pdf_layout = '';

    public $stock_verification = false;

    public $demander_stock = false;

    public $show_ref_facture = true;

    public $show_ref_bl = true;

    public $show_credit_bl = false;

    public $ticket_bluetooth = '';

    public $bons_chargement_enabled = true;

    public $caisse_enabled = false;

    public $caisse_verrou = 0;

    /** « Mes données »: optional period of the download (Y-m-d), 2026-12-21 */
    public string $export_from = '';

    public string $export_to = '';

    /** product-form fields shown to this company (Ma Société › Champs du formulaire produit, 2026-12-21) */
    public array $produit_form_shown = [];

    /** « Type d'activité » dropdown: the activity preset matching the checklist ('' = custom) */
    public string $produit_activite = '';

    /** the company's own type of activity, typed when the dropdown is on « Autre » */
    public string $produit_activite_libre = '';

    /** depots of the company, one per line (2026-12-22); empty = feature off */
    public string $depots_text = '';

    // French invoice mentions (2026-11-24)
    public $tva_franchise = false;

    public $penalites_taux = '';

    public $indemnite_40 = false;

    public $escompte_neant = false;

    public $tva_debits = false;

    public $nature_operation_default = '';

    public $devis_validite_jours = 30;

    public $relances_auto = false;

    #[Validate('nullable|image|max:2048')]
    public $logo;

    public function mount()
    {
        abort_unless(auth()->user()->isAdmin() || auth()->user()->hasPermission('gestion_societe'), 403);

        $this->societe = Societe::current();
        $this->name = $this->societe->name;
        $this->country = $this->societe->country ?? 'Maroc';
        $this->country_code = $this->societe->country_code ?: 'MA';
        $this->city = $this->societe->city;
        $this->address = $this->societe->address;
        $this->phone = $this->societe->phone;
        $this->phone2 = $this->societe->phone2;
        $this->activite = $this->societe->activite ?? '';
        $this->rib = $this->societe->rib ?? '';
        $this->fax = $this->societe->fax;
        $this->email = $this->societe->email;
        $this->ice = $this->societe->ice;
        $this->identifiant_fiscal = $this->societe->identifiant_fiscal;
        $this->registre_commerce = $this->societe->registre_commerce;
        $this->patente = $this->societe->patente;
        $this->cnss = $this->societe->cnss;
        $this->conditions_paiement = $this->societe->conditions_paiement;
        $this->assurance_pro = $this->societe->assurance_pro ?? '';
        $this->currency = $this->societe->currency;
        $this->tva_rate_default = $this->societe->tva_rate_default;
        $this->qty_decimals = $this->societe->qty_decimals ?? 2;
        $this->price_decimals = $this->societe->price_decimals ?? 2;
        $this->stock_threshold_default = $this->societe->stock_threshold_default ?? 0;
        $this->facture_type = $this->societe->facture_type ?? 'avec_entete';
        $this->pdf_color = $this->societe->pdf_color ?: '#ffcc00';
        $this->pdf_layout = (string) ($this->societe->pdf_layout ?? '');
        $this->stock_verification = (bool) $this->societe->stock_verification;
        $this->demander_stock = (bool) $this->societe->demander_stock;
        $this->show_ref_facture = $this->societe->show_ref_facture === null ? true : (bool) $this->societe->show_ref_facture;
        $this->show_ref_bl = $this->societe->show_ref_bl === null ? true : (bool) $this->societe->show_ref_bl;
        $this->show_credit_bl = (bool) $this->societe->show_credit_bl;
        $this->ticket_bluetooth = (string) $this->societe->ticket_bluetooth;
        $this->bons_chargement_enabled = $this->societe->bons_chargement_enabled === null ? true : (bool) $this->societe->bons_chargement_enabled;
        $this->caisse_enabled = (bool) $this->societe->caisse_enabled;
        $this->caisse_verrou = auth()->user()->is_demo ? (int) session('demo_verrou', 0) : (int) $this->societe->caisse_verrou;
        $this->produit_form_shown = \App\Support\ProductFormFields::shownFor($this->societe->hiddenProductFields());
        $this->produit_activite_libre = (string) ($this->societe->produit_activite_libre ?? '');
        $this->depots_text = implode("\n", $this->societe->depotsList());
        $this->produit_activite = $this->activiteChoice();
        $this->tva_franchise = (bool) $this->societe->tva_franchise;
        $this->penalites_taux = $this->societe->penalites_taux ?? '';
        $this->indemnite_40 = (bool) $this->societe->indemnite_40;
        $this->escompte_neant = (bool) $this->societe->escompte_neant;
        $this->tva_debits = (bool) $this->societe->tva_debits;
        $this->nature_operation_default = $this->societe->nature_operation_default ?? '';
        $this->devis_validite_jours = $this->societe->devis_validite_jours ?? 30;
        $this->relances_auto = (bool) $this->societe->relances_auto;
    }

    public function updatedCountryCode($code): void
    {
        $c = \App\Support\Countries::get($code);
        $this->currency = $c['currency'];
        $this->tva_rate_default = $c['vat'];
        $this->price_decimals = $c['decimals'];
    }

    /** one-click choices for the product-form checklist (saved with « Enregistrer ») */
    public function produitPreset(string $name): void
    {
        $p = \App\Support\ProductFormFields::presets()[$name] ?? null;
        abort_unless($p, 404);
        $this->produit_form_shown = $p['shown'];
        $this->produit_activite = \App\Support\ProductFormFields::matching($p['shown']);
    }

    /** « Type d'activité » dropdown changed */
    public function updatedProduitActivite(string $key): void
    {
        if ($key !== '' && $key !== 'autre') {
            $this->produitPreset($key);
        }
    }

    /** a box ticked by hand: the dropdown follows (or goes back to « Personnalisé ») */
    public function updatedProduitFormShown(): void
    {
        $this->produit_activite = $this->activiteChoice();
    }

    /** dropdown value for the checklist as it is: a listed activity, « autre » (own text) or '' (custom) */
    private function activiteChoice(): string
    {
        $m = \App\Support\ProductFormFields::matching((array) $this->produit_form_shown);
        if ($m !== '') {
            return $m;
        }

        return $this->produit_activite === 'autre' || trim($this->produit_activite_libre) !== '' ? 'autre' : '';
    }

    /** valid period typed in « Mes données » (empty = no period) */
    public function exportRange(): array
    {
        return \App\Support\CompanyExport::range($this->export_from, $this->export_to);
    }

    /** quick choices for the period of « Mes données » */
    public function exportPreset(string $name): void
    {
        $now = now();
        [$from, $to] = match ($name) {
            'mois' => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
            'mois-dernier' => [$now->copy()->subMonthNoOverflow()->startOfMonth(), $now->copy()->subMonthNoOverflow()->endOfMonth()],
            'annee' => [$now->copy()->startOfYear(), $now->copy()->endOfYear()],
            'annee-derniere' => [$now->copy()->subYear()->startOfYear(), $now->copy()->subYear()->endOfYear()],
            default => [null, null],
        };
        $this->export_from = $from?->toDateString() ?? '';
        $this->export_to = $to?->toDateString() ?? '';
    }

    public function removeLogo()
    {
        if ($this->societe->logo_path) {
            Storage::disk('public')->delete($this->societe->logo_path);
            $this->societe->update(['logo_path' => null]);
        }

        session()->flash('success', 'Logo supprimé.');
    }

    /** the typed depots as a clean list: trimmed, no empty line, no double (case ignored), 30 at most, 100 characters each */
    private function depotsFromText(): array
    {
        $out = [];
        foreach (preg_split('/\R/u', (string) $this->depots_text) as $line) {
            $d = mb_substr(trim(preg_replace('/\s+/u', ' ', $line)), 0, 100);
            if ($d !== '' && ! in_array(mb_strtolower($d), array_map('mb_strtolower', $out), true)) {
                $out[] = $d;
            }
        }

        return array_slice($out, 0, 30);
    }

    public function save()
    {
        $this->validate([
            'name' => 'required|string|max:255',
            'country' => 'nullable|string|max:255',
            'country_code' => 'required|in:'.implode(',', array_keys(\App\Support\Countries::ALL)),
            'city' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:50',
            'phone2' => 'nullable|string|max:50',
            'activite' => 'nullable|string|max:255',
            'rib' => 'nullable|string|max:255',
            'assurance_pro' => 'nullable|string|max:500',
            'fax' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'tva_rate_default' => 'required|numeric|min:0|max:100',
            'qty_decimals' => 'required|integer|min:0|max:6',
            'price_decimals' => 'required|integer|min:0|max:6',
            'stock_threshold_default' => 'nullable|integer|min:0',
            'facture_type' => 'required|in:sans_entete,avec_entete',
            'pdf_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'pdf_layout' => ['nullable', 'in:cadres'],
            'penalites_taux' => 'nullable|string|max:255',
            'nature_operation_default' => 'nullable|in:biens,services,mixte',
            'devis_validite_jours' => 'required|integer|min:1|max:365',
            'produit_activite_libre' => 'nullable|string|max:100',
            'logo' => 'nullable|image|max:2048',
        ]);

        $data = [
            'name' => $this->name,
            'country' => \App\Support\Countries::get($this->country_code)['name'],
            'country_code' => $this->country_code,
            'city' => $this->city,
            'address' => $this->address,
            'phone' => $this->phone,
            'phone2' => $this->phone2,
            'activite' => trim((string) $this->activite) ?: null,
            'rib' => trim((string) $this->rib) ?: null,
            'fax' => $this->fax,
            'email' => $this->email,
            'ice' => $this->ice,
            'identifiant_fiscal' => $this->identifiant_fiscal,
            'registre_commerce' => $this->registre_commerce,
            'patente' => $this->patente ?: null,
            'cnss' => $this->cnss ?: null,
            'conditions_paiement' => $this->conditions_paiement ?: null,
            'assurance_pro' => trim((string) $this->assurance_pro) ?: null,
            'currency' => $this->currency,
            'tva_rate_default' => $this->tva_rate_default,
            'qty_decimals' => $this->qty_decimals,
            'price_decimals' => $this->price_decimals,
            'stock_threshold_default' => $this->stock_threshold_default ?: 0,
            'facture_type' => $this->facture_type,
            'pdf_color' => strtolower($this->pdf_color) === '#ffcc00' ? null : strtolower($this->pdf_color),
            'pdf_layout' => $this->pdf_layout === 'cadres' ? 'cadres' : null,
            'stock_verification' => $this->stock_verification,
            'demander_stock' => (bool) $this->demander_stock,
            'show_ref_facture' => $this->show_ref_facture,
            'show_ref_bl' => $this->show_ref_bl,
            'show_credit_bl' => (bool) $this->show_credit_bl,
            'ticket_bluetooth' => in_array($this->ticket_bluetooth, ['58', '80'], true) ? $this->ticket_bluetooth : null,
            'bons_chargement_enabled' => $this->bons_chargement_enabled,
            'caisse_enabled' => (bool) $this->caisse_enabled,
            'caisse_verrou' => auth()->user()->is_demo ? (int) $this->societe->caisse_verrou
                : (array_key_exists((int) $this->caisse_verrou, \App\Support\VerrouCaisse::CHOIX) ? (int) $this->caisse_verrou : 0),
            'tva_franchise' => (bool) $this->tva_franchise,
            'penalites_taux' => trim((string) $this->penalites_taux) ?: null,
            'indemnite_40' => (bool) $this->indemnite_40,
            'escompte_neant' => (bool) $this->escompte_neant,
            'tva_debits' => (bool) $this->tva_debits,
            'nature_operation_default' => $this->nature_operation_default ?: null,
            'devis_validite_jours' => (int) $this->devis_validite_jours,
            'relances_auto' => (bool) $this->relances_auto,
            'produit_form_hidden' => \App\Support\ProductFormFields::hiddenFor((array) $this->produit_form_shown),
            'depots' => $this->depotsFromText() ?: null,
            'produit_activite_libre' => $this->produit_activite === 'autre' ? (trim($this->produit_activite_libre) ?: null) : null,
        ];

        if (auth()->user()->is_demo) {   // kept for this visitor only, see VerrouCaisse::reglage()
            session()->put('demo_verrou', array_key_exists((int) $this->caisse_verrou, \App\Support\VerrouCaisse::CHOIX) ? (int) $this->caisse_verrou : 0);
        }

        if ($this->logo) {
            if ($this->societe->logo_path) {
                Storage::disk('public')->delete($this->societe->logo_path);
            }

            $data['logo_path'] = $this->logo->store('logos', 'public');
        }

        $wasCaisse = (bool) $this->societe->caisse_enabled;
        $this->societe->update($data);
        Societe::flushCurrent();
        if (! $wasCaisse && $this->caisse_enabled) {
            \App\Support\Caisse::activation();
        }
        $this->logo = null;

        session()->flash('success', 'Informations société mises à jour.');
    }

    public function render()
    {
        return view('livewire.societe.edit')->layout('layouts.app');
    }
}
