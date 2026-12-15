<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Product;
use App\Support\CopilotTools;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CopilotTtcTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_ttc_total_given_to_the_copilot_keeps_the_vat_inside(): void
    {
        $u = $this->companyUser('MA');
        $c = $this->client('Badr');
        $p = Product::create(['name' => 'NERVISCOU 0.5 IVOIR', 'reference' => 'N1', 'purchase_price' => 30, 'sale_price' => 70, 'stock_qty' => 10, 'unit' => 'piece', 'tva_rate' => 0]);

        $m = new \ReflectionMethod(CopilotTools::class, 'preparer');
        $m->setAccessible(true);
        [$res] = $m->invoke(null, ['type' => 'facture', 'client_id' => $c->id, 'lignes' => [['product_id' => $p->id, 'quantite' => 1, 'prix_unitaire_ttc' => 65]]]);

        $this->assertTrue($res['ok'], json_encode($res));
        $this->assertSame(\App\Support\Fmt::money(54.17).' MAD', $res['total_ht']);
        $this->assertSame(\App\Support\Fmt::money(65).' MAD', $res['total_ttc_estime']);

        // the prefilled form really totals 65 TTC, TVA 20 % inside
        $url = $m->invoke(null, ['type' => 'facture', 'client_id' => $c->id, 'lignes' => [['product_id' => $p->id, 'quantite' => 1, 'prix_unitaire_ttc' => 65]]])[1]['url'];
        parse_str(parse_url($url, PHP_URL_QUERY), $q);
        $form = \Livewire\Livewire::withQueryParams(['copilot' => $q['copilot']])->test(\App\Livewire\Factures\Form::class);
        $this->assertTrue($form->get('avecTva'));
        $this->assertEquals(54.17, $form->get('items.0.unit_price'));
        $this->assertEquals(20, $form->get('items.0.tva_rate'));
        $vat = $form->instance()->vat;
        $this->assertEquals(65.00, round($vat['ttc'] ?? $vat['total_ttc'] ?? 0, 2), json_encode($vat));
    }
}
