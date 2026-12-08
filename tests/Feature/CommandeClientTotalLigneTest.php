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
}
