<?php
namespace App\Livewire\ReglementsClients;

use App\Livewire\Concerns\RequiresPermission;
use App\Models\Client;
use App\Models\Facture;
use App\Models\ReglementClient;
use App\Models\TresorerieCompte;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithFileUploads;

class Index extends Component
{
    use \App\Livewire\Concerns\DeletesSelection;
    use WithFileUploads;

    public $chequePhoto = null;

    /** what to check after a scan: [colour, text] */
    public array $scanAlertes = [];

    public ?string $scanResume = null;

    use \App\Livewire\Concerns\ScrollsList, RequiresPermission;

    public string $search = '';

    public string $dateStart = '';

    public string $dateEnd = '';

    public ?int $editId = null;

    public function updating($name): void
    {
        if (in_array($name, ['search', 'dateStart', 'dateEnd'], true)) {
            $this->resetPage();
        }
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'dateStart']);
        $this->dateEnd = now()->format('Y-m-d');
        $this->resetPage();
    }

    protected function filters(): array
    {
        return ['search' => $this->search, 'dateStart' => $this->dateStart, 'dateEnd' => $this->dateEnd];
    }

    public function edit($id)
    {
        $r = ReglementClient::findOrFail($id);
        $this->reset(['chequePhoto', 'scanAlertes', 'scanResume']);
        $this->editId = $r->id;
        $this->client_id = $r->client_id;
        $this->facture_id = $r->facture_id;
        $this->tresorerie_compte_id = $r->tresorerie_compte_id;
        $this->montant = (float) $r->montant;
        $this->date = $r->date?->format('Y-m-d');
        $this->mode = $r->mode;
        $this->numero_cheque = (string) $r->numero_cheque;
        $this->banque = (string) $r->banque;
        $this->tireur = (string) $r->tireur;
        $this->date_echeance = $r->date_echeance?->format('Y-m-d');
        $this->bon_livraison_id = $r->bon_livraison_id;
        $this->document = $r->facture_id ? 'fa:'.$r->facture_id : ($r->bon_livraison_id ? 'bl:'.$r->bon_livraison_id : '');
        $this->notes = (string) $r->notes;
        $this->resetValidation();
        $this->showModal = true;
    }

    public bool $showModal = false;

    #[Validate('required|exists:clients,id')]
    public $client_id = '';

    public $facture_id = null;

    public $tresorerie_compte_id = null;

    #[Validate('required|numeric|min:0.01')]
    public $montant = 0;

    #[Validate('required|date')]
    public $date;

    public $mode = 'especes';

    public $numero_cheque = '';

    public $banque = '';

    public $tireur = '';

    public $date_echeance = null;

    public $bon_livraison_id = null;

    /** the document this payment is for: « bl:12 » or « fa:5 » (empty = on the customer's account) (2026-12-14) */
    public string $document = '';

    public $notes = '';

    /** when the amount is more than the chosen document's rest, the surplus goes to the next unpaid documents (2026-12-15) */
    public bool $repartir = true;

    public function updatedClientId(): void
    {
        $this->document = '';
        $this->facture_id = null;
        $this->bon_livraison_id = null;
    }

    /** choosing a document fills the amount with what is left to pay on it */
    public function updatedDocument(): void
    {
        $this->facture_id = null;
        $this->bon_livraison_id = null;
        if (preg_match('/^(bl|fa):(\d+)$/', $this->document, $m)) {
            $reste = null;
            if ($m[1] === 'fa' && ($f = Facture::where('client_id', $this->client_id)->find((int) $m[2]))) {
                $this->facture_id = $f->id;
                $reste = $this->resteFacture($f);
            } elseif ($m[1] === 'bl' && ($b = \App\Models\BonLivraison::where('client_id', $this->client_id)->find((int) $m[2]))) {
                $this->bon_livraison_id = $b->id;
                $reste = $this->resteBl($b);
            }
            if ($reste !== null && (float) $this->montant <= 0.009) {
                $this->montant = max(0, $reste);
            }
        }
    }

    /**
     * How a new payment is split when it is bigger than what is left on the chosen BL / invoice:
     * the chosen document first, then the oldest unpaid ones; what is still left stays on the account.
     * Empty = no split (one payment). Cheques and bills are never split (one paper = one payment).
     *
     * @return list<array{doc: ?string, label: string, montant: float}>
     */
    private function repartition(): array
    {
        if ($this->editId || ! $this->client_id || ! preg_match('/^(bl|fa):(\d+)$/', $this->document, $m)
            || in_array($this->mode, \App\Support\SalesLists::MODES_PAPIER, true)) {
            return [];
        }
        $montant = round((float) $this->montant, 2);
        $open = [];
        foreach (\App\Models\BonLivraison::where('client_id', $this->client_id)->whereDoesntHave('facture')->with(['retours', 'reglements'])->get() as $b) {
            if (($r = $this->resteBl($b)) > 0.009) {
                $open[] = ['doc' => 'bl:'.$b->id, 'label' => $b->numero, 'reste' => $r, 'date' => $b->date->format('Y-m-d')];
            }
        }
        foreach (Facture::where('client_id', $this->client_id)->whereNull('caisse_ticket_id')->with('avoirs')->get() as $f) {
            if (($r = $this->resteFacture($f)) > 0.009) {
                $open[] = ['doc' => 'fa:'.$f->id, 'label' => $f->numero, 'reste' => $r, 'date' => $f->date->format('Y-m-d')];
            }
        }
        usort($open, fn ($x, $y) => [$x['doc'] === $this->document ? 0 : 1, $x['date'], $x['doc']] <=> [$y['doc'] === $this->document ? 0 : 1, $y['date'], $y['doc']]);
        if (! $open || $open[0]['doc'] !== $this->document || $montant <= $open[0]['reste'] + 0.009) {
            return [];
        }
        $out = [];
        $left = $montant;
        foreach ($open as $d) {
            if ($left <= 0.009) {
                break;
            }
            $take = round(min($left, $d['reste']), 2);
            $out[] = ['doc' => $d['doc'], 'label' => $d['label'], 'montant' => $take];
            $left = round($left - $take, 2);
        }
        if ($left > 0.009) {
            $out[] = ['doc' => null, 'label' => 'Sur le compte', 'montant' => $left];
        }

        return $out;
    }

    private function resteFacture(Facture $f): float
    {
        return round((float) $f->total_ttc - (float) $f->montant_paye - (float) $f->avoirs->sum('montant'), 2);
    }

    private function resteBl(\App\Models\BonLivraison $b): float
    {
        return round((float) $b->total - (float) $b->retours->sum('total') - (float) $b->reglements->sum('montant'), 2);
    }

    /** the customer's delivery notes (not yet invoiced) and invoices with what is left to pay: « Total / Réglé / Reste » */
    private function documentOptions(): array
    {
        if (! $this->showModal || ! $this->client_id) {
            return [];
        }
        $money = fn ($v) => \App\Support\Fmt::money($v);
        $out = [];
        $bls = \App\Models\BonLivraison::where('client_id', $this->client_id)->whereDoesntHave('facture')->with(['retours', 'reglements'])
            ->latest('date')->latest('id')->limit(150)->get();
        foreach ($bls as $b) {
            $reste = $this->resteBl($b);
            if ($reste > 0.009 || (int) $this->bon_livraison_id === $b->id) {
                $paye = (float) $b->reglements->sum('montant');
                $out[] = ['id' => 'bl:'.$b->id, 'label' => $b->numero.' · '.$b->date->format('d/m/Y'),
                    'sub' => 'Total '.$money($b->total).' / Réglé '.$money($paye).' / Reste '.$money(max(0, $reste)), 'search' => 'bon livraison bl',
                    'chips' => [['Total', $money($b->total), 'blue'], ['Réglé', $money($paye), 'green'], ['Reste', $money(max(0, $reste)), 'red']]];
            }
        }
        $factures = Facture::where('client_id', $this->client_id)->whereNull('caisse_ticket_id')->with('avoirs')
            ->latest('date')->latest('id')->limit(150)->get();
        foreach ($factures as $f) {
            $reste = $this->resteFacture($f);
            if ($reste > 0.009 || (int) $this->facture_id === $f->id) {
                $out[] = ['id' => 'fa:'.$f->id, 'label' => $f->numero.' · '.$f->date->format('d/m/Y').' (facture)',
                    'sub' => 'Total '.$money($f->total_ttc).' / Réglé '.$money($f->montant_paye).' / Reste '.$money(max(0, $reste)), 'search' => 'facture',
                    'chips' => [['Total', $money($f->total_ttc), 'blue'], ['Réglé', $money($f->montant_paye), 'green'], ['Reste', $money(max(0, $reste)), 'red']]];
            }
        }

        return $out;
    }

    public function mount($factureId = null)
    {
        $this->requirePermission('gestion_reglements_clients');

        $this->date = now()->format('Y-m-d');
        $this->dateEnd = $this->date;   // « Au » = today until the user changes it

        if ($factureId) {
            $facture = Facture::findOrFail($factureId);
            $this->client_id = $facture->client_id;
            $this->facture_id = $facture->id;
            $this->document = 'fa:'.$facture->id;
            $this->montant = $facture->resteAPayer();
            $this->showModal = true;
        } elseif (($cid = (int) request()->query('client')) && ($c = Client::find($cid))) {
            // from the customer's file: a payment on the whole account (2026-12-04)
            $this->client_id = $c->id;
            $this->montant = max(0, round($c->solde(), 2));
            $this->showModal = true;
        } elseif (request()->query('scanner')) {
            // « Scanner un chèque reçu » on the cheques page
            $this->mode = 'cheque';
            $this->showModal = true;
        }
    }

    public function create()
    {
        $this->reset(['chequePhoto', 'scanAlertes', 'scanResume']);
        $this->reset(['editId', 'client_id', 'facture_id', 'bon_livraison_id', 'document', 'tresorerie_compte_id', 'montant', 'mode', 'numero_cheque', 'banque', 'tireur', 'date_echeance', 'notes']);
        $this->date = now()->format('Y-m-d');
        $this->montant = 0;
        $this->mode = 'especes';
        $this->showModal = true;
    }

    public function updatedChequePhoto(): void
    {
        $this->scanCheque();
    }

    /** reads the photo and fills the form; the user checks and saves */
    public function scanCheque(): void
    {
        $this->requirePermission('gestion_reglements_clients');
        $this->reset(['scanAlertes', 'scanResume']);
        $this->resetErrorBag('chequePhoto');
        $this->validate(['chequePhoto' => 'required|file|mimes:jpg,jpeg,png,webp,pdf|max:10240'], [
            'chequePhoto.mimes' => 'Envoyez une photo (JPG, PNG) ou un PDF.',
            'chequePhoto.max' => 'Fichier trop lourd (10 Mo maximum).',
        ]);
        $scanner = app(\App\Support\ChequeScanner::class);
        $limit = \App\Support\Plans::limit('scans');

        if (auth()->user()->isDemo()) {
            $this->addError('chequePhoto', 'Le scanner IA est désactivé dans la démo. Il est inclus dans le plan Premium.');
        } elseif (! $scanner->isConfigured()) {
            $this->addError('chequePhoto', 'Le scanner IA n’est pas encore activé sur ce serveur.');
        } elseif ($limit === 0) {
            $this->addError('chequePhoto', \App\Support\Plans::aiNotIncluded('Le scanner IA'));
        } elseif ($limit !== null && \App\Models\AiScan::usedThisMonth() >= $limit) {
            $this->addError('chequePhoto', "Vous avez utilisé vos {$limit} scans de ce mois. Le compteur repart le 1er du mois prochain.");
        }
        if ($this->getErrorBag()->has('chequePhoto')) {
            $this->chequePhoto = null;

            return;
        }

        @set_time_limit(180);
        $log = ['user_id' => auth()->id(), 'kind' => 'cheque'];
        try {
            $res = $scanner->scan($this->chequePhoto->getRealPath(), (string) $this->chequePhoto->getMimeType());
        } catch (\App\Support\InvoiceScanException $e) {
            \App\Models\AiScan::create($log + ['status' => 'failed', 'error' => mb_substr($e->getPrevious()?->getMessage() ?? $e->getMessage(), 0, 2000),
                'input_tokens' => $e->inputTokens, 'output_tokens' => $e->outputTokens,
                'cost_usd' => \App\Support\InvoiceScanner::cost($e->inputTokens, $e->outputTokens)]);
            $this->addError('chequePhoto', $e->getMessage());

            return;
        } finally {
            try {
                $this->chequePhoto?->delete();
            } catch (\Throwable) {
            }
            $this->chequePhoto = null;
        }
        \App\Models\AiScan::create($log + ['status' => 'ok', 'input_tokens' => $res['input_tokens'], 'output_tokens' => $res['output_tokens'],
            'cost_usd' => \App\Support\InvoiceScanner::cost($res['input_tokens'], $res['output_tokens'])]);
        $this->fillFromCheque($res['data']);
    }

    protected function fillFromCheque(array $d): void
    {
        $text = fn (string $k, int $max) => mb_substr(trim((string) ($d[$k] ?? '')), 0, $max);
        if (($d['type'] ?? '') === 'autre' || (($d['montant_chiffres'] ?? null) === null && $text('numero', 60) === '')) {
            $this->addError('chequePhoto', 'Ce document ne ressemble pas à un chèque ou à un effet lisible.');

            return;
        }
        $norm = fn ($v) => \App\Support\InvoiceScanner::norm($v);
        $this->mode = $d['type'] === 'effet' ? 'effet' : 'cheque';
        $this->montant = ($d['montant_chiffres'] ?? null) !== null ? round((float) $d['montant_chiffres'], 2) : 0;
        $this->numero_cheque = $text('numero', 60);
        $read = $norm($d['banque'] ?? '');
        $this->banque = collect(\App\Support\Banks::for())->first(fn ($b) => $read !== '' && (str_contains($norm($b), $read) || str_contains($read, $norm(preg_replace('/\(.*?\)/u', '', $b))))) ?? $text('banque', 100);
        $this->tireur = $text('tireur', 120);
        $this->date_echeance = \App\Support\ChequeScanner::day($d['echeance'] ?? null) ?? \App\Support\ChequeScanner::day($d['date'] ?? null);

        // the customer, only when one name matches
        $who = $norm($this->tireur);
        $matches = strlen($who) >= 4 ? Client::all()->filter(function ($c) use ($who, $norm) {
            foreach ([$norm($c->name), $norm($c->name.$c->prenom), $norm($c->prenom.$c->name)] as $n) {
                if (strlen($n) >= 4 && (str_contains($who, $n) || str_contains($n, $who))) {
                    return true;
                }
            }

            return false;
        }) : collect();
        $alertes = \App\Support\ChequeScanner::controls($d, \App\Models\Societe::current());
        if ($matches->count() === 1) {
            if ((int) $this->client_id !== $matches->first()->id) {
                $this->facture_id = null;
                $this->bon_livraison_id = null;
            }
            $this->client_id = $matches->first()->id;
        } elseif (! $this->client_id) {
            $alertes[] = ['jaune', $this->tireur !== '' ? 'Choisissez le client (nom lu sur le chèque : '.$this->tireur.').' : 'Choisissez le client.'];
        }
        $this->scanAlertes = $alertes;
        $words = $text('montant_lettres_texte', 250);
        $this->scanResume = 'Lu sur la photo : '.(($d['montant_chiffres'] ?? null) !== null ? \App\Support\Fmt::money($d['montant_chiffres']) : '?')
            .($words !== '' ? ' · « '.$words.' »' : '').'. Vérifiez chaque champ avant d’enregistrer.';
    }

    public function save()
    {
        $this->validate();
        $this->validate(['mode' => 'required|in:'.implode(',', array_keys(\App\Support\SalesLists::MODES)), 'banque' => 'nullable|string|max:100', 'tireur' => 'nullable|string|max:120', 'notes' => 'nullable|string|max:500', 'date_echeance' => 'nullable|date']);

        // ids must belong to this company (global scope)
        if (! \App\Models\Client::find($this->client_id)) {
            $this->addError('client_id', 'Client introuvable.');

            return;
        }
        if ($this->facture_id && ! Facture::find($this->facture_id)) {
            $this->addError('facture_id', 'Facture introuvable.');

            return;
        }
        if ($this->tresorerie_compte_id && ! TresorerieCompte::find($this->tresorerie_compte_id)) {
            $this->addError('tresorerie_compte_id', 'Compte introuvable.');

            return;
        }
        $data = [
            'client_id' => $this->client_id,
            'facture_id' => $this->facture_id ?: null,
            'tresorerie_compte_id' => $this->tresorerie_compte_id ?: null,
            'montant' => $this->montant,
            'date' => $this->date,
            'mode' => $this->mode,
            'numero_cheque' => in_array($this->mode, ['cheque', 'effet', 'virement', 'versement', 'transfert'], true) ? (trim((string) $this->numero_cheque) ?: null) : null,
            'banque' => in_array($this->mode, ['cheque', 'effet', 'virement', 'versement'], true) ? (trim((string) $this->banque) ?: null) : null,
            'date_echeance' => in_array($this->mode, \App\Support\SalesLists::MODES_PAPIER, true) ? ($this->date_echeance ?: null) : null,
            'tireur' => in_array($this->mode, \App\Support\SalesLists::MODES_PAPIER, true) ? (trim((string) $this->tireur) ?: null) : null,
            'bon_livraison_id' => $this->bon_livraison_id ?: null,
            'notes' => $this->notes,
        ];
        $nbParts = ($this->editId || ! $this->repartir) ? 1 : max(1, count($this->repartition()));
        \Illuminate\Support\Facades\DB::transaction(function () use ($data) {
            if ($this->editId) {
                $reglement = ReglementClient::findOrFail($this->editId);
                $oldFacture = $reglement->facture_id;
                $reglement->removeEffects();
                $reglement->update($data);
                $reglement->refresh()->applyEffects();
                if ($oldFacture && $oldFacture !== $reglement->facture_id && ($f = Facture::find($oldFacture))) {
                    $f->refreshStatus();
                }
            } elseif ($this->repartir && ($parts = $this->repartition())) {
                foreach ($parts as $part) {
                    $doc = $part['doc'];
                    $reglement = ReglementClient::create([
                        'montant' => $part['montant'],
                        'facture_id' => $doc && str_starts_with($doc, 'fa:') ? (int) substr($doc, 3) : null,
                        'bon_livraison_id' => $doc && str_starts_with($doc, 'bl:') ? (int) substr($doc, 3) : null,
                    ] + $data);
                    $reglement->applyEffects();
                }
            } else {
                $reglement = ReglementClient::create($data);
                $reglement->applyEffects();
            }
        });

        $this->showModal = false;
        session()->flash('success', $this->editId ? 'Règlement modifié.' : ($nbParts > 1 ? 'Règlement réparti sur '.$nbParts.' lignes.' : 'Règlement enregistré.'));
        $this->editId = null;
    }

    public function delete($id)
    {
        if (\App\Support\Tenant::tryDelete(ReglementClient::findOrFail($id))) {
            session()->flash('success', 'Règlement supprimé.');
        }
    }

    public function render()
    {
        $reglements = \App\Support\SalesLists::reglements($this->filters())->paginate(...$this->scrollPage());

        return view('livewire.reglements-clients.index', [
            'reglements' => $reglements,
            'totals' => \App\Support\SalesLists::totals('reglements', $this->filters()),
            'printUrl' => route('reglements-clients.print', array_filter($this->filters())),
            'clients' => Client::orderBy('name')->get(),
            'documentOptions' => $this->documentOptions(),
            'repartition' => $this->showModal ? $this->repartition() : [],
            'comptes' => TresorerieCompte::where('is_active', true)->orderBy('name')->get(),
            'banks' => \App\Support\Banks::for(),
        ])->layout('layouts.app');
    }
}
