<?php

namespace App\Http\Controllers;

use App\Models\Societe;
use App\Support\CodeCaisse;
use App\Support\VerrouCaisse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/** Lock screen of the till (2027-01-01). Plain forms: nothing else of the account answers while it is shown. */
class VerrouCaisseController
{
    public function ecran(Request $request)
    {
        if (! VerrouCaisse::ferme($request)) {
            return redirect()->route('dashboard');
        }
        $moi = $request->user();

        return response()->view('caisse.verrou', [
            'moi' => $moi,
            'autres' => CodeCaisse::disponible() ? CodeCaisse::equipe()->reject(fn ($u) => $u->id === $moi->id)->values() : collect(),
            'societe' => Societe::current()->name,
            'choisi' => (int) session('verrou_choisi', $moi->id),
        ])->header('Cache-Control', 'no-store');
    }

    public function poser()
    {
        VerrouCaisse::verrouiller();

        return redirect()->route('caisse.verrou');
    }

    public function ouvrir(Request $request)
    {
        if (! VerrouCaisse::ferme($request)) {
            return redirect()->route('caisse.pos');
        }
        $moi = $request->user();
        $d = $request->validate(['id' => 'required|integer', 'code' => 'nullable|string|max:4', 'password' => 'nullable|string|max:255', 'nouveau' => 'nullable|string|max:4']);
        $id = (int) $d['id'];
        $mdp = (string) ($d['password'] ?? '');
        $code = (string) ($d['code'] ?? '');
        $nouveau = (string) ($d['nouveau'] ?? '');

        if ($id !== $moi->id) {
            $cible = CodeCaisse::disponible() ? CodeCaisse::equipe()->firstWhere('id', $id) : null;
            abort_unless($cible, 404);
            $refus = $cible->pin_code ? CodeCaisse::changer($id, $code) : CodeCaisse::premierCode($id, $mdp, $nouveau);
        } elseif (! $moi->pin_code && $nouveau !== '') {
            $refus = CodeCaisse::creer($moi, $mdp, $nouveau);
        } elseif ($mdp !== '') {
            $refus = $this->motDePasse($moi, $mdp);
        } else {
            $refus = CodeCaisse::verifier($moi, $code);
        }
        if ($refus) {
            return redirect()->route('caisse.verrou')->with(['verrou_erreur' => $refus, 'verrou_choisi' => $id]);
        }
        VerrouCaisse::ouvrir();

        return redirect()->route('caisse.pos');
    }

    private function motDePasse($moi, string $mdp): ?string
    {
        $cle = 'verrou-mdp:'.$moi->id;
        if (RateLimiter::tooManyAttempts($cle, CodeCaisse::TRIES)) {
            return 'Trop d’essais. Réessayez plus tard, ou passez par « Déconnexion ».';
        }
        if (! Hash::check($mdp, $moi->password)) {
            RateLimiter::hit($cle, CodeCaisse::LOCK);

            return 'Mot de passe incorrect.';
        }
        RateLimiter::clear($cle);

        return null;
    }
}
