<?php

namespace Tests\Feature;

use App\Support\MailRetry;
use Tests\TestCase;

/** Mails that matter are tried up to 3 times before giving up (2026-12-17). */
class MailRetryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        MailRetry::$pauseMs = 0;
    }

    public function test_second_try_goes_through(): void
    {
        $calls = 0;
        $r = MailRetry::run(function () use (&$calls) {
            if (++$calls < 3) {
                throw new \RuntimeException('535 Authentication failed');
            }

            return 'sent';
        });

        $this->assertSame('sent', $r);
        $this->assertSame(3, $calls);
    }

    public function test_gives_up_after_three_tries_with_the_original_error(): void
    {
        $calls = 0;
        try {
            MailRetry::run(function () use (&$calls) {
                $calls++;
                throw new \RuntimeException('535 Authentication failed');
            });
            $this->fail('should have thrown');
        } catch (\RuntimeException $e) {
            $this->assertSame('535 Authentication failed', $e->getMessage());
        }
        $this->assertSame(3, $calls);
    }

    public function test_success_is_not_repeated(): void
    {
        $calls = 0;
        MailRetry::run(function () use (&$calls) { $calls++; });
        $this->assertSame(1, $calls);
    }

    public function test_the_three_important_mails_use_the_retry(): void
    {
        $root = base_path();
        $this->assertStringContainsString('MailRetry::run(fn () => $u->notify(new CodeStokito($code)))', file_get_contents($root.'/app/Support/VerificationCode.php'));
        $this->assertStringContainsString('MailRetry::run(fn () => $u->notify(new WelcomeStokito(', file_get_contents($root.'/app/Support/VerificationCode.php'));
        $this->assertStringContainsString('MailRetry::run(fn () => $u->notify(new ActivationRappel))', file_get_contents($root.'/app/Console/Commands/OnboardingRappel.php'));
    }
}
