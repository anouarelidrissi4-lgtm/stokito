<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Devis;
use App\Models\Product;
use App\Models\Project;
use App\Notifications\ActivationRappel;
use App\Support\ExampleData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** « Voir un exemple en 1 clic » + activation reminder (2026-12-17). */
class ExempleTest extends TestCase
{
    use RefreshDatabase;

    public function test_example_is_created_once_and_flagged(): void
    {
        $this->companyUser('FR');

        $d = ExampleData::create();
        ExampleData::create();   // second click: nothing doubled

        $this->assertSame(1, Devis::where('is_example', true)->count());
        $this->assertSame(3, Product::where('is_example', true)->count());
        $this->assertSame(1, Client::where('is_example', true)->count());
        $this->assertSame(3, $d->items()->count());
        $this->assertGreaterThan(0, (float) $d->total_ttc);
        $this->assertSame('sent', $d->status);
        $this->assertSame('Menuiserie Roux (exemple)', $d->client->name);
    }

    public function test_moroccan_company_gets_moroccan_examples(): void
    {
        $this->companyUser('MA');
        $d = ExampleData::create();
        $this->assertSame('Quincaillerie Alami (exemple)', $d->client->name);
        $this->assertTrue(Product::where('name', 'like', 'Vis autoperceuse%')->exists());
    }

    public function test_examples_do_not_count_as_real_activity(): void
    {
        $this->companyUser('FR');
        $this->assertTrue(ExampleData::showCard());

        ExampleData::create();
        $s = ExampleData::state();
        $this->assertTrue($s['example']);
        $this->assertSame(0, $s['products']);
        $this->assertSame(0, $s['devis']);
        $this->assertTrue(ExampleData::showCard());          // still nudged to create its own

        $this->product('REAL-1');
        $c = $this->client('Vrai client');
        Devis::create(['client_id' => $c->id, 'numero' => 'DEV-00099', 'date' => now()->toDateString(), 'status' => 'draft',
            'total_ht' => 10, 'tva_rate' => 20, 'total_ttc' => 12, 'remise_type' => 'percent', 'remise_value' => 0]);
        $this->assertFalse(ExampleData::showCard());          // own product + own quote: the card is gone
    }

    public function test_the_card_leaves_once_the_company_is_filled(): void
    {
        $this->companyUser('MA', ['phone' => '0600000000']);
        $this->assertTrue(ExampleData::showCard());           // sign-up already gives a name and a phone

        $empty = ['address' => null, 'logo_path' => null, 'ice' => null];
        foreach ([['address' => 'Casablanca'], ['logo_path' => 'logos/x.png'], ['ice' => '000000000000000']] as $saved) {
            \App\Models\Societe::current()->update($saved + $empty);
            $this->assertFalse(ExampleData::showCard());
        }
        $this->get(route('dashboard'))->assertOk()->assertDontSee('Démarrage')->assertDontSee('Supprimer les exemples');

        ExampleData::create();                                // an old account that still has its examples
        $this->get(route('dashboard'))->assertOk()->assertDontSee('Démarrage')->assertSee('Supprimer les exemples');
    }

    public function test_remove_deletes_the_examples_and_keeps_real_data(): void
    {
        $this->companyUser('FR');
        $real = $this->product('REAL-1');
        $this->client('Vrai client');
        ExampleData::create();

        $r = ExampleData::remove();

        $this->assertSame(0, $r['kept']);
        $this->assertSame(0, Devis::where('is_example', true)->count());
        $this->assertSame(0, Product::where('is_example', true)->count());
        $this->assertSame(0, Client::where('is_example', true)->count());
        $this->assertNotNull(Product::find($real->id));
        $this->assertSame(1, Client::count());
    }

    public function test_example_used_by_a_delivery_note_is_kept(): void
    {
        $this->companyUser('FR');
        $d = ExampleData::create();
        $d->toBonLivraison();

        $r = ExampleData::remove();

        $this->assertGreaterThan(0, $r['kept']);
        $this->assertSame(1, Devis::where('is_example', true)->count());   // nothing real is destroyed
    }

    public function test_example_product_used_in_a_real_quote_is_not_destroyed(): void
    {
        $this->companyUser('FR');
        $example = ExampleData::create();
        $c = $this->client('Vrai client');
        $real = Devis::create(['client_id' => $c->id, 'numero' => 'DEV-00050', 'date' => now()->toDateString(), 'status' => 'draft',
            'total_ht' => 10, 'tva_rate' => 20, 'total_ttc' => 12, 'remise_type' => 'percent', 'remise_value' => 0]);
        $p = Product::where('is_example', true)->first();
        $real->items()->create(['product_id' => $p->id, 'quantity' => 1, 'unit_price' => 10, 'tva_rate' => 20, 'remise_type' => 'percent', 'remise_value' => 0, 'total' => 10]);

        $r = ExampleData::remove();

        $this->assertGreaterThan(0, $r['kept']);
        $this->assertNotNull(Product::find($p->id));            // still there for the real quote
        $this->assertSame(1, $real->items()->count());
    }

    public function test_no_button_creates_examples_any_more(): void
    {
        $this->companyUser('FR');

        $this->get(route('dashboard'))->assertOk()->assertDontSee('Voir un exemple en 1 clic')->assertDontSee('Créer l’exemple');
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('exemple.creer'));
        $this->assertSame(0, Devis::where('is_example', true)->count());
    }

    public function test_an_account_that_already_has_examples_can_delete_them_from_the_dashboard(): void
    {
        $this->companyUser('FR');
        $d = ExampleData::create();

        $this->get(route('dashboard'))->assertOk()
            ->assertSee('Votre devis d’exemple est prêt')->assertSee(route('devis.pdf', $d->id), false);
        $this->get(route('devis.pdf', $d->id))->assertOk();     // the PDF really renders

        $this->post(route('exemple.supprimer'))->assertRedirect(route('dashboard'));
        $this->assertSame(0, Devis::where('is_example', true)->count());
    }

    private function signup(int $hoursAgo, string $source = 'self', ?string $email = ''): \App\Models\User
    {
        $u = $this->companyUser('FR', [], ['email' => $email === '' ? uniqid('s').'@example.test' : $email, 'created_at' => now()->subHours($hoursAgo)]);
        Project::whereKey($u->project_id)->update(['signup_source' => $source]);

        return $u;
    }

    public function test_reminder_goes_once_to_a_sign_up_that_created_nothing(): void
    {
        Notification::fake();
        $u = $this->signup(30);

        $this->artisan('onboarding:rappel')->assertExitCode(0);
        Notification::assertSentTo($u, ActivationRappel::class);
        $this->assertNotNull($u->fresh()->onboarding_reminded_at);

        $this->artisan('onboarding:rappel');                  // an hour later: not again
        Notification::assertSentToTimes($u, ActivationRappel::class, 1);
    }

    public function test_reminder_skips_active_old_new_admin_made_and_phone_only_accounts(): void
    {
        Notification::fake();

        $active = $this->signup(30);
        $c = $this->client('Vrai client');
        Devis::create(['client_id' => $c->id, 'numero' => 'DEV-00001', 'date' => now()->toDateString(), 'status' => 'draft',
            'total_ht' => 10, 'tva_rate' => 20, 'total_ttc' => 12, 'remise_type' => 'percent', 'remise_value' => 0]);
        $tooNew = $this->signup(2);
        $tooOld = $this->signup(200);
        $byAdmin = $this->signup(30, 'admin');
        $phoneOnly = $this->signup(30, 'self', null);

        $this->artisan('onboarding:rappel')->assertExitCode(0);

        foreach ([$active, $tooNew, $tooOld, $byAdmin, $phoneOnly] as $u) {
            Notification::assertNotSentTo($u, ActivationRappel::class);
        }
    }

    public function test_an_example_quote_alone_does_not_stop_the_reminder(): void
    {
        Notification::fake();
        $u = $this->signup(30);
        ExampleData::create();

        $this->artisan('onboarding:rappel');
        Notification::assertSentTo($u, ActivationRappel::class);
    }
}
