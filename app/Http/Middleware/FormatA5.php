<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;

/**
 * « Imprimer A5 » (2026-12-29): ?format=a5 on a document PDF prints it on A5. The templates are written in px, so
 * raising dompdf's dpi shrinks the whole page evenly; the tables, in percent, take the width of the sheet, and
 * App\Support\PleinePage stretches the document down to the bottom.
 */
class FormatA5
{
    /** 96 would print full size on A5, 136 an exact half-size copy of the A4 page: the lower, the bigger the text */
    public const DPI = 104;

    /** documents only: cheques, traites, labels and the pre-printed letterhead keep their own paper */
    public const ROUTES = ['devis.pdf', 'devis.pdf-selection', 'bon-livraisons.pdf', 'bon-livraisons.pdf-selection', 'factures.pdf',
        'factures.pdf-selection', 'commandes-clients.pdf', 'commande-fournisseurs.pdf', 'factures-achat.pdf', 'avoirs-clients.pdf', 'retours-clients.pdf'];

    public function handle(Request $request, Closure $next)
    {
        if ($request->query('format') === 'a5' && $request->routeIs(...self::ROUTES)) {
            config(['dompdf.options.default_paper_size' => 'a5', 'dompdf.options.dpi' => self::DPI]);
            View::composer('pdf.document', \App\Support\PleinePage::class);
        }

        return $next($request);
    }
}
