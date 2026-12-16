<?php

namespace App\Http\Controllers;

use App\Support\ExampleData;

/** « Voir un exemple en 1 clic » on the dashboard card (see App\Support\ExampleData). */
class ExempleController extends Controller
{
    public function creer()
    {
        abort_unless(auth()->user()->hasPermission('devis_creer') && ! auth()->user()->is_demo, 403);

        ExampleData::create();

        return redirect()->route('dashboard')->with('success', __('Exemple prêt : ouvrez le PDF du devis, puis transformez-le en facture.'));
    }

    public function supprimer()
    {
        abort_unless(auth()->user()->hasPermission('devis_creer') && ! auth()->user()->is_demo, 403);

        $r = ExampleData::remove();

        return redirect()->route('dashboard')->with(
            $r['kept'] ? 'error' : 'success',
            $r['kept']
                ? __('Les exemples déjà utilisés par une facture ou un bon de livraison ont été gardés. Supprimez d’abord ce document.')
                : __('Les exemples ont été supprimés.')
        );
    }
}
