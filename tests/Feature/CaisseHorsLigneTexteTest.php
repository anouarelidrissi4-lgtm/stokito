<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CaisseHorsLigneTexteTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_says_the_till_works_without_internet(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('La caisse fonctionne même sans internet.')
            ->assertSee('La caisse fonctionne-t-elle sans internet ?');
    }

    public function test_other_pages_no_longer_say_the_opposite(): void
    {
        $this->get(route('seo.caisse'))->assertOk()
            ->assertDontSee('pas hors connexion')
            ->assertSee('mode hors ligne');
    }
}
