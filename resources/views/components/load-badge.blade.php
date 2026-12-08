{{-- how much of a quantity is loaded (2026-12-08) --}}
@props(['done' => 0, 'total' => 0, 'unit' => null, 'href' => null, 'bas' => false])
@php
    $q = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, ',', ' '), '0'), ',');
    [$label, $color] = $total > 0 && $done >= $total - 0.0001 ? ['Chargé', 'bg-green-100 text-green-700'] : ($done > 0 ? ['Partiel', 'bg-amber-100 text-amber-800'] : ['Non chargé', 'bg-red-100 text-red-700']);
@endphp
<{{ $href ? 'a' : 'span' }} @if ($href) href="{{ $href }}" wire:navigate @endif class="inline-flex flex-col items-center {{ $bas ? '' : 'gap-0.5' }}">
@if ($bas)
    {{-- in the delivery note list: the quantity level with the amount due, the badge level with « Régler » (2026-12-08) --}}
    <span class="text-[11px] text-zinc-500 tabular-nums whitespace-nowrap leading-[19px]">{{ $q($done) }} / {{ $q($total) }}{{ $unit ? ' '.$unit : '' }}</span>
    <span class="mt-1 inline-flex h-6 items-center rounded-md px-1.5 text-[11px] font-bold whitespace-nowrap {{ $color }}">{{ $label }}</span>
@else
    <span class="rounded-md px-1.5 py-0.5 text-[11px] font-bold whitespace-nowrap {{ $color }}">{{ $label }}</span>
    <span class="text-[11px] text-zinc-500 tabular-nums whitespace-nowrap">{{ $q($done) }} / {{ $q($total) }}{{ $unit ? ' '.$unit : '' }}</span>
@endif
</{{ $href ? 'a' : 'span' }}>
