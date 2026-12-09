<?php

namespace Tests\Feature;

use App\Support\Geo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoCountryTest extends TestCase
{
    use RefreshDatabase;

    public function test_geo_knows_moroccan_and_foreign_ips(): void
    {
        $this->assertTrue(Geo::isMorocco('41.92.10.10'));
        $this->assertFalse(Geo::isMorocco('8.8.8.8'));
        $this->assertFalse(Geo::isMorocco('2a01:e0a::1'));
        $this->assertFalse(Geo::isMorocco(null));
        $this->assertFalse(Geo::isMorocco('not-an-ip'));
    }

    public function test_demo_sends_moroccan_visitors_to_the_dh_demo(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '41.92.10.10'])->get('/demo')->assertRedirect(route('demo.maroc'));
    }

    public function test_demo_keeps_foreign_visitors_on_the_french_demo(): void
    {
        $r = $this->withServerVariables(['REMOTE_ADDR' => '8.8.8.8'])->get('/demo');
        $this->assertStringNotContainsString('demo/maroc', (string) $r->headers->get('Location'));
    }

    public function test_pays_parameter_overrides_the_guess(): void
    {
        $this->assertStringNotContainsString('demo/maroc', (string) $this->withServerVariables(['REMOTE_ADDR' => '41.92.10.10'])->get('/demo?pays=fr')->headers->get('Location'));
        $this->withServerVariables(['REMOTE_ADDR' => '8.8.8.8'])->get('/demo?pays=ma')->assertRedirect(route('demo.maroc'));
    }
}
