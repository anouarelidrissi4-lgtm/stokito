<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The dashboard opens with every sidebar section closed; other pages open their own section (2026-12-08). */
class SidebarClosedTest extends TestCase
{
    use RefreshDatabase;

    public function test_sections_are_closed_on_the_dashboard_only(): void
    {
        $this->companyUser('MA');
        $this->get(route('dashboard'))->assertOk()->assertSee('x-data="{ open: false }"', false)->assertDontSee('x-data="{ open: true }"', false);
        $this->get(route('clients.index'))->assertOk()->assertSee('x-data="{ open: true }"', false);
    }
}
