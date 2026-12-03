<?php

namespace Tests\Feature;

use App\Models\Societe;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LetterheadDefaultTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_new_company_prints_its_letterhead(): void
    {
        $this->companyUser();
        $this->assertSame('avec_entete', Societe::current()->fresh()->facture_type);

        // the superadmin "Projets" page builds the row without naming the setting
        $societe = new Societe(['name' => 'Nouvelle', 'currency' => 'MAD', 'tva_rate_default' => 20]);
        $this->assertSame('avec_entete', $societe->facture_type);
    }

    public function test_a_company_that_chose_no_letterhead_keeps_its_choice(): void
    {
        $this->companyUser('MA', ['facture_type' => 'sans_entete']);
        Societe::flushCurrent();

        $this->assertSame('sans_entete', Societe::current()->facture_type);
    }
}
