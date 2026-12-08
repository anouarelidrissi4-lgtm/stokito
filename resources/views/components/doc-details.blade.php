{{-- Details of a delivery note / quote / invoice, opened under its row by the eye button (2026-11-28). --}}
@props(['doc', 'editRoute', 'compact' => false, 'charges' => null])
@php
    $ttc = $doc->total_ttc ?? $doc->total ?? 0;
    $ht = $doc->total_ht ?? null;
    $tva = $ht !== null ? round((float) $ttc - (float) $ht, 2) : null;
    $client = $doc->client;
    $sansTva = (bool) ($doc->sans_tva ?? false);
    $extra = array_filter([
        'Date' => $doc->date?->format('d/m/Y'),
        'Échéance' => isset($doc->due_date) ? $doc->due_date?->format('d/m/Y') : null,
        'Valable jusqu’au' => isset($doc->valid_until) ? $doc->valid_until?->format('d/m/Y') : null,
    ]);
@endphp
<div class="p-4 sm:p-5 text-sm text-zinc-800 space-y-4" data-sp="doc-details">
    @unless ($compact)
    <div class="flex flex-wrap gap-x-10 gap-y-3">
        <div class="min-w-[12rem]">
            <div class="text-xs font-medium text-zinc-500">Client</div>
            <div class="font-semibold text-zinc-900">{{ \App\Support\SalesLists::clientLabel($client) }}</div>
            @if ($client?->code || $client?->phone)<div class="text-xs text-zinc-500">{{ implode(' · ', array_filter([$client->code, $client->phone])) }}</div>@endif
            @if ($client?->address)<div class="text-xs text-zinc-500">{{ $client->address }}</div>@endif
        </div>
        @foreach ($extra as $label => $val)
            <div><div class="text-xs font-medium text-zinc-500">{{ $label }}</div><div class="font-medium">{{ $val }}</div></div>
        @endforeach
        <div><div class="text-xs font-medium text-zinc-500">Statut</div><div class="font-medium">{{ \App\Support\Fmt::status($doc->status) }}</div></div>
        @if (! empty($doc->objet))
            <div class="min-w-[10rem]"><div class="text-xs font-medium text-zinc-500">Objet</div><div class="font-medium">{{ $doc->objet }}</div></div>
        @endif
    </div>

    @endunless

    <div class="overflow-x-auto rounded-lg border border-zinc-200 bg-white">
        <table class="min-w-full text-sm">
            <thead>
                <tr class="text-xs text-zinc-500 text-left">
                    <th class="px-3 py-2 font-medium">Désignation</th>
                    <th class="px-3 py-2 font-medium text-right">Qté</th>
                    <th class="px-3 py-2 font-medium text-right">{{ $sansTva ? 'PU' : 'PU HT' }}</th>
                    <th class="px-3 py-2 font-medium text-right">Remise</th>
                    @unless ($sansTva)<th class="px-3 py-2 font-medium text-right">TVA</th>@endunless
                    <th class="px-3 py-2 font-medium text-right">{{ $sansTva ? 'Total' : 'Total HT' }}</th>
                    @if ($charges !== null)<th class="px-3 py-2 font-medium text-right">Chargement</th>@endif
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-100">
                @forelse ($doc->items as $it)
                    <tr>
                        <td class="px-3 py-2">
                            <span class="font-medium text-zinc-900">{{ $it->product?->name ?? $it->designation ?? '—' }}</span>
                            @if ($it->product?->reference)<span class="block text-xs text-zinc-400">{{ $it->product->reference }}</span>@endif
                        </td>
                        <td class="px-3 py-2 text-right whitespace-nowrap tabular-nums">{{ rtrim(rtrim(number_format((float) $it->quantity, 3, ',', ' '), '0'), ',') }} {{ $it->product?->unit }}</td>
                        <td class="px-3 py-2 text-right whitespace-nowrap tabular-nums">{{ \App\Support\Fmt::money($it->unit_price) }}</td>
                        <td class="px-3 py-2 text-right whitespace-nowrap text-zinc-500">{{ method_exists($it, 'remiseLabel') ? (str_replace('remise ', '', (string) $it->remiseLabel()) ?: '—') : '—' }}</td>
                        @unless ($sansTva)<td class="px-3 py-2 text-right whitespace-nowrap text-zinc-500">{{ \App\Support\DocTotals::label($it->tva_rate ?? $doc->tva_rate ?? 0) }} %</td>@endunless
                        <td class="px-3 py-2 text-right whitespace-nowrap tabular-nums font-medium">{{ \App\Support\Fmt::money((float) $it->total ?: round((float) $it->quantity * (float) $it->unit_price - (method_exists($it, 'remiseMontant') ? (float) $it->remiseMontant() : 0), 2)) }}</td>
                        @if ($charges !== null)<td class="px-3 py-2 text-right whitespace-nowrap"><x-load-badge :done="(float) ($charges[$loop->index] ?? 0)" :total="(float) $it->quantity" :unit="$it->product?->unit" /></td>@endif
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-3 py-4 text-center text-zinc-400">Aucune ligne.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="flex flex-wrap items-end justify-between gap-3">
        <div class="flex flex-wrap gap-2">
            <a href="{{ route($editRoute, $doc->id) }}" wire:navigate class="inline-flex items-center gap-1 h-8 px-3 rounded-md bg-[#ffcc00] text-zinc-900 text-xs font-bold hover:bg-[#ffd633]"><x-sp-icon name="pencil" class="w-3.5 h-3.5" />Modifier</a>
        </div>
        <dl class="text-sm space-y-0.5 min-w-[14rem]">
            @if ($ht !== null && ! $sansTva)
                <div class="flex justify-between gap-6"><dt class="text-zinc-500">Total HT</dt><dd class="tabular-nums">{{ \App\Support\Fmt::money($ht) }}</dd></div>
                <div class="flex justify-between gap-6"><dt class="text-zinc-500">TVA</dt><dd class="tabular-nums">{{ \App\Support\Fmt::money($tva) }}</dd></div>
            @endif
            <div class="flex justify-between gap-6 font-bold text-zinc-900"><dt>{{ $sansTva ? 'Total' : 'Total TTC' }}</dt><dd class="tabular-nums">{{ \App\Support\Fmt::money($ttc) }}</dd></div>
            @if (isset($doc->montant_paye))
                <div class="flex justify-between gap-6"><dt class="text-zinc-500">Déjà payé</dt><dd class="tabular-nums">{{ \App\Support\Fmt::money($doc->montant_paye) }}</dd></div>
            @endif
        </dl>
    </div>
</div>
