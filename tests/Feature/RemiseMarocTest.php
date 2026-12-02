<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RemiseMarocTest extends TestCase
{
    use RefreshDatabase;

    private const FORMS = [\App\Livewire\Devis\Form::class, \App\Livewire\Factures\Form::class, \App\Livewire\BonLivraisons\Form::class];

    public function test_morocco_discount_is_in_currency_and_lines_have_no_discount_column(): void
    {
        $this->companyUser('MA');

        foreach (self::FORMS as $form) {
            $t = Livewire::test($form)->assertSet('remise_type', 'fixed')->assertDontSee('data-label="Réduction"', false);
            $this->assertSame(1, substr_count($t->html(), 'wire:model.live="remise_value"'), $form);
            // a discount already on a line is never hidden
            $t->set('items.0.remise_value', 5)->assertSee('data-label="Réduction"', false);
        }
    }

    public function test_other_countries_keep_their_discount_fields(): void
    {
        $this->companyUser('FR');

        foreach (self::FORMS as $form) {
            $t = Livewire::test($form)->assertSet('remise_type', 'percent')->assertSee('data-label="Réduction"', false);
            $this->assertSame(1, substr_count($t->html(), 'wire:model.live="remise_value"'), $form);
        }
    }
}
