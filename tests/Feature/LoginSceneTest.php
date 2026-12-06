<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The animated panel on the login page (2026-12-06). */
class LoginSceneTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_and_register_show_the_animated_tour(): void
    {
        foreach (['/login', '/register'] as $url) {
            $this->get($url)->assertOk()->assertSee('class="ls"', false)->assertSee('FER-RD-10');
        }
    }

    public function test_the_tour_is_translated(): void
    {
        $this->withSession(['locale' => 'en'])->get('/login')->assertOk();
        $en = json_decode(file_get_contents(lang_path('en.json')), true);
        $ar = json_decode(file_get_contents(lang_path('ar.json')), true);
        foreach (['Ventes du mois', 'Payée', 'En attente', 'Stock bas', 'Facture envoyée sur WhatsApp'] as $k) {
            $this->assertArrayHasKey($k, $en);
            $this->assertArrayHasKey($k, $ar);
        }
    }
}
