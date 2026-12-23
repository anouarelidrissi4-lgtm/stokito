<?php

namespace Tests\Feature;

use App\Livewire\Depenses\Index;
use App\Models\Depense;
use App\Support\ArabicUi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** « Repas et café », the company's own categories and today's total on Dépenses (2026-12-23). */
class DepenseCategoriesTest extends TestCase
{
    use RefreshDatabase;

    private function add(string $cat, string $label, float $ttc = 30)
    {
        return Livewire::test(Index::class)->call('create')->set('categorie', $cat)->set('libelle', $label)->set('montant_ttc', $ttc)->call('save');
    }

    public function test_a_meal_and_coffee_category_is_listed(): void
    {
        $this->companyUser('MA');
        $this->add('repas', 'Café de la journée')->assertHasNoErrors();
        $d = Depense::first();
        $this->assertSame('repas', $d->categorie);
        $this->assertSame('Repas et café', $d->categorieLabel());
    }

    public function test_the_company_adds_its_own_category_on_the_fly_and_uses_it(): void
    {
        $this->companyUser('MA');
        $c = Livewire::test(Index::class)->call('create')->set('newCategory', 'Scotch et colle')->call('addCategory')->assertHasNoErrors();
        $key = $c->get('categorie');
        $this->assertStringStartsWith('x:', $key);
        $c->set('libelle', 'Rouleau de scotch')->set('montant_ttc', 12)->call('save')->assertHasNoErrors();
        $this->assertSame('Scotch et colle', Depense::first()->categorieLabel());
        $this->assertArrayHasKey($key, Depense::categories());
        $this->assertSame('autre', array_key_last(Depense::categories()));
    }

    public function test_the_same_name_is_reused_whatever_the_case(): void
    {
        $this->companyUser('MA');
        $c = Livewire::test(Index::class)->call('create')->set('newCategory', 'Gasoil chantier')->call('addCategory');
        $key = $c->get('categorie');
        $c->set('categorie', 'autre')->set('newCategory', 'gasoil CHANTIER')->call('addCategory')->assertSet('categorie', $key);
        $this->assertCount(1, \App\Models\Societe::current()->depense_categories);
        $c->set('categorie', 'autre')->set('newCategory', 'repas ET café')->call('addCategory')->assertSet('categorie', 'repas');
    }

    public function test_an_empty_or_too_long_name_is_refused(): void
    {
        $this->companyUser('MA');
        Livewire::test(Index::class)->call('create')->set('newCategory', '  ')->call('addCategory')->assertHasErrors('newCategory');
        Livewire::test(Index::class)->call('create')->set('newCategory', str_repeat('a', 41))->call('addCategory')->assertHasErrors('newCategory');
        $this->assertEmpty(\App\Models\Societe::current()->depense_categories ?? []);
    }

    public function test_an_unknown_category_key_is_still_refused(): void
    {
        $this->companyUser('MA');
        $this->add('x:inconnue', 'Test')->assertHasErrors('categorie');
    }

    public function test_one_company_does_not_see_the_categories_of_another(): void
    {
        $this->companyUser('MA');
        Livewire::test(Index::class)->call('create')->set('newCategory', 'Secret maison')->call('addCategory');
        $this->assertContains('Secret maison', Depense::categories());
        $this->companyUser('MA');
        $this->assertNotContains('Secret maison', Depense::categories());
    }

    public function test_today_total_counts_only_today(): void
    {
        $this->companyUser('MA');
        $this->add('repas', 'Café', 40);
        $this->add('fournitures', 'Scotch', 15);
        $old = $this->add('autre', 'Ancien', 100);
        Depense::where('libelle', 'Ancien')->update(['date' => now()->subDays(3)->toDateString()]);
        $c = Livewire::test(Index::class);
        $this->assertSame(55.0, (float) $c->viewData('totJour'));
        $c->assertSee('Aujourd’hui');
    }

    public function test_the_texts_have_an_arabic_translation(): void
    {
        foreach (['Repas et café', 'Aujourd’hui', '+ Nouvelle catégorie', 'Ex. : Café, scotch…', 'Nom de catégorie invalide (40 caractères max).', 'Trop de catégories (30 maximum).'] as $fr) {
            $this->assertNotNull(ArabicUi::lookup($fr), $fr);
        }
    }
}
