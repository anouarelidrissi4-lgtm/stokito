<?php

namespace Tests\Feature;

use App\Livewire\Products\Index as Products;
use App\Livewire\Societe\Edit as SocieteEdit;
use App\Models\Product;
use App\Models\Societe;
use App\Support\ProductFormFields;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Product form fields chosen per company in Ma Société (2026-12-21; started as « Formulaire simple » on 2026-12-20). */
class ProduitFormSimpleTest extends TestCase
{
    use RefreshDatabase;

    private function hide(array $shown): void
    {
        Societe::current()->update(['produit_form_hidden' => ProductFormFields::hiddenFor($shown)]);
        Societe::flushCurrent();
    }

    public function test_full_form_by_default(): void
    {
        $this->companyUser();

        Livewire::test(Products::class)->call('create')
            ->assertSee('Automatique si vide')->assertSee('Ex. : Barre de 6 m')->assertSee('TVA du produit')->assertSee('Prix de vente Gros')
            ->assertSee('Aucun — ou chercher un fournisseur')->assertSee('Ajouter une photo')->assertSee('Formulaire simple')->assertSee('Choisir les champs');
    }

    public function test_shortcut_switches_between_simple_and_all_fields(): void
    {
        $this->companyUser();

        $c = Livewire::test(Products::class)->call('basculerSimple')->call('create');
        $this->assertSame(ProductFormFields::hiddenFor(ProductFormFields::SIMPLE_SHOWN), Societe::current()->fresh()->hiddenProductFields());
        $c->assertSee('Tous les champs')->assertSee('Prix de vente TTC')->assertSee("Prix d'achat", false)->assertSee('Stock initial')->assertSee("Seuil d'alerte", false)
            ->assertDontSee('Automatique si vide')->assertDontSee('Ex. : Barre de 6 m')->assertDontSee('TVA du produit')->assertDontSee('Aucun — ou chercher un fournisseur')
            ->assertDontSee('Prix de vente Gros')->assertDontSee('Ajouter une photo')->assertDontSee('Poids (KG/ML)');

        Livewire::test(Products::class)->call('create')->assertDontSee('Automatique si vide')
            ->call('basculerSimple')->assertSee('Automatique si vide')->assertSee('Formulaire simple');
        $this->assertSame(ProductFormFields::OPT_IN, Societe::current()->fresh()->hiddenProductFields());
    }

    public function test_company_can_keep_only_the_reference_and_the_name(): void
    {
        $this->companyUser();
        $this->hide(['reference']);

        Livewire::test(Products::class)->call('create')
            ->assertSee('Référence')->assertSee('Désignation')
            ->assertDontSee('Code-barres')->assertDontSee('Ajouter une photo')->assertDontSee('Prix de vente TTC')->assertDontSee('Stock initial')
            ->assertDontSee("Seuil d'alerte", false)->assertDontSee('Aucun — ou chercher un fournisseur')->assertDontSee('Aucune (écrire pour chercher)')->assertDontSee('Sans marque')
            ->set('reference', 'REF-9')->set('name', 'Vis 6x40')->call('save')->assertHasNoErrors();

        $p = Product::where('name', 'Vis 6x40')->firstOrFail();
        $this->assertSame('REF-9', $p->reference);
        $this->assertSame(0, (int) $p->stock_qty);
        $this->assertSame(0.0, (float) $p->sale_price);
    }

    public function test_name_only_form_gets_an_automatic_reference(): void
    {
        $this->companyUser();
        $this->hide([]);

        Livewire::test(Products::class)->call('create')->assertDontSee('Automatique si vide')
            ->set('name', 'Colle blanche')->call('save')->assertHasNoErrors();

        $this->assertSame('P-00001', Product::where('name', 'Colle blanche')->firstOrFail()->reference);
    }

    public function test_editing_with_hidden_fields_keeps_their_values(): void
    {
        $this->companyUser();
        $p = Product::create(['reference' => 'X-1', 'name' => 'Tube', 'unit' => 'm', 'barcode' => '123456', 'conditionnement' => 'Barre de 6 m',
            'purchase_price' => 5, 'sale_price' => 9, 'wholesale_price' => 8, 'tva_rate' => 10, 'stock_qty' => 3]);
        $this->hide(['reference']);

        Livewire::test(Products::class)->call('edit', $p->id)->set('name', 'Tube rond')->call('save')->assertHasNoErrors();

        $p = $p->fresh();
        $this->assertSame('Tube rond', $p->name);
        $this->assertSame('X-1', $p->reference);
        $this->assertSame('123456', $p->barcode);
        $this->assertSame('m', $p->unit);
        $this->assertSame('Barre de 6 m', $p->conditionnement);
        $this->assertSame(9.0, (float) $p->sale_price);
        $this->assertSame(8.0, (float) $p->wholesale_price);
        $this->assertSame(10.0, (float) $p->tva_rate);
        $this->assertSame(3, (int) $p->stock_qty);
    }

    public function test_ma_societe_saves_the_checklist_and_presets_work(): void
    {
        $this->companyUser();

        $c = Livewire::test(SocieteEdit::class);
        $this->assertSame(ProductFormFields::shownFor(ProductFormFields::OPT_IN), $c->get('produit_form_shown'));

        $c->call('produitPreset', 'reference')->assertSet('produit_form_shown', ['reference'])->call('save')->assertHasNoErrors();
        $this->assertSame(ProductFormFields::hiddenFor(['reference']), Societe::current()->fresh()->hiddenProductFields());

        // a hand-made choice
        Livewire::test(SocieteEdit::class)->assertSet('produit_form_shown', ['reference'])
            ->set('produit_form_shown', ['reference', 'sale_price', 'photo'])->call('save');
        $this->assertSame(['reference', 'photo', 'sale_price'], ProductFormFields::shownFor(Societe::current()->fresh()->hiddenProductFields()));

        Livewire::test(SocieteEdit::class)->call('produitPreset', 'tout')->call('save');
        $this->assertSame([], Societe::current()->fresh()->hiddenProductFields());
    }

    public function test_business_presets_keep_what_each_trade_needs(): void
    {
        $this->companyUser();
        $presets = ProductFormFields::presets();

        $fer = $presets['fer-bois']['shown'];
        $this->assertContains('poids', $fer);
        $this->assertContains('longueur', $fer);
        $this->assertNotContains('barcode', $fer);
        $this->assertNotContains('photo', $fer);

        $para = $presets['parapharmacie']['shown'];
        $this->assertContains('barcode', $para);
        $this->assertContains('brand', $para);
        $this->assertNotContains('poids', $para);
        $this->assertNotContains('longueur', $para);
        $this->assertNotContains('type', $para);

        foreach ($presets as $p) {
            $this->assertSame([], array_diff($p['shown'], array_keys(ProductFormFields::FIELDS)), $p['label']);
        }

        // « Type d'activité » dropdown in Ma Société
        $c = Livewire::test(SocieteEdit::class)->assertSet('produit_activite', '')
            ->set('produit_activite', 'parapharmacie')->assertSet('produit_form_shown', $para)->assertSee("Type d'activité", false);
        $c->set('produit_form_shown', array_merge($para, ['poids']))->assertSet('produit_activite', '')
            ->set('produit_form_shown', $para)->assertSet('produit_activite', 'parapharmacie')->call('save');
        Livewire::test(SocieteEdit::class)->assertSet('produit_activite', 'parapharmacie');
        Livewire::test(Products::class)->call('create')->assertSee('Code-barres')->assertSee('Marque')
            ->assertDontSee('Poids (KG/ML)')->assertDontSee('Longueur (m)')->assertDontSee('Conditionnement');
    }

    public function test_company_that_used_the_old_simple_toggle_keeps_the_simple_look(): void
    {
        $this->companyUser();
        Societe::current()->forceFill(['produit_form_simple' => true, 'produit_form_hidden' => null])->save();
        Societe::flushCurrent();

        $this->assertSame(ProductFormFields::hiddenFor(ProductFormFields::SIMPLE_SHOWN), Societe::current()->hiddenProductFields());
    }

    public function test_only_who_manages_the_company_can_use_the_shortcut(): void
    {
        $this->companyUser();
        $emp = new \App\Models\User();
        $emp->forceFill(['name' => 'Employé', 'email' => uniqid('e').'@example.test', 'password' => bcrypt('secret-pass-123'), 'role' => 'user', 'status' => 'active',
            'project_id' => auth()->user()->project_id, 'is_demo' => false, 'email_verified_at' => now()])->save();
        $emp->forceFill(['permissions' => ['produits_consulter', 'produits_creer', 'produits_edition']])->save();
        $this->actingAs($emp);

        Livewire::test(Products::class)->call('create')->assertDontSee('Formulaire simple')->assertDontSee('Choisir les champs')
            ->call('basculerSimple')->assertStatus(403);
        $this->assertSame(ProductFormFields::OPT_IN, Societe::current()->fresh()->hiddenProductFields());
    }
}
