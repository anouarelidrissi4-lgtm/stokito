<?php

namespace Tests\Feature;

use App\Livewire\ReglementsClients\Index;
use App\Models\AiScan;
use App\Models\ReglementClient;
use App\Support\ChequeScanner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

/** « Scanner un chèque » fills the payment form and says what to check (2026-12-08). No real API call. */
class ChequeScannerTest extends TestCase
{
    use RefreshDatabase;

    private function fake(array $data): void
    {
        $this->app->instance(ChequeScanner::class, new class($data) extends ChequeScanner
        {
            public function __construct(private array $data) {}

            public function isConfigured(): bool
            {
                return true;
            }

            public function scan(string $path, string $mime): array
            {
                return ['data' => $this->data, 'input_tokens' => 1000, 'output_tokens' => 100];
            }
        });
    }

    private function cheque(array $over = []): array
    {
        return $over + ['type' => 'cheque', 'banque' => 'ATTIJARIWAFA BANK', 'numero' => '0045121', 'montant_chiffres' => 12500, 'montant_lettres_texte' => 'Douze mille cinq cents dirhams',
            'montant_lettres_valeur' => 12500, 'beneficiaire' => 'Societe Exemple', 'tireur' => 'AMAL CONSTRUCTION SARL', 'date' => '2027-01-10', 'echeance' => '', 'signature' => true];
    }

    public function test_the_form_is_filled_and_nothing_is_saved_before_the_user(): void
    {
        $this->companyUser('MA', ['name' => 'Societe Exemple']);
        $c = $this->client('Amal Construction');
        $this->fake($this->cheque());

        $page = Livewire::test(Index::class)->call('create')->set('chequePhoto', UploadedFile::fake()->image('chq.jpg'))
            ->assertHasNoErrors()->assertSet('mode', 'cheque')->assertSet('montant', 12500.0)->assertSet('numero_cheque', '0045121')
            ->assertSet('banque', 'Attijariwafa bank')->assertSet('client_id', $c->id)->assertSet('date_echeance', '2027-01-10')
            ->assertSet('scanAlertes', []);
        $this->assertSame(0, ReglementClient::count());
        $this->assertSame(1, AiScan::usedThisMonth());

        $page->call('save')->assertHasNoErrors();
        $this->assertSame(1, ReglementClient::count());
    }

    public function test_what_does_not_match_is_said(): void
    {
        $this->companyUser('MA', ['name' => 'Societe Exemple']);
        ReglementClient::create(['client_id' => $this->client('Autre')->id, 'mode' => 'cheque', 'numero_cheque' => '0045121', 'montant' => 100, 'date' => '2026-12-01']);
        $this->fake($this->cheque(['montant_lettres_valeur' => 1250, 'signature' => false, 'date' => '', 'beneficiaire' => 'Brahim']));

        $page = Livewire::test(Index::class)->call('create')->set('chequePhoto', UploadedFile::fake()->image('chq.jpg'));
        $texts = collect($page->get('scanAlertes'))->pluck(1)->implode(' | ');
        foreach (['les lettres disent', 'signature', 'Aucune date', 'Brahim', 'déjà enregistré', 'Choisissez le client'] as $needle) {
            $this->assertStringContainsString($needle, $texts);
        }
        $page->assertSet('client_id', '');
    }

    public function test_free_plan_has_no_scan(): void
    {
        $u = $this->companyUser('MA');
        $u->project->forceFill(['plan' => 'free'])->save();
        $this->fake($this->cheque());

        Livewire::test(Index::class)->call('create')->set('chequePhoto', UploadedFile::fake()->image('chq.jpg'))->assertHasErrors('chequePhoto');
        $this->assertSame(0, AiScan::count());
    }
}
