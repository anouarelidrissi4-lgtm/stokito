<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CaisseHorsLignePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_is_served_and_linked(): void
    {
        $url = route('seo.caisse-hors-ligne');
        $this->get($url)->assertOk()->assertSee('sans internet')->assertSee('NF525')->assertSee('FAQPage', false);
        $this->get('/sitemap.xml')->assertOk()->assertSee($url, false);
        $this->get(route('seo.caisse'))->assertOk()->assertSee($url, false);
    }
}
