<?php

namespace Tests\Feature;

use App\Livewire\Inscriptions\Index;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** « Gérer » › Société (2026-12-09): the superadmin adds an email and private notes to a company. */
class AdminCompanyInfoTest extends TestCase
{
    use RefreshDatabase;

    private function superadmin(): User
    {
        $sa = new User();
        $sa->forceFill(['name' => 'SA', 'email' => uniqid('sa').'@example.test', 'password' => bcrypt('x-secret-123'), 'role' => 'admin', 'status' => 'active',
            'is_superadmin' => true, 'project_id' => null, 'is_demo' => false, 'email_verified_at' => now()])->save();

        return $sa;
    }

    public function test_an_email_and_private_notes_are_added_to_a_phone_only_company(): void
    {
        $client = $this->companyUser('SN', [], ['email' => null, 'phone' => '221774216181']);
        $this->actingAs($this->superadmin());

        Livewire::test(Index::class)->call('gerer', $client->project->id)->set('tab', 'societe')
            ->assertSee('Notes (privées')
            ->set('sEmail', ' ibrahim@example.com ')->set('sNotes', 'Dakar, vend du matériel électrique')
            ->call('enregistrerSociete')->assertHasNoErrors();

        $this->assertSame('ibrahim@example.com', $client->fresh()->email);
        $this->assertSame('Dakar, vend du matériel électrique', $client->project->fresh()->notes);
        Livewire::test(Index::class)->assertSee('Dakar, vend du matériel électrique')
            ->set('search', 'matériel électrique')->assertSee('Dakar, vend du matériel électrique');
    }

    public function test_an_email_already_used_is_refused_and_the_last_way_to_log_in_stays(): void
    {
        $other = $this->companyUser('MA', [], ['email' => 'taken@example.com']);
        $client = $this->companyUser('SN', [], ['email' => 'only@example.com', 'phone' => null]);
        $this->actingAs($this->superadmin());

        $c = Livewire::test(Index::class)->call('gerer', $client->project->id)->set('tab', 'societe');
        $c->set('sEmail', 'taken@example.com')->call('enregistrerSociete')->assertHasErrors('sEmail');
        $c->set('sEmail', '')->call('enregistrerSociete')->assertHasErrors('sEmail');
        $this->assertSame('only@example.com', $client->fresh()->email);
        $this->assertNotNull($other->fresh()->email);
    }
}
