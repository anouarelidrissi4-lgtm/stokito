{{-- Transferts de stock entre magasins (2026-12-20) --}}
<div class="py-6 px-4 sm:px-6 lg:px-8 max-w-6xl">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-1">
        <h1 class="text-2xl font-bold text-gray-900">Transferts de stock</h1>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('magasins.index') }}" wire:navigate class="inline-flex items-center gap-1.5 h-10 px-4 rounded-lg bg-[#ffcc00] text-zinc-900 text-sm font-semibold hover:bg-[#ffd633]">Magasins</a>
            @if ($enabled)
                <button type="button" wire:click="nouveau" data-sp="transfert-nouveau" class="inline-flex items-center gap-1.5 h-10 px-4 rounded-lg bg-[#16a34a] text-white text-sm font-semibold hover:bg-[#15803d]">+ Nouveau transfert</button>
            @endif
        </div>
    </div>
    <p class="text-sm text-gray-500 mb-4">Déplacez des produits d’un magasin à l’autre. Le stock total ne change pas, seul l’endroit change.</p>

    @if (session('success'))<p class="mb-3 rounded-lg bg-green-50 border border-green-200 px-3 py-2 text-sm text-green-800">{{ session('success') }}</p>@endif

    @if (! $enabled)
        <div class="bg-white rounded-lg shadow p-6 text-sm text-gray-600">Il faut au moins deux magasins pour faire un transfert. <a href="{{ route('magasins.index') }}" wire:navigate class="font-semibold underline">Ajouter un magasin</a></div>
    @else
        <div class="bg-white shadow rounded-lg overflow-hidden" data-sp="transferts-liste">
            <div class="divide-y divide-gray-100">
                @forelse ($transferts as $t)
                    <div wire:key="tr-{{ $t->id }}" class="px-4 py-3 flex flex-wrap items-center gap-x-4 gap-y-2 {{ $loop->even ? 'bg-[#fffbeb]' : 'bg-white' }}">
                        <div class="w-28 shrink-0"><p class="text-sm font-bold text-gray-900">{{ $t->numero }}</p><p class="text-xs text-gray-500">{{ $t->date?->format('d/m/Y') }}</p></div>
                        <div class="flex-1 min-w-[12rem]">
                            <p class="text-sm font-semibold text-gray-900">{{ $t->from?->name }} → {{ $t->to?->name }}</p>
                            <p class="text-xs text-gray-500">{{ $t->items->map(fn ($i) => ($i->product?->name ?? '?').' × '.\App\Support\Fmt::qty($i->quantity))->implode(' · ') }}</p>
                        </div>
                        <button type="button" wire:click="supprimer({{ $t->id }})" wire:confirm="Annuler ce transfert ? Le stock revient dans le magasin de départ." class="text-sm font-semibold text-red-700 hover:underline">Annuler</button>
                    </div>
                @empty
                    <p class="px-4 py-8 text-center text-sm text-gray-500">Aucun transfert pour le moment.</p>
                @endforelse
            </div>
        </div>
    @endif

    @if ($showModal)
        <div class="fixed inset-0 bg-black/40 flex items-end sm:items-center justify-center z-50" x-data="{ bd: false }" @mousedown="bd = $event.target === $el" @click.self="if (bd) $wire.set('showModal', false); bd = false">
            <div class="bg-white rounded-t-2xl sm:rounded-xl shadow-xl p-5 w-full max-w-lg max-h-[92vh] overflow-y-auto" data-sp="transfert-modal">
                <h2 class="text-lg font-semibold mb-4 text-gray-900">Nouveau transfert</h2>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Départ</label>
                        <select wire:model.live="from" class="w-full rounded-md border-gray-300 text-sm">@foreach ($magasins as $m)<option value="{{ $m->id }}">{{ $m->name }}</option>@endforeach</select>
                        @error('from') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Arrivée</label>
                        <select wire:model="to" class="w-full rounded-md border-gray-300 text-sm">@foreach ($magasins as $m)<option value="{{ $m->id }}">{{ $m->name }}</option>@endforeach</select>
                        @error('to') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="col-span-2">
                        <label class="block text-xs font-medium text-gray-500 mb-1">Date</label>
                        <input wire:model="date" type="date" class="w-full rounded-md border-gray-300 text-sm">
                    </div>
                </div>

                <div class="mt-4 rounded-lg border border-zinc-200 p-3">
                    <p class="text-xs font-medium text-gray-500 mb-1">Produit à transférer</p>
                    <div class="flex gap-2 items-start">
                        <div class="flex-1 min-w-0" wire:key="pick-{{ $from }}"><x-search-select model="pick" :options="$options" placeholder="Référence ou nom…" empty="Aucun produit." /></div>
                        <input wire:model="pickQty" type="number" step="any" min="0" class="w-24 rounded-md border-gray-300 text-sm text-right">
                        <button type="button" wire:click="ajouterLigne" class="h-9 px-3 rounded-lg bg-zinc-900 text-white text-sm font-semibold">Ajouter</button>
                    </div>
                    @error('pick') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                    @if ($lignes)
                        <ul class="mt-3 divide-y divide-gray-100 text-sm">
                            @foreach ($lignes as $pid => $q)
                                <li wire:key="l-{{ $pid }}" class="flex items-center justify-between gap-2 py-1.5"><span class="min-w-0 truncate">{{ $noms[$pid] ?? '?' }}</span>
                                    <span class="whitespace-nowrap"><b class="tabular-nums">{{ \App\Support\Fmt::qty($q) }}</b> <button type="button" wire:click="retirerLigne({{ $pid }})" class="ml-2 text-red-700 font-semibold">×</button></span></li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                <div class="mt-3">
                    <label class="block text-xs font-medium text-gray-500 mb-1">Note (facultatif)</label>
                    <input wire:model="notes" type="text" class="w-full rounded-md border-gray-300 text-sm">
                </div>
                <div class="flex justify-end gap-2 mt-5">
                    <button type="button" wire:click="$set('showModal', false)" class="h-10 px-5 rounded-lg bg-[#d92d20] text-sm font-semibold text-white hover:bg-[#b42318]">Annuler</button>
                    <button type="button" wire:click="enregistrer" class="h-10 px-5 rounded-lg bg-[#16a34a] text-white text-sm font-semibold hover:bg-[#15803d]">Enregistrer</button>
                </div>
            </div>
        </div>
    @endif
</div>
