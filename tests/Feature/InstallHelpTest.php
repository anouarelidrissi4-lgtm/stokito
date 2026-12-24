<?php

namespace Tests\Feature;

use App\Support\ArabicUi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** « Installer l'application » stays available on a phone, with a hand-written help card (2026-12-24). */
class InstallHelpTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_page_has_the_install_button_and_both_help_cards(): void
    {
        $this->companyUser('MA');
        $this->get(route('dashboard'))->assertOk()
            ->assertSee('data-stk-install', false)
            ->assertSee('id="stk-ios-help"', false)
            ->assertSee('id="stk-android-help"', false)
            ->assertSee('Installer Stokito sur le téléphone')
            ->assertSee("pointer: coarse", false);
    }

    public function test_arabic_texts_exist(): void
    {
        $this->assertNotNull(ArabicUi::lookup('Installer Stokito sur le téléphone'));
        $this->assertNotNull(ArabicUi::lookup('Dans Chrome, touchez le menu ⋮ puis « Installer l’application » (ou « Ajouter à l’écran d’accueil »). Si Stokito est déjà installé, ouvrez-le depuis son icône.'));
    }
}
