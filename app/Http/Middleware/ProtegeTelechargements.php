<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Printing and downloading belong to the company admin, who gives the right « telecharger » to the users
 * he chooses (2026-12-08). Till receipts and cheque writing stay with their own rights: the counter needs them.
 */
class ProtegeTelechargements
{
    public const ROUTES = ['*.print', '*.pdf', '*.pdf-selection', '*.xml', 'bon-livraisons.ticket', 'depenses.justificatif', 'caisse.clotures.archive', 'societe.export'];

    public const COMPTOIR = ['caisse.tickets.print', 'caisse.clotures.print'];

    public const REFUS = 'Téléchargement et impression réservés : demandez l’accès au responsable du compte.';

    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        $route = $request->route();
        if ($user && $route && ! $user->hasPermission('telecharger') && $route->named(...self::ROUTES) && ! $route->named(...self::COMPTOIR)) {
            abort(403, self::REFUS);
        }

        return $next($request);
    }
}
