<?php

namespace Tests\Feature;

use App\Support\Plans;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The AI and the cheque tools are Premium only; a running trial is Premium (2026-12-08). */
class PremiumOnlyTest extends TestCase
{
    use RefreshDatabase;

    public function test_pro_and_free_have_neither_ai_nor_cheque_printing(): void
    {
        foreach (['free', 'pro'] as $plan) {
            $u = $this->companyUser('MA');
            $u->project->forceFill(['plan' => $plan, 'plan_ends_at' => null])->save();
            $this->assertSame([0, 0], [Plans::limit('copilot'), Plans::limit('scans')], $plan);
            $this->get(route('cheques.ecrire'))->assertOk()->assertSee('réservé au plan Premium')->assertDontSee('Assistant chèque');
            $this->get(route('cheques.imprimer', ['montant' => 10, 'beneficiaire' => 'A', 'date' => '2026-12-08', 'lieu' => 'Fès']))->assertForbidden();
        }
        $u = $this->companyUser('MA');
        $u->project->forceFill(['plan' => 'premium', 'plan_ends_at' => now()->addDays(10), 'plan_trial' => true])->save();
        $this->assertNull(Plans::limit('copilot'));
        $this->get(route('cheques.ecrire'))->assertOk()->assertSee('Assistant chèque');
    }
}
