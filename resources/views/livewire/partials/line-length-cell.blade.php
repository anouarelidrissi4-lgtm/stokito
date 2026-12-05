{{-- « Longueur » column, between « Quantité » and the price (2026-12-05); a width too for square metres --}}
@php
    $ll = ! empty($item['product_id']) ? $products->firstWhere('id', $item['product_id']) : null;
    $dims = $ll ? \App\Support\Units::dimensions($ll->unit) : 0;
@endphp
<td class="{{ $pad ?? 'px-2' }} py-2 {{ $dims ? '' : 'sp-no-len' }}" data-label="Longueur (m)">
    @if ($dims)
        <input wire:model.live.debounce.500ms="items.{{ $index }}.longueur" type="number" step="0.001" min="0" inputmode="decimal" aria-label="Longueur (m)" class="sp-dim w-full min-w-[4.5rem] md:w-20 md:ml-auto md:block md:px-2 rounded-md border-gray-300 text-sm text-right">
        @if ($dims === 2)
            <input wire:model.live.debounce.500ms="items.{{ $index }}.largeur" type="number" step="0.001" min="0" inputmode="decimal" aria-label="Largeur (m)" placeholder="Largeur" class="sp-dim mt-1 w-full min-w-[4.5rem] md:w-20 md:ml-auto md:block md:px-2 rounded-md border-gray-300 text-sm text-right">
        @endif
    @else
        <p class="pt-2 text-center text-sm text-gray-300">—</p>
    @endif
</td>
