<?php

namespace App\Livewire\CommandesClients;

use App\Livewire\Concerns\RequiresPermission;
use App\Models\Client;
use App\Models\CommandeClient;
use App\Models\Product;
use App\Models\Societe;
use App\Support\DocTotals;
use Illuminate\Support\Str;
use Livewire\Component;

class Form extends Component
{
    use RequiresPermission, \App\Livewire\Concerns\HasLineDimensions;

    public ?CommandeClient $commande = null;

    public $client_id = '';

    public string $date = '';

    public string $date_prevue = '';

    public string $notes = '';

    public array $items = [];

    public function mount($commandeId = null): void
    {
        $this->requirePermission('bl_creer');
        $this->date = now()->format('Y-m-d');
        if ($commandeId) {
            $this->commande = CommandeClient::with('items')->findOrFail($commandeId);
            abort_unless($this->commande->status === 'attente', 403, 'Seule une commande en attente se modifie.');
            $this->client_id = $this->commande->client_id;
            $this->date = $this->commande->date->format('Y-m-d');
            $this->date_prevue = $this->commande->date_prevue?->format('Y-m-d') ?? '';
            $this->notes = (string) $this->commande->notes;
            $this->items = $this->commande->items->map(fn ($i) => ['uid' => Str::random(6), 'product_id' => $i->product_id,
                'quantity' => (float) $i->quantity, 'unit_price' => (float) $i->unit_price, 'tva_rate' => (float) $i->tva_rate] + $this->dimensionsOf($i))->all();
        } else {
            if (($cid = (int) request()->query('client')) && Client::find($cid)) {
                $this->client_id = $cid;
            }
            $this->addItem();
        }
    }

    public function addItem(): void
    {
        $this->items[] = ['uid' => Str::random(6), 'product_id' => '', 'quantity' => 1, 'unit_price' => 0, 'tva_rate' => 0, 'nombre' => '', 'longueur' => '', 'largeur' => ''];
    }

    public function removeItem(int $i): void
    {
        unset($this->items[$i]);
        $this->items = array_values($this->items);
    }

    /** Picking a product puts its catalogue price (without VAT, like every document) on the line. */
    public function updatedItems($value, $key): void
    {
        [$i, $field] = array_pad(explode('.', (string) $key), 2, '');
        $this->updatedDimension($i, $field);   // pieces x length (x width) give the quantity (2026-12-10)
        if ($field !== 'product_id' || ! ($p = Product::find($value))) {
            return;
        }
        $s = Societe::current();
        $rate = $s->tva_franchise ? 0.0 : (float) ($p->tva_rate ?? $s->tva_rate_default ?? 0);
        $this->items[$i]['tva_rate'] = $rate;
        $this->items[$i]['unit_price'] = round((float) $p->sale_price / (1 + $rate / 100), 2);
        $this->fillDimensions($i);
    }

    public function totals(): array
    {
        return DocTotals::compute(array_map(fn ($l) => [round((float) $l['quantity'] * (float) $l['unit_price'], 2), (float) $l['tva_rate']], $this->items), 0.0);
    }

    public function save()
    {
        $this->requirePermission('bl_creer');
        $this->validate([
            'client_id' => 'required',
            'date' => 'required|date',
            'date_prevue' => 'nullable|date',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
        ], [], ['client_id' => 'client', 'items.*.product_id' => 'produit', 'items.*.quantity' => 'quantité', 'items.*.unit_price' => 'prix']);
        abort_unless(Client::find($this->client_id), 404);
        $t = $this->totals();
        $data = ['client_id' => $this->client_id, 'date' => $this->date, 'date_prevue' => $this->date_prevue ?: null,
            'notes' => trim($this->notes) ?: null, 'total_ht' => $t['ht'], 'total' => $t['ttc']];

        \Illuminate\Support\Facades\DB::transaction(function () use ($data) {
            if ($this->commande) {
                $this->commande->update($data);
                $this->commande->items()->delete();
            } else {
                $this->commande = CommandeClient::create($data + ['numero' => \App\Support\Tenant::nextNumero(CommandeClient::class, 'CMD-'), 'status' => 'attente']);
            }
            foreach ($this->items as $l) {
                abort_unless(Product::whereKey($l['product_id'])->exists(), 404);
                $this->commande->items()->create(['product_id' => $l['product_id'], 'quantity' => $l['quantity'], 'unit_price' => $l['unit_price'],
                    'tva_rate' => $l['tva_rate'], 'total' => round((float) $l['quantity'] * (float) $l['unit_price'], 2)] + $this->dimensionsForSave($l));
            }
        });
        session()->flash('success', 'Commande enregistrée.');
        session()->flash('list_day', \Illuminate\Support\Carbon::parse($this->date)->format('Y-m-d'));   // the list opens on that day

        return $this->redirect(route('commandes-clients.index'), navigate: true);
    }

    public function render()
    {
        return view('livewire.commandes-clients.form', [
            'clients' => Client::orderBy('name')->get(),
            'products' => Product::orderBy('name')->get(['id', 'name', 'reference', 'stock_qty', 'unit', 'longueur', 'largeur']),
            't' => $this->totals(),
        ])->layout('layouts.app');
    }
}
