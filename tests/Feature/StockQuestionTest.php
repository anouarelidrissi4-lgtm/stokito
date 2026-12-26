<?php

namespace Tests\Feature;

use App\Livewire\BonLivraisons\Form as BlForm;
use App\Livewire\Factures\Form as FactureForm;
use App\Models\BonLivraison;
use App\Models\Facture;
use App\Models\Product;
use App\Models\Societe;
use App\Models\StockMovement;
use App\Support\AvoirStock;
use App\Support\Retours;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StockQuestionTest extends TestCase
{
    use RefreshDatabase;

    private Product $produit;

    private $client;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-05 10:00:00');
        $this->companyUser();
        $this->client = $this->client();
        $this->produit = $this->product('RS1', 100);
    }

    private function option(bool $on = true): void
    {
        Societe::current()->forceFill(['demander_stock' => $on])->save();
    }

    private function stock(): float
    {
        return (float) $this->produit->fresh()->stock_qty;
    }

    private function filled(string $form)
    {
        return Livewire::test($form)->set('client_id', $this->client->id)
            ->set('items.0.product_id', $this->produit->id)->set('items.0.quantity', 10)->set('items.0.unit_price', 10);
    }

    public function test_without_the_option_nothing_is_asked(): void
    {
        $this->filled(BlForm::class)->call('save')->assertSet('askStock', false)->assertHasNoErrors();
        $this->filled(FactureForm::class)->call('save')->assertSet('askStock', false)->assertHasNoErrors();

        $this->assertEquals(80, $this->stock());
    }

    public function test_delivery_note_and_invoice_ask_and_follow_the_answer(): void
    {
        $this->option();
        foreach ([[BlForm::class, BonLivraison::class], [FactureForm::class, Facture::class]] as [$form, $model]) {
            $avant = $this->stock();

            $c = $this->filled($form)->call('save')->assertSet('askStock', true)->assertSee('Faut-il diminuer le stock');
            $this->assertSame(0, $model::where('sans_stock', true)->count());
            $c->call('choisirStock', 'non')->assertHasNoErrors();
            $this->assertEquals($avant, $this->stock());
            $this->assertTrue((bool) $model::latest('id')->first()->sans_stock);

            $this->filled($form)->call('save')->call('choisirStock', 'oui')->assertHasNoErrors();
            $this->assertEquals($avant - 10, $this->stock());
            $this->assertFalse((bool) $model::latest('id')->first()->sans_stock);
        }
    }

    public function test_cancel_saves_nothing(): void
    {
        $this->option();
        $this->filled(BlForm::class)->call('save')->call('annulerStock')->assertSet('askStock', false);

        $this->assertSame(0, BonLivraison::count());
        $this->assertEquals(100, $this->stock());
    }

    public function test_no_stock_check_when_the_stock_is_not_touched(): void
    {
        $this->option();
        Societe::current()->forceFill(['stock_verification' => true])->save();
        $this->produit->forceFill(['stock_qty' => 0])->save();

        $this->filled(BlForm::class)->call('save')->call('choisirStock', 'oui')->assertHasErrors('items.0.quantity');
        $this->assertSame(0, BonLivraison::count());
        $this->filled(BlForm::class)->call('save')->call('choisirStock', 'non')->assertHasNoErrors();
        $this->assertSame(1, BonLivraison::count());
    }

    public function test_the_choice_stays_on_edit_and_can_be_changed(): void
    {
        $this->option();
        $this->filled(BlForm::class)->call('save')->call('choisirStock', 'non');
        $bl = BonLivraison::latest('id')->first();

        Livewire::test(BlForm::class, ['bonLivraisonId' => $bl->id])->assertSet('sans_stock', true)
            ->assertSee('Ne pas diminuer le stock')->call('save')->assertSet('askStock', false)->assertHasNoErrors();
        $this->assertEquals(100, $this->stock());

        Livewire::test(BlForm::class, ['bonLivraisonId' => $bl->id])->set('sans_stock', false)->call('save')->assertHasNoErrors();
        $this->assertEquals(90, $this->stock());
        Livewire::test(BlForm::class, ['bonLivraisonId' => $bl->id])->set('sans_stock', true)->call('save')->assertHasNoErrors();
        $this->assertEquals(100, $this->stock());
    }

    public function test_an_invoice_made_from_a_delivery_note_asks_nothing_and_takes_nothing(): void
    {
        $this->option();
        $this->filled(BlForm::class)->call('save')->call('choisirStock', 'non');
        $bl = BonLivraison::latest('id')->first();

        $this->filled(FactureForm::class)->set('bon_livraison_id', $bl->id)->call('save')->assertSet('askStock', false)->assertHasNoErrors();
        $this->assertEquals(100, $this->stock());
        $this->assertSame(0, StockMovement::count());
    }

    public function test_a_return_or_credit_note_never_adds_goods_that_did_not_leave(): void
    {
        $this->option();
        $this->filled(BlForm::class)->call('save')->call('choisirStock', 'non');
        $bl = BonLivraison::latest('id')->first();
        Retours::enregistrer($bl, [$bl->items()->first()->id => 4], null, now()->toDateString());
        $this->assertEquals(100, $this->stock());

        $this->filled(FactureForm::class)->call('save')->call('choisirStock', 'non');
        $this->assertSame([], AvoirStock::retournable(Facture::latest('id')->first()));
    }
}
