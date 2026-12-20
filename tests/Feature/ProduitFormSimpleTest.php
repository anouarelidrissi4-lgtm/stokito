<?php

namespace Tests\Feature;

use App\Livewire\Products\Index as Products;
use App\Models\Product;
use App\Models\Societe;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** « Formulaire simple » on Produits (2026-12-20): a company can hide everything but the five basic fields. */
class ProduitFormSimpleTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_form_by_default(): void
    {
        $this->companyUser();

        Livewire::test(Products::class)->call('create')
            ->assertSee('Automatique si vide')->assertSee('Ex. : Barre de 6 m')->assertSee('TVA du produit')->assertSee('Prix de vente Gros')
            ->assertSee('Aucun — ou chercher un fournisseur')->assertSee('Ajouter une photo')
            ->assertSee('Formulaire simple');
    }

    public function test_toggle_is_saved_on_the_company_and_hides_the_extras(): void
    {
        $this->companyUser();

        $c = Livewire::test(Products::class)->call('basculerSimple')->call('create');
        $this->assertTrue((bool) Societe::current()->fresh()->produit_form_simple);
        $c->assertSee('Formulaire complet')->assertSee('Prix de vente TTC')->assertSee("Prix d'achat", false)->assertSee('Stock initial')->assertSee("Seuil d'alerte", false)
            ->assertDontSee('Automatique si vide')->assertDontSee('Ex. : Barre de 6 m')->assertDontSee('TVA du produit')->assertDontSee('Aucun — ou chercher un fournisseur')
            ->assertDontSee('Prix de vente Gros')->assertDontSee('Ajouter une photo')->assertDontSee('Poids (KG/ML)');

        // still simple on the next visit, and back to the full form with a second click
        Livewire::test(Products::class)->call('create')->assertDontSee('Automatique si vide')
            ->call('basculerSimple')->assertSee('Automatique si vide')->assertSee('Formulaire simple');
    }

    public function test_a_product_is_saved_from_the_simple_form(): void
    {
        $this->companyUser();
        Livewire::test(Products::class)->call('basculerSimple')->call('create')
            ->set('name', 'Colle blanche')->set('purchase_price', 8)->set('sale_price', 12)->set('stock_qty', 20)->set('stock_alert_threshold', 5)
            ->call('save')->assertHasNoErrors();

        $p = Product::where('name', 'Colle blanche')->firstOrFail();
        $this->assertSame('P-00001', $p->reference);
        $this->assertSame(20, (int) $p->stock_qty);
        $this->assertSame(5, (int) $p->stock_alert_threshold);
    }

    public function test_editing_in_the_simple_form_keeps_the_hidden_fields(): void
    {
        $this->companyUser();
        $p = Product::create(['reference' => 'X-1', 'name' => 'Tube', 'unit' => 'm', 'barcode' => '123456', 'conditionnement' => 'Barre de 6 m',
            'purchase_price' => 5, 'sale_price' => 9, 'wholesale_price' => 8, 'tva_rate' => 10, 'stock_qty' => 3]);

        Livewire::test(Products::class)->call('basculerSimple')->call('edit', $p->id)->set('sale_price', 10)->call('save')->assertHasNoErrors();

        $p = $p->fresh();
        $this->assertSame('10.00', number_format((float) $p->sale_price, 2, '.', ''));
        $this->assertSame('123456', $p->barcode);
        $this->assertSame('m', $p->unit);
        $this->assertSame('Barre de 6 m', $p->conditionnement);
        $this->assertSame(8.0, (float) $p->wholesale_price);
        $this->assertSame(10.0, (float) $p->tva_rate);
    }

    public function test_only_who_manages_the_company_can_switch(): void
    {
        $this->companyUser();
        // an employee: can create products, not allowed to manage the company
        $emp = new \App\Models\User();
        $emp->forceFill(['name' => 'Employé', 'email' => uniqid('e').'@example.test', 'password' => bcrypt('secret-pass-123'), 'role' => 'user', 'status' => 'active',
            'project_id' => auth()->user()->project_id, 'is_demo' => false, 'email_verified_at' => now()])->save();
        $emp->forceFill(['permissions' => ['produits_consulter', 'produits_creer', 'produits_edition']])->save();
        $this->actingAs($emp);

        Livewire::test(Products::class)->call('create')->assertDontSee('Formulaire simple')
            ->call('basculerSimple')->assertStatus(403);
        $this->assertFalse((bool) Societe::current()->fresh()->produit_form_simple);
    }
}
