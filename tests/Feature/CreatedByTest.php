<?php

namespace Tests\Feature;

use App\Livewire\Devis\Index;
use App\Models\Devis;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CreatedByTest extends TestCase
{
    use RefreshDatabase;

    private function devis(string $numero, $client): Devis
    {
        return Devis::create(['client_id' => $client->id, 'numero' => $numero, 'date' => now()->toDateString(), 'status' => 'draft', 'total_ht' => 100, 'total_ttc' => 120, 'total_tva' => 20]);
    }

    public function test_the_admin_sees_which_user_created_a_document(): void
    {
        $admin = $this->companyUser('MA', [], ['name' => 'Patron']);
        $employe = new User();
        $employe->forceFill(['name' => 'Karim Vendeur', 'email' => uniqid('e').'@example.test', 'password' => bcrypt('secret-pass-123'), 'role' => 'employe',
            'status' => 'active', 'project_id' => $admin->project_id, 'is_demo' => false, 'email_verified_at' => now()])->save();
        $c = $this->client();

        $this->actingAs($employe);
        $d = $this->devis('DEV-KARIM', $c);
        $this->assertSame($employe->id, (int) $d->fresh()->created_by);

        $this->actingAs($admin);
        Livewire::test(Index::class)->set('dateStart', '')->set('dateEnd', '')->assertSee('DEV-KARIM')->assertSee('par Karim Vendeur');
    }

    public function test_a_company_with_one_user_shows_nothing(): void
    {
        $this->companyUser('MA');
        $c = $this->client();
        $this->devis('DEV-SEUL', $c);

        Livewire::test(Index::class)->set('dateStart', '')->set('dateEnd', '')->assertSee('DEV-SEUL')->assertDontSee('Créé par', false);
    }
}
