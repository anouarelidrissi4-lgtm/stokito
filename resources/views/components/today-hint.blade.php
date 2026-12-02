{{-- Under the toolbar of a list that opens on today (2026-11-30): says what is shown and how to see the rest. --}}
@props(['start' => '', 'end' => '', 'today', 'every', 'seeAll'])
<div class="flex flex-wrap items-center justify-between gap-2 px-4 py-2 border-b border-zinc-200 text-sm text-zinc-600">
    @if ($start === now()->format('Y-m-d') && $end === $start)
        <span>{{ $today }} ({{ now()->format('d/m/Y') }}). Depuis une autre date : choisissez « Du » (« Au » reste à aujourd’hui). Un seul jour : la même date dans les deux.</span>
        <button type="button" wire:click="showAll" class="font-semibold text-zinc-900 underline decoration-amber-400 decoration-2 underline-offset-2">{{ $seeAll }}</button>
    @else
        @if ($start !== '' && $end !== '' && $end < $start)
            <span>« Au » est avant « Du » : tout est affiché jusqu’au {{ \Illuminate\Support\Carbon::parse($end)->format('d/m/Y') }}.</span>
        @else
            <span>{{ $start === '' && $end === '' ? $every : 'Période choisie.' }}</span>
        @endif
        <button type="button" wire:click="resetFilters" class="font-semibold text-zinc-900 underline decoration-amber-400 decoration-2 underline-offset-2">Revenir à aujourd’hui</button>
    @endif
</div>
