<?php

namespace Tests\Feature;

use App\Livewire\Products\Index;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** The product list is one page that grows while scrolling (2026-12-05). */
class ProductListScrollTest extends TestCase
{
    use RefreshDatabase;

    public function test_rows_are_added_as_one_scrolls_and_a_search_starts_again(): void
    {
        $this->companyUser('MA');
        foreach (range(1, 130) as $n) {
            $this->product(sprintf('R%03d', $n));
        }

        $c = Livewire::test(Index::class)->assertSee('130 produit(s)')->assertSee('Produit R100')->assertDontSee('Produit R101')
            ->assertSee('Afficher la suite (100 / 130)');
        $c->call('loadMore')->assertSee('Produit R130')->assertSee('Produit R001')->assertDontSee('Afficher la suite');
        $c->set('search', 'R12')->assertSet('shown', Index::STEP)->assertSee('Produit R129')->assertDontSee('Produit R001');
    }

    public function test_the_category_filter_also_applies_to_the_search(): void
    {
        $this->companyUser('MA');
        $tubes = Category::create(['name' => 'Tubes']);
        $this->product('AAA');
        $this->product('AAB')->update(['category_id' => $tubes->id]);

        Livewire::test(Index::class)->set('categoryFilter', (string) $tubes->id)->set('search', 'AA')
            ->assertSee('Produit AAB')->assertDontSee('Produit AAA')->assertSee('1 produit(s)');
    }
}
