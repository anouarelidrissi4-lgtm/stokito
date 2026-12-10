<?php

namespace Tests\Feature;

use App\Livewire\CommandesClients\Form;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Each line of a customer order shows its total (2026-12-08). */
class CommandeClientTotalLigneTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_line_total_follows_quantity_and_price(): void
    {
        $this->companyUser('MA');
        Livewire::test(Form::class)->assertSee('Total ligne')
            ->set('items.0.quantity', 7)->set('items.0.unit_price', 12.5)->assertSee('87,50');
    }

    public function test_customer_orders_leave_the_sidebar_for_an_icon_above_ajouter_on_the_dashboard(): void
    {
        $this->companyUser('MA');
        $html = $this->get(route('dashboard'))->assertOk()->assertSee('data-sp="header-commandes"', false)->getContent();
        $this->assertStringContainsString(route('commandes-clients.index'), $html);
        $this->assertStringNotContainsString('Liste des commandes clients', $html);
        $this->assertStringNotContainsString('Ajouter une commande client', $html);
        $this->assertLessThan(strpos($html, 'aria-haspopup="true"'), strpos($html, 'data-sp="header-commandes"'));   // above the « Ajouter » button
        $this->get(route('commandes-clients.index'))->assertOk()->assertDontSee('data-sp="header-commandes"', false);
        $this->get(route('commandes-clients.index'))->assertOk()->assertSee('Ajouter une commande client');
    }

    public function test_pieces_by_length_give_the_quantity_the_unit_is_shown_and_the_delivery_note_keeps_them(): void
    {
        $this->companyUser('MA');
        $c = $this->client('Martin');
        $tube = $this->product('Tube', 500, 10, 24);
        $tube->update(['unit' => 'Mètre Linéaire', 'longueur' => 6]);

        Livewire::test(Form::class)->set('client_id', $c->id)->set('items.0.product_id', $tube->id)
            ->assertSee('Longueur (m)', false)->assertSee('Mètre Linéaire')->assertSet('items.0.quantity', 6.0)
            ->set('items.0.nombre', 10)->assertSet('items.0.quantity', 60.0)->call('save')->assertHasNoErrors();
        $cmd = \App\Models\CommandeClient::with('items')->sole();
        $this->assertEquals([10, 6, 60], [$cmd->items[0]->nombre, $cmd->items[0]->longueur, $cmd->items[0]->quantity]);
        Livewire::test(Form::class, ['commandeId' => $cmd->id])->assertSet('items.0.nombre', 10.0)->assertSet('items.0.longueur', 6.0);
        // typing the quantity directly drops the piece detail
        Livewire::test(Form::class, ['commandeId' => $cmd->id])->set('items.0.quantity', 12)->call('save')->assertHasNoErrors();
        $this->assertNull($cmd->fresh()->items->first()->nombre);

        // the delivery note made from the order starts with the same pieces
        $cmd->items()->update(['nombre' => 10, 'longueur' => 6, 'quantity' => 60]);
        $this->get(route('bon-livraisons.create', ['commande' => $cmd->id]))->assertOk();
        Livewire::withQueryParams(['commande' => $cmd->id])->test(\App\Livewire\BonLivraisons\Form::class)->assertSet('items.0.nombre', 10.0)->assertSet('items.0.quantity', 60.0);
    }
}
