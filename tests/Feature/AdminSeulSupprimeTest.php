<?php

namespace Tests\Feature;

use App\Models\Rappel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSeulSupprimeTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_employee_never_deletes_even_with_the_right(): void
    {
        $this->companyUser('FR', [], ['role' => 'user', 'permissions' => ['devis_consulter', 'devis_supprimer']]);
        $this->assertFalse(auth()->user()->hasPermission('devis_supprimer'));
        $this->assertFalse(auth()->user()->hasPermission('bl_supprimer'));
    }

    public function test_the_admin_still_deletes(): void
    {
        $this->companyUser();
        $this->assertTrue(auth()->user()->hasPermission('devis_supprimer'));
    }

    public function test_an_employee_can_still_delete_his_own_reminder(): void
    {
        $this->companyUser('FR', [], ['role' => 'user', 'permissions' => []]);
        $r = Rappel::create(['user_id' => auth()->id(), 'title' => 'x', 'due_date' => now()->addDay()]);
        $this->assertTrue(\App\Support\Tenant::tryDelete($r));
        $this->assertNull(Rappel::find($r->id));
    }

    public function test_the_delete_action_is_stopped_for_an_employee(): void
    {
        $this->companyUser('FR', [], ['role' => 'user', 'permissions' => ['devis_consulter']]);
        $c = \App\Models\Client::create(['name' => 'C']);
        $this->assertFalse(\App\Support\Tenant::tryDelete($c));
        $this->assertNotNull(\App\Models\Client::find($c->id));
    }
}
