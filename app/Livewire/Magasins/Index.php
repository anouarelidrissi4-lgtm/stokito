<?php

namespace App\Livewire\Magasins;

use App\Livewire\Concerns\RequiresPermission;
use App\Models\Magasin;
use App\Models\Product;
use App\Support\Magasins;
use Livewire\Component;

/**
 * « Magasins » (2026-12-20): the stores of the company and what each one holds. Pro and Premium can add stores.
 * The stock total of a product stays the sum of its stores.
 */
class Index extends Component
{
    use RequiresPermission;

    public bool $showModal = false;

    public ?int $editId = null;

    public string $name = '';

    public string $address = '';

    public string $phone = '';

    public string $search = '';

    public function mount(): void
    {
        $this->requirePermission('gestion_societe');
    }

    public function ajouter(): void
    {
        $this->requirePermission('gestion_societe');
        if (! Magasins::allowed()) {
            return;
        }
        $this->reset(['editId', 'name', 'address', 'phone']);
        $this->resetValidation();
        $this->showModal = true;
    }

    public function editer(int $id): void
    {
        $this->requirePermission('gestion_societe');
        $m = Magasin::findOrFail($id);
        $this->editId = $m->id;
        $this->name = $m->name;
        $this->address = (string) $m->address;
        $this->phone = (string) $m->phone;
        $this->resetValidation();
        $this->showModal = true;
    }

    public function enregistrer(): void
    {
        $this->requirePermission('gestion_societe');
        $data = $this->validate([
            'name' => 'required|string|max:120',
            'address' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:50',
        ], [], ['name' => 'nom']);
        $taken = Magasins::all()->contains(fn ($m) => mb_strtolower(trim($m->name)) === mb_strtolower(trim($data['name'])) && $m->id !== $this->editId);
        if ($taken) {
            $this->addError('name', 'Un magasin porte déjà ce nom.');

            return;
        }
        if ($this->editId) {
            Magasin::findOrFail($this->editId)->update(['name' => trim($data['name']), 'address' => $data['address'] ?: null, 'phone' => $data['phone'] ?: null]);
        } else {
            abort_unless(Magasins::allowed(), 403);
            if (Magasins::full()) {
                $this->addError('name', 'Limite atteinte : '.Magasins::limit().' magasins. Contactez-nous pour en ajouter.');

                return;
            }
            Magasins::creer(['name' => trim($data['name']), 'address' => $data['address'] ?: null, 'phone' => $data['phone'] ?: null]);
        }
        $this->showModal = false;
        session()->flash('success', 'Magasin enregistré.');
    }

    /** a store that holds nothing can be put away: it stays in the history but leaves the lists */
    public function archiver(int $id): void
    {
        $this->requirePermission('gestion_societe');
        $m = Magasin::findOrFail($id);
        if ($m->is_default) {
            session()->flash('error', 'Le magasin principal ne peut pas être archivé.');

            return;
        }
        $reste = collect(Magasins::stockMap())->sum(fn ($rows) => abs((float) ($rows[$m->id] ?? 0)));
        if ($reste > 0.0005) {
            session()->flash('error', 'Ce magasin contient encore du stock : transférez-le d’abord vers un autre magasin.');

            return;
        }
        $m->update(['actif' => false]);
        session()->flash('success', 'Magasin archivé.');
    }

    public function restaurer(int $id): void
    {
        $this->requirePermission('gestion_societe');
        if (Magasins::full()) {
            session()->flash('error', 'Limite atteinte : '.Magasins::limit().' magasins. Contactez-nous pour en ajouter.');

            return;
        }
        Magasin::findOrFail($id)->update(['actif' => true]);
    }

    public function render()
    {
        $magasins = Magasins::all();
        $map = Magasins::stockMap();
        $s = trim($this->search);
        $produits = Magasins::enabled()
            ? Product::query()->when($s !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('reference', 'like', "%{$s}%")))
                ->orderBy('name')->limit(300)->get(['id', 'name', 'reference', 'unit', 'stock_qty'])
            : collect();
        $lignes = $produits->map(function ($p) use ($magasins, $map) {
            $par = [];
            foreach ($magasins as $m) {
                $par[$m->id] = Magasins::stockOf($p, $m->id);
            }

            return ['p' => $p, 'par' => $par];
        });
        $totaux = [];
        foreach ($magasins as $m) {
            $totaux[$m->id] = collect($map)->sum(fn ($rows) => (float) ($rows[$m->id] ?? 0));
        }

        return view('livewire.magasins.index', ['magasins' => $magasins, 'lignes' => $lignes, 'allowed' => Magasins::allowed(), 'enabled' => Magasins::enabled(), 'full' => Magasins::full(), 'limit' => Magasins::limit()])->layout('layouts.app');
    }
}
