{{-- Filters of a sales list, one field each (2026-12-08). Everything applies as soon as it is chosen. --}}
@props(['numberLabel', 'clientOptions', 'productOptions', 'partyLabel' => 'Client', 'choix' => null, 'choixLabel' => 'Statut'])
@php $f = 'w-full rounded-md border-gray-300 bg-white text-sm'; $l = 'block text-xs font-medium text-zinc-700 mb-1'; $users = \App\Support\Createurs::utilisateurs(); @endphp
<div class="sp-band-card bg-white shadow rounded-lg p-4 mb-3 grid grid-cols-2 md:grid-cols-3 lg:grid-cols-[1fr_1.3fr_10rem] gap-3" data-sp="doc-filters">
    <div class="relative col-span-2 md:col-span-1" wire:ignore>
        <label class="{{ $l }}">{{ $partyLabel }}</label>
        <x-search-select model="clientId" :options="$clientOptions" placeholder="Tous" empty="Aucun résultat." :live="true" />
        <svg class="pointer-events-none absolute end-3 bottom-3 w-3.5 h-3.5 text-zinc-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
    </div>
    <div class="relative col-span-2 md:col-span-1" wire:ignore>
        <label class="{{ $l }}">Produit</label>
        <x-search-select model="productId" :options="$productOptions" placeholder="Tous" empty="Aucun produit trouvé." :live="true" />
        <svg class="pointer-events-none absolute end-3 bottom-3 w-3.5 h-3.5 text-zinc-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
    </div>
    <div class="col-span-2 md:col-span-1">
        <label class="{{ $l }}">{{ $numberLabel }}</label>
        <input wire:model.live.debounce.400ms="numero" type="text" placeholder="{{ $numberLabel }}" autocomplete="off" class="{{ $f }}">
    </div>
    <div class="col-span-2 md:col-span-3 grid grid-cols-2 md:flex md:flex-wrap md:items-end gap-3">
        <div class="md:w-44"><label class="{{ $l }}">Date début</label><input wire:model.live="dateStart" type="date" class="{{ $f }}"></div>
        <div class="md:w-44"><label class="{{ $l }}">Date fin</label><input wire:model.live="dateEnd" type="date" class="{{ $f }}"></div>
        @if ($choix === null)
        <div class="md:w-40">
            <label class="{{ $l }}">Tarif</label>
            <select wire:model.live="tarif" class="{{ $f }}"><option value="">Tous</option><option value="normal">Normal</option><option value="gros">Gros</option></select>
        </div>
        @else
        <div class="md:w-48">
            <label class="{{ $l }}">{{ $choixLabel }}</label>
            <select wire:model.live="statut" class="{{ $f }}">@foreach ($choix as $k => $lib)<option value="{{ $k }}">{{ $lib }}</option>@endforeach</select>
        </div>
        @endif
        @if ($users)
        <div class="md:w-48" data-sp="filter-user">
            <label class="{{ $l }}">Utilisateur</label>
            <select wire:model.live="userId" class="{{ $f }}"><option value="">Tous</option>@foreach ($users as $u)<option value="{{ $u['id'] }}">{{ $u['name'] }}</option>@endforeach</select>
        </div>
        @endif
        <div class="flex gap-2">
            <button type="button" wire:click="$refresh" title="Rechercher" aria-label="Rechercher" class="h-[38px] w-14 inline-flex items-center justify-center rounded-md bg-[#ffcc00] text-zinc-900 hover:bg-[#ffd633]">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            </button>
            {{-- the two pickers are not re-drawn by the server, so they follow the reset by themselves --}}
            <button type="button" wire:click="resetFilters" class="h-[38px] px-4 rounded-md border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50">Réinitialiser</button>
        </div>
    </div>
</div>
