<?php

namespace Tests\Feature;

use App\Models\BonLivraison;
use App\Models\CommandeFournisseur;
use App\Models\Fournisseur;
use App\Models\Societe;
use App\Support\DocumentPdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** « À encadrés » PDF model for the delivery note and the purchase order (2026-12-24, Yordis). */
class CadresPdfTest extends TestCase
{
    use RefreshDatabase;

    private function setup_yordis(?string $layout): void
    {
        $this->companyUser('MA', ['name' => 'Société Yordis', 'address' => 'Parc Mohammedia', 'city' => 'Mohammedia', 'ice' => '004019863000006', 'identifiant_fiscal' => '34210150',
            'phone' => '0675066656', 'phone2' => '0662417988', 'pdf_layout' => $layout]);
        if (($logo = getenv('PREVIEW_LOGO')) && is_file($logo)) {
            Storage::disk('public')->put('logos/yordis.png', file_get_contents($logo));
            Societe::current()->update(['logo_path' => 'logos/yordis.png']);
        }
        if (($cachet = getenv('PREVIEW_CACHET')) && is_file($cachet)) {
            Storage::disk('public')->put('logos/yordis-cachet.png', file_get_contents($cachet));
            Societe::current()->update(['cachet_path' => 'logos/yordis-cachet.png']);
        }
    }

    private function bl(): BonLivraison
    {
        $client = $this->client('Khalfaoui Abdelhaq');
        $client->forceFill(['address' => 'Casablanca Derb Omar MAROC', 'phone' => '0661352941'])->save();
        $bl = BonLivraison::create(['numero' => '0000289', 'client_id' => $client->id, 'date' => '2026-12-23', 'status' => 'draft', 'total' => 45036.5, 'total_ht' => 45036.5, 'tva_rate' => 0, 'sans_tva' => true, 'show_prices' => true]);
        foreach ([['Ayo Couscous Moyen 1kg', 50, 120.5], ['اسقمري زيت', 64, 80], ['TABLIT', 30, 99.9]] as [$n, $q, $p]) {
            $pr = $this->product('P'.uniqid(), 100, 5, $p);
            $pr->update(['name' => $n]);
            $bl->items()->create(['product_id' => $pr->id, 'quantity' => $q, 'unit_price' => $p, 'total' => $q * $p]);
        }

        return $bl;
    }

    private function save(string $name, $pdf): void
    {
        if ($dir = getenv('PREVIEW_DIR')) {
            @mkdir($dir, 0777, true);
            file_put_contents($dir.'/'.$name, $pdf->output());
        }
    }

    public function test_delivery_note_with_cadres_layout(): void
    {
        $this->setup_yordis('cadres');
        $bl = $this->bl();
        $html = view('pdf.document', ['societe' => Societe::current()] + DocumentPdf::bonLivraisonData($bl))->render();
        foreach (['Magasinier', 'Livreur', 'Net à payer', 'BON LIVRAISON N°', '0000289', 'Khalfaoui Abdelhaq', 'Code Client', '34210150', 'Qté. Carton', 'Qté. Pcs', 'Remise %', 'PU. TTC'] as $t) {
            $this->assertStringContainsString($t, $html);
        }
        $this->assertStringNotContainsString('class="topbar"', $html);
        $this->assertStringContainsString('45036.50 DH', $html);   // their format: no space in thousands, dot decimals
        $pdf = DocumentPdf::bonLivraison($bl);
        $this->assertStringContainsString('%PDF', $pdf->output());
        $this->save('bl.pdf', $pdf);
        $this->save('bl-sans-prix.pdf', DocumentPdf::bonLivraison($bl, true));
        $this->save('bls.pdf', DocumentPdf::bonLivraisons([$bl, $bl]));
    }

    public function test_purchase_order_is_called_bon_d_achat(): void
    {
        $this->setup_yordis('cadres');
        $f = Fournisseur::create(['name' => 'Reda Eluj Societe AWDIS', 'address' => 'CASABLANCA MAROC', 'phone' => '0662820201']);
        $cmd = CommandeFournisseur::create(['fournisseur_id' => $f->id, 'numero' => '0000441', 'date' => '2026-12-22', 'status' => 'draft', 'tva_rate' => 20, 'total_ht' => 1000, 'total' => 1200]);
        $pr = $this->product('CC1', 10, 5, 12);
        $pr->update(['name' => 'Ayo Couscous Fin 1kg']);
        $cmd->items()->create(['product_id' => $pr->id, 'quantity' => 5000, 'unit_price' => 0.2, 'total' => 1000]);
        $pdf = DocumentPdf::commandeFournisseur($cmd);
        $html = view('pdf.document', ['societe' => Societe::current(), 'title' => 'Bon de commande'] + ['numero' => '0000441', 'date' => '22/12/2026', 'partyLabel' => 'Fournisseur', 'party' => $f,
            'items' => collect([['name' => 'x', 'unit' => '', 'quantity' => 1, 'unit_price' => 1, 'total' => 1]]), 'showPrices' => true, 'totals' => ['ht' => 1, 'ttc' => 1.2]])->render();
        $this->assertStringContainsString('Bon d’Achat', $html);
        $this->assertStringContainsString('%PDF', $pdf->output());
        $this->save('ba.pdf', $pdf);
    }

    public function test_supplier_delivery_note_uses_the_purchase_model_too(): void
    {
        $this->setup_yordis('cadres');
        $f = Fournisseur::create(['name' => 'Mhrach Abdelghani', 'phone' => '0661616161']);
        $bl = CommandeFournisseur::create(['fournisseur_id' => $f->id, 'numero' => 'BLF-00001', 'est_bl' => true, 'date' => '2026-12-29', 'status' => 'received', 'sans_tva' => true, 'total_ht' => 29162, 'total' => 29162]);
        foreach ([['Nutabella 900g', 150, 94.08], ['Tone pablo zit 80g', 140, 107.5]] as $n => [$nom, $q, $p]) {
            $pr = $this->product('BLF-'.$n, 10, 5, $p);
            $pr->update(['name' => $nom]);
            $bl->items()->create(['product_id' => $pr->id, 'quantity' => $q, 'unit_price' => $p, 'total' => $q * $p]);
        }
        $html = null;
        \Illuminate\Support\Facades\View::composer('pdf._cadres', function ($v) use (&$html) {
            $html = $v->getData()['title'];
        });

        $pdf = $this->get(route('commande-fournisseurs.pdf', $bl->id))->assertOk()->getContent();

        $this->assertSame('Bon de livraison fournisseur', $html);
        // A5: both framed documents stay on one sheet, stamp and totals included
        $a5 = $this->get(route('commande-fournisseurs.pdf', [$bl->id, 'format' => 'a5']))->assertOk()->getContent();
        $vente = $this->get(route('bon-livraisons.pdf', [$this->bl()->id, 'format' => 'a5']))->assertOk()->getContent();
        $this->assertSame(1, preg_match_all('#/Type /Page\b#', $a5));
        $this->assertSame(1, preg_match_all('#/Type /Page\b#', $vente));
        if ($dir = getenv('PREVIEW_DIR')) {
            file_put_contents($dir.'/blf.pdf', $pdf);
            file_put_contents($dir.'/blf-a5.pdf', $a5);
            file_put_contents($dir.'/bl-a5.pdf', $vente);
        }
    }

    public function test_classic_layout_is_untouched(): void
    {
        $this->setup_yordis(null);
        $html = view('pdf.document', ['societe' => Societe::current()] + DocumentPdf::bonLivraisonData($this->bl()))->render();
        $this->assertStringContainsString('class="topbar"', $html);
        $this->assertStringNotContainsString('Net à payer', $html);
    }

    public function test_invoice_uses_cadres_but_quote_and_credit_note_stay_classic(): void
    {
        $this->setup_yordis('cadres');
        $this->assertTrue(Societe::current()->usesCadres('Bon de Livraison'));
        $this->assertTrue(Societe::current()->usesCadres('Bon de commande'));
        $this->assertTrue(Societe::current()->usesCadres('Facture'));
        $this->assertFalse(Societe::current()->usesCadres('Devis'));
        $this->assertFalse(Societe::current()->usesCadres('Avoir'));
    }

    public function test_invoice_in_cadres_layout(): void
    {
        $this->setup_yordis('cadres');
        $client = $this->client('BONA HASSAN');
        $client->forceFill(['address' => 'SIDI MOMEN CASA', 'phone' => '0665855218'])->save();
        $f = \App\Models\Facture::create(['numero' => 'FAC-00003', 'client_id' => $client->id, 'date' => '2026-12-25', 'due_date' => '2027-01-24', 'status' => 'brouillon', 'total_ht' => 75, 'total_ttc' => 90, 'tva_rate' => 20, 'montant_paye' => 0]);
        $pr = $this->product('P-00001', 100, 5, 7.5);
        $pr->update(['name' => 'COUSCOUS AYO 1KG FAN']);
        $f->items()->create(['product_id' => $pr->id, 'quantity' => 10, 'unit_price' => 7.5, 'total' => 75]);
        $html = view('pdf.document', ['societe' => Societe::current()] + DocumentPdf::factureData($f))->render();
        foreach (['FACTURE N° :', '0000003', 'Total HT', 'Net à payer', 'Arrêtée la présente facture', 'Quatre-vingt-dix', 'Visa client', 'Échéance'] as $t) {
            $this->assertStringContainsString($t, $html);
        }
        $this->assertStringNotContainsString('class="topbar"', $html);
        $pdf = DocumentPdf::facture($f);
        $this->assertStringContainsString('%PDF', $pdf->output());
        $this->save('facture.pdf', $pdf);
    }

    public function test_choice_is_saved_from_ma_societe(): void
    {
        $this->companyUser('MA');
        Livewire::test(\App\Livewire\Societe\Edit::class)->set('pdf_layout', 'cadres')->call('save')->assertHasNoErrors();
        $this->assertSame('cadres', Societe::current()->fresh()->pdf_layout);
        Livewire::test(\App\Livewire\Societe\Edit::class)->set('pdf_layout', '')->call('save')->assertHasNoErrors();
        $this->assertNull(Societe::current()->fresh()->pdf_layout);
    }

    public function test_arabic_labels_exist(): void
    {
        $this->assertNotNull(\App\Support\ArabicUi::lookup('Modèle des bons'));
        $this->assertNotNull(\App\Support\ArabicUi::lookup('Classique'));
    }

    public function test_stamp_is_printed_in_the_magasinier_box_when_the_company_has_one(): void
    {
        $this->setup_yordis('cadres');
        $bl = $this->bl();
        Societe::current()->update(['cachet_path' => null]);
        $without = view('pdf.document', ['societe' => Societe::current()] + DocumentPdf::bonLivraisonData($bl))->render();
        Storage::disk('public')->put('logos/c.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=='));
        Societe::current()->update(['cachet_path' => 'logos/c.png']);
        $with = view('pdf.document', ['societe' => Societe::current()->fresh()] + DocumentPdf::bonLivraisonData($bl))->render();
        $this->assertGreaterThan(strlen($without) + 100, strlen($with));
        $this->assertStringContainsString('data:image/png;base64', $with);
    }

    public function test_numbers_are_shown_on_seven_digits_without_prefix(): void
    {
        $this->setup_yordis('cadres');
        $bl = $this->bl();
        $bl->update(['numero' => 'BL-00012']);
        $html = view('pdf.document', ['societe' => Societe::current()] + DocumentPdf::bonLivraisonData($bl->fresh()))->render();
        $this->assertStringContainsString('0000012', $html);
    }
}
