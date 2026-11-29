<?php

namespace App\Console\Commands;

use App\Support\PayPal;
use Illuminate\Console\Command;

/** Registers (or finds) this site's webhook in the PayPal app of the current mode and prints its id for PAYPAL_WEBHOOK_ID. */
class PayPalRegisterWebhook extends Command
{
    protected $signature = 'paypal:webhook';

    protected $description = 'Register the PayPal webhook of this site and print its id';

    public function handle(): int
    {
        if (! PayPal::configured()) {
            $this->error('PayPal keys are not set.');

            return self::FAILURE;
        }
        $id = PayPal::ensureWebhook(rtrim((string) config('app.url'), '/').'/webhooks/paypal', \App\Support\PayPalWebhook::EVENTS);
        $this->line('mode='.PayPal::mode().' webhook_id='.$id);

        return self::SUCCESS;
    }
}
