@php
    $money = fn ($v) => \App\Support\Fmt::money($v);
    $totalLigne = \App\Models\Societe::current()->tva_franchise ? 'Total ligne' : 'Total ligne HT';
    $cliOptions = $clients->map(fn ($c) => ['id' => $c->id, 'label' => trim($c->name.' '.($c->prenom ?? '')), 'sub' => implode(' · ', array_filter([$c->code, $c->phone])), 'search' => trim($c->code.' '.$c->phone)])->values();
    // « Longueur » column only for companies that sell by the metre (like the other documents)
    $useLength = $products->contains(fn ($p) => \App\Support\Units::dimensions($p->unit) > 0);
    $prodOptions = $products->map(fn ($p) => ['id' => $p->id, 'label' => $p->reference.' - '.$p->name, 'sub' => 'Stock : '.\App\Support\Fmt::qty($p->stock_actif).' '.$p->unit, 'search' => $p->searchText()])->values();
@endphp
<div class="py-6 px-4 sm:px-6 lg:px-8 max-w-5xl">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
        <h1 class="text-2xl font-bold text-gray-900">{{ $commande ? 'Modifier la commande '.$commande->numero : 'Nouvelle commande client' }}</h1>
        <a href="{{ route('commandes-clients.index') }}" wire:navigate class="text-sm text-gray-500 hover:underline">&larr; Retour</a>
    </div>
    <div class="bg-white shadow rounded-lg">
        <div class="p-4 grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Client</label>
                <x-search-select model="client_id" :options="$cliOptions" placeholder="Chercher un client…" empty="Aucun client trouvé." />
                @error('client_id') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Date</label><input type="date" wire:model="date" class="w-full rounded-md border-gray-300 text-sm"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">À livrer le <span class="font-normal text-gray-400">(facultatif)</span></label><input type="date" wire:model="date_prevue" class="w-full rounded-md border-gray-300 text-sm"></div>
        </div>
        <div class="sp-lines-head hidden sm:grid {{ $useLength ? 'sm:grid-cols-[minmax(0,1fr)_6rem_6rem_7rem_8rem_2.5rem]' : 'sm:grid-cols-[minmax(0,1fr)_6rem_7rem_8rem_2.5rem]' }} gap-2 px-4 py-2 text-xs font-semibold">
            <span>Produit</span><span class="text-right">Quantité</span>@if ($useLength)<span class="text-center">Longueur (m)</span>@endif<span class="text-right">Prix U. HT</span><span class="text-right">{{ $totalLigne }}</span><span></span>
        </div>
        <div class="border-t border-gray-200 divide-y divide-gray-100">
            @foreach ($items as $i => $l)
                @php
                    $lp = ! empty($l['product_id']) ? $products->firstWhere('id', $l['product_id']) : null;
                    $dims = $lp ? \App\Support\Units::dimensions($lp->unit) : 0;
                @endphp
                <div class="p-4 pb-5 grid grid-cols-6 {{ $useLength ? 'sm:grid-cols-[minmax(0,1fr)_6rem_6rem_7rem_8rem_2.5rem]' : 'sm:grid-cols-[minmax(0,1fr)_6rem_7rem_8rem_2.5rem]' }} gap-2 items-end" wire:key="cl-{{ $l['uid'] }}">
                    <div class="col-span-6 sm:col-span-1">
                        <label class="block sm:hidden text-xs font-medium text-gray-500 mb-1">Produit</label>
                        <x-search-select model="items.{{ $i }}.product_id" :options="$prodOptions" placeholder="Chercher un produit…" empty="Aucun produit trouvé." :live="true" />
                        @error("items.$i.product_id") <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <label class="relative col-span-2 sm:col-span-1 text-xs font-medium text-gray-500"><span class="sm:hidden">Quantité</span><input aria-label="Quantité" type="number" step="0.01" min="0" inputmode="decimal" wire:model.live.debounce.400ms="items.{{ $i }}.quantity" class="mt-1 w-full rounded-md border-gray-300 text-sm text-right">@if ($lp && $lp->unit)<span class="absolute end-0 top-full mt-0.5 text-[11px] leading-none text-gray-400" data-sp="unite-ligne">{{ $lp->unit }}</span>@endif</label>
                    @if ($useLength)
                        <div class="col-span-2 sm:col-span-1 text-xs font-medium text-gray-500">
                            @if ($dims)
                                <span class="sm:hidden">Longueur (m)</span>
                                <input wire:model.live.debounce.500ms="items.{{ $i }}.longueur" type="number" step="0.001" min="0" inputmode="decimal" aria-label="Longueur (m)" class="mt-1 w-full rounded-md border-gray-300 text-sm text-right">
                                @if ($dims === 2)
                                    <input wire:model.live.debounce.500ms="items.{{ $i }}.largeur" type="number" step="0.001" min="0" inputmode="decimal" aria-label="Largeur (m)" placeholder="Largeur" class="mt-1 w-full rounded-md border-gray-300 text-sm text-right">
                                @endif
                            @else
                                <p class="pt-2 sm:pt-0 sm:h-[2.4rem] flex items-center justify-center text-sm text-gray-300">—</p>
                            @endif
                        </div>
                    @endif
                    <label class="col-span-3 sm:col-span-1 text-xs font-medium text-gray-500"><span class="sm:hidden">Prix U. HT</span><input aria-label="Prix U. HT" type="number" step="0.01" min="0" inputmode="decimal" wire:model.live.debounce.400ms="items.{{ $i }}.unit_price" class="mt-1 w-full rounded-md border-gray-300 text-sm text-right"></label>
                    {{-- on a phone it takes its own row under the inputs --}}
                    <div class="col-span-6 sm:col-span-1 order-last sm:order-none flex items-center justify-between sm:justify-end sm:h-[2.4rem]" data-sp="total-ligne">
                        <span class="sm:hidden text-xs font-medium text-gray-500">{{ $totalLigne }}</span>
                        <span class="text-sm font-bold text-gray-900 tabular-nums whitespace-nowrap">{{ $money(round((float) $l['quantity'] * (float) $l['unit_price'], 2)) }}</span>
                    </div>
                    <div class="col-span-1 flex justify-end"><button type="button" wire:click="removeItem({{ $i }})" class="w-9 h-9 rounded-md border border-red-200 text-red-600 font-bold" aria-label="Retirer">×</button></div>
                </div>
            @endforeach
        </div>
        <div class="border-t border-gray-200 p-4 flex flex-wrap items-center justify-between gap-3">
            <button type="button" wire:click="addItem" class="inline-flex items-center gap-1.5 h-9 px-3 rounded-lg bg-[#16a34a] !text-white hover:bg-[#15803d] text-sm font-semibold">+ Ajouter une ligne</button>
            <p class="text-sm text-gray-600">Total{{ $t['tva'] > 0 ? ' TTC' : '' }} : <span class="text-xl font-bold text-gray-900 tabular-nums">{{ $money($t['ttc']) }}</span></p>
        </div>
        @error('items') <p class="px-4 text-red-600 text-xs">{{ $message }}</p> @enderror
        <div class="p-4 border-t border-gray-200">
            <label class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
            <textarea wire:model="notes" rows="2" class="w-full rounded-md border-gray-300 text-sm"></textarea>
            <div class="mt-3 flex justify-end"><button type="button" wire:click="save" class="bg-[#16a34a] text-white px-5 py-2.5 rounded-lg text-sm font-semibold hover:bg-[#15803d]">{{ $commande?->exists ? 'Mise à jour' : 'Enregistrer la commande' }}</button></div>
        </div>
    </div>
</div>
