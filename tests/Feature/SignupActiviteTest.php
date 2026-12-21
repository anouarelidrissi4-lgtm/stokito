<?php

namespace Tests\Feature;

use App\Livewire\Inscriptions\Index;
use App\Models\Project;
use App\Models\Societe;
use App\Models\User;
use App\Support\ProductFormFields;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Livewire\Volt\Volt;
use Tests\TestCase;

/** Type d'activité asked at account creation (2026-12-21). */
class SignupActiviteTest extends TestCase
{
    use RefreshDatabase;

    private function register(array $extra = [])
    {
        $c = Volt::test('pages.auth.register')
            ->set('company', 'Fer Atlas')->set('country', 'MA')->set('email', uniqid('u').'@example.test')
            ->set('password', 'Str0ng-Passw0rd!')->set('terms', true);
        foreach ($extra as $k => $v) {
            $c->set($k, $v);
        }

        return $c->call('register');
    }

    private function societe(): Societe
    {
        return Societe::withoutGlobalScopes()->where('name', 'Fer Atlas')->firstOrFail();
    }

    public function test_register_with_a_listed_activity_applies_its_preset(): void
    {
        $this->register(['activite' => 'parapharmacie'])->assertHasNoErrors();

        $s = $this->societe();
        $expected = ProductFormFields::hiddenFor(ProductFormFields::presets()['parapharmacie']['shown']);
        $this->assertEquals($expected, $s->produit_form_hidden);
        $this->assertNull($s->produit_activite_libre);
        $this->assertSame('Parapharmacie, pharmacie', Project::findOrFail($s->project_id)->signup_activite);
    }

    public function test_register_with_autre_keeps_the_typed_text_and_all_fields(): void
    {
        $this->register(['activite' => 'autre', 'activite_libre' => '  Papeterie scolaire '])->assertHasNoErrors();

        $s = $this->societe();
        $this->assertSame('Papeterie scolaire', $s->produit_activite_libre);
        $this->assertEmpty($s->produit_form_hidden ?? []);
        $this->assertSame('Papeterie scolaire', Project::findOrFail($s->project_id)->signup_activite);
    }

    public function test_register_without_activity_keeps_the_full_form(): void
    {
        $this->register()->assertHasNoErrors();

        $s = $this->societe();
        $this->assertEmpty($s->produit_form_hidden ?? []);
        $this->assertNull($s->produit_activite_libre);
        $this->assertNull(Project::findOrFail($s->project_id)->signup_activite);
    }

    public function test_register_rejects_an_unknown_activity(): void
    {
        $this->register(['activite' => 'nimporte'])->assertHasErrors('activite');
    }

    public function test_autre_without_text_is_ignored(): void
    {
        $this->register(['activite' => 'autre', 'activite_libre' => '  '])->assertHasNoErrors();

        $this->assertNull(Project::findOrFail($this->societe()->project_id)->signup_activite);
    }

    public function test_superadmin_add_account_applies_the_activity(): void
    {
        Notification::fake();
        $sa = new User();
        $sa->forceFill(['name' => 'SA', 'email' => uniqid('sa').'@example.test', 'password' => bcrypt('x-secret-123'), 'role' => 'admin', 'status' => 'active',
            'is_superadmin' => true, 'project_id' => null, 'is_demo' => false, 'email_verified_at' => now()])->save();
        $this->actingAs($sa);

        Livewire::test(Index::class)->call('nouveauCompte')
            ->set('cName', 'Omar Fer')->set('cPhone', '06 12 34 56 78')->set('cPays', 'MA')->set('cSociete', 'Fer Atlas')
            ->set('cActivite', 'fer-bois')->set('cMail', false)->call('creerCompte')->assertHasNoErrors();

        $s = $this->societe();
        $this->assertEquals(ProductFormFields::hiddenFor(ProductFormFields::presets()['fer-bois']['shown']), $s->produit_form_hidden);
        $this->assertSame('Fer, bois, matériaux', Project::findOrFail($s->project_id)->signup_activite);
    }

    public function test_superadmin_add_account_with_own_activity(): void
    {
        Notification::fake();
        $sa = new User();
        $sa->forceFill(['name' => 'SA', 'email' => uniqid('sa').'@example.test', 'password' => bcrypt('x-secret-123'), 'role' => 'admin', 'status' => 'active',
            'is_superadmin' => true, 'project_id' => null, 'is_demo' => false, 'email_verified_at' => now()])->save();
        $this->actingAs($sa);

        Livewire::test(Index::class)->call('nouveauCompte')
            ->set('cName', 'Omar Fer')->set('cPhone', '06 12 34 56 78')->set('cPays', 'MA')->set('cSociete', 'Fer Atlas')
            ->set('cActivite', 'autre')->set('cActiviteLibre', 'Jouets')->set('cMail', false)->call('creerCompte')->assertHasNoErrors();

        $this->assertSame('Jouets', $this->societe()->produit_activite_libre);
        $this->assertSame('Jouets', Project::findOrFail($this->societe()->project_id)->signup_activite);
    }
}
