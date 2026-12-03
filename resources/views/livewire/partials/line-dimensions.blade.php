{{-- products sold in linear / square metres: pieces × length (× width) = quantity (2026-12-03) --}}
@php $dims = ! empty($lp) ? \App\Support\Units::dimensions($lp->unit) : 0; @endphp
@if ($dims)
    <div class="mt-2 grid grid-cols-3 gap-1 items-end" wire:key="dims-{{ $index }}-{{ $lp->id }}">
        <label class="block min-w-0 text-xs text-gray-600 whitespace-nowrap">Nombre
            <input wire:model.live.debounce.500ms="items.{{ $index }}.nombre" type="number" step="0.01" min="0" inputmode="decimal" class="sp-dim mt-0.5 block w-full min-w-0 rounded-md border-gray-300 text-sm text-right px-1.5">
        </label>
        <label class="block min-w-0 text-xs text-gray-600 whitespace-nowrap">Long. (m)
            <input wire:model.live.debounce.500ms="items.{{ $index }}.longueur" type="number" step="0.001" min="0" inputmode="decimal" class="sp-dim mt-0.5 block w-full min-w-0 rounded-md border-gray-300 text-sm text-right px-1.5">
        </label>
        @if ($dims === 2)
            <label class="block min-w-0 text-xs text-gray-600 whitespace-nowrap">Larg. (m)
                <input wire:model.live.debounce.500ms="items.{{ $index }}.largeur" type="number" step="0.001" min="0" inputmode="decimal" class="sp-dim mt-0.5 block w-full min-w-0 rounded-md border-gray-300 text-sm text-right px-1.5">
            </label>
        @endif
    </div>
@endif
