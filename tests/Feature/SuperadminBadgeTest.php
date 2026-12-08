<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The gold badge is the owner's only (2026-12-08). */
class SuperadminBadgeTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_the_superadmin_sees_the_badge(): void
    {
        $u = $this->companyUser('MA');
        $this->get(route('dashboard'))->assertOk()->assertDontSee('superadmin-badge', false);
        $u->forceFill(['is_superadmin' => true])->save();
        $this->get(route('dashboard'))->assertOk()->assertSee('superadmin-badge', false)->assertSee(route('inscriptions.index'), false);
    }
}
