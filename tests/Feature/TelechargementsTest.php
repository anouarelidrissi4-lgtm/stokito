<?php

namespace Tests\Feature;

use App\Livewire\Products\Index as Products;
use App\Models\BonLivraison;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Printing and downloading: the company admin, and the users he gives the right to (2026-12-08). */
class TelechargementsTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_who_has_the_right_prints_and_downloads(): void
    {
        $admin = $this->companyUser('MA');
        $this->product('FER10');
        $bl = BonLivraison::create(['numero' => 'BL-1', 'client_id' => $this->client('Amal')->id, 'date' => now()->toDateString(), 'status' => 'draft', 'total' => 0, 'total_ht' => 0, 'tva_rate' => 0, 'show_prices' => true]);
        $addresses = [route('bon-livraisons.pdf', $bl->id), route('bon-livraisons.print'), route('clients.print'), route('products.print'), route('bon-livraisons.pdf-selection', ['ids' => $bl->id])];
        $this->get($addresses[0])->assertOk();

        $rights = ['bl_consulter', 'produits_consulter', 'gestion_clients'];
        $admin->forceFill(['role' => 'user', 'permissions' => $rights])->save();
        $this->actingAs($admin->fresh());
        foreach ($addresses as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->get(route('bon-livraisons.index'))->assertOk()->assertSee('sp-no-dl', false);
        Livewire::test(Products::class)->call('exportExcel')->assertForbidden();

        $admin->forceFill(['permissions' => [...$rights, 'telecharger']])->save();
        $this->actingAs($admin->fresh());
        foreach ($addresses as $url) {
            $this->get($url)->assertOk();
        }
        $this->get(route('bon-livraisons.index'))->assertOk()->assertDontSee('sp-no-dl', false);
    }
}
