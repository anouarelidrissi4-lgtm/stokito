<?php

namespace Tests\Feature;

use App\Models\Societe;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** « Assurance professionnelle » : saved in Ma Société, printed on quotes and invoices only (2026-11-29). */
class AssuranceProTest extends TestCase
{
    use RefreshDatabase;

    private const TEXTE = 'Assurance décennale : Assureur Exemple, contrat 123, France métropolitaine';

    public function test_it_is_saved_from_the_company_settings(): void
    {
        $this->companyUser('FR');

        Livewire::test(\App\Livewire\Societe\Edit::class)
            ->set('assurance_pro', '  '.self::TEXTE.'  ')
            ->call('save')
            ->assertHasNoErrors();

        Societe::flushCurrent();
        $this->assertSame(self::TEXTE, Societe::current()->assurance_pro);
    }

    public function test_it_prints_on_quotes_and_invoices_but_not_on_delivery_notes(): void
    {
        $this->companyUser('FR', ['assurance_pro' => self::TEXTE]);
        Societe::flushCurrent();

        $c = $this->client('Martin');
        $common = ['client_id' => $c->id, 'date' => now(), 'tva_rate' => 20, 'remise_type' => 'percent', 'remise_value' => 0];
        $f = \App\Models\Facture::create($common + ['numero' => 'FAC-00001', 'status' => 'envoyee', 'total_ht' => 100, 'total_ttc' => 120, 'montant_paye' => 0]);
        $d = \App\Models\Devis::create($common + ['numero' => 'DEV-00001', 'status' => 'sent', 'total_ht' => 100, 'total_ttc' => 120]);
        $bl = \App\Models\BonLivraison::create($common + ['numero' => 'BL-00001', 'status' => 'delivered', 'show_prices' => true, 'total' => 120, 'total_ht' => 100]);

        $html = fn (array $data) => html_entity_decode(view('pdf.document', ['societe' => Societe::current()] + $data)->render(), ENT_QUOTES);

        $this->assertStringContainsString(self::TEXTE, $html(\App\Support\DocumentPdf::factureData($f)));
        $this->assertStringContainsString(self::TEXTE, $html(\App\Support\DocumentPdf::devisData($d)));
        $this->assertStringNotContainsString('Assurance professionnelle', $html(\App\Support\DocumentPdf::bonLivraisonData($bl)));
    }

    public function test_label_is_added_only_when_missing(): void
    {
        $s = new Societe();
        $s->assurance_pro = 'Assurance décennale : Assureur Exemple';
        $this->assertSame('Assurance décennale : Assureur Exemple', $s->mentionAssurance());
        $s->assurance_pro = '  Assureur Exemple, contrat 12 ';
        $this->assertSame('Assurance professionnelle : Assureur Exemple, contrat 12', $s->mentionAssurance());
        $s->assurance_pro = '';
        $this->assertNull($s->mentionAssurance());
    }
}
