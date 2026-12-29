<?php

namespace Tests\Feature;

use App\Models\CommandeFournisseur;
use App\Models\Fournisseur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

/** « Imprimer A5 » on the documents (2026-12-29). */
class FormatA5Test extends TestCase
{
    use RefreshDatabase;

    private function order(): CommandeFournisseur
    {
        $p = $this->product('A5-1');
        $f = Fournisseur::create(['name' => 'Fournisseur A5']);
        $cf = CommandeFournisseur::create(['fournisseur_id' => $f->id, 'numero' => 'CF-00001', 'date' => now(), 'status' => 'received']);
        foreach (range(1, 4) as $i) {
            $cf->items()->create(['product_id' => $p->id, 'quantity' => $i, 'unit_price' => 7, 'total' => 7 * $i]);
        }
        $cf->recalculateTotals();

        return $cf;
    }

    private function box(string $pdf): array
    {
        preg_match('#/MediaBox \[([\d. ]+)\]#', $pdf, $m);

        return array_map(fn ($v) => (int) round((float) $v), explode(' ', trim($m[1])));
    }

    private function pages(string $pdf): int
    {
        return preg_match_all('#/Type /Page\b#', $pdf);
    }

    public function test_a5_prints_the_same_document_on_half_the_paper(): void
    {
        $this->companyUser('MA');
        $cf = $this->order();

        $a4 = $this->get(route('commande-fournisseurs.pdf', $cf->id))->assertOk()->getContent();
        $a5 = $this->get(route('commande-fournisseurs.pdf', [$cf->id, 'format' => 'a5']))->assertOk()->getContent();

        $this->assertSame([0, 0, 595, 842], $this->box($a4));
        $this->assertSame([0, 0, 420, 595], $this->box($a5));
        $this->assertSame($this->pages($a4), $this->pages($a5));
        if ($dir = getenv('A5_DUMP')) {
            file_put_contents($dir.'/a4.pdf', $a4);
            file_put_contents($dir.'/a5.pdf', $a5);
        }
    }

    public function test_a_short_a5_document_is_stretched_to_the_bottom(): void
    {
        $this->companyUser('MA');
        $cf = $this->order();
        $url = route('commande-fournisseurs.pdf', [$cf->id, 'format' => 'a5']);

        $this->get($url)->assertOk();
        $vide = null;
        // registered after the page's own composer, so it sees what that one added
        View::composer('pdf.document', function ($v) use (&$vide) {
            $vide = $v->getData()['a5Vide'] ?? $vide;
        });
        $pdf = $this->get($url)->assertOk()->getContent();

        $this->assertGreaterThan(50, $vide);
        $this->assertSame(1, $this->pages($pdf));
    }

    public function test_the_lists_offer_a5(): void
    {
        $this->companyUser('MA');
        $cf = $this->order();

        $this->get(route('commande-fournisseurs.index'))->assertOk()->assertSee('Imprimer A5')
            ->assertSee(route('commande-fournisseurs.pdf', [$cf->id, 'format' => 'a5']), false);
    }
}
