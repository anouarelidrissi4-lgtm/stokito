<?php

namespace Tests\Feature;

use App\Livewire\Societe\Edit as SocieteEdit;
use App\Models\Client;
use App\Models\Depense;
use App\Models\Devis;
use App\Models\Facture;
use App\Support\CompanyExport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use OpenSpout\Reader\XLSX\Reader;
use Tests\TestCase;
use ZipArchive;

/** « Télécharger toutes mes données » with an optional period (2026-12-21); without a period nothing changes. */
class CompanyExportPeriodTest extends TestCase
{
    use RefreshDatabase;

    private function devis(string $numero, Client $client, string $date): Devis
    {
        $d = Devis::create(['client_id' => $client->id, 'numero' => $numero, 'date' => $date, 'status' => 'draft',
            'total_ht' => 20, 'tva_rate' => 20, 'total_ttc' => 24]);
        $d->items()->create(['product_id' => $this->product('Art'.substr(md5($numero), 0, 6))->id, 'quantity' => 2, 'unit_price' => 10, 'total' => 20]);

        return $d;
    }

    private function zipOf($response): ZipArchive
    {
        $zip = new ZipArchive();
        $zip->open($response->baseResponse->getFile()->getPathname());

        return $zip;
    }

    private function names(ZipArchive $zip): array
    {
        $n = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $n[] = $zip->getNameIndex($i);
        }

        return $n;
    }

    /** @return array<string, list<array>> */
    private function sheets(ZipArchive $zip): array
    {
        $file = tempnam(sys_get_temp_dir(), 't').'.xlsx';
        file_put_contents($file, $zip->getFromName('donnees.xlsx'));
        $reader = new Reader();
        $reader->open($file);
        $out = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $out[$sheet->getName()][] = $row->toArray();
            }
        }
        $reader->close();

        return $out;
    }

    public function test_range_keeps_real_dates_in_order(): void
    {
        $this->assertSame([], CompanyExport::range(null, ''));
        $this->assertSame([], CompanyExport::range('abc', '2026-13-45'));
        $this->assertSame(['du' => '2026-01-01'], CompanyExport::range('2026-01-01', 'nope'));
        $this->assertSame(['du' => '2026-01-01', 'au' => '2026-02-01'], CompanyExport::range('2026-02-01', '2026-01-01'));
    }

    public function test_a_period_keeps_only_the_documents_of_those_dates_but_all_the_lists(): void
    {
        $this->companyUser();
        $client = $this->client('Client Ancien');
        $this->devis('DEV-OLD', $client, '2025-03-10');
        $this->devis('DEV-IN', $client, '2026-12-05');
        $this->devis('DEV-LATE', $client, '2027-02-01');
        Depense::create(['libelle' => 'Loyer ancien', 'categorie' => 'loyer', 'montant_ttc' => 100, 'montant_tva' => 0, 'date' => '2025-03-01', 'mode_paiement' => 'especes']);
        Depense::create(['libelle' => 'Loyer decembre', 'categorie' => 'loyer', 'montant_ttc' => 100, 'montant_tva' => 0, 'date' => '2026-12-01', 'mode_paiement' => 'especes']);

        $r = $this->get(route('societe.export', ['du' => '2026-12-01', 'au' => '2026-12-31']))->assertOk();
        $this->assertStringContainsString('-du-2026-12-01-au-2026-12-31', (string) $r->headers->get('content-disposition'));
        $zip = $this->zipOf($r);
        $names = $this->names($zip);
        $sheets = $this->sheets($zip);

        $this->assertContains('PDF/Devis/DEV-IN.pdf', $names);
        $this->assertNotContains('PDF/Devis/DEV-OLD.pdf', $names);
        $this->assertNotContains('PDF/Devis/DEV-LATE.pdf', $names);
        $json = json_encode($sheets, JSON_UNESCAPED_UNICODE);
        $this->assertStringContainsString('DEV-IN', $json);
        $this->assertStringNotContainsString('DEV-OLD', $json);
        $this->assertStringNotContainsString('DEV-LATE', $json);
        $this->assertStringContainsString('Loyer decembre', $json);
        $this->assertStringNotContainsString('Loyer ancien', $json);
        // reference lists stay complete; the lines follow their document
        $this->assertStringContainsString('Client Ancien', $json);
        $this->assertCount(2, $sheets['Devis - lignes'] ?? [1, 2]);   // header + the one line of DEV-IN
        $this->assertStringContainsString('Période : du 01/12/2026 au 31/12/2026', $zip->getFromName('LISEZMOI.txt'));
    }

    public function test_the_name_behind_a_link_is_kept_when_the_target_is_outside_the_period(): void
    {
        $this->companyUser();
        $client = $this->client('Client X');
        $old = $this->devis('DEV-OLD', $client, '2025-03-10');
        Facture::create(['client_id' => $client->id, 'devis_id' => $old->id, 'numero' => 'F-IN', 'date' => '2026-12-10', 'status' => 'envoyee',
            'total_ht' => 20, 'tva_rate' => 20, 'total_ttc' => 24]);

        $sheets = $this->sheets($this->zipOf($this->get(route('societe.export', ['du' => '2026-12-01']))->assertOk()));

        $head = $sheets['Factures'][0];
        $this->assertSame('DEV-OLD', $sheets['Factures'][1][array_search('Devis', $head)]);
        $this->assertArrayNotHasKey('Devis', $sheets);
    }

    public function test_without_a_period_everything_is_exported_and_bad_dates_are_ignored(): void
    {
        $this->companyUser();
        $client = $this->client('Client Y');
        $this->devis('DEV-OLD', $client, '2025-03-10');
        $this->devis('DEV-IN', $client, '2026-12-05');

        foreach ([[], ['du' => 'pas-une-date', 'au' => '2026-99-99']] as $query) {
            $zip = $this->zipOf($this->get(route('societe.export', $query))->assertOk());
            $names = $this->names($zip);
            $this->assertContains('PDF/Devis/DEV-OLD.pdf', $names);
            $this->assertContains('PDF/Devis/DEV-IN.pdf', $names);
            $this->assertStringNotContainsString('Période', $zip->getFromName('LISEZMOI.txt'));
        }
    }

    public function test_ma_societe_offers_the_period_and_keeps_the_download_everything_button(): void
    {
        $this->companyUser();

        Livewire::test(SocieteEdit::class)
            ->assertSee('Télécharger toutes mes données')->assertSee('Ou seulement une période')->assertSee('Choisissez au moins une date')
            ->call('exportPreset', 'annee')
            ->assertSet('export_from', now()->startOfYear()->toDateString())->assertSet('export_to', now()->endOfYear()->toDateString())
            ->assertDontSee('Choisissez au moins une date')->assertSee('Télécharger du 01/01/'.now()->year)
            ->call('exportPreset', 'aucune')->assertSet('export_from', '')->assertSet('export_to', '');
    }
}
