<?php

namespace Tests\Feature;

use App\Livewire\Inscriptions\Index;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/** The trash button of /inscriptions (2026-12-05). */
class SignupTrashTest extends TestCase
{
    use RefreshDatabase;

    private function superadmin(): User
    {
        $sa = new User();
        $sa->forceFill(['name' => 'SA', 'email' => uniqid('sa').'@example.test', 'password' => bcrypt('x-secret-123'), 'role' => 'admin', 'status' => 'active',
            'is_superadmin' => true, 'project_id' => null, 'is_demo' => false, 'email_verified_at' => now()])->save();

        return $sa;
    }

    public function test_a_company_that_only_looked_around_goes_at_once(): void
    {
        $visitor = $this->companyUser('MA');
        $this->product('P'.uniqid());
        $other = $this->companyUser('MA');
        Project::find($visitor->project_id)->forceFill(['plan' => 'premium', 'plan_trial' => true, 'plan_ends_at' => now()->addMonth()])->save();

        $this->actingAs($this->superadmin());
        Livewire::test(Index::class)->assertSee('jeter('.$visitor->project_id.')', false)->call('jeter', $visitor->project_id)->assertDispatched('stk-toast');

        $this->assertNull(Project::find($visitor->project_id));
        $this->assertSame(0, DB::table('users')->where('id', $visitor->id)->count());
        $this->assertNotNull(Project::find($other->project_id));
    }

    public function test_a_company_with_a_document_or_a_paid_plan_asks_for_name_and_password(): void
    {
        $worker = $this->companyUser('MA');
        $c = $this->client();
        \App\Models\Devis::create(['client_id' => $c->id, 'numero' => 'DEV-1', 'date' => now(), 'status' => 'draft', 'tva_rate' => 20, 'remise_type' => 'fixed', 'remise_value' => 0]);
        $payer = $this->companyUser('MA');
        Project::find($payer->project_id)->forceFill(['plan' => 'pro', 'plan_trial' => false, 'plan_ends_at' => now()->addYear()])->save();

        $this->actingAs($this->superadmin());
        foreach ([$worker, $payer] as $u) {
            Livewire::test(Index::class)->call('jeter', $u->project_id)
                ->assertSet('gererId', $u->project_id)->assertSet('tab', 'societe')->assertSet('delOpen', true);
            $this->assertNotNull(Project::find($u->project_id));
        }
    }
}
