<?php

namespace Tests\Feature;

use App\Console\Commands\DemoReset;
use App\Models\Facture;
use App\Models\Product;
use App\Models\StockMovement;
use App\Support\AvoirStock;
use App\Support\StockSync;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\Console\Input\ArrayInput;
use Tests\TestCase;

class DemoStockTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_invoices_have_goods_a_credit_note_can_put_back(): void
    {
        // another company with an invoice that never moved stock: the demo seed must leave it alone
        $this->companyUser();
        $reel = Facture::create(['client_id' => $this->client()->id, 'numero' => 'FAC-REEL', 'date' => now(), 'status' => 'envoyee',
            'tva_rate' => 20, 'remise_type' => 'percent', 'remise_value' => 0]);
        $p = $this->product('REEL', 50);
        $reel->items()->create(['product_id' => $p->id, 'quantity' => 5, 'unit_price' => 10, 'total' => 50]);

        $this->companyUser('FR', [], ['is_demo' => true]);
        \App\Models\Societe::flushCurrent();
        $cmd = new DemoReset();
        $cmd->setLaravel($this->app);
        $cmd->setInput(new ArrayInput(['--country' => 'FR'], $cmd->getDefinition()));
        (new \ReflectionMethod($cmd, 'seed'))->invoke($cmd);   // wipe() is MySQL only, nothing to wipe here

        $factures = Facture::where('project_id', auth()->user()->project_id)->get();
        $this->assertGreaterThan(10, $factures->count());
        foreach ($factures as $f) {
            $this->assertNotSame([], AvoirStock::retournable($f), $f->numero.' has nothing to put back');
        }
        $this->assertTrue($factures->contains(fn ($f) => $f->bon_livraison_id !== null));

        // the stock shown is still the catalogue's (less the till sales)
        $stock = fn (string $ref) => (float) Product::where('project_id', auth()->user()->project_id)->where('reference', $ref)->value('stock_qty');
        $this->assertEquals(64, $stock('FER-RD-12'));
        $this->assertEquals(0, $stock('VANNE-1/2'));
        $this->assertEquals(494, $stock('DISQ-115'));

        $this->assertSame(0, StockMovement::withoutGlobalScopes()->where('reference_type', 'facture')->where('reference_id', $reel->id)->count());
        $this->assertEquals(50, (float) Product::withoutGlobalScopes()->find($p->id)->stock_qty);
    }
}
