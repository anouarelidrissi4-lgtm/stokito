{{-- « Quantité » of a document line. With a length it counts the pieces, the total in metres under it (2026-12-05) --}}
@php
    $lq = ! empty($item['product_id']) ? $products->firstWhere('id', $item['product_id']) : null;
    $dims = $lq ? \App\Support\Units::dimensions($lq->unit) : 0;
    $pieces = $dims && (float) ($item['longueur'] ?? 0) > 0;
@endphp
<input wire:key="qte-{{ $index }}-{{ $pieces ? 'n' : 'q' }}" wire:model.live="items.{{ $index }}.{{ $pieces ? 'nombre' : 'quantity' }}" type="number" step="0.01" aria-label="Quantité" class="{{ $cls }}">
@if ($pieces)
    <p class="mt-1 text-right text-xs font-semibold text-gray-700 whitespace-nowrap">= {{ rtrim(rtrim(number_format((float) ($item['quantity'] ?? 0), 2, ',', ' '), '0'), ',') }} {{ $dims === 2 ? 'm²' : 'm' }}</p>
    @if ($dims === 2 && (float) ($item['largeur'] ?? 0) <= 0)<p class="text-right text-xs text-red-600">Indiquez la largeur</p>@endif
@endif
@error("items.{$index}.quantity") <p class="text-right text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
