<?php

namespace Tests\Feature;

use App\Models\BonLivraison;
use App\Models\CommandeFournisseur;
use App\Models\Devis;
use App\Models\Facture;
use App\Models\Fournisseur;
use App\Models\Societe;
use App\Support\DocumentPdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SansTvaTest extends TestCase
{
    use RefreshDatabase;

    private function html(array $data): string
    {
        return view('pdf.document', ['societe' => Societe::current()] + $data)->render();
    }

    public function test_unchecking_tva_removes_it_from_the_amount_and_follows_the_document(): void
    {
        $this->companyUser('MA');
        $c = $this->client('Martin');
        $p = $this->product('Fer', 100, 50, 120);

        $form = Livewire::test(\App\Livewire\Devis\Form::class)->assertSet('avecTva', false)->set('avecTva', true)->assertSee('Total TTC')
            ->set('client_id', $c->id)->set('items.0.product_id', $p->id)->set('items.0.quantity', 1)->assertSet('items.0.unit_price', 100.0)
            ->set('avecTva', false)->assertSet('items.0.unit_price', 100.0)->assertSee('Document sans TVA')->assertDontSee('Total TTC')
            ->set('avecTva', true)->assertSet('items.0.unit_price', 100.0)
            ->set('remise_type', 'fixed')->set('remise_value', 10)       // the discount stays the same amount
            ->set('avecTva', false)->assertSet('remise_value', 10)
            ->set('avecTva', true)->assertSet('remise_value', 10)
            ->set('remise_value', 0)->set('avecTva', false)
            ->call('save')->assertHasNoErrors();

        $devis = Devis::with('items')->sole();
        $this->assertTrue($devis->sans_tva);
        $this->assertEquals(100, $devis->total_ttc);
        $this->assertEquals(100, $devis->total_ht);
        $this->assertEquals(0, $devis->items[0]->tva_rate);

        $html = $this->html(DocumentPdf::devisData($devis));
        $this->assertStringContainsString('Total (', $html);
        foreach (['Total HT', 'Total TTC', 'TVA', ' TTC'] as $word) {
            $this->assertStringNotContainsString($word, $html);
        }

        // reopening: still without VAT, and checking the box brings the product's rate back
        Livewire::test(\App\Livewire\Devis\Form::class, ['devisId' => $devis->id])
            ->assertSet('avecTva', false)->assertSet('items.0.unit_price', 100.0)
            ->set('avecTva', true)->assertSet('items.0.unit_price', 100.0)->assertSet('items.0.tva_rate', 20.0);

        // delivery note, then invoice, then copies keep the choice
        $bl = $devis->fresh()->toBonLivraison();
        $this->assertTrue($bl->sans_tva);
        $this->assertEquals(100, $bl->total);
        $this->assertStringNotContainsString('TVA', $this->html(DocumentPdf::bonLivraisonData($bl)));

        // the invoice keeps the final price: 100 sans TVA -> HT 83,33 + TVA 16,67 = 100 TTC (2026-12-15)
        Livewire::test(\App\Livewire\Factures\Form::class, ['blId' => $bl->id])->assertSet('avecTva', true)->assertSet('items.0.unit_price', 83.33)
            ->assertSee('Total TTC')->call('save')->assertHasNoErrors();
        $f = Facture::sole();
        $this->assertFalse($f->sans_tva);
        $this->assertEquals(100, $f->total_ttc);
        $this->assertEquals(83.33, $f->total_ht);
        $this->assertStringContainsString('TVA', $this->html(DocumentPdf::factureData($f)));

        Livewire::withQueryParams(['devis' => $devis->id])->test(\App\Livewire\Factures\Form::class)->assertSet('avecTva', true)->assertSet('items.0.unit_price', 83.33);

        $url = Livewire::test(\App\Livewire\BonLivraisons\Index::class)->call('duplicate', $bl->id)->effects['redirect'];
        parse_str((string) parse_url($url, PHP_URL_QUERY), $q);
        Livewire::withQueryParams(['copilot' => $q['copilot']])->test(\App\Livewire\BonLivraisons\Form::class)
            ->assertSet('avecTva', false)->assertSet('items.0.unit_price', 100.0);
    }

    public function test_prices_picked_without_tva_are_the_ones_without_it(): void
    {
        $this->companyUser('MA');
        $p = $this->product('Fer', 100, 50, 120);
        $p->update(['wholesale_price' => 96]);

        foreach ([\App\Livewire\Devis\Form::class, \App\Livewire\Factures\Form::class, \App\Livewire\BonLivraisons\Form::class] as $form) {
            $t = Livewire::test($form)->set('avecTva', false)->set('items.0.product_id', $p->id)
                ->assertSet('items.0.unit_price', 100.0)->assertSee('Prix gros');
            $this->assertEquals(80, $t->instance()->prixCatalogue($p, 96.0), $form);
            $t->call('applyPrice', 0, 'gros')->assertSet('items.0.unit_price', 80.0)
                ->set('avecTva', true)->assertSet('items.0.unit_price', 80.0);
        }
    }

    public function test_purchase_order_without_tva_adds_nothing(): void
    {
        $this->companyUser('MA');
        $s = Fournisseur::create(['name' => 'Acier Nord']);
        $p = $this->product('Fer', 100, 100, 150);

        Livewire::test(\App\Livewire\CommandeFournisseurs\Form::class)->set('avecTva', true)
            ->set('fournisseur_id', $s->id)->set('items.0.product_id', $p->id)->set('items.0.quantity', 1)
            ->assertSee('Total TTC')->set('avecTva', false)->assertDontSee('Total TTC')
            ->call('save')->assertHasNoErrors();

        $cf = CommandeFournisseur::sole();
        $this->assertTrue($cf->sans_tva);
        $this->assertEquals(100, $cf->total);
        $this->get(route('commande-fournisseurs.pdf', $cf->id))->assertOk();
    }

    public function test_documents_keep_tva_by_default_and_french_companies_have_no_box(): void
    {
        $this->companyUser('FR');
        Livewire::test(\App\Livewire\Devis\Form::class)->assertDontSee('avecTva', false)->assertSee('Prix U. HT');
        Livewire::test(\App\Livewire\Factures\Form::class)->assertDontSee('avecTva', false)->assertSee('Total TTC');
        Livewire::test(\App\Livewire\BonLivraisons\Form::class)->assertDontSee('avecTva', false);
        Livewire::test(\App\Livewire\CommandeFournisseurs\Form::class)->assertDontSee('avecTva', false);
    }

    public function test_a_new_invoice_opens_with_the_vat_box_checked_in_morocco(): void
    {
        $this->companyUser('MA');
        Livewire::test(\App\Livewire\Factures\Form::class)->assertSet('avecTva', true);
        Livewire::test(\App\Livewire\Devis\Form::class)->assertSet('avecTva', false);
    }
}
