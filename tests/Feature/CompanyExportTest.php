<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\CommandeFournisseur;
use App\Models\Devis;
use App\Models\Fournisseur;
use App\Support\CompanyExport;
use App\Support\CompanyRemoval;
use Illuminate\Foundation\Testing\RefreshDatabase;
use OpenSpout\Reader\XLSX\Reader;
use Tests\TestCase;
use ZipArchive;

class CompanyExportTest extends TestCase
{
    use RefreshDatabase;

    private function devis(string $numero, Client $client): Devis
    {
        $d = Devis::create(['client_id' => $client->id, 'numero' => $numero, 'date' => now(), 'status' => 'draft',
            'total_ht' => 20, 'tva_rate' => 20, 'total_ttc' => 24]);
        $d->items()->create(['product_id' => $this->product('P-'.$numero)->id, 'quantity' => 2, 'unit_price' => 10, 'total' => 20]);

        return $d;
    }

    private function names(string $zipPath): array
    {
        $zip = new ZipArchive();
        $zip->open($zipPath);
        $names = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $names[] = $zip->getNameIndex($i);
        }
        $zip->close();

        return $names;
    }

    /** @return array<string, list<array>> sheet name => rows */
    private function sheets(string $zipPath): array
    {
        $zip = new ZipArchive();
        $zip->open($zipPath);
        $file = tempnam(sys_get_temp_dir(), 't').'.xlsx';
        file_put_contents($file, $zip->getFromName('donnees.xlsx'));
        $zip->close();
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

    public function test_every_company_table_is_exported_or_skipped_on_purpose(): void
    {
        $known = array_merge(array_keys(CompanyExport::SHEETS), CompanyExport::SKIPPED);
        $all = array_merge(array_keys(CompanyRemoval::TABLES), CompanyRemoval::FISCAL);

        $this->assertSame([], array_values(array_diff($all, $known)));
        foreach (CompanyExport::SHEETS as $title) {
            $this->assertLessThanOrEqual(31, mb_strlen($title), $title);
        }
    }

    public function test_the_zip_holds_only_this_company_and_no_secrets(): void
    {
        $this->companyUser();
        $this->devis('DEV-AUTRE', $this->client('Client Secret Autre'));

        $user = $this->companyUser();
        $this->devis('DEV-0001', $this->client('=1+1 Client'));
        $f = Fournisseur::create(['name' => 'Fournisseur Test']);
        CommandeFournisseur::create(['fournisseur_id' => $f->id, 'numero' => 'CF-0001', 'date' => now(), 'status' => 'recue',
            'total_ht' => 10, 'tva_rate' => 20, 'total' => 12]);

        $response = $this->get(route('societe.export'))->assertOk();
        $path = $response->baseResponse->getFile()->getPathname();

        $names = $this->names($path);
        $this->assertContains('donnees.xlsx', $names);
        $this->assertContains('LISEZMOI.txt', $names);
        $this->assertContains('PDF/Devis/DEV-0001.pdf', $names);
        $this->assertContains('PDF/Bons de commande/CF-0001.pdf', $names);
        $this->assertNotContains('PDF/Devis/DEV-AUTRE.pdf', $names);

        $sheets = $this->sheets($path);
        $this->assertSame('=1+1 Client', $sheets['Clients'][1][array_search('Nom', $sheets['Clients'][0])]);
        $this->assertSame('DEV-0001', $sheets['Devis - lignes'][1][array_search('Devis', $sheets['Devis - lignes'][0])]);
        $all = json_encode($sheets);
        $this->assertStringNotContainsString('Client Secret Autre', $all);
        $this->assertStringNotContainsString($user->password, $all);
        $this->assertNotContains('Password', $sheets['Utilisateurs'][0]);

        $this->get(route('societe.edit'))->assertOk()->assertSee('Télécharger toutes mes données');
    }

    public function test_only_the_company_admin_can_download(): void
    {
        $this->companyUser('FR', [], ['role' => 'user', 'permissions' => ['clients']]);
        $this->get(route('societe.export'))->assertForbidden();

        $this->companyUser('FR', [], ['is_demo' => true]);
        $this->get(route('societe.export'))->assertForbidden();

        auth()->logout();
        $this->get(route('societe.export'))->assertRedirect(route('login'));
    }
}
