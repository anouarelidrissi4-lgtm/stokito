<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Row selection on the lists (2026-12-05). */
class RowSelectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_lists_show_a_box_per_row(): void
    {
        $this->companyUser('MA');
        $p = $this->product('S1');
        $c = $this->client('Alpha');
        \App\Models\Brand::create(['name' => 'Marque S']);
        \App\Models\Category::create(['name' => 'Cat S']);
        \App\Models\Fournisseur::create(['name' => 'Four S']);

        foreach (['Products', 'Clients', 'Brands', 'Categories', 'Fournisseurs'] as $list) {
            $html = Livewire::test('App\\Livewire\\'.$list.'\\Index')->html();
            $this->assertStringContainsString('class="sp-pick ', $html, $list);
            $this->assertStringContainsString('sp-pick-all', $html, $list);
        }
        $this->get(route('products.index'))->assertOk()->assertSee('sp-pick-bar', false);
    }

    public function test_selected_rows_are_deleted_by_the_same_rules_as_one_row(): void
    {
        $this->companyUser('MA');
        $free = $this->client('Libre');
        $other = $this->client('Libre 2');
        $used = $this->client('Utilise');
        $p = $this->product('S2');
        $d = \App\Models\BonLivraison::create(['client_id' => $used->id, 'numero' => 'BL-1', 'date' => now(), 'status' => 'draft', 'tva_rate' => 20,
            'remise_type' => 'fixed', 'remise_value' => 0]);

        Livewire::test(\App\Livewire\Products\Index::class)->call('deleteSelection', [$p->id]);
        $this->assertNull(Product::find($p->id));

        Livewire::test(\App\Livewire\Clients\Index::class)->call('deleteSelection', [$free->id, $other->id, $used->id, 999999]);
        $this->assertSame([$used->id], Client::whereIn('id', [$free->id, $other->id, $used->id])->pluck('id')->all());
        $this->assertNotNull(\App\Models\BonLivraison::find($d->id));
    }

    public function test_a_client_or_supplier_with_documents_is_never_deleted(): void
    {
        $this->companyUser('MA');
        $c = $this->client('Avec facture');
        $f = \App\Models\Facture::create(['client_id' => $c->id, 'numero' => 'FAC-9', 'date' => now(), 'tva_rate' => 20, 'status' => 'brouillon', 'remise_type' => 'fixed', 'remise_value' => 0]);
        Livewire::test(\App\Livewire\Clients\Index::class)->call('delete', $c->id);
        $this->assertNotNull(Client::find($c->id));
        $this->assertNotNull(\App\Models\Facture::find($f->id));

        $four = \App\Models\Fournisseur::create(['name' => 'Avec commande']);
        \App\Models\CommandeFournisseur::create(['fournisseur_id' => $four->id, 'numero' => 'CF-9', 'date' => now(), 'status' => 'draft', 'tva_rate' => 20, 'total' => 0]);
        Livewire::test(\App\Livewire\Fournisseurs\Index::class)->call('delete', $four->id);
        $this->assertNotNull(\App\Models\Fournisseur::find($four->id));
    }

    public function test_selection_respects_permissions_and_never_reaches_another_company(): void
    {
        $this->companyUser('MA');
        $theirs = $this->product('T1');

        $this->companyUser('MA', [], ['role' => 'user', 'permissions' => ['produits_consulter']]);
        Livewire::test(\App\Livewire\Products\Index::class)->call('deleteSelection', [$theirs->id]);   // an employee never deletes (2026-12-14)

        $this->companyUser('MA');
        Livewire::test(\App\Livewire\Products\Index::class)->call('deleteSelection', [$theirs->id]);
        $this->assertNotNull(Product::withoutGlobalScopes()->find($theirs->id));
    }
}
