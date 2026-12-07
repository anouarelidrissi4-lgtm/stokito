<?php

namespace Tests\Feature;

use App\Livewire\CommandeFournisseurs\Form;
use App\Livewire\CommandeFournisseurs\Index;
use App\Models\ChequeEffetFournisseur;
use App\Models\CommandeFournisseur;
use App\Models\Fournisseur;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** A purchase order feeds the product list: quantities and purchase price (2026-12-07). */
class PurchaseOrderStockTest extends TestCase
{
    use RefreshDatabase;

    private function order(Product $p, float $qty, float $price, array $set = []): CommandeFournisseur
    {
        $f = Fournisseur::firstOrCreate(['name' => 'Fournisseur BC']);
        $c = Livewire::test(Form::class)->set('fournisseur_id', $f->id)
            ->set('items', [['product_id' => $p->id, 'quantity' => $qty, 'unit_price' => $price]]);
        foreach ($set as $k => $v) {
            $c->set($k, $v);
        }
        $c->call('save')->assertHasNoErrors();

        return CommandeFournisseur::orderByDesc('id')->first();
    }

    private function line(Product $p, float $qty, float $price): array
    {
        return [['product_id' => $p->id, 'quantity' => $qty, 'unit_price' => $price]];
    }

    private function assertProduct(Product $p, float $stock, float $price): void
    {
        $p->refresh();
        $this->assertEquals($stock, (float) $p->stock_qty, 'stock');
        $this->assertEquals($price, (float) $p->purchase_price, 'purchase price');
    }

    public function test_a_new_order_feeds_the_product_list_and_follows_edits_and_deletion(): void
    {
        $this->companyUser('MA');
        $p = $this->product('BC-1', 10, 5);

        $cf = $this->order($p, 4, 7);
        $this->assertSame('received', $cf->status);
        $this->assertProduct($p, 14, 7);

        Livewire::test(Form::class, ['commandeId' => $cf->id])->set('items', $this->line($p, 6, 8))->call('save')->assertHasNoErrors();
        $this->assertProduct($p, 16, 8);

        // back to « Commandée »: the goods leave the stock, the price stays
        Livewire::test(Form::class, ['commandeId' => $cf->id])->set('status', 'ordered')->call('save');
        $this->assertProduct($p, 10, 8);

        Livewire::test(Index::class)->call('markReceived', $cf->id);
        $this->assertProduct($p, 16, 8);

        Livewire::test(Index::class)->call('delete', $cf->id);
        $this->assertNull(CommandeFournisseur::find($cf->id));
        $this->assertProduct($p, 10, 8);
    }

    public function test_a_draft_order_changes_nothing_until_it_is_received(): void
    {
        $this->companyUser('MA');
        $p = $this->product('BC-2', 10, 5);
        $cf = $this->order($p, 4, 7, ['status' => 'draft']);
        $this->assertProduct($p, 10, 5);

        Livewire::test(Index::class)->call('markReceived', $cf->id);
        $this->assertProduct($p, 14, 7);
    }

    public function test_an_older_order_or_a_plain_resave_does_not_put_an_old_price_back(): void
    {
        $this->companyUser('MA');
        $p = $this->product('BC-3', 0, 5);
        $recent = $this->order($p, 1, 9);
        $this->order($p, 1, 6, ['date' => now()->subMonth()->format('Y-m-d')]);
        $this->assertProduct($p, 2, 9);

        $p->update(['purchase_price' => 11]);
        Livewire::test(Form::class, ['commandeId' => $recent->id])->call('save')->assertHasNoErrors();
        $this->assertProduct($p, 2, 11);
    }

    public function test_an_order_received_without_movement_is_left_alone(): void
    {
        $this->companyUser('MA');
        $p = $this->product('BC-4', 20, 5);
        $f = Fournisseur::create(['name' => 'Ancien']);
        $cf = CommandeFournisseur::create(['fournisseur_id' => $f->id, 'numero' => 'CF-00001', 'date' => now(), 'status' => 'received', 'total' => 0, 'total_ht' => 0, 'tva_rate' => 20, 'remise_type' => 'fixed', 'remise_value' => 0]);
        $cf->items()->create(['product_id' => $p->id, 'quantity' => 3, 'unit_price' => 5, 'total' => 15]);

        Livewire::test(Form::class, ['commandeId' => $cf->id])->call('save')->assertHasNoErrors();
        Livewire::test(Index::class)->call('delete', $cf->id);
        $this->assertProduct($p, 20, 5);
    }

    public function test_the_cheque_of_a_new_order_goes_to_the_cheque_follow_up(): void
    {
        $this->companyUser('MA');
        $p = $this->product('BC-5', 0, 5);
        $f = Fournisseur::create(['name' => 'Chèque']);

        Livewire::test(Form::class)->set('fournisseur_id', $f->id)->set('items', $this->line($p, 2, 50))
            ->call('openPayment', 'effet')->set('payMontant', 100)->set('payNumero', 'E-77')->call('addPayment')
            ->call('save')->assertHasNoErrors();

        $row = ChequeEffetFournisseur::sole();
        $this->assertSame(['effet', 'E-77', 'en_attente'], [$row->type, $row->numero_cheque, $row->status]);
    }

    public function test_a_cheque_left_open_in_the_panel_is_saved_with_the_order(): void
    {
        $this->companyUser('MA');
        $p = $this->product('BC-6', 0, 5);
        $f = Fournisseur::create(['name' => 'Ouvert']);

        Livewire::test(Form::class)->set('fournisseur_id', $f->id)->set('items', $this->line($p, 2, 50))
            ->call('openPayment', 'cheque')->set('payNumero', 'C-12')
            ->call('save')->assertHasNoErrors();

        $this->assertSame(['cheque', 'C-12'], [ChequeEffetFournisseur::sole()->type, ChequeEffetFournisseur::sole()->numero_cheque]);
        $this->assertStringContainsString('Chèques / Effets fournisseurs', session('success'));
    }

    public function test_an_untouched_payment_panel_asks_before_saving(): void
    {
        $this->companyUser('MA');
        $p = $this->product('BC-7', 0, 5);
        $f = Fournisseur::create(['name' => 'Vide']);

        Livewire::test(Form::class)->set('fournisseur_id', $f->id)->set('items', $this->line($p, 2, 50))
            ->call('openPayment', 'cheque')->call('save')->assertHasErrors('payMontant');

        $this->assertSame(0, CommandeFournisseur::count());
        $this->assertSame(0, ChequeEffetFournisseur::count());
    }

    public function test_both_cheque_pages_link_to_each_other(): void
    {
        $this->companyUser('MA');

        $this->get(route('cheques-clients.index'))->assertOk()->assertSee('data-sp="cheques-tabs"', false);
        $this->get(route('cheques-fournisseurs.index'))->assertOk()->assertSee('data-sp="cheques-tabs"', false);
    }
}
