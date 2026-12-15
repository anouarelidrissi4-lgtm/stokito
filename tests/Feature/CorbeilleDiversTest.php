<?php

namespace Tests\Feature;

use App\Livewire\Corbeille\Index;
use App\Models\Category;
use App\Models\Depense;
use App\Models\MouvementBancaire;
use App\Models\TresorerieCompte;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Trash, phase 3: expenses, categories and treasury accounts (2026-12-15). */
class CorbeilleDiversTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_expense_goes_to_the_trash_and_its_treasury_movement_comes_back_with_it(): void
    {
        $this->companyUser('MA');
        $compte = TresorerieCompte::create(['name' => 'Caisse']);
        $d = Depense::create(['date' => now()->toDateString(), 'categorie' => 'autre', 'libelle' => 'Loyer décembre', 'montant_ttc' => 500, 'montant_tva' => 0, 'tresorerie_compte_id' => $compte->id]);
        $d->syncTresorerie();
        $this->assertSame(1, MouvementBancaire::where('reference_type', 'depense')->count());

        $d->delete();
        $this->assertNull(Depense::find($d->id));
        $this->assertSame(0, MouvementBancaire::where('reference_type', 'depense')->count());

        Livewire::test(Index::class)->assertSee('Loyer décembre')->call('restaurer', 'depense', $d->id);
        $this->assertNotNull(Depense::find($d->id));
        $this->assertSame(1, MouvementBancaire::where('reference_type', 'depense')->where('reference_id', $d->id)->count());
    }

    public function test_a_category_and_a_treasury_account_can_be_brought_back(): void
    {
        $this->companyUser('MA');
        $cat = Category::create(['name' => 'Peintures']);
        $compte = TresorerieCompte::create(['name' => 'Banque Test']);

        $this->assertTrue(Tenant::tryDelete($cat));
        $this->assertTrue(Tenant::tryDelete($compte));
        $this->assertNull(Category::find($cat->id));
        $this->assertNull(TresorerieCompte::find($compte->id));

        Livewire::test(Index::class)->assertSee('Peintures')->assertSee('Banque Test')
            ->call('restaurer', 'categorie', $cat->id)->call('restaurer', 'compte', $compte->id);
        $this->assertNotNull(Category::find($cat->id));
        $this->assertNotNull(TresorerieCompte::find($compte->id));
    }
}
