<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Some phone proxies drop the empty X-Livewire header: clearing a search box then crashed the page (2026-12-08). */
class LivewireHeaderTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_search_can_be_cleared_when_the_livewire_header_is_lost(): void
    {
        $this->companyUser('MA');
        $this->client('Oumaima');

        $html = $this->get(route('clients.index', ['q' => 'Ou']))->assertOk()->getContent();
        preg_match_all('/wire:snapshot="([^"]+)"/', $html, $m);
        $snapshot = collect($m[1])->map(fn ($s) => html_entity_decode($s, ENT_QUOTES))
            ->first(fn ($s) => str_starts_with((string) data_get(json_decode($s, true), 'memo.path'), 'clients') && array_key_exists('search', json_decode($s, true)['data']));
        $this->assertNotNull($snapshot);

        // postJson sends no X-Livewire header
        $this->postJson('/livewire/update', ['components' => [['snapshot' => $snapshot, 'updates' => ['search' => ''], 'calls' => []]]])
            ->assertOk()->assertSee('Oumaima');
    }
}
