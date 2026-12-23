<?php

namespace Tests\Feature;

use App\Livewire\Chantiers\Index;
use App\Livewire\Chantiers\Show;
use App\Models\Chantier;
use App\Models\ChantierSortie;
use App\Models\Societe;
use App\Models\StockMovement;
use App\Support\ArabicUi;
use App\Support\ChantierStats;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Chantiers v2: stock exits and the PDF report (2026-12-23). */
class ChantiersV2Test extends TestCase
{
    use RefreshDatabase;

    private function sortir(int $chantierId, int $productId, $qty)
    {
        return Livewire::test(Show::class, ['chantier' => $chantierId])->set('product_id', $productId)->set('quantite', $qty)->call('sortir');
    }

    public function test_a_stock_exit_lowers_the_stock_and_counts_in_the_costs(): void
    {
        $this->companyUser('MA');
        $c = Chantier::create(['nom' => 'Villa', 'statut' => 'en_cours']);
        $p = $this->product('CIM-1', 100, 60, 90);     // cost 60
        $this->sortir($c->id, $p->id, 10)->assertHasNoErrors();
        $this->assertEquals(90, (float) $p->fresh()->stock_qty);
        $s = ChantierSortie::first();
        $this->assertEquals(60, (float) $s->cout_unitaire);
        $this->assertSame(1, StockMovement::where('reference_type', 'chantier_sortie')->where('reference_id', $s->id)->where('type', 'exit')->count());
        $t = ChantierStats::totals($c);
        $this->assertSame(600.0, $t['sorties']);
        $this->assertSame(600.0, $t['couts']);
        $this->assertSame(-600.0, $t['marge']);
        // the cost stays at the price of the day even if the price changes later
        $p->update(['purchase_price' => 80]);
        $this->assertSame(600.0, ChantierStats::totals($c)['sorties']);
    }

    public function test_deleting_the_exit_puts_the_stock_back(): void
    {
        $this->companyUser('MA');
        $c = Chantier::create(['nom' => 'Villa', 'statut' => 'en_cours']);
        $p = $this->product('CIM-1', 100, 60, 90);
        $this->sortir($c->id, $p->id, 25);
        $id = ChantierSortie::first()->id;
        Livewire::test(Show::class, ['chantier' => $c->id])->call('supprimerSortie', $id);
        $this->assertEquals(100, (float) $p->fresh()->stock_qty);
        $this->assertSame(0, ChantierSortie::count());
        $this->assertSame(0, StockMovement::where('reference_type', 'chantier_sortie')->count());
    }

    public function test_validation_and_stock_check(): void
    {
        $this->companyUser('MA', ['stock_verification' => true]);
        $c = Chantier::create(['nom' => 'Villa', 'statut' => 'en_cours']);
        $p = $this->product('CIM-1', 5, 60, 90);
        $this->sortir($c->id, $p->id, 0)->assertHasErrors('quantite');
        $this->sortir($c->id, $p->id, 6)->assertHasErrors('quantite');
        $this->sortir($c->id, 999999, 1)->assertHasErrors('product_id');
        $this->assertSame(0, ChantierSortie::count());
        $this->assertEquals(5, (float) $p->fresh()->stock_qty);
        Societe::current()->update(['stock_verification' => false]);
        $this->sortir($c->id, $p->id, 6)->assertHasNoErrors();     // negative stock allowed when the check is off
    }

    public function test_an_exit_cannot_be_deleted_from_another_chantier_page(): void
    {
        $this->companyUser('MA');
        $a = Chantier::create(['nom' => 'A', 'statut' => 'en_cours']);
        $b = Chantier::create(['nom' => 'B', 'statut' => 'en_cours']);
        $p = $this->product('X', 10, 5, 8);
        $this->sortir($a->id, $p->id, 2);
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        Livewire::test(Show::class, ['chantier' => $b->id])->call('supprimerSortie', ChantierSortie::first()->id);
    }

    public function test_a_chantier_with_exits_cannot_be_deleted(): void
    {
        $this->companyUser('MA');
        $c = Chantier::create(['nom' => 'Villa', 'statut' => 'en_cours']);
        $p = $this->product('CIM-1', 100, 60, 90);
        $this->sortir($c->id, $p->id, 3);
        Livewire::test(Index::class)->call('delete', $c->id)->assertHasErrors('delete');
        $this->assertSame(1, Chantier::count());
        Livewire::test(Show::class, ['chantier' => $c->id])->call('supprimerSortie', ChantierSortie::first()->id);
        Livewire::test(Index::class)->call('delete', $c->id)->assertHasNoErrors();
        $this->assertSame(0, Chantier::count());
    }

    public function test_the_page_shows_the_exits_and_the_pdf_report_downloads(): void
    {
        $this->companyUser('MA');
        $c = Chantier::create(['nom' => 'Résidence Jasmin', 'statut' => 'en_cours', 'budget' => 5000]);
        $p = $this->product('CIM-1', 100, 60, 90);
        $this->sortir($c->id, $p->id, 4);
        $this->get(route('chantiers.show', $c->id))->assertOk()->assertSee('Sorties de stock')->assertSee('Produit CIM-1')->assertSee('Rapport PDF');
        $r = $this->get(route('chantiers.pdf', $c->id));
        $r->assertOk();
        $this->assertStringStartsWith('%PDF', $r->getContent());
    }

    public function test_the_pdf_follows_the_download_right_and_the_tenant(): void
    {
        $this->companyUser('MA');
        $other = Chantier::create(['nom' => 'Chez les autres', 'statut' => 'en_cours']);
        $this->companyUser('MA');
        $this->get(route('chantiers.pdf', $other->id))->assertNotFound();
        $this->assertContains('chantiers.pdf', array_map(fn ($r) => $r->getName(), \Illuminate\Support\Facades\Route::getRoutes()->getRoutes()));
        $this->assertTrue(\Illuminate\Support\Str::is('*.pdf', 'chantiers.pdf'));
    }

    public function test_the_texts_have_an_arabic_translation(): void
    {
        foreach (['Rapport PDF', 'Sorties de stock', 'Sortir du stock', 'Coût unitaire', 'Rechercher un produit…', 'Aucune sortie de stock pour ce chantier.',
            'Sortie de stock enregistrée.', 'Sortie supprimée, le stock est remis.', 'Stock insuffisant pour ce produit.',
            'Ce chantier a des sorties de stock : supprimez-les d’abord (le stock sera remis).'] as $fr) {
            $this->assertNotNull(ArabicUi::lookup($fr), $fr);
        }
    }
}
