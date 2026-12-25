<?php

namespace Tests\Feature;

use App\Models\Devis;
use App\Models\Societe;
use App\Models\TresorerieCompte;
use App\Support\TenantRefs;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class TenantReferencesTest extends TestCase
{
    use RefreshDatabase;

    private function refused(callable $write): void
    {
        try {
            $write();
            $this->fail('A link to another company was saved.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
            $this->assertSame(TenantRefs::MESSAGE, $e->getMessage());
        }
    }

    public function test_a_company_cannot_link_its_records_to_another_company(): void
    {
        $this->companyUser('FR');
        $client = $this->client('Client de A');
        $product = $this->product('A-1');
        $compte = TresorerieCompte::create(['name' => 'Caisse A', 'type' => 'caisse']);

        $this->companyUser('FR');
        Societe::flushCurrent();
        $devis = Devis::create(['numero' => 'DEV-00001', 'date' => now(), 'client_id' => $this->client('Client de B')->id]);

        $this->refused(fn () => Devis::create(['numero' => 'DEV-00002', 'date' => now(), 'client_id' => $client->id]));
        $this->refused(fn () => $devis->update(['client_id' => $client->id]));
        $this->refused(fn () => $devis->items()->create(['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 1, 'total' => 1]));
        $this->refused(fn () => TresorerieCompte::find($compte->id) ?? \App\Models\MouvementBancaire::create(
            ['tresorerie_compte_id' => $compte->id, 'type' => 'entry', 'montant' => 1, 'date' => now()]));
        $this->assertSame(0, DB::table('devis_items')->count());
        $this->assertSame(1, DB::table('devis')->count());
    }

    public function test_every_linked_table_has_the_company_columns(): void
    {
        foreach (array_unique(TenantRefs::TABLES) as $table) {
            $this->assertTrue(Schema::hasColumns($table, ['project_id', 'is_demo']), $table);
        }
    }

    public function test_links_inside_the_company_are_saved(): void
    {
        $this->companyUser('FR');
        $client = $this->client();
        $product = $this->product('B-1');
        $devis = Devis::create(['numero' => 'DEV-00001', 'date' => now(), 'client_id' => $client->id]);
        $devis->items()->create(['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 1, 'total' => 1]);
        $devis->update(['client_id' => $client->id, 'notes' => 'ok']);

        $this->assertSame(1, DB::table('devis_items')->count());
    }
}
