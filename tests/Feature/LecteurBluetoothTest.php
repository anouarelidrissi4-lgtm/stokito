<?php

namespace Tests\Feature;

use App\Livewire\Caisse\Pos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Bluetooth / USB barcode reader on the till (2026-12-26): help panel, and the scan sent as search + addByCode. */
class LecteurBluetoothTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_till_explains_how_to_connect_a_reader(): void
    {
        $this->companyUser('MA', ['caisse_enabled' => true]);
        Livewire::test(Pos::class)->assertSee('Lecteur Bluetooth')->assertSee('En attente d’un scan…')->assertSeeHtml('x-data="lecteurCodes"');
    }

    public function test_a_known_code_goes_on_the_ticket_and_an_unknown_one_is_shown(): void
    {
        $this->companyUser('MA', ['caisse_enabled' => true]);
        $this->product('GEL-1', 12, 5, 35)->forceFill(['barcode' => '6111222333444'])->save();
        Livewire::test(Pos::class)
            ->set('search', '6111222333444')->call('addByCode')->assertCount('cart', 1)->assertSet('search', '')
            ->set('search', '6119999999999')->call('addByCode')->assertCount('cart', 1)->assertSee('6119999999999');
    }

    public function test_every_text_of_the_panel_exists_in_arabic(): void
    {
        $ar = require base_path('lang/ar_ui.php');
        $flat = json_encode($ar, JSON_UNESCAPED_UNICODE);
        foreach (['Lecteur Bluetooth', 'Connecter un lecteur Bluetooth', 'En attente d’un scan…', 'Le lecteur marche.', 'Terminé'] as $t) {
            $this->assertStringContainsString('"'.$t.'":', $flat);
        }
    }
}
