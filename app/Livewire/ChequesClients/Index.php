<?php

namespace App\Livewire\ChequesClients;

use App\Livewire\Concerns\RequiresPermission;
use App\Models\ReglementClient;
use App\Support\SalesLists;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Cheques and bills received from customers: what has to be cashed, and when (2026-12-04). */
class Index extends Component
{
    use \App\Livewire\Concerns\ImportsParties;

    protected function partyKind(): string
    {
        return 'cheque_client';
    }

    protected function partyQuery()
    {
        return null;
    }

    use RequiresPermission, \App\Livewire\Concerns\ScrollsList;

    public const FILTRES = ['attente' => 'À encaisser', 'encaisses' => 'Encaissés', 'tous' => 'Tous'];

    #[Url(as: 'voir', except: 'attente')]
    public string $statut = 'attente';

    public string $search = '';

    /** due-date range of the « état » (2026-12-08) */
    #[Url(as: 'du', except: '')]
    public string $from = '';

    #[Url(as: 'au', except: '')]
    public string $to = '';

    public function mount(): void
    {
        $this->requirePermission('gestion_reglements_clients');
    }

    public function updating($name): void
    {
        if (in_array($name, ['search', 'statut', 'from', 'to'], true)) {
            $this->resetPage();
        }
    }

    public function encaisser(int $id): void
    {
        $this->requirePermission('gestion_reglements_clients');
        ReglementClient::whereIn('mode', SalesLists::MODES_PAPIER)->findOrFail($id)->update(['encaisse_le' => now()->toDateString()]);
        session()->flash('success', 'Marqué comme encaissé.');
    }

    public function annuler(int $id): void
    {
        $this->requirePermission('gestion_reglements_clients');
        ReglementClient::whereIn('mode', SalesLists::MODES_PAPIER)->findOrFail($id)->update(['encaisse_le' => null]);
        session()->flash('success', 'Remis dans « À encaisser ».');
    }

    /** choosing a date asks for the state of every cheque of that period, cashed or not */
    public function updatedFrom(): void
    {
        $this->showAllForDates();
    }

    public function updatedTo(): void
    {
        $this->showAllForDates();
    }

    protected function showAllForDates(): void
    {
        if ($this->statut === 'attente' && ($this->from !== '' || $this->to !== '')) {
            $this->statut = 'tous';
        }
    }

    public function resetDates(): void
    {
        $this->reset(['from', 'to']);
        $this->resetPage();
    }

    protected static function day(string $v): ?string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;
    }

    /** cheques of the search and the due-date range, whatever their state (shared with the PDF) */
    protected static function periode(string $search, string $from, string $to)
    {
        $s = trim($search);

        return ReglementClient::query()->whereIn('mode', SalesLists::MODES_PAPIER)
            ->when(self::day($from), fn ($q, $d) => $q->whereDate('date_echeance', '>=', $d))
            ->when(self::day($to), fn ($q, $d) => $q->whereDate('date_echeance', '<=', $d))
            ->when($s !== '', fn ($q) => $q->where(fn ($w) => SalesLists::whereClient($w->where('numero_cheque', 'like', "%{$s}%")
                ->orWhere('banque', 'like', "%{$s}%")->orWhere('tireur', 'like', "%{$s}%"), $s)));
    }

    /** the list of the chosen tab; without a due date at the end, then the most urgent first */
    protected static function liste(string $search, string $from, string $to, string $statut)
    {
        return self::periode($search, $from, $to)->with(['client', 'facture', 'bonLivraison'])
            ->when($statut === 'attente', fn ($q) => $q->whereNull('encaisse_le'))
            ->when($statut === 'encaisses', fn ($q) => $q->whereNotNull('encaisse_le'))
            ->orderByRaw('date_echeance IS NULL')->orderBy('date_echeance')->orderBy('id');
    }

    /** [count, amount] for each state in the period; « retard » is a part of « attente » */
    protected static function etat(string $search, string $from, string $to): array
    {
        $sum = fn ($q) => [(clone $q)->count(), (float) $q->sum('montant')];
        $base = fn () => self::periode($search, $from, $to);

        return [
            'tous' => $sum($base()),
            'attente' => $sum($base()->whereNull('encaisse_le')),
            'retard' => $sum($base()->whereNull('encaisse_le')->whereDate('date_echeance', '<', now()->toDateString())),
            'encaisses' => $sum($base()->whereNotNull('encaisse_le')),
        ];
    }

    public static function pdfData(string $search, string $from, string $to, string $statut): array
    {
        $statut = isset(self::FILTRES[$statut]) ? $statut : 'attente';

        return [
            'cheques' => self::liste($search, $from, $to, $statut)->get(),
            'stats' => self::etat($search, $from, $to),
            'from' => self::day($from),
            'to' => self::day($to),
            'statut' => $statut,
            'search' => trim($search),
        ];
    }

    public function render()
    {
        $liste = self::liste($this->search, $this->from, $this->to, $this->statut);

        return view('livewire.cheques-clients.index', [
            'cheques' => $liste->paginate(...$this->scrollPage()),
            'stats' => self::etat($this->search, $this->from, $this->to),
            'pdfUrl' => route('cheques-clients.pdf', array_filter(['q' => trim($this->search), 'du' => $this->from, 'au' => $this->to, 'voir' => $this->statut])),
        ])->layout('layouts.app');
    }
}
