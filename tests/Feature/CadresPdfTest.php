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
        $this->companyUser('MA', ['name' => 'Société Yordis', 'address' => 'Parc Mohammedia', 'city' => 'Mohammedia', 'ice' => '004019863000006',
            'phone' => '0675066656', 'phone2' => '0662417988', 'pdf_layout' => $layout]);
        if (($logo = getenv('PREVIEW_LOGO')) && is_file($logo)) {
            Storage::disk('public')->put('logos/yordis.png', file_get_contents($logo));
            Societe::current()->update(['logo_path' => 'logos/yordis.png']);
        }
    }

    private function bl(): BonLivraison
    {
        $client = $this->client('Khalfaoui Abdelhaq');
        $client->forceFill(['address' => 'Casablanca Derb Omar MAROC', 'phone' => '0661352941', 'ice' => '004019863000006', 'code' => '34210150'])->save();
        $bl = BonLivraison::create(['numero' => '0000289', 'client_id' => $client->id, 'date' => '2026-12-23', 'status' => 'draft', 'total' => 45036.5, 'total_ht' => 37530.42, 'tva_rate' => 20, 'show_prices' => true]);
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
        foreach (['Magasinier', 'Livreur', 'Net à payer', 'Bon livraison N°', '0000289', 'Khalfaoui Abdelhaq', 'Code Client', '34210150'] as $t) {
            $this->assertStringContainsString($t, $html);
        }
        $this->assertStringNotContainsString('class="topbar"', $html);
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

    public function test_classic_layout_is_untouched(): void
    {
        $this->setup_yordis(null);
        $html = view('pdf.document', ['societe' => Societe::current()] + DocumentPdf::bonLivraisonData($this->bl()))->render();
        $this->assertStringContainsString('class="topbar"', $html);
        $this->assertStringNotContainsString('Net à payer', $html);
    }

    public function test_invoices_keep_the_classic_layout_even_with_cadres(): void
    {
        $this->setup_yordis('cadres');
        $this->assertTrue(Societe::current()->usesCadres('Bon de Livraison'));
        $this->assertTrue(Societe::current()->usesCadres('Bon de commande'));
        $this->assertFalse(Societe::current()->usesCadres('Facture'));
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
}
