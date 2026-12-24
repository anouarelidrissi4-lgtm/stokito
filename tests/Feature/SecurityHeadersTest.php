<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Security headers added after the 2026-12-24 audit. */
class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_https_pages_carry_hsts_and_permissions_policy(): void
    {
        $r = $this->get('https://stokito.com/login')->assertOk();
        $this->assertSame('max-age=31536000', $r->headers->get('Strict-Transport-Security'));
        $this->assertStringContainsString('camera=(self)', $r->headers->get('Permissions-Policy'));
        $this->assertStringContainsString('geolocation=()', $r->headers->get('Permissions-Policy'));
    }

    public function test_plain_http_gets_no_hsts(): void
    {
        $r = $this->get('http://stokito.com/login');
        $this->assertNull($r->headers->get('Strict-Transport-Security'));
        $this->assertNotNull($r->headers->get('Permissions-Policy'));
    }
}
