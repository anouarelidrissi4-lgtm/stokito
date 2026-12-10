{{-- Details of a loading slip, opened under its row by the eye button (2026-11-29). Same idea as x-doc-details. --}}
@props(['bc', 'linesOnly' => false])
@php
    $bls = $bc->bonLivraisons->isNotEmpty() ? $bc->bonLivraisons : collect([$bc->bonLivraison])->filter();
    $clients = $bls->map(fn ($b) => $b->client ? \App\Support\SalesLists::clientLabel($b->client) : null)->filter()->unique()->values();
    $lineBadge = ['a_charger' => 'bg-[#c62828] text-white', 'partiel' => 'bg-[#f5b301] text-zinc-900', 'charge' => 'bg-[#168a5b] text-white', 'surcharge' => 'bg-[#d92d20] text-white'];
    $lineLabel = \App\Models\BonChargementLigne::STATUTS;
    $statutLabel = \App\Models\BonDeChargement::STATUTS[$bc->status] ?? $bc->status;
@endphp
<div class="{{ $linesOnly ? 'bg-white px-3 sm:px-5 py-1' : 'p-4 sm:p-5' }} text-sm text-zinc-800 space-y-4" @if ($linesOnly) data-sp="doc-details" @endif>
    @unless ($linesOnly)
    <div class="flex flex-wrap gap-x-10 gap-y-3">
        <div class="min-w-[10rem]">
            <div class="text-xs font-medium text-zinc-500">Bon(s) de livraison</div>
            <div class="font-semibold text-zinc-900">{{ $bls->pluck('numero')->filter()->implode(', ') ?: '—' }}</div>
        </div>
        <div class="min-w-[10rem]">
            <div class="text-xs font-medium text-zinc-500">Client</div>
            <div class="font-semibold text-zinc-900">{{ $clients->implode(', ') ?: '—' }}</div>
        </div>
        <div><div class="text-xs font-medium text-zinc-500">Date</div><div class="font-medium">{{ $bc->date?->format('d/m/Y') ?? '—' }}</div></div>
        <div><div class="text-xs font-medium text-zinc-500">Statut</div><div class="font-medium">{{ $statutLabel }}</div></div>
        @if ($bc->chauffeur)<div><div class="text-xs font-medium text-zinc-500">Chauffeur</div><div class="font-medium">{{ $bc->chauffeur }}</div></div>@endif
        @if ($bc->vehicule)<div><div class="text-xs font-medium text-zinc-500">Véhicule</div><div class="font-medium">{{ $bc->vehicule }}</div></div>@endif
        @if ($bc->commercial)<div><div class="text-xs font-medium text-zinc-500">Commercial</div><div class="font-medium">{{ $bc->commercial }}</div></div>@endif
    </div>

    @endunless

    <div class="overflow-x-auto {{ $linesOnly ? '' : 'rounded-lg border border-zinc-200' }} bg-white">
        <table class="sp-keep min-w-full text-sm">
            <thead class="bg-white">
                <tr class="text-xs text-zinc-500 text-left bg-white">
                    <th class="px-3 py-2 font-medium !bg-transparent !text-zinc-500">Produit</th>
                    <th class="px-3 py-2 font-medium text-right whitespace-nowrap !bg-transparent !text-zinc-500">Qté commandée</th>
                    <th class="px-3 py-2 font-medium text-center whitespace-nowrap !bg-transparent !text-zinc-500">Unité</th>
                    <th class="px-3 py-2 font-medium text-right whitespace-nowrap !bg-transparent !text-zinc-500">Qté chargée</th>
                    <th class="px-3 py-2 font-medium text-center whitespace-nowrap !bg-transparent !text-zinc-500">Statut</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-100">
                @forelse ($bc->lignes as $l)
                    @php $st = $l->statut(); @endphp
                    <tr>
                        <td class="px-3 py-2 font-medium text-zinc-900">{{ $l->designation }}@if ($l->detail)<span class="block text-xs font-normal text-zinc-500">{{ $l->detail }}</span>@endif</td>
                        <td class="px-3 py-2 text-right whitespace-nowrap tabular-nums">{{ \App\Support\Fmt::qty($l->quantite_commandee) }}</td>
                        <td class="px-3 py-2 text-center whitespace-nowrap text-zinc-600">{{ \App\Support\Units::short($l->unite) ?: '—' }}</td>
                        <td class="px-3 py-2 text-right whitespace-nowrap tabular-nums font-semibold">{{ \App\Support\Fmt::qty($l->quantite_chargee) }}</td>
                        <td class="px-3 py-2 text-center whitespace-nowrap">
                            <span class="px-2 py-0.5 rounded-md text-xs font-bold {{ $lineBadge[$st] }}">{{ $lineLabel[$st] }}</span>
                            <span class="block mt-0.5 text-xs text-zinc-500 tabular-nums">{{ \App\Support\Fmt::qty($l->quantite_chargee) }} / {{ \App\Support\Fmt::qty($l->quantite_commandee) }}</span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-3 py-4 text-center text-zinc-400">Aucune ligne.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @unless ($linesOnly)
    @if ($bc->notes)
        <p class="text-zinc-600"><span class="font-medium text-zinc-500">Notes :</span> {{ $bc->notes }}</p>
    @endif

    <div>
        <a href="{{ route('bons-de-chargement.show', $bc->id) }}" wire:navigate class="inline-flex items-center gap-1 h-8 px-3 rounded-md bg-[#ffcc00] text-zinc-900 text-xs font-bold hover:bg-[#ffd633]">Charger</a>
    </div>
@endunless
</div>
