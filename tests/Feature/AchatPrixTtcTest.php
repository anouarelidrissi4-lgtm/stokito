<?php

namespace Tests\Feature;

use App\Livewire\CommandeFournisseurs\Form;
use App\Livewire\FacturesAchat\Form as FactureForm;
use App\Models\CommandeFournisseur;
use App\Models\Fournisseur;
use App\Models\Product;
use App\Models\Societe;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AchatPrixTtcTest extends TestCase
{
    use RefreshDatabase;

    private function maroc(): array
    {
        $this->companyUser();
        Societe::current()->update(['country' => 'Maroc', 'currency' => 'MAD', 'tva_rate_default' => 20]);
        Societe::flushCurrent();

        return [Fournisseur::create(['name' => 'Câbles SA']), Product::create(['reference' => 'CAB135', 'name' => 'Câble 1x35', 'purchase_price' => 72, 'sale_price' => 90, 'unit' => 'Unité'])];
    }

    private function bl(Fournisseur $f, Product $p)
    {
        return Livewire::test(Form::class)->set('fournisseur_id', $f->id)
            ->set('items.0.product_id', $p->id)->set('items.0.quantity', 10);
    }

    public function test_ttc_shows_only_with_tva_and_the_choice_is_kept(): void
    {
        [$f, $p] = $this->maroc();

        $c = $this->bl($f, $p)->assertSet('avecTva', false)->assertDontSee('Prix U. TTC')->assertSee('TVA');
        $c->set('avecTva', true)->assertSee('Prix U. HT')->assertSee('Prix U. TTC')->assertSee('86.40');
        $c->call('setPrixAchatTtc', 0, '120')->assertSet('items.0.unit_price', 100.0)->call('save')->assertHasNoErrors();

        $doc = CommandeFournisseur::firstOrFail();
        $this->assertFalse((bool) $doc->sans_tva);
        $this->assertEquals(1000, (float) $doc->total_ht);
        $this->assertEquals(1200, (float) $doc->total);
        $this->assertEquals(100, (float) $p->fresh()->purchase_price);

        Societe::flushCurrent();
        Livewire::test(Form::class)->assertSet('avecTva', true);
    }

    public function test_without_tva_nothing_changes(): void
    {
        [$f, $p] = $this->maroc();

        $this->bl($f, $p)->call('save')->assertHasNoErrors();
        $doc = CommandeFournisseur::firstOrFail();
        $this->assertTrue((bool) $doc->sans_tva);
        $this->assertEquals(720, (float) $doc->total);
        Societe::flushCurrent();
        Livewire::test(Form::class)->assertSet('avecTva', false);
    }

    public function test_purchase_invoice_takes_a_price_with_vat(): void
    {
        [$f, $p] = $this->maroc();

        Livewire::test(FactureForm::class)->set('fournisseur_id', $f->id)->set('items.0.product_id', $p->id)
            ->assertSee('Prix U. TTC')->assertSee('86.40')
            ->call('setPrixAchatTtc', 0, '60')->assertSet('items.0.unit_price', 50.0)
            ->set('tva_rate', 0)->assertDontSee('Prix U. TTC');
    }
}
