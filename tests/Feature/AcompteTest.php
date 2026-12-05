<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Devis;
use App\Models\Facture;
use App\Models\Product;
use App\Support\Acompte;
use App\Support\DocumentPdf;
use App\Support\FacturX;
use App\Support\GrandLivre;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

class AcompteTest extends TestCase
{
    use RefreshDatabase;

    /** A quote of 1000 HT at 20 % (1200 TTC), 10 units at 100. */
    private function devis(Client $client, array $extra = [], ?array $second = null, string $ref = 'AC1'): Devis
    {
        $p = $this->product($ref, 50, 60);
        $d = Devis::create(array_merge(['client_id' => $client->id, 'numero' => 'DEV-'.$ref, 'date' => now(), 'status' => 'sent',
            'tva_rate' => 20, 'remise_type' => 'percent', 'remise_value' => 0], $extra));
        $d->items()->create(['product_id' => $p->id, 'quantity' => 10, 'unit_price' => 100, 'tva_rate' => 20, 'remise_type' => 'percent', 'remise_value' => 0, 'total' => 1000]);
        if ($second) {
            [$ht, $rate] = $second;
            $d->items()->create(['product_id' => $this->product($ref.'b')->id, 'quantity' => 1, 'unit_price' => $ht, 'tva_rate' => $rate, 'remise_type' => 'percent', 'remise_value' => 0, 'total' => $ht]);
        }
        $d->recalculateTotals();

        return $d->fresh();
    }

    private function finaleDepuisDevis(Devis $d): Facture
    {
        Livewire::withQueryParams(['devis' => $d->id])->test(\App\Livewire\Factures\Form::class)->call('save')->assertHasNoErrors();

        return Facture::where('devis_id', $d->id)->where('type', 'standard')->latest('id')->firstOrFail();
    }

    public function test_deposit_then_final_invoice_add_up_to_the_quote(): void
    {
        $this->companyUser();
        $client = $this->client();
        $d = $this->devis($client);

        $a = Acompte::creer($d, 360);
        $this->assertSame('acompte', $a->type);
        $this->assertEquals(300, (float) $a->total_ht);
        $this->assertEquals(360, (float) $a->total_ttc);
        $this->assertSame('accepted', $d->fresh()->status);
        $this->assertStringContainsString('Acompte de 30 % sur le devis DEV-AC1', $a->items()->first()->designation);
        $this->assertEquals(50, (float) Product::where('reference', 'AC1')->first()->stock_qty, 'a deposit moves no stock');
        $this->assertEquals(360, $client->fresh()->solde());
        $this->assertFalse($d->facturesDefinitives()->exists());

        $f = $this->finaleDepuisDevis($d);
        $this->assertEquals(700, (float) $f->total_ht);
        $this->assertEquals(840, (float) $f->total_ttc);
        $this->assertEquals(1000, $f->montantBrutHt());
        $this->assertEquals(300, $f->acompteDeduit());
        $this->assertEquals(40, (float) Product::where('reference', 'AC1')->first()->stock_qty);
        $this->assertEquals(1200, $client->fresh()->solde(), 'deposit + final = the quote');
        $this->assertCount(0, Acompte::enAttente($d->id));

        $data = DocumentPdf::factureData($f);
        $this->assertEquals(300, $data['totals']['acompte']);
        $this->assertStringContainsString($a->numero, collect($data['items'])->pluck('name')->implode(' | '));
        $this->assertSame('Facture d’acompte', DocumentPdf::factureData($a)['docTitle']);
        $this->get(route('factures.pdf', $a->id))->assertOk();
        $this->get(route('factures.pdf', $f->id))->assertOk();
    }

    public function test_global_discount_never_applies_to_the_deducted_deposit(): void
    {
        $this->companyUser();
        $d = $this->devis($this->client(), ['remise_value' => 10]);   // 900 HT, 1080 TTC
        $a = Acompte::creer($d, 324);                                  // 30 %
        $f = $this->finaleDepuisDevis($d);

        $this->assertEquals(100, $f->montantRemise());
        $this->assertEquals(630, (float) $f->total_ht);                // 1000 - 100 - 270
        $this->assertEquals(1080, round((float) $a->total_ttc + (float) $f->total_ttc, 2));
    }

    public function test_two_vat_rates_are_kept_on_both_invoices(): void
    {
        $this->companyUser();
        $d = $this->devis($this->client(), [], [500, 10]);             // 1200 + 550 = 1750
        $a = Acompte::creer($d, 875);                                  // half
        $this->assertEquals([20.0, 10.0], array_column($a->vatTotals()['groups'], 'rate'));
        $this->assertEquals(875, (float) $a->total_ttc);

        $f = $this->finaleDepuisDevis($d);
        $this->assertEquals(875, (float) $f->total_ttc);
        $this->assertEquals([500.0, 250.0], array_column($f->vatTotals()['groups'], 'base'));
    }

    public function test_limits(): void
    {
        $this->companyUser();
        $d = $this->devis($this->client());
        Acompte::creer($d, 600);
        try {
            Acompte::creer($d, 700);
            $this->fail('more than the quote');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('maximum', $e->getMessage());
        }
        $this->finaleDepuisDevis($d);
        $this->assertNotNull(Acompte::refus($d->fresh()), 'no deposit once invoiced');
    }

    public function test_quote_screen_creates_the_deposit_and_keeps_the_other_actions(): void
    {
        $this->companyUser();
        $d = $this->devis($this->client());

        Livewire::test(\App\Livewire\Devis\Index::class)->call('openAcompte', $d->id)->assertSet('acompteDevisId', $d->id)
            ->set('acompteValeur', '25')->call('creerAcompte')->assertHasNoErrors();
        $this->assertEquals(300, (float) Facture::where('type', 'acompte')->firstOrFail()->total_ttc);

        Livewire::test(\App\Livewire\Devis\Index::class)->call('convertToBonLivraison', $d->id);
        $this->assertTrue($d->bonLivraisons()->exists(), 'a deposit does not block the delivery note');
    }

    public function test_delivery_note_path_balance_ledger_and_final_invoice(): void
    {
        $this->companyUser();
        $client = $this->client();
        $d = $this->devis($client);
        $a = Acompte::creer($d, 360);
        $bl = $d->fresh()->toBonLivraison();

        $this->assertEquals(1200, $client->fresh()->solde(), 'deposit is not counted twice with the delivery note');
        $livre = GrandLivre::client($client->fresh());
        $this->assertEquals(1200, round($livre['debits'] - $livre['credits'], 2));
        $this->assertSame([$bl->id => 360.0], Acompte::surBonsNonFactures($client->id));

        Livewire::test(\App\Livewire\Factures\Form::class, ['blId' => $bl->id])->call('save')->assertHasNoErrors();
        $f = Facture::where('bon_livraison_id', $bl->id)->firstOrFail();
        $this->assertEquals(840, (float) $f->total_ttc);
        $this->assertEquals($a->id, $f->items()->whereNotNull('acompte_facture_id')->first()->acompte_facture_id);
        $this->assertEquals(1200, $client->fresh()->solde());
        $this->assertSame([], Acompte::surBonsNonFactures($client->id));
    }

    public function test_period_sales_count_a_deposit_once(): void
    {
        $this->companyUser();
        $d = $this->devis($this->client());
        Acompte::creer($d, 360);
        $ventes = fn () => \App\Support\PeriodStats::compute(now()->startOfDay(), now()->startOfDay())['ventes'];
        $this->assertEquals(360, $ventes());

        $bl = $d->fresh()->toBonLivraison();
        $this->assertEquals(1200, $ventes(), 'deposit + delivery note = the sale, once');

        Livewire::test(\App\Livewire\Factures\Form::class, ['blId' => $bl->id])->call('save')->assertHasNoErrors();
        $this->assertEquals(1200, $ventes());
    }

    public function test_editing_and_deleting(): void
    {
        $this->companyUser();
        $d = $this->devis($this->client());
        $a = Acompte::creer($d, 360);

        Livewire::test(\App\Livewire\Factures\Form::class, ['factureId' => $a->id])->assertRedirect(route('factures.index'));

        $f = $this->finaleDepuisDevis($d);
        Livewire::test(\App\Livewire\Factures\Form::class, ['factureId' => $f->id])->call('save')->assertHasNoErrors();
        $this->assertEquals(840, (float) $f->fresh()->total_ttc, 'editing keeps the deduction');
        $this->assertSame(1, $f->items()->whereNotNull('acompte_facture_id')->count());

        $this->assertFalse(\App\Support\Tenant::tryDelete($a->fresh()), 'a deducted deposit cannot be deleted');
        $this->assertTrue(\App\Support\Tenant::tryDelete($f->fresh()));
        $this->assertCount(1, Acompte::enAttente($d->id));
        $this->assertTrue(\App\Support\Tenant::tryDelete($a->fresh()));
    }

    public function test_factur_x_of_both_invoices_is_valid(): void
    {
        $this->companyUser('FR', ['name' => 'Société Test', 'address' => '1 rue A, 69001 Lyon', 'ice' => '123 456 789 00012']);
        $d = $this->devis($this->client(), ['remise_value' => 10]);
        $a = Acompte::creer($d, 324);
        $f = $this->finaleDepuisDevis($d);

        foreach ([$a, $f] as $doc) {
            $this->assertSame([], FacturX::erreursXsd($doc->fresh()));
        }
        $this->assertStringContainsString('<ram:TypeCode>386</ram:TypeCode>', FacturX::xml($a->fresh()));
        $this->assertStringContainsString('<ram:GrandTotalAmount>756', FacturX::xml($f->fresh()));
    }

    public function test_dashboard_and_statistics_stay_correct(): void
    {
        $this->companyUser();
        $d = $this->devis($this->client());
        Product::query()->update(['created_at' => now()->subDays(200)]);
        $this->product('DORM', 5)->forceFill(['created_at' => now()->subDays(200)])->save();
        Acompte::creer($d, 360);

        $page = $this->get('/dashboard')->assertOk();
        $this->assertEquals(0, (float) $page->viewData('margeMois'), 'a deposit is not a margin');
        $this->assertSame(2, (int) $page->viewData('dormants'), 'the dormant list survives lines without product');

        $this->finaleDepuisDevis($d);
        $this->assertEquals(400, (float) $this->get('/dashboard')->viewData('margeMois'));   // 1000 - 10 × 60
        $this->get('/statistiques')->assertOk();
    }
}
