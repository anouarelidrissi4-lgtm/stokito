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

    public function test_unchecking_tva_keeps_the_price_and_follows_the_document(): void
    {
        $this->companyUser('MA');
        $c = $this->client('Martin');
        $p = $this->product('Fer', 100, 50, 120);

        $form = Livewire::test(\App\Livewire\Devis\Form::class)->assertSet('avecTva', true)->assertSee('Total TTC')
            ->set('client_id', $c->id)->set('items.0.product_id', $p->id)->assertSet('items.0.unit_price', 100.0)
            ->set('avecTva', false)->assertSet('items.0.unit_price', 120.0)->assertSee('Document sans TVA')->assertDontSee('Total TTC')
            ->set('avecTva', true)->assertSet('items.0.unit_price', 100.0)
            ->set('remise_type', 'fixed')->set('remise_value', 10)       // 10 HT = 12 for the customer
            ->set('avecTva', false)->assertSet('remise_value', 12.0)
            ->set('avecTva', true)->assertSet('remise_value', 10.0)
            ->set('remise_value', 0)->set('avecTva', false)
            ->call('save')->assertHasNoErrors();

        $devis = Devis::with('items')->sole();
        $this->assertTrue($devis->sans_tva);
        $this->assertEquals(120, $devis->total_ttc);
        $this->assertEquals(120, $devis->total_ht);
        $this->assertEquals(0, $devis->items[0]->tva_rate);

        $html = $this->html(DocumentPdf::devisData($devis));
        $this->assertStringContainsString('Total (', $html);
        foreach (['Total HT', 'Total TTC', 'TVA', ' TTC'] as $word) {
            $this->assertStringNotContainsString($word, $html);
        }

        // reopening: still without VAT, and checking the box brings the product's rate back
        Livewire::test(\App\Livewire\Devis\Form::class, ['devisId' => $devis->id])
            ->assertSet('avecTva', false)->assertSet('items.0.unit_price', 120.0)
            ->set('avecTva', true)->assertSet('items.0.unit_price', 100.0)->assertSet('items.0.tva_rate', 20.0);

        // delivery note, then invoice, then copies keep the choice
        $bl = $devis->fresh()->toBonLivraison();
        $this->assertTrue($bl->sans_tva);
        $this->assertEquals(120, $bl->total);
        $this->assertStringNotContainsString('TVA', $this->html(DocumentPdf::bonLivraisonData($bl)));

        Livewire::test(\App\Livewire\Factures\Form::class, ['blId' => $bl->id])->assertSet('avecTva', false)
            ->assertDontSee('Total TTC')->call('save')->assertHasNoErrors();
        $f = Facture::sole();
        $this->assertTrue($f->sans_tva);
        $this->assertEquals(120, $f->total_ttc);
        $this->assertStringNotContainsString('TVA', $this->html(DocumentPdf::factureData($f)));

        Livewire::withQueryParams(['devis' => $devis->id])->test(\App\Livewire\Factures\Form::class)->assertSet('avecTva', false);

        $url = Livewire::test(\App\Livewire\BonLivraisons\Index::class)->call('duplicate', $bl->id)->effects['redirect'];
        parse_str((string) parse_url($url, PHP_URL_QUERY), $q);
        Livewire::withQueryParams(['copilot' => $q['copilot']])->test(\App\Livewire\BonLivraisons\Form::class)
            ->assertSet('avecTva', false)->assertSet('items.0.unit_price', 120.0);
    }

    public function test_purchase_order_without_tva_adds_nothing(): void
    {
        $this->companyUser('MA');
        $s = Fournisseur::create(['name' => 'Acier Nord']);
        $p = $this->product('Fer', 100, 100, 150);

        Livewire::test(\App\Livewire\CommandeFournisseurs\Form::class)
            ->set('fournisseur_id', $s->id)->set('items.0.product_id', $p->id)
            ->assertSee('Total TTC')->set('avecTva', false)->assertDontSee('Total TTC')
            ->call('save')->assertHasNoErrors();

        $cf = CommandeFournisseur::sole();
        $this->assertTrue($cf->sans_tva);
        $this->assertEquals(100, $cf->total);
        $this->get(route('commande-fournisseurs.pdf', $cf->id))->assertOk();
    }

    public function test_every_company_has_the_box_and_documents_keep_tva_by_default(): void
    {
        $this->companyUser('FR');
        $c = $this->client('Martin');
        $p = $this->product('Fer', 100, 5, 12);

        foreach ([\App\Livewire\Devis\Form::class, \App\Livewire\Factures\Form::class, \App\Livewire\BonLivraisons\Form::class, \App\Livewire\CommandeFournisseurs\Form::class] as $form) {
            Livewire::test($form)->assertSee('avecTva', false)->assertSet('avecTva', true)->assertSee('Total TTC');
        }

        Livewire::test(\App\Livewire\Devis\Form::class)->assertSee('Prix U. HT')->assertSee('TVA %')
            ->set('client_id', $c->id)->set('items.0.product_id', $p->id)->set('avecTva', false)
            ->assertSet('items.0.unit_price', 12.0)->assertDontSee('Prix U. HT')->assertDontSee('TVA %')->assertDontSee('Total TTC')
            ->call('save')->assertHasNoErrors();
        $devis = Devis::sole();
        $this->assertTrue($devis->sans_tva);
        $this->assertEquals(12, $devis->total_ttc);

        // a French invoice without VAT still produces its PDF (with the electronic invoice inside)
        Livewire::withQueryParams(['devis' => $devis->id])->test(\App\Livewire\Factures\Form::class)
            ->assertSet('avecTva', false)->call('save')->assertHasNoErrors();
        $f = Facture::sole();
        $this->assertEquals(12, $f->total_ttc);
        $this->get(route('factures.pdf', $f->id))->assertOk();
    }
}
