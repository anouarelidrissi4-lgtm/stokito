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
            $project->forceFill(['country_code' => $v['country'], 'contact_phone' => $v['phone'] ?: null, 'signup_source' => $source])->save();

            $user = new User(['name' => $v['name'], 'email' => $email, 'password' => Hash::make($v['password']), 'role' => 'admin', 'status' => 'active']);
            $user->forceFill(['project_id' => $project->id, 'is_demo' => false, 'is_superadmin' => false, 'phone' => $login])->save();

            $societe = new Societe([
                'name' => $v['company'], 'country' => $c['name'], 'phone' => $v['phone'] ?: null, 'email' => $email,
                'currency' => $c['currency'], 'tva_rate_default' => $c['vat'], 'qty_decimals' => 2, 'price_decimals' => $c['decimals'],
                'facture_type' => 'avec_entete', 'show_ref_facture' => true, 'show_ref_bl' => true, 'bons_chargement_enabled' => false,
            ]);
            $societe->forceFill(['project_id' => $project->id, 'is_demo' => false, 'country_code' => $v['country']])->save();

            return $user;
        });
    }
}
