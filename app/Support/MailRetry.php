<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * The Hostinger mailbox sometimes answers « 535 Authentication failed » to a login that is correct (2026-12-17: the
 * confirmation code + welcome mails of two sign-ups were lost that way). A second try on a fresh connection almost
 * always goes through, so mails that matter are sent through this helper: 3 tries, a short pause, then the original error.
 */
class MailRetry
{
    /** milliseconds waited before try 2 (and twice that before try 3); tests set 0 */
    public static int $pauseMs = 1500;

    public static function run(callable $send, int $tries = 3): mixed
    {
        for ($i = 1; ; $i++) {
            try {
                return $send();
            } catch (\Throwable $e) {
                if ($i >= $tries) {
                    throw $e;
                }
                Log::info('mail retry '.$i.'/'.$tries, ['error' => mb_substr($e->getMessage(), 0, 140)]);
                Mail::purge();                       // next try opens a new SMTP connection
                usleep(self::$pauseMs * 1000 * $i);
            }
        }
    }
}
