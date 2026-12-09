<?php

namespace Tests\Feature;

use App\Support\MentionFranchise;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class MentionFranchiseTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_documents_get_the_cibs_wording_and_old_ones_keep_theirs(): void
    {
        $switch = Carbon::parse(MentionFranchise::DEPUIS);

        $this->assertSame(MentionFranchise::ACTUELLE, MentionFranchise::pour());
        $this->assertSame(MentionFranchise::ACTUELLE, MentionFranchise::pour($switch->copy()->addMinute()));
        $this->assertSame(MentionFranchise::ANCIENNE, MentionFranchise::pour($switch->copy()->subMinute()));
        $this->assertStringContainsString('L. 223-3', MentionFranchise::ACTUELLE);
    }

    public function test_generator_and_pages_show_the_new_wording(): void
    {
        $this->assertStringContainsString(MentionFranchise::ACTUELLE, file_get_contents(public_path('js/facture-pdf.js')));

        foreach (['seo.facturation-auto-entrepreneur', 'seo.generateur-facture', 'seo.efacture-micro', 'seo.factur-x'] as $page) {
            $this->get(route($page))->assertOk()->assertSee('L. 223-3');
        }
    }
}
