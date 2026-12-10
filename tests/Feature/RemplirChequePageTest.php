<?php

namespace Tests\Feature;

use App\Support\MontantEnLettres;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RemplirChequePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_fill_in_a_cheque_page_is_public_listed_and_linked(): void
    {
        $url = route('seo.remplir-cheque');

        $this->get($url)->assertOk()
            ->assertSee('<link rel="canonical" href="'.$url.'"', false)
            ->assertSee('window.stkChequeApp', false)
            ->assertDontSee('CHEQUE_JS', false)
            ->assertSee('Comment remplir un chèque');

        $this->get(route('sitemap.blog'))->assertSee($url, false);
        $this->assertStringContainsString('Allow: /remplir-un-cheque', file_get_contents(public_path('robots.txt')));
        $this->get(route('seo.logiciel-devis-facture'))->assertOk()->assertSee('href="'.$url.'"', false);
        $this->get(route('seo.cump'))->assertOk()->assertSee('href="'.$url.'"', false);   // site footer
    }

    /** the examples printed in the page must be what the app's own spelling gives (the JS is compared with it on 24 000 amounts) */
    public function test_examples_on_the_page_match_the_app_spelling(): void
    {
        foreach ([
            [21, 'vingt-et-un euros'], [80, 'quatre-vingts euros'], [200, 'deux cents euros'], [280, 'deux cent quatre-vingts euros'],
            [2000, 'deux mille euros'], [1250.50, 'mille deux cent cinquante euros et cinquante centimes'],
            [0.01, 'zéro euro et un centime'], [1000000, 'un million d’euros'],
        ] as [$amount, $words]) {
            $this->assertSame($words, mb_strtolower(MontantEnLettres::format($amount, 'EUR')));
            $this->get(route('seo.remplir-cheque'))->assertSee($words, false);
        }
    }
}
