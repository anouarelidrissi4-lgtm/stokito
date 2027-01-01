<?php

namespace Tests\Feature;

use App\Livewire\Inscriptions\Index;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** The platform owner's own company is not listed among the sign-ups (2027-01-01). */
class InscriptionsSansAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_owners_company_is_not_listed(): void
    {
        $this->companyUser('MA', ['name' => 'Societe Cliente']);
        $owner = $this->companyUser('MA', ['name' => 'Societe Du Patron']);
        $owner->forceFill(['is_superadmin' => true])->save();
        $this->actingAs($owner);

        Livewire::test(Index::class)
            ->assertSee('Societe Cliente')
            ->assertDontSee('Societe Du Patron')
            ->assertViewHas('stats', fn ($s) => (int) $s->total === 1);
    }
}
