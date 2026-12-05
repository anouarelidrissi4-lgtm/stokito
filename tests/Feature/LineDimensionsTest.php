<?php

namespace Tests\Feature;

use App\Models\BonLivraison;
use App\Models\Devis;
use App\Models\Facture;
use App\Models\Societe;
use App\Support\DocumentPdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LineDimensionsTest extends TestCase
{
    use RefreshDatabase;

    private const FORMS = [\App\Livewire\Devis\Form::class, \App\Livewire\Factures\Form::class, \App\Livewire\BonLivraisons\Form::class];

    public function test_linear_and_square_metres_compute_the_quantity(): void
    {
        $this->companyUser('MA');
        $tube = $this->product('Tube', 500, 10, 24);
        $tube->update(['unit' => 'Mètre Linéaire', 'longueur' => 6]);
        $tole = $this->product('Tole', 500, 50, 120);
        $tole->update(['unit' => 'm²', 'longueur' => 3, 'largeur' => 1.25]);
        $vis = $this->product('Vis', 500, 1, 12);

        foreach (self::FORMS as $form) {
            Livewire::test($form)->set('items.0.product_id', $vis->id)->assertDontSee('items.0.nombre', false)
                ->set('items.0.product_id', $tube->id)->assertSee('items.0.longueur', false)->assertDontSee('items.0.largeur', false)
                ->assertSet('items.0.quantity', 6.0)
                ->set('items.0.nombre', 10)->assertSet('items.0.quantity', 60.0)
                ->set('items.0.longueur', 4)->assertSet('items.0.quantity', 40.0)
                ->set('items.0.quantity', 33)->assertSet('items.0.nombre', '')
                ->set('items.0.product_id', $tole->id)->assertSee('items.0.largeur', false)->assertSet('items.0.quantity', 3.75)
                ->set('items.0.nombre', 4)->assertSet('items.0.quantity', 15.0)
                ->set('items.0.product_id', $vis->id)->assertSet('items.0.nombre', '');
        }
    }

    public function test_the_detail_follows_quote_delivery_note_invoice_and_pdf(): void
    {
        $this->companyUser('MA');
        $c = $this->client('Martin');
        $p = $this->product('Tube', 500, 10, 24);
        $p->update(['unit' => 'Mètre Linéaire', 'longueur' => 6]);

        Livewire::test(\App\Livewire\Devis\Form::class)->set('client_id', $c->id)
            ->set('items.0.product_id', $p->id)->set('items.0.nombre', 10)->call('save')->assertHasNoErrors();
        $devis = Devis::with('items')->sole();
        $this->assertEquals([10, 6, 60], [$devis->items[0]->nombre, $devis->items[0]->longueur, $devis->items[0]->quantity]);
        Livewire::test(\App\Livewire\Devis\Form::class, ['devisId' => $devis->id])->assertSet('items.0.nombre', 10.0)->assertSet('items.0.longueur', 6.0);

        $bl = $devis->toBonLivraison();
        $this->assertEquals(10, $bl->items()->sole()->nombre);
        Livewire::test(\App\Livewire\Factures\Form::class, ['blId' => $bl->id])->assertSet('items.0.nombre', 10.0)->call('save')->assertHasNoErrors();
        $facture = Facture::with('items')->sole();
        $this->assertEquals(10, $facture->items[0]->nombre);
        Livewire::test(\App\Livewire\BonLivraisons\Form::class, ['bonLivraisonId' => $bl->id])->assertSet('items.0.nombre', 10.0)
            ->call('save')->assertHasNoErrors();
        $this->assertEquals(10, BonLivraison::sole()->items()->sole()->nombre);

        foreach ([DocumentPdf::devisData($devis), DocumentPdf::factureData($facture), DocumentPdf::bonLivraisonData($bl->fresh())] as $data) {
            $this->assertStringContainsString('10 × 6 m', view('pdf.document', ['societe' => Societe::current()] + $data)->render());
        }

        $url = Livewire::test(\App\Livewire\BonLivraisons\Index::class)->call('duplicate', $bl->id)->effects['redirect'];
        parse_str((string) parse_url($url, PHP_URL_QUERY), $q);
        Livewire::withQueryParams(['copilot' => $q['copilot']])->test(\App\Livewire\BonLivraisons\Form::class)->assertSet('items.0.nombre', 10.0);
    }

    public function test_delivery_note_counts_pieces_in_quantity_with_a_length_column(): void
    {
        $this->companyUser('MA');
        $tube = $this->product('TUBE', 500);
        $tube->update(['unit' => 'Mètre Linéaire', 'longueur' => null]);

        $c = Livewire::test(\App\Livewire\BonLivraisons\Form::class)->assertSee('Longueur (m)')
            ->set('items.0.product_id', $tube->id)
            ->assertSee('items.0.longueur', false)->assertDontSee('items.0.nombre', false)->assertSee('items.0.quantity', false);

        // 5 typed in « Quantité », then the length: 5 pieces of 6 m
        $c->set('items.0.quantity', 5)->set('items.0.longueur', 6)->assertSet('items.0.nombre', 5.0)->assertSet('items.0.quantity', 30.0)
            ->assertSee('items.0.nombre', false)->assertSee('= 30 m');
        $c->set('items.0.nombre', 4)->assertSet('items.0.quantity', 24.0);
        // emptied: no silent old total; length removed: the figure stays in « Quantité »
        $c->set('items.0.nombre', '')->assertSet('items.0.quantity', 0)->set('items.0.nombre', 3)->assertSet('items.0.quantity', 18.0);
        $c->set('items.0.longueur', '')->assertSet('items.0.quantity', 3.0)->assertSet('items.0.nombre', '');
    }

    public function test_every_document_has_a_length_column_and_no_pieces_field(): void
    {
        $this->companyUser('MA');
        $tube = $this->product('TUBE2', 500);
        $tube->update(['unit' => 'Mètre Linéaire', 'longueur' => 6]);

        foreach ([...self::FORMS, \App\Livewire\CommandeFournisseurs\Form::class, \App\Livewire\FacturesAchat\Form::class] as $form) {
            $c = Livewire::test($form)->assertSee('Longueur (m)')->set('items.0.product_id', $tube->id)
                ->assertSee('items.0.longueur', false)->assertSee('= 6 m')->assertDontSee('>Nombre', false);
            $c->set('items.0.nombre', 4)->assertSet('items.0.quantity', 24.0)->assertSee('= 24 m');
        }
    }

    public function test_product_sheet_keeps_length_and_width(): void
    {
        $this->companyUser('MA');
        $p = $this->product('Tole', 5, 50, 120);

        Livewire::test(\App\Livewire\Products\Index::class)->call('edit', $p->id)
            ->set('longueur', 3)->set('largeur', 1.25)->call('save')->assertHasNoErrors();

        $this->assertEquals([3, 1.25], [$p->fresh()->longueur, $p->fresh()->largeur]);
    }
}
