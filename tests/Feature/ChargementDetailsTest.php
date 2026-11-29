<?php

namespace Tests\Feature;

use App\Models\BonDeChargement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Eye button of the loading slips list: details open under the row, before printing the PDF (2026-11-29). */
class ChargementDetailsTest extends TestCase
{
    use RefreshDatabase;

    private function slip(string $num, string $produit): BonDeChargement
    {
        $bc = BonDeChargement::create(['numero' => $num, 'date' => now(), 'status' => 'preparation', 'chauffeur' => 'Karim', 'vehicule' => '12-A-3456']);
        $bc->lignes()->create(['designation' => $produit, 'unite' => 'barre', 'quantite_commandee' => 10, 'quantite_chargee' => 4, 'position' => 1]);

        return $bc;
    }

    public function test_eye_opens_and_closes_the_slip_details_in_place(): void
    {
        $this->companyUser('FR', ['bons_chargement_enabled' => true]);
        $bc = $this->slip('BC-00001', 'Cornière 40x40');

        Livewire::test(\App\Livewire\BonsDeChargement\Index::class)
            ->assertDontSee('Cornière 40x40')
            ->call('toggleDetails', $bc->id)
            ->assertSee('Cornière 40x40')->assertSee('Partiel')->assertSee('Karim')
            ->call('toggleDetails', $bc->id)
            ->assertDontSee('Cornière 40x40');
    }

    public function test_details_of_another_company_are_never_loaded(): void
    {
        $this->companyUser('FR', ['bons_chargement_enabled' => true]);
        $other = $this->slip('BC-00009', 'Produit secret');

        $this->companyUser('MA', ['bons_chargement_enabled' => true]);
        Livewire::test(\App\Livewire\BonsDeChargement\Index::class)
            ->call('toggleDetails', $other->id)
            ->assertDontSee('Produit secret');
    }
}
