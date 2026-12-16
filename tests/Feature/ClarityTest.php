<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Microsoft Clarity (2026-12-16): only after cookie consent, never at page load, never in testing/local. */
class ClarityTest extends TestCase
{
    use RefreshDatabase;

    public function test_clarity_is_absent_outside_production(): void
    {
        $this->get("/")->assertOk()->assertDontSee("clarity.ms", false);
    }

    public function test_clarity_is_loaded_only_by_the_consent_function_in_production(): void
    {
        $this->app["env"] = "production";
        $html = $this->get("/")->assertOk()->getContent();
        $this->assertStringContainsString("zu3e8kpzxl", $html);
        $this->assertStringContainsString("window.stkLoadClarity();", $html);          // called from stkLoadGtm = after Accepter
        // the Clarity snippet sits inside the function, after its definition, so it cannot run at page load
        $this->assertGreaterThan(strpos($html, "window.stkLoadClarity = function"), strpos($html, "clarity.ms/tag/"));
        $this->get("/confidentialite")->assertOk()->assertSee("Microsoft Clarity", false);
    }

    public function test_register_form_is_masked_for_clarity(): void
    {
        $this->get("/register")->assertOk()->assertSee("data-clarity-mask", false);
    }
}
