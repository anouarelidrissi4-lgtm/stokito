<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccesRefuseTest extends TestCase
{
    use RefreshDatabase;

    private function staff(array $permissions, bool $caisse = true): User
    {
        $patron = $this->companyUser('MA', ['caisse_enabled' => $caisse], ['name' => 'Patron']);
        $u = new User();
        $u->forceFill(['name' => 'Khouya', 'email' => uniqid('w').'@example.test', 'password' => bcrypt('worker-pass-1'),
            'role' => 'user', 'status' => 'active', 'project_id' => $patron->project_id, 'is_demo' => false,
            'permissions' => $permissions])->save();
        auth()->logout();
        $this->actingAs($u);

        return $u;
    }

    public function test_a_cashier_lands_on_the_till(): void
    {
        $this->staff(['caisse']);
        $this->get(route('dashboard'))->assertRedirect(route('caisse.pos'));
    }

    public function test_a_cashier_who_also_edits_products_lands_on_the_till(): void
    {
        $this->staff(['caisse', 'produits_edition']);
        $this->get(route('dashboard'))->assertRedirect(route('caisse.pos'));
    }

    public function test_any_other_right_opens_its_page(): void
    {
        $this->staff(['rappels']);
        $this->get(route('dashboard'))->assertRedirect(route('rappels.index'));
    }

    public function test_with_no_right_the_page_offers_to_log_out(): void
    {
        $this->staff([]);
        $this->get(route('dashboard'))->assertForbidden()
            ->assertSee('aucune page')->assertSee(route('logout'), false)->assertSee('Se déconnecter');
        $this->post(route('logout'))->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_a_cashier_of_a_shop_without_till_can_still_log_out(): void
    {
        $this->staff(['caisse'], false);
        $this->get(route('dashboard'))->assertForbidden()->assertSee(route('logout'), false);
    }
}
