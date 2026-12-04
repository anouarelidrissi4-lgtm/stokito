{{-- any period (2026-12-04): today by default, filter in the address so it can be bookmarked --}}
@php
    [$pKey, $pFrom, $pTo] = \App\Support\PeriodStats::range(request()->query('periode'), request()->query('du'), request()->query('au'));
    $stats = \App\Support\PeriodStats::compute($pFrom, $pTo);
    $me = auth()->user();
    $cards = [['Ventes', $stats['ventes'], 'Factures, BL non facturés, caisse, moins les avoirs'], ['Encaissé', $stats['encaisse'], 'Règlements et caisse']];
    if ($me->hasPermission('gestion_commandes_fournisseurs')) { $cards[] = ['Achats', $stats['achats'], 'Bons reçus et factures d’achat']; }
    if ($me->hasPermission('depenses')) { $cards[] = ['Dépenses', $stats['depenses'], 'Saisies dans Dépenses']; }
    $due = $me->hasPermission('gestion_reglements_clients') ? \App\Models\ReglementClient::aEncaisser(7)->get() : collect();
@endphp
@if ($due->isNotEmpty())
    <a href="{{ route('cheques-clients.index') }}" wire:navigate data-sp="cheque-alert" class="flex flex-wrap items-center gap-3 rounded-xl border border-amber-300 bg-[#fffbeb] px-4 py-3 text-zinc-900 hover:border-zinc-900">
        <x-sp-icon name="alert" class="w-5 h-5 shrink-0" />
        <span class="flex-1 min-w-0 text-sm font-semibold">{{ $due->count() }} {{ $due->count() > 1 ? 'chèques / effets clients à encaisser' : 'chèque / effet client à encaisser' }} (échéance dépassée ou dans 7 jours) : {{ \App\Support\Fmt::money($due->sum('montant')) }}</span>
        <span class="text-sm font-bold underline">Voir</span>
    </a>
@endif
<div class="bg-white border border-zinc-200 rounded-xl shadow-sm overflow-hidden" data-sp="period">
    <form method="get" action="{{ route('dashboard') }}" class="sp-band flex flex-wrap items-center gap-2 px-4 py-3 border-b border-zinc-200" x-data="{ p: @js($pKey) }">
        <span class="font-semibold text-zinc-900 me-1">Période</span>
        <select name="periode" x-model="p" @change="if (p !== 'perso') $nextTick(() => $el.form.requestSubmit())" class="rounded-md border-gray-300 text-sm py-1.5">
            @foreach (\App\Support\PeriodStats::PERIODS as $k => $l)<option value="{{ $k }}" @selected($k === $pKey)>{{ $l }}</option>@endforeach
        </select>
        <template x-if="p === 'perso'">
            <span class="flex flex-wrap items-center gap-2">
                <input type="date" name="du" value="{{ $pFrom->toDateString() }}" class="rounded-md border-gray-300 text-sm py-1.5">
                <input type="date" name="au" value="{{ $pTo->toDateString() }}" class="rounded-md border-gray-300 text-sm py-1.5">
                <button type="submit" class="h-9 px-3 rounded-lg bg-zinc-900 text-white text-sm font-semibold">Afficher</button>
            </span>
        </template>
        <span class="ms-auto text-xs text-zinc-500">{{ $pFrom->format('d/m/Y') }}@if (! $pFrom->isSameDay($pTo)) → {{ $pTo->format('d/m/Y') }}@endif</span>
    </form>
    <div class="grid grid-cols-2 lg:grid-cols-{{ count($cards) }}">
        @foreach ($cards as [$label, $value, $hint])
            <div class="px-4 py-3 border-t border-s border-zinc-100">
                <p class="text-xs text-zinc-500">{{ $label }}</p>
                <p class="text-xl font-bold tabular-nums text-zinc-900">{{ \App\Support\Fmt::money($value) }} <span class="text-xs font-medium text-zinc-400">{{ $currency }}</span></p>
                <p class="text-[11px] leading-snug text-zinc-400">{{ $hint }}</p>
            </div>
        @endforeach
    </div>
</div>
