<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;

/**
 * Sends the confirmation code with the WhatsApp Business Cloud API (an approved « authentication » template with a
 * copy-code button). Off until WHATSAPP_TOKEN and WHATSAPP_PHONE_ID are in .env.
 */
class WhatsAppCode
{
    public static function enabled(): bool
    {
        return (bool) (config('services.whatsapp.token') && config('services.whatsapp.phone_id'));
    }

    /** @throws \Throwable when Meta refuses the message */
    public static function send(string $to, string $code): void
    {
        $c = config('services.whatsapp');
        Http::withToken($c['token'])->timeout(15)
            ->post("https://graph.facebook.com/{$c['version']}/{$c['phone_id']}/messages", [
                'messaging_product' => 'whatsapp',
                'to' => $to,
                'type' => 'template',
                'template' => [
                    'name' => $c['template'],
                    'language' => ['code' => $c['lang']],
                    'components' => [
                        ['type' => 'body', 'parameters' => [['type' => 'text', 'text' => $code]]],
                        ['type' => 'button', 'sub_type' => 'url', 'index' => '0', 'parameters' => [['type' => 'text', 'text' => $code]]],
                    ],
                ],
            ])->throw();
    }
}
