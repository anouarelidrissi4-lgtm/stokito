<?php

namespace Tests\Feature;

use App\Livewire\Prospects\Index;
use App\Models\Prospect;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Superadmin « Prospects » (2026-12-08): pasted lines, WhatsApp, answers. */
class ProspectsTest extends TestCase
{
    use RefreshDatabase;

    private function superadmin(): User
    {
        $sa = new User();
        $sa->forceFill(['name' => 'SA', 'email' => uniqid('sa').'@example.test', 'password' => bcrypt('x-secret-123'), 'role' => 'admin', 'status' => 'active',
            'is_superadmin' => true, 'project_id' => null, 'is_demo' => false, 'email_verified_at' => now()])->save();

        return $sa;
    }

    public function test_only_the_superadmin_sees_the_page(): void
    {
        $this->actingAs($this->companyUser('MA'));
        $this->get(route('prospects.index'))->assertForbidden();

        $this->actingAs($this->superadmin());
        $this->get(route('prospects.index'))->assertOk()->assertSee('Ajouter des numéros');
    }

    public function test_pasted_lines_are_read_once_and_bad_lines_stay(): void
    {
        $this->actingAs($this->superadmin());
        $two = '06 25 59 19 87 A 06 70 81 01 92 B';
        Livewire::test(Index::class)
            ->set('lignes', "Droguerie TOKY 06 71 35 15 22\n06 25 59 19 87 IM-LUX droguerie en gros\nQuincaillerie 2000 +212 661-608304\nEncore TOKY 0671351522\n{$two}")
            ->call('ajouter')->assertSet('lignes', $two);

        $this->assertSame(['Droguerie TOKY', 'IM-LUX droguerie en gros', 'Quincaillerie 2000'], Prospect::orderBy('id')->pluck('nom')->all());
        $this->assertSame(['212671351522', '212625591987', '212661608304'], Prospect::orderBy('id')->pluck('wa')->all());
        $this->assertSame('Tanger', Prospect::first()->ville);
    }

    public function test_writing_marks_sent_and_the_answer_is_kept(): void
    {
        $this->actingAs($this->superadmin());
        $p = Prospect::create(Prospect::readLine('Droguerie Saidi 06 61 60 83 04'));
        $this->assertStringStartsWith('https://wa.me/212661608304?text=Salam', $p->whatsappUrl());

        $c = Livewire::test(Index::class)->call('envoyer', $p->id);
        $this->assertSame('envoye', $p->fresh()->statut);
        $this->assertNotNull($p->fresh()->contacted_at);

        $c->call('changerStatut', $p->id, 'interesse')->call('noter', $p->id, 'Rappeler lundi')->call('envoyer', $p->id);
        $this->assertSame('interesse', $p->fresh()->statut);      // writing again does not go back to « Envoyé »
        $this->assertSame('Rappeler lundi', $p->fresh()->note);

        $c->call('supprimer', $p->id);
        $this->assertSame(0, Prospect::count());
    }

    public function test_search_finds_a_shop_by_name_number_in_any_format_or_email(): void
    {
        $this->actingAs($this->superadmin());
        Prospect::create(Prospect::readLine('Droguerie TOKY 06 71 35 15 22'));
        Prospect::create(Prospect::readLine('Droguerie Rachidi 06 61 60 83 04 rachidi@example.com'));
        $this->assertSame('rachidi@example.com', Prospect::where('nom', 'Droguerie Rachidi')->value('email'));

        foreach (['toky', '0671351522', '+212 671 35 15 22', '212671351522', '71 35 15'] as $q) {
            Livewire::test(Index::class)->set('search', $q)->assertSee('Droguerie TOKY')->assertDontSee('Droguerie Rachidi');
        }
        Livewire::test(Index::class)->set('search', 'rachidi@example')->assertSee('Droguerie Rachidi')->assertDontSee('Droguerie TOKY');
    }

    public function test_the_email_of_a_shop_is_saved_and_a_bad_one_refused(): void
    {
        $this->actingAs($this->superadmin());
        $p = Prospect::create(Prospect::readLine('Droguerie Tarik 06 62 05 47 17'));
        $c = Livewire::test(Index::class)->call('courriel', $p->id, ' Tarik@Example.com ');
        $this->assertSame('tarik@example.com', $p->fresh()->email);
        $c->call('courriel', $p->id, 'pas un email');
        $this->assertSame('tarik@example.com', $p->fresh()->email);
        $c->call('courriel', $p->id, '');
        $this->assertNull($p->fresh()->email);
    }

    public function test_shops_not_written_to_yet_come_first(): void
    {
        $this->actingAs($this->superadmin());
        $deja = Prospect::create(['nom' => 'Deja ecrit', 'telephone' => '06 11 11 11 11', 'wa' => '212611111111', 'statut' => 'envoye']);
        $neuf = Prospect::create(['nom' => 'Pas encore', 'telephone' => '06 22 22 22 22', 'wa' => '212622222222']);

        Livewire::test(Index::class)->assertSeeInOrder(['Pas encore', 'Deja ecrit']);
    }

    public function test_each_trade_gets_its_own_message_and_its_own_section(): void
    {
        $this->actingAs($this->superadmin());
        $bois = Prospect::create(['nom' => 'Scierie Nord', 'telephone' => '06 33 33 33 33', 'wa' => '212633333333', 'type' => 'Bois']);
        $fer = Prospect::create(['nom' => 'Atlas FER', 'telephone' => '06 44 44 44 44', 'wa' => '212644444444', 'type' => 'Fer / Métal']);
        $autre = Prospect::create(['nom' => 'Inconnu', 'telephone' => '06 55 55 55 55', 'wa' => '212655555555', 'type' => 'Salon']);

        $this->assertStringNotContainsString('http', $bois->message());   // no link in the message, a screenshot is sent by hand (2026-12-14)
        $this->assertStringContainsString('l-khcheb', $bois->message());
        $this->assertStringContainsString('barre', $fer->message());
        $this->assertStringNotContainsString('l-khcheb', $fer->message());
        $this->assertStringContainsString('la référence', (new Prospect(['nom' => 'Piece X', 'type' => 'Pièces auto']))->message());
        $this->assertStringContainsString('devis o factures', $autre->message());

        Livewire::test(Index::class)->assertSee('Tous les métiers')
            ->set('metier', 'Bois')->assertSee('Scierie Nord')->assertDontSee('Atlas FER');
    }
}
