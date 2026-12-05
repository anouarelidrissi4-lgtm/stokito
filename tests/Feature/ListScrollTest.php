<?php

namespace Tests\Feature;

use App\Livewire\Clients\Index;
use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Dashboard lists are one page that grows while scrolling (2026-12-05). */
class ListScrollTest extends TestCase
{
    use RefreshDatabase;

    public function test_rows_are_added_while_scrolling_and_a_search_starts_again(): void
    {
        $this->companyUser('MA');
        foreach (range(1, 120) as $n) {
            $this->client(sprintf('Zed %03d', $n));
        }
        $this->assertSame(120, Client::count());

        $c = Livewire::test(Index::class)->assertSee('Afficher la suite (50 / 120)');
        $c->call('loadMore')->assertSee('Afficher la suite (100 / 120)');
        $c->call('loadMore')->assertDontSee('Afficher la suite');
        $c->set('search', 'Zed 1')->assertSet('shown', 50);
    }

    public function test_no_dashboard_list_uses_page_numbers_any_more(): void
    {
        foreach (glob(app_path('Livewire/*/*.php')) as $file) {
            if (! str_ends_with(str_replace('\\', '/', $file), 'Livewire/Blog/Index.php')) {
                $this->assertStringNotContainsString('WithPagination', file_get_contents($file), $file);
            }
        }
    }
}
