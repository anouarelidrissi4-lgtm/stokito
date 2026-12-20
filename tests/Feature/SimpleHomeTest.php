<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Project;
use App\Models\User;
use App\Support\SimpleHome;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SimpleHomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_simple_home_shows_four_buttons_and_stock_without_vat_only_when_flag_is_on(): void
    {
        $p = Project::create(['name' => 'Shop', 'plan' => 'pro']);
        $p->forceFill(['simple_home' => true])->save();
        $u = User::factory()->create(['project_id' => $p->id, 'role' => 'admin']);
        $this->actingAs($u);
        Product::create(['name' => 'A', 'reference' => 'A1', 'purchase_price' => 10, 'sale_price' => 15, 'stock_qty' => 4, 'tva_rate' => 20]);
        Product::create(['name' => 'B', 'reference' => 'B1', 'purchase_price' => 100, 'sale_price' => 130, 'stock_qty' => 1]);

        $d = SimpleHome::data();
        $this->assertEquals(5.0, $d['stock']['total']['pieces']);
        $this->assertSame(2, $d['stock']['total']['refs']);
        $this->assertEquals(140.0, $d['stock']['total']['achat']);
        $this->assertEquals(190.0, $d['stock']['total']['vente']);
        $this->assertEquals(50.0, $d['stock']['total']['profit']);

        $this->get('/dashboard')->assertOk()->assertSee('Vente')->assertSee('Arrivage')->assertSee('Transfert')->assertSee('Ajustement');

        $p->forceFill(['simple_home' => false])->save();
        $this->actingAs($u->fresh());
        $this->get('/dashboard')->assertOk()->assertDontSee('Arrivage');
    }
}
