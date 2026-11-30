<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use App\Support\Plans;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarocLandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_is_noindex_with_demo_whatsapp_and_real_prices(): void
    {
        $this->get('/maroc')->assertOk()
            ->assertSee('<meta name="robots" content="noindex, follow">', false)
            ->assertSee(route('demo.maroc'), false)
            ->assertSee('wa.me/212676035777', false)
            ->assertSee(Plans::price('pro', 'annee', 'MAD'))
            ->assertSee(Plans::price('premium', 'trimestre', 'MAD'))
            ->assertSee('1 000 DH <span>/ 1 an</span>', false)
            ->assertSee(Plans::FREE_INVOICES_PER_MONTH.' factures par mois')
            ->assertSee('videos/stokito-facturation-maroc.mp4', false);
    }

    public function test_stock_ad_gets_the_stock_headline_and_video(): void
    {
        $this->get('/maroc?utm_content=stock')->assertOk()
            ->assertSee('Votre stock à jour')
            ->assertSee('videos/stokito-stock-maroc.mp4', false);
    }

    public function test_robots_lets_the_page_be_fetched(): void
    {
        $this->assertStringContainsString("Allow: /maroc\n", file_get_contents(public_path('robots.txt')));
    }

    public function test_moroccan_demo_logs_into_its_own_account(): void
    {
        $project = Project::create(['name' => 'Demo Maroc', 'is_active' => true]);
        $user = User::factory()->create(['email' => 'demo-ma@stockpilot.cloud']);
        $user->forceFill(['project_id' => $project->id, 'is_demo' => true])->save();

        $this->get('/demo/maroc')->assertRedirect(route('dashboard'));
        $this->assertSame($user->id, auth()->id());
    }

    public function test_moroccan_demo_falls_back_to_the_landing_when_missing(): void
    {
        $this->get('/demo/maroc')->assertRedirect(route('maroc'));
        $this->assertGuest();
    }
}
