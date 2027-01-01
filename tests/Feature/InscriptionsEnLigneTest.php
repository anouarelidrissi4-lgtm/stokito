<?php

namespace Tests\Feature;

use App\Livewire\Inscriptions\Index;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/** Green dot and sorting by last connexion on /inscriptions (2027-01-01). */
class InscriptionsEnLigneTest extends TestCase
{
    use RefreshDatabase;

    public function test_who_is_connected_and_who_came_last(): void
    {
        $ids = [];
        foreach (['ancien' => now()->subDays(3), 'jamais' => null, 'enligne' => now()->subMinutes(2)] as $name => $seen) {
            $u = $this->companyUser('MA', ['name' => 'Soc '.$name]);
            DB::table('users')->where('id', $u->id)->update(['last_seen_at' => $seen]);
            $ids[$name] = $u->project_id;
        }
        $sa = new User();
        $sa->forceFill(['name' => 'SA', 'email' => 'sa@example.test', 'password' => bcrypt('x-secret-123'), 'role' => 'admin', 'status' => 'active',
            'is_superadmin' => true, 'project_id' => null, 'is_demo' => false, 'email_verified_at' => now()])->save();
        $this->actingAs($sa);

        $page = Livewire::test(Index::class)->assertSeeInOrder(['Soc enligne', 'En ligne']);
        $this->assertSame(1, substr_count($page->html(), 'data-sp="en-ligne"'));

        $order = fn () => $page->viewData('rows')->pluck('id')->all();
        $page->call('trier', 'activite');
        $this->assertSame([$ids['enligne'], $ids['ancien'], $ids['jamais']], $order());
        $page->call('trier', 'activite');
        $this->assertSame([$ids['ancien'], $ids['enligne'], $ids['jamais']], $order());
        $page->call('trier', 'nimporte')->assertSet('tri', 'activite');
    }
}
