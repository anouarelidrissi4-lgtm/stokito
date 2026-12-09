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
}
