<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

class ImportSansReferenceTest extends TestCase
{
    use RefreshDatabase;

    private function importer(string $csv): array
    {
        return Livewire::test(\App\Livewire\Products\Index::class)
            ->set('importFile', UploadedFile::fake()->createWithContent('liste.csv', $csv))
            ->call('importExcel')->assertHasNoErrors()->get('importReport');
    }

    public function test_a_list_without_references_is_imported(): void
    {
        $this->companyUser('MA');
        $this->product('P-00007', 3)->update(['name' => 'Filtre à huile']);

        $r = $this->importer("Désignation;Prix d'achat;Prix de vente;Stock\nfiltre à huile;20;35;9\nPlaquette de frein;80;120;4\nBougie;10;18;12\nBougie;11;19;2\n;5;6;1\n");

        $this->assertSame([2, 1], [$r['created'], $r['updated']]);
        $this->assertCount(2, $r['errors']);
        $this->assertSame(3, Product::count());
        $this->assertEquals(9, Product::where('reference', 'P-00007')->value('stock_qty'));
        $this->assertSame('P-00008', Product::where('name', 'Plaquette de frein')->value('reference'));
        $this->assertSame('P-00009', Product::where('name', 'Bougie')->value('reference'));

        // the same file again changes nothing in the number of products
        $again = $this->importer("Désignation;Stock\nBougie;20\n");
        $this->assertSame([0, 1], [$again['created'], $again['updated']]);
        $this->assertEquals(20, Product::where('name', 'Bougie')->value('stock_qty'));
    }

    public function test_a_file_that_mixes_both_skips_a_taken_code(): void
    {
        $this->companyUser('MA');

        $r = $this->importer("Référence;Désignation\nP-00001;Avec code\n;Sans code\n");

        $this->assertSame([2, 0], [$r['created'], $r['updated']]);
        $this->assertSame('P-00002', Product::where('name', 'Sans code')->value('reference'));
    }
}
