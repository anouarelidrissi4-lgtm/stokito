<?php

namespace Tests\Feature;

use App\Livewire\Devis\Index;
use App\Models\CommandeFournisseur;
use App\Models\Devis;
use App\Models\Fournisseur;
use App\Support\DocumentPdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ListBadgesTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_quote_turned_into_a_delivery_note_shows_the_transfere_badge(): void
    {
        $this->companyUser('MA');
        $c = $this->client();
        $p = $this->product('P1');
        $d = Devis::create(['client_id' => $c->id, 'numero' => 'DEV-T1', 'date' => now()->toDateString(), 'status' => 'draft', 'total_ht' => 100, 'total_ttc' => 120, 'total_tva' => 20]);
        $d->items()->create(['product_id' => $p->id, 'quantity' => 1, 'unit_price' => 100, 'tva_rate' => 20, 'total' => 100]);
        $autre = Devis::create(['client_id' => $c->id, 'numero' => 'DEV-T2', 'date' => now()->toDateString(), 'status' => 'draft', 'total_ht' => 100, 'total_ttc' => 120, 'total_tva' => 20]);

        $t = Livewire::test(Index::class)->set('dateStart', '')->set('dateEnd', '')->assertSee('DEV-T2')->assertDontSee('Transféré');
        $d->fresh()->toBonLivraison();
        $t->call('$refresh')->assertSee('Transféré');
        $this->assertSame(1, substr_count($t->html(), 'data-sp="devis-transfere"'));
        $this->assertNotNull($autre);
    }

    public function test_the_purchase_order_pdf_prints_quantity_times_weight(): void
    {
        $this->companyUser('MA');
        $p = $this->product('Cornière');
        $f = Fournisseur::create(['name' => 'Fer Test']);
        $cmd = CommandeFournisseur::create(['fournisseur_id' => $f->id, 'numero' => 'BC-W1', 'date' => now(), 'status' => 'pending', 'tva_rate' => 20, 'total_ht' => 60, 'total' => 72]);
        $cmd->items()->create(['product_id' => $p->id, 'quantity' => 10, 'unit_price' => 6, 'total' => 60, 'poids' => 6]);

        $html = DocumentPdf::commandeFournisseur($cmd->fresh())->getDomPDF()->output_html();
        $this->assertStringContainsString('10 &times; 6 kg = 60 kg', $html);
    }
}
