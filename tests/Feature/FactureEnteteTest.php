<?php

namespace Tests\Feature;

use App\Models\Facture;
use App\Models\Societe;
use App\Support\DocumentPdf;
use App\Support\FactureEntete;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Facture on the company's own letterhead (Yordis, 2026-12-27). */
class FactureEnteteTest extends TestCase
{
    use RefreshDatabase;

    private function societe(bool $fond = true): void
    {
        $this->companyUser('MA', ['name' => 'Société Yordis', 'pdf_layout' => 'cadres']);
        if ($fond) {
            $png = ($f = getenv('PREVIEW_FOND')) && is_file($f) ? file_get_contents($f)
                : base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8/5+hHgAHggJ/PchI7wAAAABJRU5ErkJggg==');
            Storage::disk('public')->put('logos/fond-test.png', $png);
            Societe::current()->forceFill(['facture_fond_path' => 'logos/fond-test.png'])->save();
        }
    }

    private function facture(array $lignes, int $numero = 1): Facture
    {
        $client = $this->client('Naturajungle');
        $client->forceFill(['address' => 'Mohamadia', 'phone' => '0661409453', 'ice' => '003480561000005'])->save();
        $ht = array_sum(array_map(fn ($l) => $l[1] * $l[2], $lignes));
        $f = Facture::create(['numero' => 'FAC-'.str_pad($numero, 5, '0', STR_PAD_LEFT), 'client_id' => $client->id, 'date' => '2026-12-08', 'status' => 'draft',
            'tva_rate' => 20, 'total_ht' => $ht, 'total_ttc' => $ht * 1.2]);
        foreach ($lignes as [$nom, $q, $p]) {
            $pr = $this->product('P'.uniqid(), 100, 5, $p);
            $pr->update(['name' => $nom]);
            $f->items()->create(['product_id' => $pr->id, 'quantity' => $q, 'unit_price' => $p, 'total' => $q * $p, 'tva_rate' => 20]);
        }

        return $f->fresh();
    }

    private function save(string $name, $pdf): void
    {
        if ($dir = getenv('PREVIEW_DIR')) {
            @mkdir($dir, 0777, true);
            file_put_contents($dir.'/'.$name, $pdf->output());
        }
    }

    private function pagesPdf($pdf): int
    {
        return preg_match_all('#/Type\s*/Page[^s]#', $pdf->output());
    }

    public function test_the_figures_of_the_model(): void
    {
        $this->societe();
        $f = $this->facture([['THON MEGA 1700G', 30, 94]]);
        $d = FactureEntete::data($f, Societe::current());
        $this->assertSame('00001/2026', $d['numero']);
        $this->assertSame('08/12/2026', $d['date']);
        $this->assertSame(['nom' => 'NATURAJUNGLE', 'adresse' => 'MOHAMADIA', 'tel' => '0661409453', 'ice' => '003480561000005'], $d['client']);
        $this->assertSame([['TOTAL HT', '2820,00'], ['TAUX TV 20 %', '564,00'], ['TOTALE TTC', '3384,00']], $d['totaux']);
        $this->assertSame('trois mille trois cent quatre-vingt-quatre dirhams', $d['lettres']);
        $this->assertSame(['desc' => 'THON MEGA 1700G', 'qte' => '30', 'pu' => '94,00', 'total' => '2 820,00'], $d['pages'][0]['lignes'][0]);
        $this->assertCount(7, $d['pages'][0]['lignes']);
        $pdf = DocumentPdf::facture($f);
        $this->assertStringContainsString('%PDF', $pdf->output());
        $this->assertSame(1, $this->pagesPdf($pdf));
        $this->save('facture-modele.pdf', $pdf);
    }

    public function test_long_invoices_continue_on_other_pages(): void
    {
        foreach ([1 => [7], 9 => [9], 10 => [9, 7], 20 => [14, 7], 30 => [14, 14, 7]] as $n => $attendu) {
            $pages = FactureEntete::pages(array_fill(0, $n, ['x']));
            $this->assertSame($attendu, array_map(fn ($p) => count($p['lignes']), $pages), "$n lines");
            $this->assertSame($n, count(array_filter(array_merge(...array_column($pages, 'lignes')))));
        }
        $this->societe();
        $noms = ['اسقمري زيت', 'Nutella pâte à tartiner 900 g carton', 'Lait'];
        $f = $this->facture(array_map(fn ($i) => [$noms[$i % 3], $i + 1, 10.5], range(0, 19)), 2);
        $pdf = DocumentPdf::facture($f);
        $this->assertSame(2, $this->pagesPdf($pdf));
        $this->save('facture-20.pdf', $pdf);
        $deux = DocumentPdf::many('facture', [$f, $f]);
        $this->assertSame(4, $this->pagesPdf($deux));
    }

    public function test_the_company_stamp_is_printed(): void
    {
        $this->societe();
        $sans = strlen(DocumentPdf::facture($this->facture([['TABLIT', 2, 50]]))->output());
        $png = ($f = getenv('PREVIEW_CACHET')) && is_file($f) ? file_get_contents($f)
            : base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        Storage::disk('public')->put('logos/cachet-test.png', $png);
        Societe::current()->forceFill(['cachet_path' => 'logos/cachet-test.png'])->save();
        foreach ([1, 8, 9] as $n) {
            $pdf = DocumentPdf::facture($this->facture(array_fill(0, $n, ['Nutabella 900g', 50, 83.33]), 10 + $n));
            $this->assertSame(1, $this->pagesPdf($pdf), "$n lines");
            $this->assertGreaterThan($sans, strlen($pdf->output()));
            $this->save("cachet-$n.pdf", $pdf);
        }
    }

    public function test_the_stamp_sits_in_the_totals_and_the_invoice_can_have_its_own(): void
    {
        $this->societe();
        $bl = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $fa = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8/5+hHgAHggJ/PchI7wAAAABJRU5ErkJggg==');
        Storage::disk('public')->put('logos/cachet-bl.png', $bl);
        Societe::current()->forceFill(['cachet_path' => 'logos/cachet-bl.png'])->save();
        $this->assertSame(Societe::current()->cachetDataUri(), FactureEntete::cachet(Societe::current()));

        Storage::disk('public')->put('logos/cachet-fa.png', $fa);
        Societe::current()->forceFill(['facture_cachet_path' => 'logos/cachet-fa.png'])->save();
        $this->assertSame('data:image/png;base64,'.base64_encode($fa), FactureEntete::cachet(Societe::current()));
        $this->assertSame('data:image/png;base64,'.base64_encode($bl), Societe::current()->cachetDataUri());

        // the top of the stamp is just under the last line: 7 rows for a short invoice, 9 for a full one
        foreach ([1 => '482', 9 => '545'] as $n => $top) {
            $f = $this->facture(array_fill(0, $n, ['TABLIT', 2, 50]), 40 + $n);
            $html = view('pdf.facture_entete', FactureEntete::vue([$f], Societe::current()))->render();
            $this->assertStringContainsString('left:121.75pt; top:'.$top.'pt; width:91.5pt; height:91.5pt;', $html);
        }
    }

    public function test_without_a_letterhead_nothing_changes_and_delivery_notes_keep_their_model(): void
    {
        $this->societe(false);
        $this->assertFalse(FactureEntete::enabled());
        $f = $this->facture([['TABLIT', 2, 50]]);
        $html = view('pdf.document', ['societe' => Societe::current()] + DocumentPdf::factureData($f))->render();
        $this->assertStringContainsString('Cachet et signature', $html);
        $this->assertStringContainsString('%PDF', DocumentPdf::facture($f)->output());
    }
}
