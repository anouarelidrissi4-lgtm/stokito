<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class EndDateTodayTest extends TestCase
{
    use RefreshDatabase;

    public function test_au_is_today_until_changed_and_picking_du_leaves_it(): void
    {
        $this->companyUser('MA');
        $c = $this->client('Martin');
        $today = now()->format('Y-m-d');

        foreach ([
            [\App\Livewire\ReglementsClients\Index::class, 'dateStart', 'dateEnd', []],
            [\App\Livewire\FacturesAchat\Index::class, 'dateStart', 'dateEnd', []],
            [\App\Livewire\ReglementsFournisseurs\Index::class, 'from', 'to', []],
            [\App\Livewire\DossierClients\Show::class, 'from', 'to', ['clientId' => $c->id]],
        ] as [$page, $du, $au, $params]) {
            Livewire::test($page, $params)
                ->assertSet($du, '')->assertSet($au, $today)
                ->set($du, '2026-01-05')->assertSet($au, $today)
                ->set($au, '2026-01-31')->assertSet($du, '2026-01-05')
                ->call('resetFilters')->assertSet($du, '')->assertSet($au, $today);
        }

        // « Toutes les dates » also ends today
        Livewire::test(\App\Livewire\ReglementsFournisseurs\Index::class)
            ->set('periode', 'annee_precedente')->set('periode', '')->assertSet('from', '')->assertSet('to', $today);

        // an « au » already in the address is kept
        Livewire::withQueryParams(['au' => '2026-01-31'])
            ->test(\App\Livewire\DossierClients\Show::class, ['clientId' => $c->id])->assertSet('to', '2026-01-31');
    }
}
