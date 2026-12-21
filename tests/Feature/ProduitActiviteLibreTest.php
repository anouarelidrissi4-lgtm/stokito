<?php

namespace Tests\Feature;

use App\Livewire\Societe\Edit as SocieteEdit;
use App\Models\Societe;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** « Type d'activité » > « Autre »: the company writes its own type (2026-12-21). */
class ProduitActiviteLibreTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_company_can_write_its_own_activity_and_keeps_its_ticked_fields(): void
    {
        $this->companyUser();

        Livewire::test(SocieteEdit::class)->assertDontSee("Votre type d'activité", false)
            ->set('produit_activite', 'autre')->assertSee("Votre type d'activité", false)->assertSee('Autre (écrire mon activité)')
            ->set('produit_activite_libre', 'Électronique')
            ->set('produit_form_shown', ['reference', 'barcode', 'brand'])->assertSet('produit_activite', 'autre')
            ->call('save')->assertHasNoErrors();

        $s = Societe::current()->fresh();
        $this->assertSame('Électronique', $s->produit_activite_libre);
        $this->assertSame(['reference', 'brand', 'barcode'], array_values(array_intersect(['reference', 'brand', 'barcode'], \App\Support\ProductFormFields::shownFor($s->hiddenProductFields()))));

        Livewire::test(SocieteEdit::class)->assertSet('produit_activite', 'autre')->assertSet('produit_activite_libre', 'Électronique')
            ->assertSee("Votre type d'activité", false);
    }

    public function test_picking_a_listed_activity_forgets_the_typed_one_and_choosing_autre_keeps_the_fields(): void
    {
        $this->companyUser();
        Societe::current()->update(['produit_activite_libre' => 'Jouets']);
        Societe::flushCurrent();

        $c = Livewire::test(SocieteEdit::class)->assertSet('produit_activite', 'autre')
            ->set('produit_activite', 'parapharmacie')->call('save')->assertHasNoErrors();
        $this->assertNull(Societe::current()->fresh()->produit_activite_libre);

        // « Autre » only changes the label: the fields stay as they are
        $shown = $c->get('produit_form_shown');
        $c->set('produit_activite', 'autre')->assertSet('produit_form_shown', $shown);
    }

    public function test_the_typed_activity_is_limited_to_100_characters(): void
    {
        $this->companyUser();

        Livewire::test(SocieteEdit::class)->set('produit_activite', 'autre')->set('produit_activite_libre', str_repeat('x', 101))
            ->call('save')->assertHasErrors(['produit_activite_libre']);
    }
}
