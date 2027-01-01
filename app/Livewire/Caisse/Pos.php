<?php

namespace App\Livewire\Caisse;

use App\Livewire\Concerns\RequiresPermission;
use App\Models\CaisseJournal;
use App\Models\CaisseTicket;
use App\Models\Client;
use App\Models\Product;
use App\Models\Societe;
use App\Support\Caisse;
use App\Support\CaisseException;
use App\Support\Units;
use Livewire\Component;

/** Point of sale screen (2026-11-25): search or scan, cart, payment, ticket. */
class Pos extends Component
{
    use ChangeCaissier;
    use CreditEtAttente;

    use RequiresPermission;

    public string $search = '';

    public array $cart = [];

    public $client_id = '';

    public array $pay = ['especes' => '', 'carte' => '', 'cheque' => '', 'autre' => ''];

    public bool $payOpen = false;

    public ?int $lastTicketId = null;

    /** PRICE-CHECK (2026-12-23): scan or tap shows the price and stock, nothing is added to the ticket */
    public bool $priceMode = false;

    public ?array $priced = null;

    public function mount(): void
    {
        self::guard();
        // a till switched on at sign-up has no journal yet: it starts with the activation
        if (auth()->user()->project_id && ! CaisseJournal::exists()) {
            Caisse::activation();
        }
        $this->reprendrePanier();
    }

    public static function guard(string $permission = 'caisse'): void
    {
        abort_unless(Societe::current()->caisse_enabled, 403, 'La caisse est désactivée. Activez-la dans Ma Société.');
        abort_unless(auth()->user()->hasPermission($permission), 403);
    }

    public function addProduct(int $id): void
    {
        $p = Product::find($id);
        if (! $p) {
            return;
        }
        if ($this->priceMode) {
            $this->showPrice($p);

            return;
        }
        if ($this->aConfirmer($p->id)) {
            return;
        }
        $line = Caisse::lineFor($p);
        // linear / square metre products (2026-12-03): pieces x length (x width) = quantity
        if ($dims = Units::dimensions($p->unit)) {
            $line += ['dims' => $dims, 'nombre' => 1, 'longueur' => (float) $p->longueur > 0 ? (float) $p->longueur : '',
                'largeur' => $dims === 2 && (float) $p->largeur > 0 ? (float) $p->largeur : ''];
            $line = $this->withQuantity($line);
        }
        foreach ($this->cart as $i => $l) {
            if ((int) ($l['product_id'] ?? 0) !== $p->id || (float) $l['remise_pct'] != 0.0) {
                continue;
            }
            if (! $dims) {
                $this->cart[$i]['quantity'] = (float) $l['quantity'] + 1;
                $this->lastTicketId = null;

                return;
            }
            // same piece again; another length or width stays on its own line
            if ($this->hasPieces($l) && $l['longueur'] == $line['longueur'] && $l['largeur'] == $line['largeur']) {
                $this->inc($i);
                $this->lastTicketId = null;

                return;
            }
        }
        $this->cart[] = $line;
        $this->lastTicketId = null;
    }

    private function hasPieces(array $l): bool
    {
        return ! empty($l['dims']) && (float) ($l['nombre'] ?? 0) > 0 && (float) ($l['longueur'] ?? 0) > 0;
    }

    private function withQuantity(array $l): array
    {
        if ($this->hasPieces($l) && ($l['dims'] === 1 || (float) ($l['largeur'] ?? 0) > 0)) {
            $l['quantity'] = round((float) $l['nombre'] * (float) $l['longueur'] * ($l['dims'] === 2 ? (float) $l['largeur'] : 1), 2);
        }

        return $l;
    }

    public function updatedCart($value, $key): void
    {
        [$i, $field] = array_pad(explode('.', (string) $key), 2, '');
        if (empty($this->cart[$i]['dims'])) {
            return;
        }
        // same rule as the documents: with a length, « Quantité » counts the pieces (2026-12-05)
        $long = (float) ($this->cart[$i]['longueur'] ?? 0);
        $n = (float) ($this->cart[$i]['nombre'] ?? 0);
        if ($field === 'longueur' && $long > 0 && $n <= 0) {
            $this->cart[$i]['nombre'] = (float) ($this->cart[$i]['quantity'] ?? 0) ?: 1;
        } elseif ($field === 'longueur' && $long <= 0 && $n > 0) {
            $this->cart[$i]['quantity'] = $n;
            $this->cart[$i]['nombre'] = '';

            return;
        } elseif ($field === 'nombre' && $long > 0 && $n <= 0) {
            $this->cart[$i]['quantity'] = 0;

            return;
        }
        if (in_array($field, ['nombre', 'longueur', 'largeur'], true)) {
            $this->cart[$i] = $this->withQuantity($this->cart[$i]);
        } elseif ($field === 'quantity') {
            $this->cart[$i]['nombre'] = '';
        }
    }

    /** The cart as recorded: the pieces follow the product name when they really give the quantity. */
    private function cartForTicket(): array
    {
        return array_map(function (array $l) {
            if (! $this->hasPieces($l)) {
                return $l;
            }
            $large = $l['dims'] === 2 ? (float) $l['largeur'] : 0;
            if (abs(round((float) $l['nombre'] * (float) $l['longueur'] * ($large > 0 ? $large : 1), 2) - (float) $l['quantity']) < 0.005) {
                $detail = ' · '.Units::detail((object) ['nombre' => $l['nombre'], 'longueur' => $l['longueur'], 'largeur' => $large ?: null]);
                $l['designation'] = mb_substr((string) $l['designation'], 0, 255 - mb_strlen($detail)).$detail;
            }

            return $l;
        }, $this->cart);
    }

    public function togglePriceMode(): void
    {
        $this->priceMode = ! $this->priceMode;
        $this->priced = null;
    }

    private function showPrice(Product $p): void
    {
        $this->priced = ['name' => $p->name, 'reference' => (string) $p->reference, 'price' => \App\Support\Fmt::money($p->sale_price),
            'stock' => \App\Support\Fmt::qty($p->stock_qty), 'unit' => (string) ($p->unit ?? '')];
    }

    /** Enter in the search box or a barcode scan: exact barcode / reference adds the product. */
    public function addByCode(string $code = ''): void
    {
        $code = trim($code !== '' ? $code : $this->search);
        if ($code === '') {
            return;
        }
        $p = Product::where('barcode', $code)->first() ?? Product::where('reference', $code)->first();
        if ($this->priceMode && ! $p && ($this->search === '' || $this->results()->count() !== 1)) {
            $this->priced = ['name' => null, 'code' => $code];
            $this->search = '';
            $this->dispatch('pos-search', q: '');

            return;
        }
        if ($p) {
            $this->addProduct($p->id);
            $this->search = '';
            $this->dispatch('pos-search', q: '');
        } elseif (($list = $this->results())->count() === 1) {
            $this->addProduct($list->first()->id);
            $this->search = '';
            $this->dispatch('pos-search', q: '');
        }
    }

    public function inc(int $i): void
    {
        if (isset($this->cart[$i]) && $this->hasPieces($this->cart[$i])) {
            $this->cart[$i]['nombre'] = (float) $this->cart[$i]['nombre'] + 1;
            $this->cart[$i] = $this->withQuantity($this->cart[$i]);
        } elseif (isset($this->cart[$i])) {
            $this->cart[$i]['quantity'] = (float) $this->cart[$i]['quantity'] + 1;
        }
    }

    public function dec(int $i): void
    {
        if (isset($this->cart[$i]) && $this->hasPieces($this->cart[$i])) {
            $n = (float) $this->cart[$i]['nombre'] - 1;
            if ($n <= 0) {
                $this->remove($i);
            } else {
                $this->cart[$i]['nombre'] = $n;
                $this->cart[$i] = $this->withQuantity($this->cart[$i]);
            }
        } elseif (isset($this->cart[$i])) {
            $q = (float) $this->cart[$i]['quantity'] - 1;
            if ($q <= 0) {
                $this->remove($i);
            } else {
                $this->cart[$i]['quantity'] = $q;
            }
        }
    }

    public function remove(int $i): void
    {
        unset($this->cart[$i]);
        $this->cart = array_values($this->cart);
    }

    public function clear(): void
    {
        $this->reset(['cart', 'client_id', 'pay', 'payOpen', 'creditOpen']);
    }

    public function getTotalsProperty(): array
    {
        return Caisse::compute($this->cart);
    }

    public function openPay(): void
    {
        if (! $this->cart) {
            return;
        }
        $this->resetErrorBag();
        $this->payOpen = true;
    }

    /** Puts what is still due on one mode (exact amount). */
    public function exact(string $mode): void
    {
        $others = collect($this->pay)->except($mode)->sum(fn ($v) => (float) $v);
        $this->pay[$mode] = (string) max(0, round($this->totals['total_ttc'] - $others, 2));
    }

    public function cash(float $amount): void
    {
        $this->pay['especes'] = (string) $amount;
    }

    public function encaisser(): void
    {
        self::guard();
        $this->resetErrorBag();
        try {
            $client = $this->client_id ? Client::find($this->client_id) : null;
            $t = Caisse::encaisser($this->cartForTicket(), $this->pay, $client);
        } catch (CaisseException $e) {
            $this->addError('pay', $e->getMessage());

            return;
        }
        $this->reset(['cart', 'client_id', 'pay', 'payOpen', 'search']);
        $this->dispatch('pos-search', q: '');
        $this->lastTicketId = $t->id;
        $this->ticketFini();
    }

    protected function results()
    {
        $q = trim($this->search);

        return Product::query()
            ->matching($q)
            ->orderBy('name')->limit($q === '' ? 18 : 24)->get(['id', 'name', 'image_path', 'reference', 'serie', 'couleur', 'sale_price', 'stock_qty', 'unit']);
    }

    public function render()
    {
        return view('livewire.caisse.pos', [
            'products' => $this->results(),
            'peutChanger' => \App\Support\CodeCaisse::disponible(),
            'equipe' => $this->caissierOpen ? \App\Support\CodeCaisse::equipe() : collect(),
            'peutVerrouiller' => \App\Support\VerrouCaisse::bouton(),
            'attentes' => \App\Models\CaisseAttente::orderByDesc('id')->get(),
            'creditClient' => $this->creditOpen && $this->client_id ? Client::find($this->client_id) : null,
            'creditTotal' => $this->creditOpen ? \App\Support\VenteCredit::total($this->cartForTicket()) : 0,
            'lastBl' => $this->lastBlId ? \App\Models\BonLivraison::find($this->lastBlId) : null,
            'clients' => Client::orderBy('name')->get(['id', 'name']),
            'last' => $this->lastTicketId ? CaisseTicket::find($this->lastTicketId) : null,
            'currency' => Societe::current()->currency ?: 'EUR',
        ])->layout('layouts.app');
    }
}
