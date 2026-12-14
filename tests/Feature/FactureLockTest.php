<?php

namespace Tests\Feature;

use App\Livewire\Factures\Form;
use App\Livewire\Factures\Index;
use App\Models\Facture;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FactureLockTest extends TestCase
{
    use RefreshDatabase;

    private function facture(string $status, array $extra = []): Facture
    {
        $f = Facture::create(array_merge(['client_id' => $this->client()->id, 'numero' => 'FAC-'.uniqid(), 'date' => now(),
            'status' => $status, 'tva_rate' => 20, 'remise_type' => 'percent', 'remise_value' => 0], $extra));
        $f->items()->create(['product_id' => $this->product('LK'.uniqid())->id, 'quantity' => 1, 'unit_price' => 100, 'tva_rate' => 20,
            'remise_type' => 'percent', 'remise_value' => 0, 'total' => 100]);
        $f->recalculateTotals();

        return $f->fresh();
    }

    public function test_only_a_draft_can_be_deleted(): void
    {
        $this->companyUser();
        $draft = $this->facture('brouillon');
        $sent = $this->facture('envoyee');
        $mailed = $this->facture('brouillon', ['sent_at' => now()]);
        $paid = $this->facture('payee');

        foreach ([$sent, $mailed, $paid, $draft] as $f) {
            Livewire::test(Index::class)->call('delete', $f->id);
        }

        $this->assertNull(Facture::find($draft->id));
        $this->assertSame(3, Facture::count());
    }

    public function test_the_selection_keeps_the_issued_ones(): void
    {
        $this->companyUser();
        $draft = $this->facture('brouillon');
        $sent = $this->facture('envoyee');

        Livewire::test(Index::class)->set('selected', [(string) $draft->id, (string) $sent->id])->call('deleteSelected');

        $this->assertSame([$sent->id], Facture::pluck('id')->all());
    }

    public function test_deleting_needs_its_own_right(): void
    {
        $this->companyUser('FR', [], ['role' => 'user', 'permissions' => ['factures_consulter']]);
        $draft = $this->facture('brouillon');

        Livewire::test(Index::class)->call('delete', $draft->id);
        Livewire::test(Index::class)->set('selected', [(string) $draft->id])->call('deleteSelected');
        $this->assertNotNull(Facture::find($draft->id));

        // an employee never deletes, even with the right ticked: only the admin does (2026-12-14)
        auth()->user()->forceFill(['permissions' => ['factures_consulter', 'factures_supprimer']])->save();
        Livewire::test(Index::class)->call('delete', $draft->id);
        $this->assertNotNull(Facture::find($draft->id));
        auth()->user()->forceFill(['role' => 'admin'])->save();
        Livewire::test(Index::class)->call('delete', $draft->id);
        $this->assertNull(Facture::find($draft->id));
    }

    public function test_an_issued_invoice_does_not_go_back_to_draft(): void
    {
        $this->companyUser();
        $sent = $this->facture('envoyee');

        Livewire::test(Form::class, ['factureId' => $sent->id])->set('status', 'brouillon')->call('save')->assertHasErrors('status');

        $this->assertSame('envoyee', $sent->fresh()->status);
    }

    public function test_the_list_offers_a_credit_note_instead_and_it_opens_on_that_invoice(): void
    {
        $this->companyUser();
        $sent = $this->facture('envoyee');

        $this->get(route('factures.index'))->assertOk()->assertSee('Faire un avoir')->assertDontSee('Supprimer ce brouillon');
        $this->get(route('avoirs-clients.create', ['facture' => $sent->id]))->assertOk()->assertSee($sent->numero);
    }
}
