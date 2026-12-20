<?php

namespace App\Livewire\Transferts;

use App\Livewire\Concerns\RequiresPermission;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Transfert;
use App\Support\Magasins;
use App\Support\Tenant;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

/**
 * « Transferts de stock » (2026-12-20): goods moved from one store to another. The total stock of a product does not
 * change, only where it is. Deleting a transfer puts the goods back where they were.
 */
class Index extends Component
{
    use RequiresPermission;

    public bool $showModal = false;

    public $from = null;

    public $to = null;

    public $date = null;

    public string $notes = '';

    /** product_id => quantity */
    public array $lignes = [];

    public $pick = null;

    public $pickQty = 1;

    public function mount(): void
    {
        $this->requirePermission('inventaire');
    }

    public function nouveau(): void
    {
        $this->requirePermission('inventaire');
        $this->reset(['lignes', 'pick', 'notes']);
        $this->pickQty = 1;
        $this->resetValidation();
        $this->date = now()->format('Y-m-d');
        $this->from = Magasins::activeId();
        $this->to = Magasins::choices()->firstWhere('id', '!=', $this->from)?->id;
        $this->showModal = true;
    }

    public function ajouterLigne(): void
    {
        $this->resetErrorBag('pick');
        $p = $this->pick ? Product::find((int) $this->pick) : null;
        if (! $p) {
            $this->addError('pick', 'Choisissez un produit.');

            return;
        }
        $q = round((float) $this->pickQty, 3);
        if ($q <= 0) {
            $this->addError('pick', 'Indiquez une quantité positive.');

            return;
        }
        $this->lignes[$p->id] = round(($this->lignes[$p->id] ?? 0) + $q, 3);
        $this->pick = null;
        $this->pickQty = 1;
    }

    public function retirerLigne(int $productId): void
    {
        unset($this->lignes[$productId]);
    }

    public function enregistrer(): void
    {
        $this->requirePermission('inventaire');
        $ids = Magasins::choices()->pluck('id')->all();
        $this->validate([
            'from' => 'required|in:'.implode(',', $ids),
            'to' => 'required|different:from|in:'.implode(',', $ids),
            'date' => 'required|date',
            'notes' => 'nullable|string|max:500',
        ], ['to.different' => 'Choisissez deux magasins différents.', 'from.required' => 'Choisissez le magasin de départ.', 'to.required' => 'Choisissez le magasin d’arrivée.'], ['from' => 'départ', 'to' => 'arrivée']);
        if (! $this->lignes) {
            $this->addError('pick', 'Ajoutez au moins un produit.');

            return;
        }
        $from = (int) $this->from;
        $to = (int) $this->to;

        try {
            DB::transaction(function () use ($from, $to) {
            $products = Product::whereIn('id', array_keys($this->lignes))->lockForUpdate()->get()->keyBy('id');
            foreach ($this->lignes as $pid => $q) {
                $p = $products[$pid] ?? null;
                if (! $p) {
                    $this->addError('pick', 'Un produit n’existe plus.');
                    throw new \RuntimeException('product');
                }
                $dispo = Magasins::stockOf($p, $from);
                if ($q - $dispo > 0.0005) {
                    $this->addError('pick', 'Stock insuffisant pour « '.$p->name.' » : '.\App\Support\Fmt::qty($dispo).' disponible dans '.Magasins::name($from).'.');
                    throw new \RuntimeException('stock');
                }
            }
            $t = Transfert::create(['numero' => Tenant::nextNumero(Transfert::class, 'TR-'), 'date' => $this->date, 'from_magasin_id' => $from, 'to_magasin_id' => $to,
                'notes' => trim($this->notes) ?: null, 'user_id' => auth()->id()]);
            foreach ($this->lignes as $pid => $q) {
                $t->items()->create(['product_id' => $pid, 'quantity' => $q]);
                Magasins::shift((int) $pid, (float) $q, $from, $to);
                $note = 'Transfert '.$t->numero.' ('.Magasins::name($from).' → '.Magasins::name($to).')';
                StockMovement::create(['product_id' => $pid, 'type' => 'exit', 'quantity' => $q, 'reference_type' => 'transfert', 'reference_id' => $t->id, 'magasin_id' => $from, 'date' => $this->date, 'notes' => $note]);
                StockMovement::create(['product_id' => $pid, 'type' => 'entry', 'quantity' => $q, 'reference_type' => 'transfert', 'reference_id' => $t->id, 'magasin_id' => $to, 'date' => $this->date, 'notes' => $note]);
            }
            });
        } catch (\RuntimeException $e) {
            return;   // the error is already on the form, nothing was written
        }
        $this->showModal = false;
        session()->flash('success', 'Transfert enregistré.');
    }

    public function supprimer(int $id): void
    {
        $this->requirePermission('inventaire');
        $t = Transfert::with('items')->findOrFail($id);
        DB::transaction(function () use ($t) {
            foreach ($t->items as $i) {
                Magasins::shift((int) $i->product_id, (float) $i->quantity, $t->to_magasin_id, $t->from_magasin_id);
            }
            StockMovement::where('reference_type', 'transfert')->where('reference_id', $t->id)->delete();
            $t->items()->delete();
            $t->delete();
        });
        session()->flash('success', 'Transfert annulé : le stock est revenu où il était.');
    }

    public function render()
    {
        $options = $this->showModal
            ? Product::orderBy('name')->get(['id', 'name', 'reference', 'unit', 'stock_qty'])->map(fn ($p) => ['id' => $p->id, 'label' => $p->reference.' - '.$p->name,
                'sub' => 'Dans '.Magasins::name((int) $this->from).' : '.\App\Support\Fmt::qty(Magasins::stockOf($p, (int) $this->from ?: null)).' '.$p->unit, 'search' => $p->reference])->values()
            : [];
        $noms = $this->showModal ? Product::whereIn('id', array_keys($this->lignes))->pluck('name', 'id') : collect();

        return view('livewire.transferts.index', [
            'transferts' => Transfert::with(['from', 'to', 'items.product'])->orderByDesc('date')->orderByDesc('id')->limit(100)->get(),
            'magasins' => Magasins::choices(), 'options' => $options, 'noms' => $noms, 'enabled' => Magasins::enabled(),
        ])->layout('layouts.app');
    }
}
