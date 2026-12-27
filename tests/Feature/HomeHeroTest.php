<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeHeroTest extends TestCase
{
    use RefreshDatabase;

    public function test_hero_uses_the_screens_of_the_country_and_says_offline(): void
    {
        $this->get('/?pays=fr')->assertOk()->assertSee('hero-dashboard-fr.webp', false)->assertSee('hero-caisse-fr.webp', false)
            ->assertDontSee('hero-dashboard-ma', false)->assertSee('même sans internet.')->assertSee('Rien à installer');
        $this->get('/?pays=ma')->assertOk()->assertSee('hero-dashboard-ma.webp', false)->assertSee('hero-caisse-ma.webp', false);
        foreach (['dashboard-fr', 'dashboard-ma', 'caisse-fr', 'caisse-ma'] as $f) {
            $this->assertFileExists(public_path("images/screens/hero-$f.webp"));
        }
    }
}
