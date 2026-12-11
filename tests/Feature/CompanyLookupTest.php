<?php

namespace Tests\Feature;

use App\Livewire\Clients\Index;
use App\Models\AiScan;
use App\Support\CompanyLookup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CompanyLookupTest extends TestCase
{
    use RefreshDatabase;

    protected function fake(array $results, bool $cached = false): void
    {
        $fake = new class($results, $cached) extends CompanyLookup
        {
            public function __construct(private array $r, private bool $c) {}

            public function isConfigured(): bool
            {
                return true;
            }

            public function search(string $name): array
            {
                return ['results' => $this->r, 'cached' => $this->c, 'input_tokens' => 20000, 'output_tokens' => 800, 'searches' => 2];
            }
        };
        $this->app->instance(CompanyLookup::class, $fake);
    }

    protected function cand(): array
    {
        return ['nom' => 'OCP S.A', 'ice' => '001536409000074', 'ice_refused' => false, 'rc' => '40327', 'forme_juridique' => 'SA',
            'adresse' => 'Hay Erraha', 'ville' => 'Casablanca', 'source' => 'https://maroc.welipro.com/c/ocp'];
    }

    public function test_control_key(): void
    {
        $this->assertTrue(CompanyLookup::keyOk('001536409000074'));
        $this->assertTrue(CompanyLookup::keyOk('001986976000020'));
        $this->assertFalse(CompanyLookup::keyOk('001536409000075'));
        $this->assertFalse(CompanyLookup::keyOk('12345'));
        $this->assertFalse(CompanyLookup::keyOk(null));
    }

    public function test_answer_is_cleaned(): void
    {
        $l = new CompanyLookup();
        $json = '```json {"candidats":['
            .'{"nom":"OCP S.A","ice":"001536409000074","rc":"40327","forme_juridique":"SA","adresse":"Hay Erraha","ville":"Casablanca","source":"https://maroc.welipro.com/c/ocp"},'
            .'{"nom":"Inventée","ice":"001536409000075","source":"https://maroc.welipro.com/c/x"},'
            .'{"nom":"Autre site","ice":"001536409000074","source":"https://evil.example/c/x"},'
            .'{"nom":"","source":"https://maroc.welipro.com/c/y"}]} ```';
        $r = $l->clean($json);
        $this->assertCount(2, $r);                       // foreign source and empty name dropped
        $this->assertSame('001536409000074', $r[0]['ice']);
        $this->assertNull($r[1]['ice']);                 // wrong control key: number refused
        $this->assertTrue($r[1]['ice_refused']);
        $this->assertSame([], $l->clean('pas de json'));
    }

    public function test_lookup_fills_the_client_form_and_logs_the_cost(): void
    {
        $this->companyUser('MA');
        $this->fake([$this->cand()]);
        Livewire::test(Index::class)->call('create')->set('name', 'OCP')->call('lookupCompany')
            ->assertSet('companyResults.0.nom', 'OCP S.A')
            ->call('pickCompany', 0)
            ->assertSet('name', 'OCP S.A')->assertSet('ice', '001536409000074')->assertSet('address', 'Hay Erraha, Casablanca')
            ->assertSet('companyResults', []);
        $scan = AiScan::sole();
        $this->assertSame('entreprise', $scan->kind);
        $this->assertGreaterThan(0, (float) $scan->cost_usd);
    }

    public function test_cached_answer_is_not_billed_and_short_name_refused(): void
    {
        $this->companyUser('MA');
        $this->fake([$this->cand()], cached: true);
        Livewire::test(Index::class)->call('create')->set('name', 'OC')->call('lookupCompany')->assertSet('companyResults', []);
        Livewire::test(Index::class)->call('create')->set('name', 'OCP')->call('lookupCompany')->assertSet('companyResults.0.nom', 'OCP S.A');
        $this->assertSame(0, AiScan::count());
    }

    public function test_daily_limit(): void
    {
        $u = $this->companyUser('MA');
        $this->fake([$this->cand()]);
        for ($i = 0; $i < CompanyLookup::PER_DAY; $i++) {
            AiScan::create(['user_id' => $u->id, 'kind' => 'entreprise', 'status' => 'ok']);
        }
        Livewire::test(Index::class)->call('create')->set('name', 'OCP')->call('lookupCompany')->assertSet('companyResults', []);
        $this->assertSame(CompanyLookup::PER_DAY, AiScan::count());
    }

    public function test_not_for_free_plan_nor_france(): void
    {
        $u = $this->companyUser('MA');
        $u->project->forceFill(['plan' => 'free'])->save();
        $this->fake([$this->cand()]);
        Livewire::test(Index::class)->call('create')->set('name', 'OCP')->call('lookupCompany')->assertSet('companyResults', []);
        $this->companyUser('FR');
        Livewire::test(Index::class)->call('create')->set('name', 'OCP')->call('lookupCompany')->assertSet('companyResults', []);
        $this->assertSame(0, AiScan::count());
    }
}
