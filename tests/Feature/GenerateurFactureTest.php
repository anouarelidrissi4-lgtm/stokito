<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Invoice PDF generator, France and Morocco (2026-12-03): public, and logo/colour for subscribers only. */
class GenerateurFactureTest extends TestCase
{
    use RefreshDatabase;

    private function page(string $path): string
    {
        return html_entity_decode($this->get($path)->assertOk()->getContent(), ENT_QUOTES);
    }

    public function test_guest_gets_the_tool_with_personalisation_locked(): void
    {
        foreach (['/generateur-facture-pdf' => 'FR', '/generateur-facture-maroc' => 'MA'] as $path => $country) {
            $html = $this->page($path);
            $this->assertStringContainsString('"country":"'.$country.'","unlocked":false', $html);
            $this->assertStringContainsString('Réservé aux abonnés', $html);
            $this->assertMatchesRegularExpression('/id="fp-logo"[^>]*disabled/', $html);
            $this->assertSame(1, substr_count($html, '<h1'));
            $this->get('/sitemap.xml')->assertSee($path, false);
            $this->get('/llms.txt')->assertSee($path, false);
        }
    }

    public function test_subscriber_unlocks_logo_and_colour_but_free_and_demo_do_not(): void
    {
        $user = $this->companyUser('MA', ['ice' => '001234567000089', 'pdf_color' => '#2563eb']);
        $html = $this->page('/generateur-facture-maroc');
        $this->assertStringContainsString('"unlocked":true', $html);
        $this->assertStringContainsString('001234567000089', $html);
        $this->assertStringContainsString('#2563eb', $html);
        $this->assertDoesNotMatchRegularExpression('/id="fp-logo"[^>]*disabled/', $html);

        // a Moroccan company is not prefilled on the French page
        $this->assertStringNotContainsString('001234567000089', $this->page('/generateur-facture-pdf'));

        $user->project->forceFill(['plan' => 'free', 'plan_ends_at' => null, 'plan_trial' => false])->save();
        $this->actingAs(User::find($user->id));
        $html = $this->page('/generateur-facture-maroc');
        $this->assertStringContainsString('"unlocked":false', $html);
        $this->assertStringContainsString('Voir les abonnements', $html);

        $demo = $this->companyUser('FR', [], ['is_demo' => true]);
        $this->actingAs(User::find($demo->id));
        $this->assertStringContainsString('"unlocked":false', $this->page('/generateur-facture-pdf'));
    }

    public function test_each_country_has_its_own_fields_and_rules(): void
    {
        $fr = $this->page('/generateur-facture-pdf');
        $this->assertStringContainsString('id="fp-nature"', $fr);
        $this->assertStringContainsString('293 B', $fr);
        $this->assertStringNotContainsString('id="fp-seller_if"', $fr);

        $ma = $this->page('/generateur-facture-maroc');
        $this->assertStringContainsString('id="fp-seller_if"', $ma);
        $this->assertStringContainsString('id="fp-payment_mode"', $ma);
        $this->assertStringContainsString('145-VIII', $ma);
        $this->assertStringNotContainsString('Franchise en base de TVA', $ma);
        $this->assertStringNotContainsString('id="fp-nature"', $ma);
    }
}
