<?php

namespace Tests\Feature;

use App\Livewire\Devis\Index;
use App\Models\Devis;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DevisValiderSansBlTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_quote_can_be_validated_without_creating_a_delivery_note(): void
    {
        $this->companyUser();
        $c = $this->client();
        $d = Devis::create(['client_id' => $c->id, 'numero' => 'DEV-OK', 'date' => now(), 'status' => 'sent', 'total_ht' => 10, 'tva_rate' => 20, 'total_ttc' => 12]);
        $d->items()->create(['product_id' => $this->product('REFOK')->id, 'quantity' => 1, 'unit_price' => 10, 'total' => 10]);

        Livewire::test(Index::class)->assertSee('Valider le devis')->call('accepter', $d->id)->assertSee('DEV-OK');
        $this->assertSame('accepted', $d->fresh()->status);
        $this->assertFalse($d->bonLivraisons()->exists());
    }
}
