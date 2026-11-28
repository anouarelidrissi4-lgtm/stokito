<?php

namespace Tests\Feature;

use App\Livewire\Caisse\Pos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Caisse search box (2026-11-28): the text belongs to the browser; the server tells it when to empty the box. */
class CaisseSearchBoxTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_box_is_owned_by_the_browser_and_emptied_after_a_scan(): void
    {
        $this->companyUser('MA', ['caisse_enabled' => true]);
        $p = $this->product('TUBE-40');

        $c = Livewire::test(Pos::class);
        $c->assertSeeHtml('wire:ignore x-data="{ q:')->assertDontSeeHtml('wire:model.live.debounce.250ms="search"');

        // typing a few letters filters the products, nothing is emptied
        $c->set('search', 'TUBE')->assertSee('Produit TUBE-40')->assertNotDispatched('pos-search');

        // Enter on an exact reference adds the product and empties the box in the browser too
        $c->set('search', 'TUBE-40')->call('addByCode')->assertSet('search', '')->assertDispatched('pos-search', q: '');
        $this->assertSame($p->id, (int) $c->get('cart')[0]['product_id']);
    }
}
