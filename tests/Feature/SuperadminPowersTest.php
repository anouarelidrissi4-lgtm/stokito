<?php

namespace Tests\Feature;

use App\Livewire\Inscriptions\Index;
use App\Models\Project;
use App\Models\User;
use App\Support\CompanyRemoval;
use App\Support\Impersonation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

/** « Entrer dans son compte » and deleting a company (2026-12-05). */
class SuperadminPowersTest extends TestCase
{
    use RefreshDatabase;

    private function superadmin(): User
    {
        $sa = new User();
        $sa->forceFill(['name' => 'SA', 'email' => uniqid('sa').'@example.test', 'password' => bcrypt('x-secret-123'), 'role' => 'admin', 'status' => 'active',
            'is_superadmin' => true, 'project_id' => null, 'is_demo' => false, 'email_verified_at' => now()])->save();

        return $sa;
    }

    /** a company with a quote, an invoice and stock */
    private function company(): User
    {
        $u = $this->companyUser('MA');
        $p = $this->product('A'.uniqid());
        $c = $this->client();
        $d = \App\Models\Devis::create(['client_id' => $c->id, 'numero' => 'DEV-'.$u->project_id, 'date' => now(), 'status' => 'draft', 'tva_rate' => 20, 'remise_type' => 'fixed', 'remise_value' => 0]);
        $d->items()->create(['product_id' => $p->id, 'quantity' => 2, 'unit_price' => 10, 'remise_type' => 'percent', 'remise_value' => 0, 'total' => 20]);
        $f = \App\Models\Facture::create(['client_id' => $c->id, 'devis_id' => $d->id, 'numero' => 'FAC-'.$u->project_id, 'date' => now(), 'tva_rate' => 20, 'status' => 'brouillon', 'remise_type' => 'percent', 'remise_value' => 0]);
        $f->items()->create(['product_id' => $p->id, 'quantity' => 2, 'unit_price' => 10, 'remise_type' => 'percent', 'remise_value' => 0, 'total' => 20]);

        return $u;
    }

    private function footprint(int $projectId): array
    {
        $n = [];
        foreach (CompanyRemoval::TABLES as $table => $link) {
            $n[$table] = $link === true
                ? DB::table($table)->where('project_id', $projectId)->count()
                : DB::table($table)->whereIn($link[0], DB::table($link[1])->where('project_id', $projectId)->select('id'))->count();
        }

        return $n;
    }

    public function test_no_table_of_a_company_is_forgotten(): void
    {
        $known = array_merge(array_keys(CompanyRemoval::TABLES), CompanyRemoval::FISCAL, CompanyRemoval::KEPT);
        $order = array_keys(CompanyRemoval::TABLES);
        foreach (Schema::getTables() as $t) {
            $name = $t['name'];
            if (Schema::hasColumn($name, 'project_id')) {
                $this->assertContains($name, $known, "$name has project_id: add it to CompanyRemoval::TABLES");
            }
            foreach (Schema::getForeignKeys($name) as $fk) {
                if (in_array($fk['foreign_table'], $order, true)) {
                    $this->assertContains($name, $known, "$name points to {$fk['foreign_table']}");
                    if (in_array($name, $order, true) && $name !== $fk['foreign_table']) {
                        $this->assertLessThan(array_search($fk['foreign_table'], $order), array_search($name, $order), "$name must be deleted before {$fk['foreign_table']}");
                    }
                }
            }
        }
    }

    public function test_delete_needs_the_name_and_the_password_removes_only_that_company_and_can_be_restored(): void
    {
        $other = $this->company();
        $victim = $this->company();
        $before = $this->footprint($victim->project_id);
        $otherBefore = $this->footprint($other->project_id);
        $this->assertSame(1, $before['facture_items']);

        $this->actingAs($this->superadmin());
        $name = DB::table('societe')->where('project_id', $victim->project_id)->value('name');
        $c = Livewire::test(Index::class)->call('gerer', $victim->project_id)->set('tab', 'societe')->set('delOpen', true);

        $c->set('delNom', 'autre chose')->set('delPassword', 'x-secret-123')->call('supprimer')->assertHasErrors('delNom');
        $c->set('delNom', $name)->set('delPassword', 'faux')->call('supprimer')->assertHasErrors('delPassword');
        $this->assertNotNull(Project::find($victim->project_id));

        $c->set('delPassword', 'x-secret-123')->call('supprimer')->assertHasNoErrors()->assertSet('gererId', null);
        $this->assertNull(Project::find($victim->project_id));
        $this->assertSame(0, array_sum($this->footprint($victim->project_id)));
        $this->assertSame($otherBefore, $this->footprint($other->project_id));

        $files = glob(storage_path('app/private/deleted-companies/'.$victim->project_id.'-*.json.gz'));
        $this->assertNotEmpty($files);
        $this->artisan('company:restore', ['file' => end($files)])->assertSuccessful();
        $this->assertSame($before, $this->footprint($victim->project_id));
        array_map('unlink', $files);
    }

    public function test_protected_companies_are_never_deleted(): void
    {
        $mine = $this->company();
        $mine->forceFill(['is_superadmin' => true])->save();
        $this->assertNotNull(CompanyRemoval::refusal($mine->project));

        $till = $this->company();
        DB::table('caisse_journal')->insert(['project_id' => $till->project_id] + $this->journalRow($till));
        $this->assertStringContainsString('caisse', CompanyRemoval::refusal($till->project));

        $this->actingAs($this->superadmin());
        Livewire::test(Index::class)->call('gerer', $till->project_id)
            ->set('delNom', DB::table('societe')->where('project_id', $till->project_id)->value('name'))->set('delPassword', 'x-secret-123')
            ->call('supprimer')->assertHasErrors('delNom');
        $this->assertNotNull(Project::find($till->project_id));
    }

    /** whatever the journal table requires, filled with placeholders */
    private function journalRow(User $u): array
    {
        $this->actingAs($u);
        \App\Support\Caisse::journal('ACTIVATION', 'test');
        $row = (array) DB::table('caisse_journal')->latest('id')->first();
        unset($row['id'], $row['project_id']);

        return array_merge($row, ['sequence' => ($row['sequence'] ?? 0) + 1]);
    }

    public function test_superadmin_enters_a_client_account_and_comes_back(): void
    {
        $client = $this->company();
        $client->forceFill(['last_seen_at' => null])->save();
        $client->project->forceFill(['is_active' => false])->save();       // even a switched-off account can be looked at
        $token = $client->fresh()->remember_token;
        $sa = $this->superadmin();
        $this->actingAs($sa);

        Livewire::test(Index::class)->call('gerer', $client->project_id)->call('entrer', $client->id)->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($client);
        $this->assertSame($sa->id, session(Impersonation::KEY));
        $this->get(route('dashboard'))->assertOk()->assertSee('Revenir à mon compte');
        $this->get(route('profile'))->assertRedirect(route('dashboard'));
        $this->assertNull($client->fresh()->last_seen_at);

        $this->post(route('superadmin.quitter'))->assertRedirect(route('inscriptions.index', ['gerer' => $client->project_id]));
        $this->assertAuthenticatedAs($sa);
        $this->assertNull(session(Impersonation::KEY));

        // « Déconnexion » from inside a client account signs out without touching the client's own devices
        Impersonation::start($client->fresh());
        $this->post(route('logout'))->assertRedirect('/');
        $this->assertGuest();
        $this->assertSame($token, $client->fresh()->remember_token);
    }

    public function test_nobody_else_can_use_these(): void
    {
        $client = $this->company();
        $this->post(route('superadmin.quitter'))->assertForbidden();
        Livewire::test(Index::class)->assertForbidden();
        $this->assertAuthenticatedAs($client);
        // last: an aborted Livewire component leaves its own redirector bound for the rest of the test process
        $this->get(route('inscriptions.index'))->assertForbidden();
    }
}
