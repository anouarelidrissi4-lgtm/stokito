<?php

namespace Tests\Feature;

use App\Models\CaisseJournal;
use App\Models\CaisseTicket;
use App\Support\Caisse;
use App\Support\CaisseHorsLigne;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CaisseHorsLigneTest extends TestCase
{
    use RefreshDatabase;

    protected function shop(array $societe = []): void
    {
        $this->companyUser('FR', ['caisse_enabled' => true] + $societe);
    }

    protected function sale(string $uuid, array $lignes, array $pay, string $at = '2026-12-16T08:30:00.000Z'): array
    {
        return ['uuid' => $uuid, 'created_at' => $at, 'lignes' => $lignes, 'paiements' => $pay];
    }

    protected function sendSales(array $tickets, ?string $key = null)
    {
        return $this->postJson(route('caisse.offline.sync'), ['key' => $key ?? CaisseHorsLigne::key(), 'tickets' => $tickets]);
    }

    public function test_page_and_catalogue(): void
    {
        $this->shop();
        $p = $this->product('VIS-1', 10, 5, 12);
        $p->update(['barcode' => '3760000000017', 'tva_rate' => 5.5]);
        $this->product('GANT', 10, 2, 4.9);

        $this->get(route('caisse.offline'))->assertOk()->assertSee('Caisse hors ligne')->assertSee('caisse-hors-ligne.js', false);
        $j = $this->getJson(route('caisse.offline.catalogue'))->assertOk()->json();
        $this->assertSame(CaisseHorsLigne::key(), $j['key']);
        $this->assertNotEmpty($j['csrf']);
        $this->assertCount(2, $j['products']);
        $vis = collect($j['products'])->firstWhere('ref', 'VIS-1');
        $this->assertSame('3760000000017', $vis['barcode']);
        $this->assertEquals(12, $vis['price']);
        $this->assertEquals(5.5, $vis['tva']);
        $this->assertEquals(20, collect($j['products'])->firstWhere('ref', 'GANT')['tva']); // company default
    }

    public function test_caisse_disabled_is_refused(): void
    {
        $this->companyUser('FR', ['caisse_enabled' => false]);
        $this->get(route('caisse.offline'))->assertForbidden();
        $this->getJson(route('caisse.offline.catalogue'))->assertForbidden();
        $this->sendSales([])->assertForbidden();
    }

    public function test_offline_sale_becomes_a_signed_ticket_with_the_device_price(): void
    {
        $this->shop();
        $p = $this->product('VIS-1', 50, 5, 12);
        $p->update(['sale_price' => 15]); // price changed after the device loaded its catalogue

        $res = $this->sendSales([$this->sale('11111111-2222-4333-8444-555555555555',
            [['product_id' => $p->id, 'reference' => 'VIS-1', 'designation' => 'Produit VIS-1', 'quantity' => 2, 'prix_unitaire_ttc' => 12, 'tva_rate' => 20]],
            ['especes' => 30])])->assertOk()->json('results');

        $this->assertTrue($res[0]['ok']);
        $this->assertSame('T-000001', $res[0]['numero']);
        $t = CaisseTicket::first();
        $this->assertEquals(24, (float) $t->total_ttc);
        $this->assertEquals(6, (float) $t->rendu);
        $this->assertSame('11111111-2222-4333-8444-555555555555', $t->offline_uuid);
        $this->assertSame('2026-12-16 08:30:00', \Illuminate\Support\Carbon::parse($t->offline_at)->setTimezone('UTC')->format('Y-m-d H:i:s'));
        $this->assertEquals(48, (float) $p->fresh()->stock_qty);
        $this->assertTrue(CaisseJournal::where('code', 'HORS_LIGNE')->where('libelle', 'like', '%T-000001%')->exists());
        $this->assertTrue(Caisse::verifier()['ok']);
    }

    public function test_the_same_sale_sent_twice_is_recorded_once(): void
    {
        $this->shop();
        $p = $this->product('A', 10, 5, 10);
        $sale = $this->sale('aaaaaaaa-bbbb-4ccc-8ddd-eeeeeeeeeeee', [['product_id' => $p->id, 'quantity' => 1, 'prix_unitaire_ttc' => 10]], ['carte' => 10]);

        $first = $this->sendSales([$sale])->json('results.0');
        $second = $this->sendSales([$sale])->json('results.0');
        $this->assertSame($first['numero'], $second['numero']);
        $this->assertTrue($second['duplicate']);
        $this->assertSame(1, CaisseTicket::count());
        $this->assertEquals(9, (float) $p->fresh()->stock_qty);
    }

    public function test_a_wrong_sale_does_not_block_the_others(): void
    {
        $this->shop();
        $p = $this->product('A', 10, 5, 10);
        $res = $this->sendSales([
            $this->sale('00000000-0000-4000-8000-000000000001', [['product_id' => $p->id, 'quantity' => 1, 'prix_unitaire_ttc' => 10]], ['especes' => 5]),
            $this->sale('not-a-uuid', [['product_id' => $p->id, 'quantity' => 1, 'prix_unitaire_ttc' => 10]], ['especes' => 10]),
            $this->sale('00000000-0000-4000-8000-000000000002', [['product_id' => $p->id, 'quantity' => 1, 'prix_unitaire_ttc' => 10]], ['especes' => 10]),
        ])->json('results');

        $this->assertFalse($res[0]['ok']);
        $this->assertStringContainsString('insuffisant', $res[0]['error']);
        $this->assertFalse($res[1]['ok']);
        $this->assertTrue($res[2]['ok']);
        $this->assertSame('T-000001', $res[2]['numero']); // no gap left by the refused sale
        $this->assertSame(1, CaisseTicket::count());
        $this->assertSame(1, CaisseJournal::where('code', 'HORS_LIGNE')->count()); // the refused sale left nothing behind
    }

    public function test_deleted_product_keeps_the_device_name(): void
    {
        $this->shop();
        $res = $this->sendSales([$this->sale('00000000-0000-4000-8000-000000000003',
            [['product_id' => 999999, 'reference' => 'OLD', 'designation' => 'Ancien produit', 'quantity' => 1, 'prix_unitaire_ttc' => 7, 'tva_rate' => 20]],
            ['especes' => 7])])->json('results.0');
        $this->assertTrue($res['ok']);
        $l = CaisseTicket::first()->lignes()->first();
        $this->assertNull($l->product_id);
        $this->assertSame('Ancien produit', $l->designation);
    }

    public function test_sales_of_another_account_are_refused(): void
    {
        $this->shop();
        $p = $this->product('A', 10, 5, 10);
        $this->sendSales([$this->sale('00000000-0000-4000-8000-000000000004', [['product_id' => $p->id, 'quantity' => 1, 'prix_unitaire_ttc' => 10]], ['carte' => 10])], 'p999999')
            ->assertStatus(409);
        $this->assertSame(0, CaisseTicket::count());
    }

    public function test_device_clock_ahead_is_capped_to_now(): void
    {
        $this->shop();
        $p = $this->product('A', 10, 5, 10);
        $this->sendSales([$this->sale('00000000-0000-4000-8000-000000000005', [['product_id' => $p->id, 'quantity' => 1, 'prix_unitaire_ttc' => 10]], ['carte' => 10], now()->addDays(3)->toIso8601String())]);
        $this->assertTrue(\Illuminate\Support\Carbon::parse(CaisseTicket::first()->offline_at)->lessThanOrEqualTo(now()));
    }
}
