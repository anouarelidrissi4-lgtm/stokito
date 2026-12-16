<?php

namespace App\Livewire\Traites;

use App\Livewire\Concerns\RequiresPermission;
use App\Models\ChequeEffetFournisseur;
use App\Models\Client;
use App\Models\Fournisseur;
use App\Models\ReglementClient;
use App\Support\SalesLists;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Traites (effets de commerce), 2026-12-16: the bills received from customers and the ones given to suppliers, in one
 * list by due date. They come from the payments recorded as « Effet »; nothing is entered twice.
 */
class Index extends Component
{
    use RequiresPermission;
    use WithFileUploads;

    public const STATUTS = ['attente' => 'À échoir', 'regles' => 'Réglées', 'tous' => 'Toutes'];

    public const SENS = ['tous' => 'Tous', 'clients' => 'Clients (reçues)', 'fournisseurs' => 'Fournisseurs (données)'];

    #[Url(as: 'voir', except: 'attente')]
    public string $statut = 'attente';

    #[Url(as: 'sens', except: 'tous')]
    public string $sens = 'tous';

    public string $search = '';

    public function mount(): void
    {
        $this->requirePermission('gestion_reglements_clients');
    }

    // « Ajouter une traite » (2026-12-16): a traite received from a customer or given to a supplier, typed here
    public bool $showModal = false;

    public string $nouvSens = 'clients';

    public $tiers_id = null;

    public $montant = '';

    public $date_creation = null;

    public $date_echeance = null;

    public string $numero = '';

    public string $banque = '';

    public string $tireur = '';

    // « Scanner une traite » (2026-12-16): same reader as the cheque scanner (it reads effets too); the form is filled, nothing is saved
    public $traitePhoto = null;

    public array $scanAlertes = [];

    public ?string $scanResume = null;

    public function ajouter(): void
    {
        $this->requirePermission('gestion_reglements_clients');
        $this->reset(['tiers_id', 'montant', 'numero', 'banque', 'tireur', 'traitePhoto', 'scanAlertes', 'scanResume']);
        $this->resetValidation();
        $this->nouvSens = $this->sens === 'fournisseurs' ? 'fournisseurs' : 'clients';
        $this->date_creation = now()->format('Y-m-d');
        $this->date_echeance = now()->addDays(30)->format('Y-m-d');
        $this->showModal = true;
    }

    public function updatedNouvSens(): void
    {
        $this->tiers_id = null;
        $this->reset(['traitePhoto', 'scanAlertes', 'scanResume']);
    }

    public function updatedTraitePhoto(): void
    {
        $this->scanTraite();
    }

    /** reads the photo of a traite received from a customer and fills the form; the user checks and saves */
    public function scanTraite(): void
    {
        $this->requirePermission('gestion_reglements_clients');
        $this->reset(['scanAlertes', 'scanResume']);
        $this->resetErrorBag('traitePhoto');
        $this->validate(['traitePhoto' => 'required|file|mimes:jpg,jpeg,png,webp,pdf|max:10240'], [
            'traitePhoto.mimes' => 'Envoyez une photo (JPG, PNG) ou un PDF.',
            'traitePhoto.max' => 'Fichier trop lourd (10 Mo maximum).',
        ]);
        $scanner = app(\App\Support\ChequeScanner::class);
        $limit = \App\Support\Plans::limit('scans');

        if (auth()->user()->isDemo()) {
            $this->addError('traitePhoto', 'Le scanner IA est désactivé dans la démo. Il est inclus dans le plan Premium.');
        } elseif (! $scanner->isConfigured()) {
            $this->addError('traitePhoto', 'Le scanner IA n’est pas encore activé sur ce serveur.');
        } elseif ($limit === 0) {
            $this->addError('traitePhoto', \App\Support\Plans::aiNotIncluded('Le scanner IA'));
        } elseif ($limit !== null && \App\Models\AiScan::usedThisMonth() >= $limit) {
            $this->addError('traitePhoto', "Vous avez utilisé vos {$limit} scans de ce mois. Le compteur repart le 1er du mois prochain.");
        }
        if ($this->getErrorBag()->has('traitePhoto')) {
            $this->traitePhoto = null;

            return;
        }

        @set_time_limit(180);
        $log = ['user_id' => auth()->id(), 'kind' => 'cheque'];   // same kind as the cheque scanner: same monthly quota
        try {
            $res = $scanner->scan($this->traitePhoto->getRealPath(), (string) $this->traitePhoto->getMimeType());
        } catch (\App\Support\InvoiceScanException $e) {
            \App\Models\AiScan::create($log + ['status' => 'failed', 'error' => mb_substr($e->getPrevious()?->getMessage() ?? $e->getMessage(), 0, 2000),
                'input_tokens' => $e->inputTokens, 'output_tokens' => $e->outputTokens,
                'cost_usd' => \App\Support\InvoiceScanner::cost($e->inputTokens, $e->outputTokens)]);
            $this->addError('traitePhoto', $e->getMessage());

            return;
        } finally {
            try {
                $this->traitePhoto?->delete();
            } catch (\Throwable) {
            }
            $this->traitePhoto = null;
        }
        \App\Models\AiScan::create($log + ['status' => 'ok', 'input_tokens' => $res['input_tokens'], 'output_tokens' => $res['output_tokens'],
            'cost_usd' => \App\Support\InvoiceScanner::cost($res['input_tokens'], $res['output_tokens'])]);
        $this->fillFromTraite($res['data']);
    }

    protected function fillFromTraite(array $d): void
    {
        $text = fn (string $k, int $max) => mb_substr(trim((string) ($d[$k] ?? '')), 0, $max);
        if (($d['type'] ?? '') === 'autre' || (($d['montant_chiffres'] ?? null) === null && $text('numero', 60) === '')) {
            $this->addError('traitePhoto', 'Ce document ne ressemble pas à une traite lisible.');

            return;
        }
        $norm = fn ($v) => \App\Support\InvoiceScanner::norm($v);
        $this->montant = ($d['montant_chiffres'] ?? null) !== null ? round((float) $d['montant_chiffres'], 2) : '';
        $this->numero = $text('numero', 60);
        $read = $norm($d['banque'] ?? '');
        $this->banque = collect(\App\Support\Banks::for())->first(fn ($b) => $read !== '' && (str_contains($norm($b), $read) || str_contains($read, $norm(preg_replace('/\(.*?\)/u', '', $b))))) ?? $text('banque', 100);
        $this->tireur = $text('tireur', 120);
        if ($day = \App\Support\ChequeScanner::day($d['date'] ?? null)) {
            $this->date_creation = $day;
        }
        if ($day = \App\Support\ChequeScanner::day($d['echeance'] ?? null)) {
            $this->date_echeance = $day;
        }

        // the customer, only when one name matches the drawer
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
        if (($d['type'] ?? '') === 'cheque') {
            array_unshift($alertes, ['rouge', 'Ce document est un chèque, pas une traite : enregistrez-le dans « Règlements clients ».']);
        }
        if ($matches->count() === 1) {
            $this->tiers_id = $matches->first()->id;
        } else {
            $alertes[] = ['jaune', $this->tireur !== '' ? 'Choisissez le client (nom lu sur la traite : '.$this->tireur.').' : 'Choisissez le client.'];
        }
        $this->scanAlertes = $alertes;
        $words = $text('montant_lettres_texte', 250);
        $this->scanResume = 'Lu sur la photo : '.(($d['montant_chiffres'] ?? null) !== null ? \App\Support\Fmt::money($d['montant_chiffres']) : '?')
            .($words !== '' ? ' · « '.$words.' »' : '').'. Vérifiez chaque champ avant d’enregistrer.';
    }

    public function enregistrer(): void
    {
        $this->requirePermission('gestion_reglements_clients');
        $table = $this->nouvSens === 'fournisseurs' ? 'fournisseurs' : 'clients';
        $this->validate([
            'tiers_id' => 'required|exists:'.$table.',id',
            'numero' => 'required|string|max:255',
            'banque' => 'nullable|string|max:100',
            'tireur' => 'nullable|string|max:120',
            'montant' => 'required|numeric|min:0.01',
            'date_creation' => 'required|date',
            'date_echeance' => 'required|date',
        ], [], ['tiers_id' => $this->nouvSens === 'fournisseurs' ? 'fournisseur' : 'client', 'numero' => 'numéro', 'date_creation' => 'date', 'date_echeance' => 'échéance']);

        if ($this->nouvSens === 'fournisseurs') {
            abort_unless(Fournisseur::find($this->tiers_id), 404);
            ChequeEffetFournisseur::create([
                'fournisseur_id' => $this->tiers_id, 'type' => 'effet', 'numero_cheque' => $this->numero, 'banque' => $this->banque ?: null,
                'montant' => $this->montant, 'date_emission' => $this->date_creation, 'date_echeance' => $this->date_echeance, 'status' => 'en_attente',
            ]);
        } else {
            abort_unless(Client::find($this->tiers_id), 404);
            // a traite received is a customer payment in « Effet »: it settles the account at once, like a cheque
            $r = ReglementClient::create([
                'client_id' => $this->tiers_id, 'montant' => $this->montant, 'date' => $this->date_creation, 'mode' => 'effet',
                'numero_cheque' => $this->numero, 'banque' => $this->banque ?: null, 'tireur' => $this->tireur ?: null,
                'date_echeance' => $this->date_echeance, 'notes' => 'Traite ajoutée depuis la page Traites',
            ]);
            $r->applyEffects();
        }
        $this->showModal = false;
        $this->statut = 'attente';
        session()->flash('success', 'Traite enregistrée.');
    }

    public function regler(string $sens, int $id): void
    {
        $this->requirePermission('gestion_reglements_clients');
        if ($sens === 'clients') {
            ReglementClient::where('mode', 'effet')->findOrFail($id)->update(['encaisse_le' => now()->toDateString()]);
            session()->flash('success', 'Traite marquée comme encaissée.');
        } else {
            ChequeEffetFournisseur::where('type', 'effet')->findOrFail($id)->update(['status' => 'encaisse']);
            session()->flash('success', 'Traite marquée comme payée.');
        }
    }

    public function annuler(string $sens, int $id): void
    {
        $this->requirePermission('gestion_reglements_clients');
        if ($sens === 'clients') {
            ReglementClient::where('mode', 'effet')->findOrFail($id)->update(['encaisse_le' => null]);
        } else {
            ChequeEffetFournisseur::where('type', 'effet')->findOrFail($id)->update(['status' => 'en_attente']);
        }
        session()->flash('success', 'Remise dans « À échoir ».');
    }

    /** every traite as one row, whatever its side: [sens, id, echeance, tiers, ref, montant, etat, date_reglee, imprimer] */
    protected function lignes(): \Illuminate\Support\Collection
    {
        $s = trim($this->search);
        $rows = collect();

        if ($this->sens !== 'fournisseurs') {
            $q = ReglementClient::query()->where('mode', 'effet')->with('client')
                ->when($s !== '', fn ($q) => $q->where(fn ($w) => SalesLists::whereClient($w->where('numero_cheque', 'like', "%{$s}%")
                    ->orWhere('banque', 'like', "%{$s}%")->orWhere('tireur', 'like', "%{$s}%"), $s)));
            foreach ($q->get() as $r) {
                $rows->push([
                    'sens' => 'clients', 'id' => $r->id, 'echeance' => $r->date_echeance,
                    'tiers' => SalesLists::clientLabel($r->client),
                    'ref' => implode(' · ', array_filter([$r->numero_cheque ? 'n° '.$r->numero_cheque : null, $r->banque, $r->tireur, $r->documentNumero()])),
                    'montant' => (float) $r->montant, 'etat' => $r->encaisse_le ? 'regle' : 'attente', 'date_reglee' => $r->encaisse_le,
                    'imprimer' => route('traites.ecrire', array_filter([
                        'client' => $r->client_id, 'montant' => (float) $r->montant, 'echeance' => $r->date_echeance?->format('Y-m-d'),
                        'numero' => $r->numero_cheque, 'banque' => $r->banque,
                    ])),
                ]);
            }
        }

        if ($this->sens !== 'clients') {
            $q = ChequeEffetFournisseur::query()->where('type', 'effet')->with('fournisseur')
                ->when($s !== '', fn ($q) => $q->where(fn ($w) => $w->where('numero_cheque', 'like', "%{$s}%")->orWhere('banque', 'like', "%{$s}%")
                    ->orWhereHas('fournisseur', fn ($f) => $f->where('name', 'like', "%{$s}%"))));
            foreach ($q->get() as $c) {
                $rows->push([
                    'sens' => 'fournisseurs', 'id' => $c->id, 'echeance' => $c->date_echeance,
                    'tiers' => $c->fournisseur->name ?? '—',
                    'ref' => implode(' · ', array_filter([$c->numero_cheque ? 'n° '.$c->numero_cheque : null, $c->compteLabel()])),
                    'montant' => (float) $c->montant,
                    'etat' => $c->status === 'encaisse' ? 'regle' : ($c->status === 'rejete' ? 'rejete' : 'attente'), 'date_reglee' => null,
                    'imprimer' => null,
                ]);
            }
        }

        return $rows->filter(fn ($r) => match ($this->statut) {
            'attente' => $r['etat'] === 'attente',
            'regles' => $r['etat'] === 'regle',
            default => true,
        })->sort(function ($a, $b) {
            if (($a['echeance'] === null) !== ($b['echeance'] === null)) {
                return $a['echeance'] === null ? 1 : -1;   // without a due date at the end
            }

            return ($a['echeance']?->timestamp ?? 0) <=> ($b['echeance']?->timestamp ?? 0);
        })->values();
    }

    public function render()
    {
        $today = now()->startOfDay();
        $tous = $this->lignes();
        $attente = fn ($sens) => $tous->where('etat', 'attente')->where('sens', $sens);
        $stats = [
            'clients' => [$attente('clients')->count(), $attente('clients')->sum('montant')],
            'fournisseurs' => [$attente('fournisseurs')->count(), $attente('fournisseurs')->sum('montant')],
            'retard' => $tous->where('etat', 'attente')->filter(fn ($r) => $r['echeance'] && $r['echeance']->lt($today))->count(),
        ];

        $options = $this->showModal
            ? ($this->nouvSens === 'fournisseurs'
                ? Fournisseur::orderBy('name')->get(['id', 'name', 'phone', 'ice'])->map(fn ($f) => ['id' => $f->id, 'label' => $f->name, 'sub' => implode(' · ', array_filter([$f->phone, $f->ice])), 'search' => trim($f->name.' '.$f->phone.' '.$f->ice)])->values()->all()
                : Client::orderBy('name')->get(['id', 'name', 'prenom', 'code', 'phone', 'ice'])->map(fn ($c) => ['id' => $c->id, 'label' => trim($c->name.' '.($c->prenom ?? '')), 'sub' => implode(' · ', array_filter([$c->code, $c->phone])), 'search' => trim($c->name.' '.$c->prenom.' '.$c->code.' '.$c->phone.' '.$c->ice)])->values()->all())
            : [];

        return view('livewire.traites.index', ['rows' => $tous->take(300), 'total' => $tous->count(), 'stats' => $stats, 'today' => $today, 'options' => $options])->layout('layouts.app');
    }
}
