<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\MetaCapi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Meta Conversions API for sign-ups (2026-12-16): consent-gated, hashed, never breaks the sign-up. */
class MetaCapiTest extends TestCase
{
    use RefreshDatabase;

    private function req(array $cookies = []): Request
    {
        $r = Request::create('/livewire/update', 'POST', [], $cookies, [], ['REMOTE_ADDR' => '203.0.113.9', 'HTTP_USER_AGENT' => 'TestBrowser/1.0']);

        return $r;
    }

    private function configure(): void
    {
        $this->app['env'] = 'production';
        config(['services.meta.capi_token' => 'tok', 'services.meta.pixel_id' => '1151442737472030']);
    }

    public function test_payload_hashes_email_and_phone_and_carries_the_event_id(): void
    {
        $user = User::factory()->create(['email' => '  Marie.Dupont@Example.COM ', 'phone' => '+33 6 12 34 56 78']);

        $p = MetaCapi::payload($user, $this->req(['_fbp' => 'fb.1.123.456', '_fbc' => 'fb.1.123.AbC']), 'evt-123');
        $e = $p['data'][0];

        $this->assertSame('CompleteRegistration', $e['event_name']);
        $this->assertSame('evt-123', $e['event_id']);
        $this->assertSame('website', $e['action_source']);
        $this->assertSame([hash('sha256', 'marie.dupont@example.com')], $e['user_data']['em']);
        $this->assertSame([hash('sha256', '33612345678')], $e['user_data']['ph']);
        $this->assertSame('203.0.113.9', $e['user_data']['client_ip_address']);
        $this->assertSame('fb.1.123.456', $e['user_data']['fbp']);
        $this->assertStringNotContainsString('example.com', json_encode($p));   // no clear-text email leaves the server
    }

    public function test_nothing_is_sent_without_consent_or_token_or_outside_production(): void
    {
        Http::fake();
        $user = User::factory()->create();

        MetaCapi::registration($user, $this->req(['stk_consent' => 'granted']), 'e1');   // testing env: off
        $this->configure();
        MetaCapi::registration($user, $this->req(), 'e2');                               // no consent cookie
        MetaCapi::registration($user, $this->req(['stk_consent' => 'denied']), 'e3');    // refused
        config(['services.meta.capi_token' => null]);
        MetaCapi::registration($user, $this->req(['stk_consent' => 'granted']), 'e4');   // no token

        Http::assertNothingSent();
    }

    public function test_send_posts_to_the_pixel_endpoint_and_survives_a_meta_error(): void
    {
        $this->configure();
        config(['services.meta.test_event_code' => 'TEST123']);
        Http::fake(['graph.facebook.com/*' => Http::sequence()
            ->push(['events_received' => 1], 200)
            ->push(['error' => 'bad'], 400)
            ->pushFailedConnection('timeout')]);
        $user = User::factory()->create();

        $this->assertTrue(MetaCapi::send(MetaCapi::payload($user, $this->req(), 'evt-9')));
        Http::assertSent(fn ($r) => str_contains($r->url(), '/1151442737472030/events')
            && $r['access_token'] === 'tok' && $r['test_event_code'] === 'TEST123' && $r['data'][0]['event_id'] === 'evt-9');

        $this->assertFalse(MetaCapi::send(MetaCapi::payload($user, $this->req(), 'evt-10')));   // Meta refuses: logged, no exception
        $this->assertFalse(MetaCapi::send(MetaCapi::payload($user, $this->req(), 'evt-11')));   // network down: same
    }

    public function test_consent_cookie_is_kept_by_the_banner_script_and_pixel_reuses_the_event_id(): void
    {
        $this->app['env'] = 'production';
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('stk_consent=granted', $html);          // set when « Accepter »
        $this->assertStringContainsString('meta_event_id', $html);                // pixel and server share the id
    }
}
