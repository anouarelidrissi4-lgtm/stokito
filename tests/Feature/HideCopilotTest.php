<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HideCopilotTest extends TestCase
{
    use RefreshDatabase;

    public function test_copilot_permission_is_off_only_for_a_company_that_hides_it(): void
    {
        $shown = Project::create(['name' => 'A', 'plan' => 'pro']);
        $hidden = Project::create(['name' => 'B', 'plan' => 'pro']);
        $hidden->forceFill(['hide_copilot' => true])->save();

        $u1 = User::factory()->create(['project_id' => $shown->id, 'role' => 'admin']);
        $u2 = User::factory()->create(['project_id' => $hidden->id, 'role' => 'admin']);

        $this->assertTrue($u1->fresh()->hasPermission('copilot'));
        $this->assertFalse($u2->fresh()->hasPermission('copilot'));
        $this->assertTrue($u2->fresh()->hasPermission('dashboard'));
    }
}
