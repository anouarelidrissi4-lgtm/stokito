<?php

namespace App\Support;

use App\Models\Project;
use App\Models\Societe;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * One new company space: Project + its Societe (country presets) + the admin user.
 * Used by the free sign-up ('self') and by « Ajouter un compte » on /inscriptions ('admin').
 */
class CompanySignup
{
    /**
     * Type d'activité chosen at sign-up: a listed trade (its product-form preset) or « autre » + the person's own words.
     * Returns [label kept on the project, hidden product fields or null = all shown, own text or null].
     */
    public static function activite(?string $key, ?string $libre): array
    {
        $key = (string) $key;
        $libre = trim((string) $libre);
        if ($key === 'autre' && $libre !== '') {
            $libre = mb_substr($libre, 0, 100);

            return [$libre, null, $libre];
        }
        $pr = ProductFormFields::presets()[$key] ?? null;
        if ($pr && $pr['group'] === 'activite') {
            return [$pr['label'], ProductFormFields::hiddenFor($pr['shown']), null];
        }

        return [null, null, null];
    }

    /** @param array{company:string,country:string,name:string,email:?string,phone:?string,password:string} $v already validated, email or phone given */
    public static function create(array $v, string $source): User
    {
        $c = Countries::get($v['country']);

        $email = ($v['email'] ?? null) ?: null;
        // the number also signs in, unless another account already uses it
        $login = PhoneLogin::normalize($v['phone'] ?? null, $v['country']);
        if ($login && User::where('phone', $login)->exists()) {
            $login = null;
        }

        return DB::transaction(function () use ($v, $c, $source, $email, $login) {
            $project = Project::create(['name' => $v['company'], 'is_active' => true]);
            [$activite, $hidden, $libre] = self::activite($v['activite'] ?? null, $v['activite_libre'] ?? null);
            $project->forceFill(['country_code' => $v['country'], 'contact_phone' => $v['phone'] ?: null, 'signup_source' => $source, 'signup_activite' => $activite])->save();

            $user = new User(['name' => $v['name'], 'email' => $email, 'password' => Hash::make($v['password']), 'role' => 'admin', 'status' => 'active']);
            $user->forceFill(['project_id' => $project->id, 'is_demo' => false, 'is_superadmin' => false, 'phone' => $login])->save();

            $societe = new Societe([
                'name' => $v['company'], 'country' => $c['name'], 'phone' => $v['phone'] ?: null, 'email' => $email,
                'currency' => $c['currency'], 'tva_rate_default' => $c['vat'], 'qty_decimals' => 2, 'price_decimals' => $c['decimals'],
                'facture_type' => 'avec_entete', 'show_ref_facture' => true, 'show_ref_bl' => true, 'bons_chargement_enabled' => false,
                // CAISSE-AT-SIGNUP (2026-12-28): a new account finds the till and « Vérifier un prix » in its menu
                'caisse_enabled' => true,
            ]);
            $societe->forceFill(['project_id' => $project->id, 'is_demo' => false, 'country_code' => $v['country'],
                'produit_form_hidden' => $hidden, 'produit_activite_libre' => $libre,
                // BTP-SHOWS-CHANTIERS: a building contractor sees the « Chantiers » menu from the start
                'menu_config' => ($v['activite'] ?? null) === 'btp' ? ['items' => ['chantiers.index' => ['masque' => false]]] : null])->save();

            return $user;
        });
    }
}
