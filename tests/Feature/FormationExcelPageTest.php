<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FormationExcelPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_excel_course_page_is_public_listed_and_linked(): void
    {
        $url = route('seo.formation-excel');

        $this->get($url)->assertOk()
            ->assertSee('<link rel="canonical" href="'.$url.'"', false)
            ->assertSee('Formation Excel gratuite')
            ->assertSee('"@type":"Course"', false)
            ->assertSee('"@type":"FAQPage"', false)
            ->assertSee('Leçon 8 sur 8')
            ->assertSee('=SOMME.SI.ENS(', false)
            ->assertSee('=SI(J2&lt;=0;', false)
            ->assertSee('pas finançable par le CPF')
            ->assertDontSee('PRIX_JS', false);

        $this->get(route('sitemap'))->assertSee($url, false);
        $this->assertStringContainsString('Allow: /formation-excel', file_get_contents(public_path('robots.txt')));
        $this->get(route('seo.stock-excel'))->assertOk()->assertSee('href="'.$url.'"', false);
        $this->get(route('seo.cump'))->assertOk()->assertSee('href="'.$url.'"', false);   // site footer
    }
}
