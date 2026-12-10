<?php

namespace Tests\Feature;

use App\Livewire\CommandesClients\Index;
use App\Models\CommandeClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CommandesClientsDateTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_list_opens_on_today_and_the_other_days_are_one_click_away(): void
    {
        $this->companyUser();
        $c = $this->client();
        CommandeClient::create(['client_id' => $c->id, 'numero' => 'CMD-AUJOURDHUI', 'date' => now(), 'status' => 'attente', 'total_ht' => 10, 'total' => 12]);
        CommandeClient::create(['client_id' => $c->id, 'numero' => 'CMD-ANCIENNE', 'date' => now()->subDays(20), 'status' => 'attente', 'total_ht' => 10, 'total' => 12]);

        Livewire::test(Index::class)
            ->assertSet('dateStart', now()->format('Y-m-d'))->assertSet('dateEnd', now()->format('Y-m-d'))
            ->assertSee('CMD-AUJOURDHUI')->assertDontSee('CMD-ANCIENNE')
            ->call('showAll')->assertSee('CMD-ANCIENNE')->assertSee('CMD-AUJOURDHUI')
            ->set('dateStart', now()->subDays(25)->format('Y-m-d'))->set('dateEnd', now()->subDays(10)->format('Y-m-d'))
            ->assertSee('CMD-ANCIENNE')->assertDontSee('CMD-AUJOURDHUI')
            ->call('resetFilters')->assertSee('CMD-AUJOURDHUI')->assertDontSee('CMD-ANCIENNE');
    }
}
