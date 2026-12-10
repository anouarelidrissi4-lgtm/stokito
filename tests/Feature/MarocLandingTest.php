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
            ->assertSee('999 DH <span>/ 1 an</span>', false)
            ->assertSee('1 499 DH <span>/ 1 an</span>', false)
            ->assertDontSee('pour 3 mois')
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

    public function test_counter_records_known_events_only_and_ignores_robots(): void
    {
        $log = tempnam(sys_get_temp_dir(), 'lp');
        config(['app.landing_log' => $log]);
        $this->get('/maroc')->assertSee('maroc\/e', false);

        $send = fn (array $data, string $ua = 'Mozilla/5.0 (Linux; Android 14) FB_IAB') => $this->withHeaders(['User-Agent' => $ua])->post('/maroc/e', $data)->assertNoContent();
        $send(['e' => 'clic_whatsapp', 'id' => 'abc123', 'c' => 'test2-maroc', 'a' => 'stock']);
        $send(['e' => 'nimporte', 'id' => 'abc123']);
        $send(['e' => 'vue', 'id' => 'x'], 'facebookexternalhit/1.1');
        $send(['e' => 'vue', 'id' => "a,b\n<x>", 'c' => '', 'a' => '']);

        $lines = file($log, FILE_IGNORE_NEW_LINES);
        $this->assertCount(2, $lines);
        $this->assertStringEndsWith(',abc123,clic_whatsapp,test2-maroc,stock', $lines[0]);
        $this->assertStringEndsWith(',abx,vue,-,-', $lines[1]);
        unlink($log);
    }
}
