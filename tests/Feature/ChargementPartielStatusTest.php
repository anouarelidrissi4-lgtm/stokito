<?php

namespace Tests\Feature;

use App\Models\BonDeChargement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** A slip with part of its goods loaded is saved as "partiel" (MySQL refused it before 2026-12-09). */
class ChargementPartielStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_partly_loaded_slip_is_saved_as_partiel(): void
    {
        $this->companyUser('FR', ['bons_chargement_enabled' => true]);
        $bc = BonDeChargement::create(['numero' => 'BC-00001', 'date' => now(), 'status' => 'preparation']);
        $bc->lignes()->create(['designation' => 'Cornière', 'unite' => 'barre', 'quantite_commandee' => 10, 'quantite_chargee' => 4, 'position' => 1]);

        $bc->refreshStatus();

        $this->assertSame('partiel', $bc->fresh()->status);
    }

    public function test_line_states_follow_the_quantity_asked(): void
    {
        $this->assertSame(
            ['a_charger', 'partiel', 'charge', 'surcharge'],
            array_map(fn ($c) => \App\Models\BonChargementLigne::statutPour($c, 2), [0, 1, 2, 3])
        );
        $this->assertSame(['Non chargé', 'Incomplet', 'Complet', 'Surchargé'], array_values(\App\Models\BonChargementLigne::STATUTS));
    }

    public function test_an_overloaded_slip_counts_as_loaded(): void
    {
        $this->companyUser('FR', ['bons_chargement_enabled' => true]);
        $bc = BonDeChargement::create(['numero' => 'BC-00002', 'date' => now(), 'status' => 'preparation']);
        $bc->lignes()->create(['designation' => 'Cornière', 'unite' => 'barre', 'quantite_commandee' => 2, 'quantite_chargee' => 3, 'position' => 1]);

        $bc->refreshStatus();

        $this->assertSame('charge', $bc->fresh()->status);
    }
}
