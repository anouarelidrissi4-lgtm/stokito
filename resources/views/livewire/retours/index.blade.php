@php $money = fn ($v) => \App\Support\Fmt::money($v); $qty = fn ($v) => \App\Support\Fmt::qty($v); @endphp
<div class="py-6 px-4 sm:px-6 lg:px-8 max-w-5xl">
    <h1 class="text-2xl font-bold text-gray-900 mb-1">Bons de retour</h1>
    <p class="text-sm text-gray-500 mb-5">Marchandise rapportée par un client sur un bon de livraison non facturé. Elle revient en stock et diminue ce que le client doit.</p>

    @if (auth()->user()->hasPermission('bl_creer'))
        <div class="bg-white shadow rounded-lg overflow-hidden mb-5">
            <div class="sp-band px-4 py-3 border-b font-semibold text-gray-900">Nouveau retour</div>
            <div class="p-4">
                @if (! $bl)
                    <label class="block text-sm font-medium text-gray-700 mb-1">Bon de livraison</label>
                    <select class="w-full sm:w-96 rounded-md border-gray-300 text-sm" wire:change="choisir($event.target.value)">
                        <option value="">— Choisir le bon —</option>
                        @foreach ($bls as $b)<option value="{{ $b->id }}">{{ $b->numero }} · {{ \App\Support\SalesLists::clientLabel($b->client) }} · {{ $b->date->format('d/m/Y') }}</option>@endforeach
                    </select>
                    @error('bl') <p class="mt-2 text-sm font-semibold text-red-600">{{ $message }}</p> @enderror
                @else
                    <p class="text-sm text-gray-900 mb-3"><b>{{ $bl->numero }}</b> · {{ \App\Support\SalesLists::clientLabel($bl->client) }} · {{ $bl->date->format('d/m/Y') }}</p>
                    <div class="divide-y divide-gray-100 border border-gray-200 rounded-lg">
                        @foreach ($bl->items as $i)
                            @php $reste = round((float) $i->quantity - ($deja[$i->id] ?? 0), 2); @endphp
                            <div class="flex flex-wrap items-center gap-3 px-3 py-2.5" wire:key="ri-{{ $i->id }}">
                                <div class="flex-1 min-w-[10rem]">
                                    <p class="text-sm font-semibold text-gray-900">{{ $i->product->name ?? '-' }}</p>
                                    <p class="text-xs text-gray-500">Livré {{ $qty($i->quantity) }} @if (($deja[$i->id] ?? 0) > 0) · déjà retourné {{ $qty($deja[$i->id]) }} @endif</p>
                                </div>
                                <label class="text-xs text-gray-500">Retourné
                                    <input type="number" step="0.01" min="0" max="{{ $reste }}" inputmode="decimal" wire:model="quantites.{{ $i->id }}" @disabled($reste <= 0) class="block w-28 rounded-md border-gray-300 text-sm text-right">
                                </label>
                            </div>
                        @endforeach
                    </div>
                    <div class="mt-3 grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div><label class="block text-sm font-medium text-gray-700 mb-1">Date</label><input type="date" wire:model="date" class="w-full rounded-md border-gray-300 text-sm"></div>
                        <div class="sm:col-span-2"><label class="block text-sm font-medium text-gray-700 mb-1">Motif <span class="font-normal text-gray-400">(facultatif)</span></label><input type="text" wire:model="motif" maxlength="255" class="w-full rounded-md border-gray-300 text-sm" placeholder="Ex. article abîmé"></div>
                    </div>
                    @error('retour') <p class="mt-2 text-sm font-semibold text-red-600">{{ $message }}</p> @enderror
                    <div class="mt-3 flex justify-end gap-2">
                        <button type="button" wire:click="fermer" class="px-4 py-2 text-sm text-gray-600">Annuler</button>
                        <button type="button" wire:click="enregistrer" class="px-4 py-2 rounded-lg bg-[#16a34a] text-white text-sm font-semibold hover:bg-[#15803d]">Enregistrer le retour</button>
                    </div>
                @endif
            </div>
        </div>
    @endif

    <div class="bg-white shadow rounded-lg overflow-hidden">
        <div class="sp-band p-4 border-b"><x-search-input type="text" placeholder="N° de retour, client…" class="w-full rounded-md border-gray-300 text-sm" /></div>
        <div class="divide-y divide-gray-100">
            @forelse ($retours as $r)
                <div wire:key="ret-{{ $r->id }}">
                <div class="px-4 py-3 flex flex-wrap items-center gap-3 bg-[#ffe680]"><x-row-check :id="$r->id" />
                    <div class="flex-1 min-w-[12rem]">
                        <p class="text-sm font-semibold text-gray-900">{{ $r->numero }} · {{ \App\Support\SalesLists::clientLabel($r->client) }}</p>
                        <p class="text-xs text-gray-500">{{ $r->date->format('d/m/Y') }} · {{ $r->bonLivraison?->numero }}@if ($r->motif) · {{ $r->motif }}@endif</p>
                    </div>
                    <p class="text-sm font-bold tabular-nums text-gray-900">{{ $money($r->total) }}</p>
                    <a href="{{ route('retours-clients.pdf', $r->id) }}" target="_blank" rel="noopener" class="h-8 inline-flex items-center px-3 rounded-md bg-[#d92d20] text-white text-xs font-bold hover:bg-[#b42318]">PDF</a>
                    <a href="{{ route('retours-clients.pdf', [$r->id, 'format' => 'a5']) }}" target="_blank" rel="noopener" class="h-8 inline-flex items-center px-3 rounded-md bg-[#d92d20] text-white text-xs font-bold hover:bg-[#b42318]">A5</a>
                    @if (auth()->user()->hasPermission('bl_supprimer'))
                        <button type="button" wire:click="supprimer({{ $r->id }})" wire:confirm="Supprimer ce retour ? La marchandise ressort du stock." title="Supprimer" class="inline-flex items-center justify-center w-8 h-8 rounded-md border border-red-200 text-red-600 hover:bg-red-50"><x-sp-icon name="trash" class="w-4 h-4" /></button>
                    @endif
                </div>
                <x-doc-lines :doc="$r" />
                </div>
            @empty
                <p class="px-4 py-10 text-center text-sm text-gray-400">Aucun retour.</p>
            @endforelse
        </div>
        <x-scroll-more :list="$retours" />
    </div>
</div>
