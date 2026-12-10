{{-- how much of a quantity is loaded (2026-12-08) --}}
@props(['done' => 0, 'total' => 0, 'unit' => null, 'href' => null, 'bas' => false])
@php
    $q = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, ',', ' '), '0'), ',');
    // same four states as the loading slips (owner, 2026-12-09): Non chargé / Incomplet / Complet / Surchargé
    $etat = \App\Models\BonChargementLigne::statutPour((float) $done, (float) $total);
    $label = \App\Models\BonChargementLigne::STATUTS[$etat];
    $color = ['a_charger' => 'bg-red-100 text-red-700', 'partiel' => 'bg-amber-100 text-amber-800', 'charge' => 'bg-green-100 text-green-700', 'surcharge' => 'bg-red-600 text-white'][$etat];
@endphp
<{{ $href ? 'a' : 'span' }} @if ($href) href="{{ $href }}" wire:navigate @endif class="inline-flex flex-col items-center {{ $bas ? 'relative' : 'gap-0.5' }}">
@if ($bas)
    {{-- in the delivery note list: the badge on the row's line, level with the invoice badge; the quantity hangs under it (2026-12-08) --}}
    <span class="rounded-md px-2 py-0.5 text-xs font-bold whitespace-nowrap {{ $color }}">{{ $label }}</span>
    <span class="absolute start-1/2 top-full mt-0.5 -translate-x-1/2 rtl:translate-x-1/2 text-[11px] text-zinc-500 tabular-nums whitespace-nowrap">{{ $q($done) }} / {{ $q($total) }}{{ $unit ? ' '.\App\Support\Units::short($unit) : '' }}</span>
@else
    <span class="rounded-md px-1.5 py-0.5 text-[11px] font-bold whitespace-nowrap {{ $color }}">{{ $label }}</span>
    <span class="text-[11px] text-zinc-500 tabular-nums whitespace-nowrap">{{ $q($done) }} / {{ $q($total) }}{{ $unit ? ' '.\App\Support\Units::short($unit) : '' }}</span>
@endif
</{{ $href ? 'a' : 'span' }}>
