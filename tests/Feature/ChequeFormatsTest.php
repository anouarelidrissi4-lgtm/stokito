<?php

namespace Tests\Feature;

use App\Livewire\Cheques\Ecrire;
use App\Livewire\Cheques\Formats;
use App\Models\ChequeFormat;
use App\Models\User;
use App\Support\ChequeLayout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Cheque layouts shared by the clients and validated by the owner (2026-12-10). */
class ChequeFormatsTest extends TestCase
{
    use RefreshDatabase;

    private function superadmin(): User
    {
        $sa = new User();
        $sa->forceFill(['name' => 'SA', 'email' => uniqid('sa').'@example.test', 'password' => bcrypt('x-secret-123'), 'role' => 'admin', 'status' => 'active',
            'is_superadmin' => true, 'project_id' => null, 'is_demo' => false, 'email_verified_at' => now()])->save();

        return $sa;
    }

    public function test_a_client_shares_the_saved_layout_once_and_without_a_saved_layout_nothing_is_sent(): void
    {
        $this->companyUser('MA');
        Livewire::test(Ecrire::class)->set('banque', 'Bank Assafa')->call('partager');
        $this->assertSame(0, ChequeFormat::count());

        Livewire::test(Ecrire::class)->set('banque', 'Bank Assafa')->call('deplacer', 'beneficiaire', 33.0, 31.0)->call('enregistrerModele')
            ->call('partager')->call('partager');
        $this->assertSame(1, ChequeFormat::count());
        $f = ChequeFormat::first();
        $this->assertSame('en_attente', $f->statut);
        $this->assertEquals(33, $f->champs['beneficiaire']['x']);
        // still the approximate format for everybody until it is validated
        $this->assertSame('approximatif', ChequeLayout::statutFormat('Bank Assafa'));
    }

    public function test_only_the_superadmin_sees_the_page(): void
    {
        $this->companyUser('MA');
        $this->get(route('cheques.formats'))->assertForbidden();
        $this->actingAs($this->superadmin());
        $this->get(route('cheques.formats'))->assertOk()->assertSee('Formats de chèques');
    }

    public function test_a_validated_layout_becomes_the_start_of_the_bank_and_replaces_the_older_one(): void
    {
        $mk = fn (float $x) => ChequeFormat::create(['banque' => 'Umnia Bank', 'largeur' => 174, 'hauteur' => 78,
            'champs' => ChequeLayout::champs(['beneficiaire' => ['x' => $x]], 174, 78, 'Umnia Bank'), 'statut' => 'en_attente']);
        $a = $mk(41);
        $b = $mk(44);
        $this->assertSame('generique', ChequeLayout::statutFormat('Umnia Bank'));

        $this->actingAs($this->superadmin());
        Livewire::test(Formats::class)->call('valider', $a->id);
        $this->assertSame('verifie', ChequeLayout::statutFormat('umnia bank'));
        $this->assertSame([174.0, 78.0], ChequeLayout::taille('Umnia Bank'));
        $this->assertEquals(41, ChequeLayout::champs(null, 174, 78, 'Umnia Bank')['beneficiaire']['x']);

        Livewire::test(Formats::class)->call('valider', $b->id);
        $this->assertSame('remplace', $a->fresh()->statut);
        $this->assertEquals(44, ChequeLayout::champs(null, 174, 78, 'Umnia Bank')['beneficiaire']['x']);

        Livewire::test(Formats::class)->call('retirer', $b->id);
        $this->assertSame('generique', ChequeLayout::statutFormat('Umnia Bank'));
        // a refused one never counts
        $c = $mk(50);
        Livewire::test(Formats::class)->call('refuser', $c->id);
        $this->assertSame('generique', ChequeLayout::statutFormat('Umnia Bank'));
    }

    public function test_the_known_banks_are_approximate_until_validated(): void
    {
        $this->assertSame('approximatif', ChequeLayout::statutFormat('Banque Populaire (BCP)'));
        $this->assertSame('generique', ChequeLayout::statutFormat('Dar Al Amane'));
    }
}
