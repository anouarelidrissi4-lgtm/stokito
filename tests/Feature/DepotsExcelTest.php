<?php

namespace Tests\Feature;

use App\Livewire\Products\Index;
use App\Models\Product;
use App\Models\Societe;
use App\Support\ProductSheet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

/** Dépôt column in the products Excel export / import (2026-12-22). */
class DepotsExcelTest extends TestCase
{
    use RefreshDatabase;

    private function mk(string $ref, ?string $depot = null): Product
    {
        return Product::create(['reference' => $ref, 'name' => 'Produit '.$ref, 'unit' => 'Unité', 'purchase_price' => 1, 'sale_price' => 2, 'stock_qty' => 3, 'depot' => $depot]);
    }

    private function xlsx(array $rows): UploadedFile
    {
        $tmp = tempnam(sys_get_temp_dir(), 't').'.xlsx';
        $w = new \OpenSpout\Writer\XLSX\Writer();
        $w->openToFile($tmp);
        foreach ($rows as $r) {
            $w->addRow(\OpenSpout\Common\Entity\Row::fromValues($r));
        }
        $w->close();

        return UploadedFile::fake()->createWithContent('produits.xlsx', file_get_contents($tmp));
    }

    public function test_export_has_the_depot_column_only_when_depots_are_used(): void
    {
        $this->companyUser();
        $this->mk('A-1', 'Dépôt 1');
        $path = ProductSheet::export(Product::with(['category', 'brand', 'fournisseur'])->get(), true);
        $this->assertArrayNotHasKey('depot', ProductSheet::read($path, 'xlsx')['rows'][0]);

        Societe::current()->update(['depots' => ['Dépôt 1', 'Dépôt 2']]);
        Societe::flushCurrent();
        $path = ProductSheet::export(Product::with(['category', 'brand', 'fournisseur'])->get(), true);
        $this->assertSame('Dépôt 1', ProductSheet::read($path, 'xlsx')['rows'][0]['depot']);
        $this->assertSame([], ProductSheet::read($path, 'xlsx')['unknown']);
    }

    public function test_import_sets_the_depot_matches_names_and_adds_new_ones(): void
    {
        $this->companyUser();
        Societe::current()->update(['depots' => ['Dépôt 1']]);
        Societe::flushCurrent();
        $this->mk('K-1');
        $this->mk('K-2', 'Dépôt 1');

        Livewire::test(Index::class)->call('openImport')
            ->set('importFile', $this->xlsx([
                ['Référence', 'Désignation', 'Dépôt'],
                ['K-1', '', 'dépôt 1'],         // same depot, other case
                ['K-2', '', ''],                // empty cell keeps the current depot
                ['K-3', 'Nouveau', 'Magasin Hay Salam'],   // new depot, added to the list
            ]))->call('importExcel')->assertHasNoErrors();

        $this->assertSame('Dépôt 1', Product::where('reference', 'K-1')->first()->depot);
        $this->assertSame('Dépôt 1', Product::where('reference', 'K-2')->first()->depot);
        $this->assertSame('Magasin Hay Salam', Product::where('reference', 'K-3')->first()->depot);
        $this->assertSame(['Dépôt 1', 'Magasin Hay Salam'], Societe::current()->fresh()->depotsList());
    }

    public function test_import_ignores_the_depot_column_when_the_company_uses_no_depots(): void
    {
        $this->companyUser();
        Livewire::test(Index::class)->call('openImport')
            ->set('importFile', $this->xlsx([['Référence', 'Désignation', 'Dépôt'], ['Z-1', 'Zed', 'Dépôt 9']]))
            ->call('importExcel')->assertHasNoErrors();
        $this->assertNotNull(Product::where('reference', 'Z-1')->first());
        $this->assertNull(Product::where('reference', 'Z-1')->first()->depot);
        $this->assertSame([], Societe::current()->fresh()->depotsList());
    }
}
