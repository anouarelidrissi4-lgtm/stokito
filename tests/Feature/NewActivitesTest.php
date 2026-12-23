<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Societe;
use App\Support\ArabicUi;
use App\Support\MenuItems;
use App\Support\ProductFormFields;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Tests\TestCase;

/** « Café, restaurant » and « Bâtiment, travaux (BTP) » in Type d'activité (2026-12-23). */
class NewActivitesTest extends TestCase
{
    use RefreshDatabase;

    private function register(string $activite, string $company)
    {
        return Volt::test('pages.auth.register')
            ->set('company', $company)->set('country', 'MA')->set('email', uniqid('u').'@example.test')
            ->set('password', 'Str0ng-Passw0rd!')->set('terms', true)->set('activite', $activite)->call('register');
    }

    public function test_both_trades_are_listed_and_distinct(): void
    {
        $a = ProductFormFields::activites();
        $this->assertSame('Café, restaurant', $a['cafe']);
        $this->assertSame('Bâtiment, travaux (BTP)', $a['btp']);
        foreach (['cafe', 'btp'] as $k) {
            $this->assertSame($k, ProductFormFields::matching(ProductFormFields::presets()[$k]['shown']));
        }
    }

    public function test_cafe_signup_applies_its_preset_without_chantiers_menu(): void
    {
        $this->register('cafe', 'Cafe Atlas')->assertHasNoErrors();
        $s = Societe::withoutGlobalScopes()->where('name', 'Cafe Atlas')->firstOrFail();
        $this->assertEquals(ProductFormFields::hiddenFor(ProductFormFields::presets()['cafe']['shown']), $s->produit_form_hidden);
        $this->assertNull($s->menu_config);
        $this->assertSame('Café, restaurant', Project::findOrFail($s->project_id)->signup_activite);
    }

    public function test_btp_signup_applies_its_preset_and_shows_chantiers(): void
    {
        $this->register('btp', 'Atlas Construction')->assertHasNoErrors();
        $s = Societe::withoutGlobalScopes()->where('name', 'Atlas Construction')->firstOrFail();
        $this->assertEquals(ProductFormFields::hiddenFor(ProductFormFields::presets()['btp']['shown']), $s->produit_form_hidden);
        $items = collect(MenuItems::resolve($s->menu_config)['sections'])->flatMap(fn ($x) => $x['items'])->keyBy('key');
        $this->assertEmpty($items['chantiers.index']['masque']);
        $this->assertSame('Bâtiment, travaux (BTP)', Project::findOrFail($s->project_id)->signup_activite);
    }

    public function test_other_trades_keep_chantiers_hidden(): void
    {
        $this->register('parapharmacie', 'Para Atlas')->assertHasNoErrors();
        $s = Societe::withoutGlobalScopes()->where('name', 'Para Atlas')->firstOrFail();
        $items = collect(MenuItems::resolve($s->menu_config)['sections'])->flatMap(fn ($x) => $x['items'])->keyBy('key');
        $this->assertNotEmpty($items['chantiers.index']['masque']);
    }

    public function test_arabic_labels_exist(): void
    {
        $this->assertNotNull(ArabicUi::lookup('Café, restaurant'));
        $this->assertNotNull(ArabicUi::lookup('Bâtiment, travaux (BTP)'));
    }
}
