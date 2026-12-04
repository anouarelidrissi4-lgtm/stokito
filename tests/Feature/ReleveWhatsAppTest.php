<?php

namespace Tests\Feature;

use App\Support\WhatsAppShare;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReleveWhatsAppTest extends TestCase
{
    use RefreshDatabase;

    public function test_statement_is_sent_with_the_balance_and_a_signed_pdf_link(): void
    {
        $this->companyUser('MA');
        $client = $this->client('Relevé');
        $client->update(['solde_ouverture' => 750, 'phone' => '06 12 34 56 78']);

        $url = WhatsAppShare::releveUrl($client->fresh());
        $this->assertStringStartsWith('https://wa.me/212612345678?text=', $url);
        $text = rawurldecode(substr($url, strpos($url, 'text=') + 5));
        $this->assertStringContainsString('750', $text);
        $this->assertSame(1, preg_match('#(https?://\S+/r/\d+\?\S+)#', $text, $m));

        $this->get(route('dossier-clients.show', $client->id))->assertOk()->assertSee('Envoyer sur WhatsApp');

        auth()->logout();
        $this->get($m[1])->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertGuest();
        $this->get('/r/'.$client->id)->assertForbidden();
    }
}
