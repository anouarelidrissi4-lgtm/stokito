<?php

namespace Tests\Feature;

use App\Livewire\ChequesFournisseurs\Index;
use App\Models\ChequeEffetFournisseur;
use App\Models\Fournisseur;
use App\Models\ReglementFournisseur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Chèques / effets fournisseurs (2026-11-28): edit button; a cheque that comes from a payment keeps its amount, supplier and deposit date. */
class ChequesFournisseursEditTest extends TestCase
{
    use RefreshDatabase;

    public function test_manual_cheque_can_be_fully_edited(): void
    {
        $this->companyUser('MA');
        $f1 = Fournisseur::create(['name' => 'Sonasid']);
        $f2 = Fournisseur::create(['name' => 'Maghreb Steel']);
        $c = ChequeEffetFournisseur::create(['fournisseur_id' => $f1->id, 'type' => 'cheque', 'numero_cheque' => '111', 'montant' => 1000,
            'date_emission' => '2026-11-01', 'date_echeance' => '2026-12-01', 'status' => 'en_attente']);

        Livewire::test(Index::class)->call('edit', $c->id)
            ->assertSet('editingId', $c->id)->assertSet('linked', false)->assertSet('numero_cheque', '111')->assertSet('date_echeance', '2026-12-01')
            ->set('fournisseur_id', $f2->id)->set('type', 'effet')->set('numero_cheque', '222')->set('banque', 'CIH')
            ->set('montant', 1500)->set('date_emission', '2026-11-05')->set('date_echeance', '2027-01-15')
            ->call('save')->assertHasNoErrors()->assertSet('showModal', false);

        $c->refresh();
        $this->assertSame([$f2->id, 'effet', '222', 'CIH', 1500.0, '2026-11-05', '2027-01-15', 'en_attente'],
            [$c->fournisseur_id, $c->type, $c->numero_cheque, $c->banque, (float) $c->montant, $c->date_emission->toDateString(), $c->date_echeance->toDateString(), $c->status]);
        $this->assertSame(1, ChequeEffetFournisseur::count());                       // edited, not duplicated
    }

    public function test_cheque_from_a_payment_keeps_amount_and_updates_the_payment(): void
    {
        $this->companyUser('MA');
        $f = Fournisseur::create(['name' => 'Sonasid']);
        $r = ReglementFournisseur::create(['fournisseur_id' => $f->id, 'montant' => 800, 'date' => '2026-11-10', 'mode' => 'cheque', 'numero_cheque' => '555']);
        $c = ChequeEffetFournisseur::create(['fournisseur_id' => $f->id, 'reglement_fournisseur_id' => $r->id, 'type' => 'cheque', 'numero_cheque' => '555',
            'montant' => 800, 'date_emission' => '2026-11-10', 'date_echeance' => '2026-11-10', 'status' => 'en_attente']);

        Livewire::test(Index::class)->call('edit', $c->id)->assertSet('linked', true)
            ->set('numero_cheque', '556')->set('banque', 'Attijariwafa')->set('date_echeance', '2026-12-31')
            ->set('montant', 9999)->set('date_emission', '2026-01-01')                    // ignored: they follow the payment
            ->call('save')->assertHasNoErrors();

        $c->refresh();
        $r->refresh();
        $this->assertSame(['556', 'Attijariwafa', '2026-12-31', 800.0, '2026-11-10'],
            [$c->numero_cheque, $c->banque, $c->date_echeance->toDateString(), (float) $c->montant, $c->date_emission->toDateString()]);
        $this->assertSame(['556', 'Attijariwafa', '2026-12-31', 800.0],
            [$r->numero_cheque, $r->banque, $r->date_echeance->toDateString(), (float) $r->montant]);
    }

    public function test_create_after_edit_starts_empty(): void
    {
        $this->companyUser('MA');
        $f = Fournisseur::create(['name' => 'Sonasid']);
        $c = ChequeEffetFournisseur::create(['fournisseur_id' => $f->id, 'type' => 'cheque', 'numero_cheque' => '111', 'montant' => 1000,
            'date_emission' => '2026-11-01', 'date_echeance' => '2026-12-01', 'status' => 'en_attente']);
        Livewire::test(Index::class)->call('edit', $c->id)->call('create')
            ->assertSet('editingId', null)->assertSet('numero_cheque', '')->assertSet('linked', false);
    }
}
