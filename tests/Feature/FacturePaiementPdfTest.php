<?php

namespace Tests\Feature;

use App\Models\Facture;
use App\Models\ReglementClient;
use App\Models\Societe;
use App\Support\DocumentPdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FacturePaiementPdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_invoice_pdf_shows_rib_and_the_cheque_number(): void
    {
        $this->companyUser('MA');
        Societe::current()->update(['rib' => '181347212118651033000185 BP JORF EL MELHA']);
        Societe::flushCurrent();
        $c = $this->client('Boudali');
        $f = Facture::create(['client_id' => $c->id, 'numero' => 'FC-0322', 'date' => now(), 'tva_rate' => 20, 'status' => 'payee', 'remise_type' => 'percent', 'remise_value' => 0, 'total_ht' => 10583.33, 'total_ttc' => 12700, 'montant_paye' => 12700]);
        ReglementClient::create(['client_id' => $c->id, 'facture_id' => $f->id, 'montant' => 12700, 'date' => now(), 'mode' => 'cheque', 'numero_cheque' => '1133509']);

        $d = DocumentPdf::factureData($f->fresh());
        $this->assertSame(['CHÈQUE N° 1133509'], $d['paiements']);
        $html = view('pdf.document', ['societe' => Societe::current()] + $d)->render();
        $this->assertStringContainsString('C.B.N° : 181347212118651033000185', $html);
        $this->assertStringContainsString('CHÈQUE N° 1133509', $html);
    }

    public function test_invoice_pdf_hides_a_zero_remise(): void
    {
        $this->companyUser('MA');
        $c = $this->client('Boudali');
        $f = Facture::create(['client_id' => $c->id, 'numero' => 'FC-0323', 'date' => now(), 'tva_rate' => 20, 'status' => 'brouillon', 'remise_type' => 'percent', 'remise_value' => 0, 'total_ht' => 1000, 'total_ttc' => 1200]);

        $d = DocumentPdf::factureData($f->fresh());
        $html = view('pdf.document', ['societe' => Societe::current()] + $d)->render();
        $this->assertStringNotContainsString('>Remise<', $html);
        $this->assertStringNotContainsString('Total brut HT', $html);
        $this->assertStringContainsString('>Total TVA<', $html);
    }
}
