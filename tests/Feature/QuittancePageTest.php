<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuittancePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_rent_receipt_page_is_public_listed_and_linked(): void
    {
        $url = route('seo.quittance');

        $this->get($url)->assertOk()
            ->assertSee('<link rel="canonical" href="'.$url.'"', false)
            ->assertSee('window.stkQuittanceApp', false)
            ->assertDontSee('QUITTANCE_JS', false)
            ->assertSee('/js/jspdf-4.2.1.min.js', false)
            ->assertSee('Quittance de loyer');

        $this->get(route('sitemap.blog'))->assertSee($url, false);
        $this->assertStringContainsString('Allow: /quittance-de-loyer', file_get_contents(public_path('robots.txt')));
        $this->assertFileExists(public_path('js/jspdf-4.2.1.min.js'));
        $this->get(route('seo.generateur-facture'))->assertOk()->assertSee('href="'.$url.'"', false);
        $this->get(route('seo.cump'))->assertOk()->assertSee('href="'.$url.'"', false);   // site footer
    }
}
