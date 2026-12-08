<?php

namespace Tests\Feature;

use App\Livewire\Inventaire\Form;
use App\Livewire\Inventaire\Index;
use App\Models\Inventaire;
use App\Models\InventaireBrouillon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class InventaireBrouillonTest extends TestCase
{
    use RefreshDatabase;

    public function test_typed_counts_are_kept_and_cleared_on_validation(): void
    {
        $this->companyUser();
        $a = $this->product('A', 100);
        $b = $this->product('B', 50);

        Livewire::test(Form::class)->set('counted.'.$a->id, '90')->set('notes', 'Zone A');
        $this->assertSame(1, InventaireBrouillon::count());
        $this->assertSame(100, (int) $a->fresh()->stock_qty, 'a draft never touches the stock');

        // coming back later
        Livewire::test(Form::class)
            ->assertSet('counted', [$a->id => '90'])
            ->assertSet('notes', 'Zone A')
            ->assertSee('Brouillon repris')
            ->set('counted.'.$b->id, '48');
        Livewire::test(Index::class)->assertSee('Un inventaire est en cours')->assertSee('2 produit(s)');

        Livewire::test(Form::class)->call('validateInventaire');
        $this->assertSame(90, (int) $a->fresh()->stock_qty);
        $this->assertSame(48, (int) $b->fresh()->stock_qty);
        $this->assertSame(1, Inventaire::count());
        $this->assertSame(0, InventaireBrouillon::count());
        Livewire::test(Index::class)->assertDontSee('Un inventaire est en cours');
    }

    public function test_a_stock_that_moved_since_the_entry_is_flagged(): void
    {
        $this->companyUser();
        $a = $this->product('A', 100);
        Livewire::test(Form::class)->set('counted.'.$a->id, '100')->assertDontSee('a changé depuis votre saisie');

        $a->update(['stock_qty' => 90]); // a sale after the count

        Livewire::test(Form::class)
            ->assertSee('a changé depuis votre saisie')
            ->assertSee('depuis votre saisie. Valider quand même')
            ->call('confirmCount', $a->id)
            ->assertDontSee('a changé depuis votre saisie');
    }

    public function test_emptying_or_starting_over_removes_the_draft(): void
    {
        $this->companyUser();
        $a = $this->product('A', 10);

        Livewire::test(Form::class)->set('counted.'.$a->id, '8')->set('counted.'.$a->id, '');
        $this->assertSame(0, InventaireBrouillon::count());

        Livewire::test(Form::class)->set('counted.'.$a->id, '8')->set('notes', 'x');
        Livewire::test(Form::class)->call('startOver')->assertSet('counted', [])->assertSet('notes', '');
        $this->assertSame(0, InventaireBrouillon::count());
    }

    public function test_a_draft_belongs_to_one_user_of_one_company(): void
    {
        $admin = $this->companyUser();
        $a = $this->product('A', 10);
        Livewire::test(Form::class)->set('counted.'.$a->id, '7');

        $colleague = $admin->replicate();
        $colleague->email = 'collegue@example.test';
        $colleague->save();
        $this->actingAs($colleague);
        Livewire::test(Form::class)->assertSet('counted', [])->assertDontSee('Brouillon repris');

        $this->companyUser();
        Livewire::test(Form::class)->assertSet('counted', [])->assertDontSee('Brouillon repris');
        Livewire::test(Form::class)->set('counted.'.$a->id, '3')->assertSet('counted', []); // another company's product
        $this->assertSame(1, InventaireBrouillon::withoutGlobalScopes()->count());
    }

    public function test_the_shared_demo_account_keeps_its_draft_in_the_session(): void
    {
        $this->companyUser('FR', [], ['is_demo' => true]);
        $a = $this->product('A', 10);

        Livewire::test(Form::class)->set('counted.'.$a->id, '7');
        Livewire::test(Form::class)->assertSet('counted', [$a->id => '7']);
        $this->assertSame(0, InventaireBrouillon::withoutGlobalScopes()->count());
    }
}
