<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AndroidAppTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_account_deletion_page_is_public(): void
    {
        $this->get('/suppression-compte')->assertOk()
            ->assertSee('Supprimer votre compte Stokito')
            ->assertSee('contact@stokito.com');
    }

    public function test_pages_carry_the_android_app_mode(): void
    {
        foreach (['/', '/login', '/confidentialite'] as $url) {
            $this->get($url)->assertOk()->assertSee('android-app://com.stokito.app', false);
        }
    }
}
