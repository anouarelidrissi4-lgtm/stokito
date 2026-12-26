<?php

namespace Tests\Feature;

use App\Models\Devis;
use App\Support\CaisseHorsLigne;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CaisseHorsLigneDevisTest extends TestCase
{
    use RefreshDatabase;

    private function send(array $t)
    {
        return $this->postJson(route('caisse.offline.sync'), ['key' => CaisseHorsLigne::key(), 'tickets' => [$t]]);
    }

    public function test_offline_quote_is_recorded_once_and_leaves_the_stock(): void
    {
        $this->companyUser('FR', ['caisse_enabled' => true]);
        $p = $this->product('VIS-1', 50, 5, 12);
        $c = $this->client('Atelier Martin');
        $quote = ['type' => 'devis', 'uuid' => '22222222-3333-4444-8555-666666666666', 'created_at' => '2026-12-20T09:00:00.000Z',
            'client_id' => $c->id, 'lignes' => [['product_id' => $p->id, 'quantity' => 3, 'prix_unitaire_ttc' => 12, 'tva_rate' => 20]]];

        $this->assertTrue($this->getJson(route('caisse.offline.catalogue'))->json('devis'));
        $first = $this->send($quote)->assertOk()->json('results.0');
        $this->assertTrue($first['ok'], $first['error'] ?? '');
        $second = $this->send($quote)->json('results.0');
        $this->assertTrue($second['duplicate']);
        $this->assertSame(1, Devis::count());

        $d = Devis::first();
        $this->assertSame($first['numero'], $d->numero);
        $this->assertSame('draft', $d->status);
        $this->assertSame('2026-12-20', $d->date->toDateString());
        $this->assertEquals(36, (float) $d->total_ttc);
        $this->assertSame(1, $d->items()->count());
        $this->assertEquals(50, (float) $p->fresh()->stock_qty);
    }

    public function test_quote_without_client_is_refused(): void
    {
        $this->companyUser('FR', ['caisse_enabled' => true]);
        $p = $this->product('A', 10, 5, 10);
        $res = $this->send(['type' => 'devis', 'uuid' => '33333333-3333-4444-8555-666666666666', 'created_at' => now()->toIso8601String(),
            'lignes' => [['product_id' => $p->id, 'quantity' => 1, 'prix_unitaire_ttc' => 10]]])->json('results.0');

        $this->assertFalse($res['ok']);
        $this->assertSame(0, Devis::count());
    }

    public function test_page_has_the_quote_button_and_the_customer_list(): void
    {
        $this->companyUser('FR', ['caisse_enabled' => true]);
        $this->get(route('caisse.offline'))->assertOk()->assertSee('devis-go', false)->assertSee('id="clist"', false);
    }
}
