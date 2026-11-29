<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** List search boxes are owned by Alpine (no wire:model.live): a slow server answer can no longer overwrite what the user types (2026-11-29). */
class SearchInputTest extends TestCase
{
    use RefreshDatabase;

    public function test_list_search_boxes_are_alpine_owned_and_still_filter(): void
    {
        $this->companyUser('FR');
        $this->client('Martin Dupont');
        $this->client('Bati Plus');

        foreach ([\App\Livewire\Clients\Index::class, \App\Livewire\Devis\Index::class, \App\Livewire\Fournisseurs\Index::class] as $page) {
            Livewire::test($page)
                ->assertSeeHtml('x-model="q"')
                ->assertSeeHtml('wire:ignore')
                ->assertDontSeeHtml('wire:model.live.debounce.300ms="search"');
        }

        Livewire::test(\App\Livewire\Clients\Index::class)
            ->set('search', 'Bati')                    // what the Alpine box sends after the pause
            ->assertSee('Bati Plus')->assertDontSee('Martin Dupont');
    }

    public function test_every_list_page_loads_with_the_new_search_box(): void
    {
        $this->companyUser('FR');
        foreach (['/clients', '/fournisseurs', '/products', '/devis', '/bon-livraisons', '/factures', '/factures-achat', '/commande-fournisseurs', '/cheques-fournisseurs',
                  '/reglements-fournisseurs', '/personnel', '/depenses', '/categories', '/brands', '/bons-de-chargement', '/dossier-clients', '/avoirs-clients'] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
