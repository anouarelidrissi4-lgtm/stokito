<?php

namespace Tests\Feature;

use App\Models\BonLivraison;
use App\Models\Societe;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Till tickets sent to a Bluetooth thermal printer through RawBT (option in Ma Société). */
class TicketBluetoothTest extends TestCase
{
    use RefreshDatabase;

    private function ticketUrl(): string
    {
        $c = $this->client('Vendeur Hamza');
        $bl = BonLivraison::create(['client_id' => $c->id, 'numero' => 'BL-1', 'date' => now()->toDateString(), 'show_prices' => true,
            'status' => 'delivered', 'total_ht' => 100, 'total' => 100, 'tva_rate' => 0, 'sans_tva' => true]);

        return route('bon-livraisons.ticket', $bl->id);
    }

    public function test_the_button_is_absent_until_switched_on(): void
    {
        $this->companyUser('MA');
        $url = $this->ticketUrl();

        $this->get($url)->assertOk()->assertDontSee('Imprimer (Bluetooth)')->assertDontSee('rawbt');

        Societe::current()->update(['ticket_bluetooth' => '80']);
        $this->get($url)->assertOk()->assertSee('Imprimer (Bluetooth)')->assertSee('data-dots="576"', false)
            ->assertSee('scheme=rawbt;package=ru.a402d.rawbtprinter', false);

        Societe::current()->update(['ticket_bluetooth' => '58']);
        $this->get($url)->assertOk()->assertSee('data-dots="384"', false);
    }

    public function test_ma_societe_saves_the_paper_width(): void
    {
        $this->companyUser('MA');
        $edit = Livewire::test(\App\Livewire\Societe\Edit::class)->assertSee('impression Bluetooth')->set('name', 'Distribution Test');

        $edit->set('ticket_bluetooth', '58')->call('save')->assertHasNoErrors();
        $this->assertSame('58', Societe::current()->fresh()->ticket_bluetooth);

        $edit->set('ticket_bluetooth', '')->call('save')->assertHasNoErrors();
        $this->assertNull(Societe::current()->fresh()->ticket_bluetooth);

        $edit->set('ticket_bluetooth', 'xx')->call('save')->assertHasNoErrors();
        $this->assertNull(Societe::current()->fresh()->ticket_bluetooth);
    }

    public function test_printable_lists_get_the_button_too(): void
    {
        $this->companyUser('MA');
        $this->client('Vendeur Hamza');

        foreach (['dossier-clients.print', 'clients.print'] as $route) {
            $this->get(route($route))->assertOk()->assertDontSee('Imprimer (Bluetooth)');
        }

        Societe::current()->update(['ticket_bluetooth' => '80']);
        foreach (['dossier-clients.print', 'clients.print'] as $route) {
            $this->get(route($route))->assertOk()->assertSee('Imprimer (Bluetooth)')->assertSee('window.ticketBluetooth) window.print()', false);
        }
    }
}
