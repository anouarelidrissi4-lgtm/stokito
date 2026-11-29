<?php

namespace Tests\Feature;

use App\Support\Plans;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Public pages must say what « gratuit » means: the Free plan has a monthly invoice limit and no AI (2026-11-29). */
class SeoFreePlanClaimsTest extends TestCase
{
    use RefreshDatabase;

    private const PAGES = [
        'logiciel-devis-facture-gratuit', 'logiciel-gestion-de-stock-gratuit', 'facture-electronique-factur-x', 'logiciel-de-caisse-gratuit',
        'modele-bon-de-commande', 'generateur-code-barre', 'etiquette-code-barre', 'scanner-code-barre-en-ligne', 'code-barre-pays',
        'gestion-de-stock-excel', 'scanner-facture-fournisseur', 'logiciel-facturation-auto-entrepreneur', 'logiciel-facturation-btp',
    ];

    public function test_no_page_promises_what_the_free_plan_does_not_give(): void
    {
        $n = Plans::FREE_INVOICES_PER_MONTH;
        foreach (self::PAGES as $page) {
            $html = html_entity_decode($this->get('/'.$page)->assertOk()->getContent(), ENT_QUOTES);
            foreach (['actuellement gratuit', 'Si des offres payantes', '30 factures par mois gratuites', 'factures fournisseurs par mois sans payer'] as $false) {
                $this->assertStringNotContainsString($false, $html, $page.' still says: '.$false);
            }
            if ($page !== 'scanner-facture-fournisseur') {
                $this->assertMatchesRegularExpression('/'.$n.' factures par mois|'.$n.' par mois dans le plan gratuit/u', $html, $page.' does not state the limit');
            }
        }
        $this->assertStringContainsString('offres payantes', $this->get('/scanner-facture-fournisseur')->getContent());
        $this->assertSame(0, Plans::limits('free')['scans']);
    }
}
