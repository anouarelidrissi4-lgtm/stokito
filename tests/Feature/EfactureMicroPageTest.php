<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EfactureMicroPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_micro_business_guide_is_public_listed_and_linked(): void
    {
        $url = route('seo.efacture-micro');

        $this->get($url)->assertOk()
            ->assertSee('<link rel="canonical" href="'.$url.'"', false)
            ->assertSee('art. L. 223 et s. du code des impositions sur les biens et services')
            ->assertSee('href="'.route('seo.annuaire-efacture').'"', false);

        $this->get(route('sitemap.blog'))->assertSee($url, false);
        $this->assertStringContainsString('Allow: /facturation-electronique-micro-entreprise', file_get_contents(public_path('robots.txt')));

        foreach (['seo.annuaire-efacture', 'seo.facturation-auto-entrepreneur'] as $page) {
            $this->get(route($page))->assertOk()->assertSee('href="'.$url.'"', false);
        }
    }
}
