<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RemiseDefaultTest extends TestCase
{
    use RefreshDatabase;

    private const FORMS = [
        \App\Livewire\Devis\Form::class, \App\Livewire\Factures\Form::class, \App\Livewire\BonLivraisons\Form::class,
        \App\Livewire\CommandeFournisseurs\Form::class, \App\Livewire\FacturesAchat\Form::class,
    ];

    public function test_every_new_document_starts_on_a_discount_amount_listed_before_percent(): void
    {
        foreach (['MA', 'FR'] as $country) {
            $this->companyUser($country);

            foreach (self::FORMS as $form) {
                $t = Livewire::test($form)->assertSet('remise_type', 'fixed');
                $this->assertMatchesRegularExpression('/<option value="fixed">[^<]*<\/option>\s*<option value="percent">/', $t->html(), $form);
            }
        }
    }
}
