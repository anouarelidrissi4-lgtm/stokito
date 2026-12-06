<?php

namespace Tests\Feature;

use App\Livewire\BonLivraisons\Form as BlForm;
use App\Livewire\Devis\Form as DevisForm;
use App\Livewire\Factures\Form as FactureForm;
use App\Livewire\Products\Index as Products;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FirstUseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->companyUser('MA');
    }

    private function quick(string $form)
    {
        return Livewire::test($form)->call('openProductModal')->set('new_product_name', 'Fer rond 10 mm')
            ->set('new_product_sale_price', 82)->set('new_product_purchase_price', 58);
    }

    public function test_a_product_typed_without_a_reference_gets_the_next_one_in_every_form(): void
    {
        foreach ([DevisForm::class, BlForm::class, FactureForm::class] as $n => $form) {
            $c = Livewire::test($form)->call('openProductModal')->set('new_product_name', 'Produit '.$n)
                ->set('new_product_sale_price', 10)->set('new_product_purchase_price', 5)->call('saveProduct');
            $c->assertHasNoErrors();
        }

        $this->assertSame(['P-00001', 'P-00002', 'P-00003'], Product::orderBy('id')->pluck('reference')->all());
    }

    public function test_a_typed_reference_is_kept_and_the_product_is_on_the_line(): void
    {
        $c = $this->quick(DevisForm::class)->set('new_product_reference', 'FER-10')->call('saveProduct')->assertHasNoErrors();

        $p = Product::firstOrFail();
        $this->assertSame('FER-10', $p->reference);
        $line = collect($c->get('items'))->search(fn ($i) => (int) ($i['product_id'] ?? 0) === $p->id);
        $this->assertNotFalse($line);
        // the picker of that line is keyed on the product, so the browser shows its name
        $c->assertSeeHtml('prod-pick-'.$line.'-'.$p->id.'-1');
    }

    public function test_the_error_names_the_field_in_french(): void
    {
        $c = Livewire::test(DevisForm::class)->call('openProductModal')->set('new_product_sale_price', 10)->call('saveProduct')
            ->assertHasErrors('new_product_name');

        $this->assertStringContainsString('désignation', $c->errors()->first('new_product_name'));
        $this->assertStringNotContainsString('new product', $c->errors()->first('new_product_name'));
    }

    public function test_the_product_page_takes_an_empty_reference_too(): void
    {
        Livewire::test(Products::class)->call('create')->set('name', 'Vis 5x60')->set('purchase_price', 1)->set('sale_price', 2)->set('stock_qty', 5)
            ->call('save')->assertHasNoErrors();

        $this->assertSame('P-00001', Product::firstOrFail()->reference);
    }

    public function test_a_client_made_from_the_quote_is_what_the_field_is_keyed_on(): void
    {
        $c = Livewire::test(DevisForm::class)->call('openClientModal')->set('new_client_name', 'Atelier Alami')->call('saveClient');

        $id = \App\Models\Client::firstOrFail()->id;
        $c->assertSet('client_id', $id)->assertSeeHtml('client-pick-'.$id.'-1');
    }
}
