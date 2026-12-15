<?php

namespace Tests\Feature;

use App\Models\Facture;
use App\Models\Societe;
use App\Support\DocumentPdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecapTvaPdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_invoice_pdf_prints_three_totals_and_the_vat_recap_table(): void
    {
        $this->companyUser('MA');
        $c = $this->client('Boudali');
        $f = Facture::create(['client_id' => $c->id, 'numero' => 'FC-0400', 'date' => now(), 'tva_rate' => 20, 'status' => 'payee', 'remise_type' => 'percent', 'remise_value' => 0, 'total_ht' => 8333.33, 'total_ttc' => 10000, 'montant_paye' => 10000]);
        $f->items()->create(['designation' => 'Rond à béton 12', 'quantity' => 100, 'unit_price' => 83.3333, 'tva_rate' => 20, 'total' => 8333.33]);

        $d = DocumentPdf::factureData($f->fresh());
        $html = view('pdf.document', ['societe' => Societe::current()] + $d)->render();
        $this->assertStringContainsString('>Total HT<', $html);
        $this->assertStringContainsString('>Total TVA<', $html);
        $this->assertStringContainsString('Total TTC', $html);
        $this->assertStringNotContainsString('Total brut HT', $html);
        $this->assertStringNotContainsString('>Remise<', $html);
        $this->assertStringNotContainsString('(MAD)', $html);   // « Total TTC » without the currency, owner 2026-12-15
        $this->assertStringContainsString('data-sp="visas"', $html);   // Observations / Visa Client / Visa société
        $this->assertStringContainsString('>Observations<', $html);
        $this->assertStringContainsString('>Visa Client<', $html);
        $this->assertStringNotContainsString('Cachet et signature', $html);
        $this->assertStringContainsString('data-sp="recap-tva"', $html);
        $this->assertStringContainsString('Base TVA (HT)', $html);
        $this->assertStringContainsString('data-sp="totaux"', $html);
        $this->assertStringNotContainsString('<th>Total TTC</th>', $html);   // the recap has three columns, the totals sit beside it
        $this->assertStringContainsString(\App\Support\Fmt::money(1666.67), $html);

        if ($out = getenv('SAMPLE_PDF')) {
            file_put_contents($out, DocumentPdf::facture($f->fresh())->output());
        }
    }

    public function test_sans_tva_invoice_has_no_vat_recap(): void
    {
        $this->companyUser('MA');
        $c = $this->client('Boudali');
        $f = Facture::create(['client_id' => $c->id, 'numero' => 'FC-0401', 'date' => now(), 'tva_rate' => 0, 'sans_tva' => true, 'status' => 'brouillon', 'remise_type' => 'percent', 'remise_value' => 0, 'total_ht' => 100, 'total_ttc' => 100]);
        $d = DocumentPdf::factureData($f->fresh());
        $html = view('pdf.document', ['societe' => Societe::current()] + $d)->render();
        $this->assertStringNotContainsString('data-sp="recap-tva"', $html);
    }
}
