<?php

namespace Tests\Feature;

use App\Livewire\Clients\Index;
use App\Livewire\Fournisseurs\Index as FIndex;
use App\Models\Client;
use App\Models\Fournisseur;
use App\Support\CompanyLookup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CompanyIdentityFieldsTest extends TestCase
{
    use RefreshDatabase;

    protected function fake(): void
    {
        $this->app->instance(CompanyLookup::class, new class extends CompanyLookup
        {
            public function isConfigured(): bool
            {
                return true;
            }

            public function search(string $name): array
            {
                return ['cached' => true, 'input_tokens' => 0, 'output_tokens' => 0, 'searches' => 0, 'results' => [[
                    'nom' => 'OCP S.A', 'ice' => '001536409000074', 'ice_refused' => false, 'rc' => '40327 (Casablanca)', 'forme_juridique' => 'Société Anonyme (SA)',
                    'adresse' => 'Hay Erraha', 'ville' => 'Casablanca', 'source' => 'https://maroc.welipro.com/c/ocp']]];
            }
        });
    }

    public function test_picked_company_fills_everything_and_client_keeps_it(): void
    {
        $this->companyUser('MA');
        $this->fake();
        Livewire::test(Index::class)->call('create')->set('name', 'OCP')->call('lookupCompany')->call('pickCompany', 0)
            ->assertSet('rc', '40327 (Casablanca)')->assertSet('forme_juridique', 'Société Anonyme (SA)')
            ->call('save')->assertHasNoErrors();
        $c = Client::where('name', 'OCP S.A')->sole();
        $this->assertSame('001536409000074', $c->ice);
        $this->assertSame('40327 (Casablanca)', $c->rc);
        $this->assertSame('Société Anonyme (SA)', $c->forme_juridique);
        Livewire::test(Index::class)->call('edit', $c->id)->assertSet('rc', '40327 (Casablanca)')->assertSet('forme_juridique', 'Société Anonyme (SA)');
    }

    public function test_supplier_keeps_rc_and_legal_form(): void
    {
        $this->companyUser('MA');
        $this->fake();
        Livewire::test(FIndex::class)->call('create')->set('name', 'OCP')->call('lookupCompany')->call('pickCompany', 0)->call('save')->assertHasNoErrors();
        $f = Fournisseur::where('name', 'OCP S.A')->sole();
        $this->assertSame('40327 (Casablanca)', $f->rc);
        $this->assertSame('Société Anonyme (SA)', $f->forme_juridique);
    }
}
