<?php

namespace Tests\Feature;

use App\Livewire\Clients\Index as Clients;
use App\Livewire\Fournisseurs\Index as Fournisseurs;
use App\Models\Client;
use App\Models\Fournisseur;
use App\Support\PartyImport;
use App\Support\PartySheet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

/** Excel import of customers (with their opening balance) and suppliers (2026-12-15). */
class PartyImportTest extends TestCase
{
    use RefreshDatabase;

    private function csv(string $content): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('f.csv', $content);
    }

    public function test_customers_are_created_with_their_opening_balance_and_updated_without_wiping(): void
    {
        $this->companyUser('MA');
        $csv = "Nom / Raison sociale;ICE;Téléphone;Plafond de crédit;Solde de départ;Date du solde\n"
            ."Atlas SARL;001;0600;20 000;1 500,50;15/11/2026\n"
            ."Sans solde;;0611;;;\n";
        Livewire::test(Clients::class)->set('importFile', $this->csv($csv))->call('importExcel')->assertSet('importReport.created', 2);

        $a = Client::where('name', 'Atlas SARL')->first();
        $this->assertEquals(1500.5, (float) $a->solde_ouverture);
        $this->assertSame('2026-11-15', $a->solde_ouverture_date->toDateString());
        $this->assertEquals(20000.0, (float) $a->credit_limit);
        $this->assertEquals(1500.5, $a->solde());                       // he owes this before any document
        $this->assertNotEmpty($a->code);

        // same customer again, empty phone: the phone stays, the balance changes
        $csv2 = "Nom;Téléphone;Solde de départ\nAtlas SARL;;900\n";
        Livewire::test(Clients::class)->set('importFile', $this->csv($csv2))->call('importExcel')->assertSet('importReport.updated', 1)->assertSet('importReport.created', 0);
        $a->refresh();
        $this->assertSame('0600', $a->phone);
        $this->assertEquals(900.0, (float) $a->solde_ouverture);
        $this->assertSame(2, Client::count());
    }

    public function test_a_customer_row_without_a_name_is_refused(): void
    {
        $this->companyUser('MA');
        $r = PartyImport::run('client', [['_line' => 2, 'phone' => '0600']]);
        $this->assertSame(0, $r['created']);
        $this->assertStringContainsString('Ligne 2', $r['errors'][0]);
    }

    public function test_suppliers_import_matches_by_ice_then_name(): void
    {
        $this->companyUser('MA');
        Fournisseur::create(['name' => 'Fer du Nord', 'ice' => '777']);
        $csv = "Nom;ICE;Adresse\nFER DU NORD SARL;777;Casa\nNouveau Four;;Rabat\n";
        Livewire::test(Fournisseurs::class)->set('importFile', $this->csv($csv))->call('importExcel')
            ->assertSet('importReport.created', 1)->assertSet('importReport.updated', 1);
        $this->assertSame(2, Fournisseur::count());
        $this->assertSame('Casa', Fournisseur::where('ice', '777')->first()->address);
    }

    public function test_the_model_and_the_export_are_real_xlsx_files(): void
    {
        $this->companyUser('MA');
        $this->client('Amal');
        foreach ([PartySheet::export('client', null), PartySheet::export('client', Client::all()), PartySheet::export('fournisseur', null)] as $p) {
            $this->assertSame('PK', substr((string) file_get_contents($p), 0, 2));
            @unlink($p);
        }
        $p = PartySheet::export('client', Client::all());
        $back = PartySheet::read($p, 'xlsx', 'client');
        $this->assertSame('Amal', $back['rows'][0]['name']);
        @unlink($p);
    }

    public function test_a_supplier_opening_balance_is_owed_and_imported(): void
    {
        $this->companyUser('MA');
        Livewire::test(Fournisseurs::class)->set('importFile', $this->csv("Nom;Solde de départ\nFer du Nord;3 200,00\n"))->call('importExcel')->assertSet('importReport.created', 1);
        $f = Fournisseur::first();
        $this->assertEquals(3200.0, (float) $f->solde_ouverture);
        $this->assertEquals(3200.0, $f->solde());                       // we owe him this before any document
    }

    public function test_customer_cheques_become_payments_and_are_not_imported_twice(): void
    {
        $this->companyUser('MA');
        $c = $this->client('Amal');
        $csv = "Client;Type;N° chèque / effet;Banque;Montant;Date de réception;Échéance;Encaissé le\n"
            ."Amal;Chèque;1133509;CIH;12 700,00;01/12/2026;15/01/2027;\n"
            ."Amal;Effet;E-77;BP;500;01/12/2026;01/02/2027;05/12/2026\n"
            ."Inconnu;Chèque;9;CIH;100;01/12/2026;01/02/2027;\n";
        $t = Livewire::test(\App\Livewire\ChequesClients\Index::class)->set('importFile', $this->csv($csv))->call('importExcel')
            ->assertSet('importReport.created', 2);
        $this->assertCount(1, $t->get('importReport')['errors']);       // the unknown customer
        $p = \App\Models\ReglementClient::where('numero_cheque', '1133509')->first();
        $this->assertSame('cheque', $p->mode);
        $this->assertEquals(12700.0, (float) $p->montant);
        $this->assertSame('2027-01-15', $p->date_echeance->toDateString());
        $this->assertNull($p->encaisse_le);
        $this->assertNotNull(\App\Models\ReglementClient::where('numero_cheque', 'E-77')->first()->encaisse_le);
        $this->assertSame('effet', \App\Models\ReglementClient::where('numero_cheque', 'E-77')->first()->mode);

        Livewire::test(\App\Livewire\ChequesClients\Index::class)->set('importFile', $this->csv($csv))->call('importExcel')->assertSet('importReport.created', 0);
        $this->assertSame(2, \App\Models\ReglementClient::count());
    }

    public function test_supplier_cheques_keep_their_payment_state(): void
    {
        $this->companyUser('MA');
        Fournisseur::create(['name' => 'Fer du Nord']);
        $csv = "Fournisseur;Type;N° chèque / effet;Banque;Montant;Date de dépôt;Échéance;Paiement\n"
            ."Fer du Nord;Chèque;2204871;CIH;5400;01/12/2026;15/01/2027;Non payé\n"
            ."Fer du Nord;Effet;E-1;CIH;800;01/12/2026;15/02/2027;Payé\n"
            ."Fer du Nord;Chèque;3;CIH;100;01/12/2026;;\n";
        $t = Livewire::test(\App\Livewire\ChequesFournisseurs\Index::class)->set('importFile', $this->csv($csv))->call('importExcel')->assertSet('importReport.created', 2);
        $this->assertCount(1, $t->get('importReport')['errors']);       // no due date
        $this->assertSame('en_attente', \App\Models\ChequeEffetFournisseur::where('numero_cheque', '2204871')->first()->status);
        $this->assertSame('encaisse', \App\Models\ChequeEffetFournisseur::where('numero_cheque', 'E-1')->first()->status);
    }
}
