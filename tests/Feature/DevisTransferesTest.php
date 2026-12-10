<?php

namespace Tests\Feature;

use App\Livewire\Devis\Index;
use App\Models\Devis;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DevisTransferesTest extends TestCase
{
    use RefreshDatabase;

    private function devis(string $numero, $client): Devis
    {
        $d = Devis::create(['client_id' => $client->id, 'numero' => $numero, 'date' => now(), 'status' => 'draft',
            'total_ht' => 10, 'tva_rate' => 20, 'total_ttc' => 12]);
        $d->items()->create(['product_id' => $this->product('REF'.md5($numero))->id, 'quantity' => 1, 'unit_price' => 10, 'total' => 10]);

        return $d;
    }

    public function test_a_quote_turned_into_a_delivery_note_leaves_the_list_but_can_be_shown(): void
    {
        $this->companyUser();
        $c = $this->client();
        $this->devis('DEV-OUVERT', $c);
        $fait = $this->devis('DEV-FAIT', $c);

        Livewire::test(Index::class)->call('convertToBonLivraison', $fait->id);
        $this->assertTrue($fait->bonLivraisons()->exists(), 'BL not created');
        $this->assertSame(1, \App\Support\SalesLists::devis([])->count(), 'list query');

        Livewire::test(Index::class)->set('dateStart', '')->set('dateEnd', '')
            ->assertSee('DEV-OUVERT')->assertDontSee('DEV-FAIT')
            ->set('transferes', true)->assertSee('DEV-FAIT')->assertSee('DEV-OUVERT');
        Livewire::test(Index::class)->set('dateStart', '')->set('dateEnd', '')->set('numeroSearch', 'DEV-FAIT')->assertSee('DEV-FAIT');
    }
}
