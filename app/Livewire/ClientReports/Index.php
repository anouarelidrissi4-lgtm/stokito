<?php
namespace App\Livewire\ClientReports;

use App\Livewire\Concerns\RequiresPermission;
use App\Models\Client;
use Livewire\Component;

class Index extends Component
{
    use \App\Livewire\Concerns\ScrollsList, RequiresPermission;

    public string $search = '';

    public string $mode = 'soldes';

    /** tous / debiteur / crediteur (2026-12-15) */
    public string $solde = 'tous';

    public string $pageTitle = 'Soldes Clients';

    public function mount($mode = 'soldes')
    {
        $this->requirePermission($mode === 'plafonds' ? 'plafonds_clients' : 'soldes_clients');

        $this->mode = $mode;
        $this->pageTitle = $mode === 'plafonds' ? 'Plafonds Clients' : 'Soldes Clients';
    }

    /** totals of the whole « état des plafonds » (every client with a limit that matches the search), not only the loaded ones */
    protected function etatTotaux(): array
    {
        $tot = array_fill_keys(['plafond', 'echues', 'non_echues', 'cheques', 'encours', 'dispo'], 0.0);
        $nb = ['bloque' => 0, 'alerte' => 0];
        foreach (\App\Support\SalesLists::plafondClients($this->search) as $c) {
            $p = \App\Support\SalesLists::plafondFigures($c);
            foreach ($tot as $k => $_) {
                $tot[$k] += $p[$k];
            }
            if (isset($nb[$p['statut']])) {
                $nb[$p['statut']]++;
            }
        }

        return $tot + ['nb_bloques' => $nb['bloque'], 'nb_alertes' => $nb['alerte']];
    }

    public function render()
    {
        $marge = (bool) auth()->user()->hasPermission('marges');
        $clients = Client::query()
            ->when($this->search, fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$this->search}%")->orWhere('prenom', 'like', "%{$this->search}%")->orWhere('code', 'like', "%{$this->search}%")))
            ->when($this->mode === 'plafonds', fn ($q) => $q->whereNotNull('credit_limit')->where('credit_limit', '>', 0))
            ->when($this->mode === 'soldes' && $this->solde !== 'tous', fn ($q) => $q->whereIn('id', \App\Support\SalesLists::soldesClients($this->search, $this->solde)->pluck('id')))
            ->orderBy('name')
            ->paginate(...$this->scrollPage());

        $clients->getCollection()->transform(function ($client) {
            $client->solde_calcule = $client->solde();
            if ($this->mode === 'plafonds') {
                $client->plafond = \App\Support\SalesLists::plafondFigures($client);
            } else {
                $client->figs = \App\Support\SalesLists::soldeFigures($client, (bool) auth()->user()->hasPermission('marges'));
            }

            return $client;
        });

        return view('livewire.client-reports.index', ['clients' => $clients,
            'soldesTot' => $this->mode === 'soldes' ? \App\Support\SalesLists::soldesTotals($this->search, $marge, $this->solde) : null,
            'marge' => $marge,
            'etat' => $this->mode === 'plafonds' ? $this->etatTotaux() : null,
            'printUrl' => route($this->mode === 'plafonds' ? 'plafonds-clients.print' : 'soldes-clients.print', array_filter(['search' => $this->search, 'solde' => $this->solde !== 'tous' ? $this->solde : null]))])
            ->layout('layouts.app');
    }
}
