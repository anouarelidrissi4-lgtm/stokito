<?php

namespace Tests\Feature;

use App\Livewire\CommandeFournisseurs\Form;
use App\Models\CommandeFournisseur;
use App\Models\Fournisseur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Purchase order lines for goods bought by weight (2026-12-05). */
class PurchaseWeightTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_columns_stay_hidden_while_no_product_has_a_weight(): void
    {
        $this->companyUser('MA');
        $this->product('Peinture');

        Livewire::test(Form::class)->assertDontSee('Poids KG/ML')->assertDontSee('Prix achat KG');
    }

    public function test_weight_times_price_per_kilo_gives_the_unit_price_and_is_saved(): void
    {
        $this->companyUser('MA');
        $p = $this->product('Cornière 30');
        $p->update(['poids' => 4.91, 'purchase_price' => 40]);
        $f = Fournisseur::create(['name' => 'Fer Test']);

        Livewire::test(Form::class)
            ->assertSee('Poids KG/ML')
            ->set('fournisseur_id', $f->id)
            ->set('items.0.product_id', $p->id)
            ->assertSet('items.0.poids', 4.91)
            ->assertSet('items.0.unit_price', 40.0)
            ->set('items.0.prix_achat_kg', 8.4)
            ->assertSet('items.0.unit_price', 41.24)
            ->set('items.0.quantity', 10)
            ->call('save')
            ->assertHasNoErrors();

        $line = CommandeFournisseur::firstOrFail()->items()->firstOrFail();
        $this->assertEquals(4.91, (float) $line->poids);
        $this->assertEquals(8.4, (float) $line->prix_achat_kg);
        $this->assertEquals(412.4, (float) $line->total);

        Livewire::test(Form::class, ['commandeId' => CommandeFournisseur::firstOrFail()->id])
            ->assertSet('items.0.poids', 4.91)->assertSet('items.0.prix_achat_kg', 8.4);

        // the next order recalls who sold it, when and at what price
        Livewire::test(Form::class)
            ->set('items.0.product_id', $p->id)
            ->assertSee('Fer Test')->assertSee('Dernier P.U.')->assertSee('41,24');
    }

    public function test_a_unit_price_typed_by_hand_drops_the_price_per_kilo(): void
    {
        $this->companyUser('MA');
        $p = $this->product('Cornière 30');
        $p->update(['poids' => 4.91, 'prix_achat_kg' => 8.4]);

        Livewire::test(Form::class)
            ->set('items.0.product_id', $p->id)
            ->assertSet('items.0.unit_price', 41.24)
            ->set('items.0.unit_price', 39)
            ->assertSet('items.0.prix_achat_kg', '')
            ->assertSet('items.0.unit_price', 39);
    }

    public function test_the_line_shows_quantity_times_unit_weight_equals_total_weight(): void
    {
        $this->companyUser('MA');
        $p = $this->product('IPE 80');
        $p->update(['poids' => 6, 'purchase_price' => 40]);

        Livewire::test(Form::class)
            ->set('items.0.product_id', $p->id)->set('items.0.quantity', 10)
            ->assertSee('10 × 6 kg = 60 kg')
            ->set('items.0.quantity', 0)->assertDontSee('× 6 kg');
        $this->assertSame('2,5 × 4 kg = 10 kg', \App\Support\Units::poidsText(2.5, 4));
        $this->assertNull(\App\Support\Units::poidsText(3, 0));
    }
}
