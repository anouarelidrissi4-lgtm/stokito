<?php

namespace App\Livewire\Chantiers;

use App\Livewire\Concerns\RequiresPermission;
use App\Models\Chantier;
use App\Models\ChantierSortie;
use App\Models\Product;
use App\Models\Societe;
use App\Models\StockMovement;
use App\Support\ChantierStats;
use App\Support\Fmt;
use App\Support\Magasins;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

/** One chantier: what it brings in, what it costs, and the lines behind the figures (2026-12-23). */
class Show extends Component
{
    use RequiresPermission;

    public int $chantierId;

    public $product_id = '';
    public $quantite = '';
    public $date_sortie = '';
    public string $notes_sortie = '';

    public function mount(int $chantier): void
    {
        $this->requirePermission('chantiers');
        $this->chantierId = Chantier::findOrFail($chantier)->id;
        $this->date_sortie = now()->toDateString();
    }

    /** Goods taken from the stock for this chantier: the stock goes down, the cost is the purchase price of the day. */
    public function sortir(): void
    {
        $c = Chantier::findOrFail($this->chantierId);
        $this->validate([
            'product_id' => 'required|integer',
            'quantite' => 'required|numeric|min:0.001|max:99999999',
            'date_sortie' => 'required|date',
            'notes_sortie' => 'nullable|string|max:255',
        ], [], ['product_id' => 'produit', 'quantite' => 'quantité', 'date_sortie' => 'date']);
        $p = Product::find($this->product_id);
        if (! $p) {
            $this->addError('product_id', 'Produit introuvable.');

            return;
        }
        $qty = round((float) $this->quantite, 3);
        if (Societe::current()->stock_verification && (float) $p->stock_qty < $qty) {
            $this->addError('quantite', 'Stock insuffisant pour ce produit.');

            return;
        }
        DB::transaction(function () use ($c, $p, $qty) {
            $s = ChantierSortie::create(['chantier_id' => $c->id, 'product_id' => $p->id, 'quantity' => $qty, 'cout_unitaire' => (float) $p->purchase_price,
                'date' => $this->date_sortie, 'notes' => trim($this->notes_sortie) ?: null]);
            Magasins::bump($p->id, -$qty);
            StockMovement::create(['product_id' => $p->id, 'type' => 'exit', 'quantity' => $qty, 'reference_type' => 'chantier_sortie', 'reference_id' => $s->id,
                'date' => $this->date_sortie, 'notes' => 'Chantier '.$c->nom]);
        });
        $this->reset(['product_id', 'quantite', 'notes_sortie']);
        $this->resetErrorBag();
        session()->flash('success', 'Sortie de stock enregistrée.');
    }

    public function supprimerSortie(int $id): void
    {
        $s = ChantierSortie::where('chantier_id', $this->chantierId)->findOrFail($id);
        DB::transaction(function () use ($s) {
            foreach (StockMovement::where('reference_type', 'chantier_sortie')->where('reference_id', $s->id)->get() as $m) {
                Magasins::reverse($m);
                $m->delete();
            }
            $s->delete();
        });
        session()->flash('success', 'Sortie supprimée, le stock est remis.');
    }

    public function render()
    {
        $c = Chantier::with('client')->findOrFail($this->chantierId);
        $r = ChantierStats::report($c);

        return view('livewire.chantiers.show', $r + [
            'c' => $c,
            'productOptions' => Product::orderBy('name')->get(['id', 'name', 'reference', 'barcode', 'stock_qty'])->map(fn ($p) => [
                'id' => $p->id, 'label' => $p->name, 'sub' => trim(($p->reference ? $p->reference.' · ' : '').'stock '.Fmt::qty($p->stock_qty)),
                'search' => trim($p->reference.' '.$p->barcode)])->all(),
            'currency' => Societe::current()->currency ?? '',
        ])->layout('layouts.app');
    }
}
