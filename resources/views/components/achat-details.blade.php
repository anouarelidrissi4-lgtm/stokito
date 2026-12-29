{{-- Details of a purchase order / purchase invoice, opened under its row by the eye button (2026-11-29). Same idea as x-doc-details. --}}
@props(['doc', 'editRoute', 'kind' => 'cf'])
@php
    $isFa = $kind === 'fa';
    $ttc = (float) ($isFa ? $doc->total_ttc : $doc->total);
    $ht = $doc->total_ht !== null ? (float) $doc->total_ht : null;
    $tva = $ht !== null ? round($ttc - $ht, 2) : null;
    $sansTva = (bool) ($doc->sans_tva ?? false);
    $f = $doc->fournisseur;
    $statut = $isFa ? (\App\Models\FactureAchat::STATUTS[$doc->status] ?? $doc->status) : \App\Support\Fmt::status($doc->status);
    $ref = $isFa ? $doc->numero_fournisseur : $doc->reference_fournisseur;
    $extra = array_filter([
        'Date' => $doc->date?->format('d/m/Y'),
        'Échéance' => $isFa ? $doc->due_date?->format('d/m/Y') : null,
        'N° facture fournisseur' => $ref,
        'Facture d’achat' => ! $isFa ? ($doc->factureAchat?->numero) : null,
        'BL / bon(s) de commande' => $isFa ? $doc->commandes->pluck('numero')->join(', ') : null,
    ]);
@endphp
<div class="p-4 sm:p-5 text-sm text-zinc-800 space-y-4">
    <div class="flex flex-wrap gap-x-10 gap-y-3">
        <div class="min-w-[12rem]">
            <div class="text-xs font-medium text-zinc-500">Fournisseur</div>
            <div class="font-semibold text-zinc-900">{{ $f?->name ?? '—' }}</div>
            @if ($f?->phone || $f?->ice)<div class="text-xs text-zinc-500">{{ implode(' · ', array_filter([$f->phone, $f->ice])) }}</div>@endif
            @if ($f?->address)<div class="text-xs text-zinc-500">{{ $f->address }}</div>@endif
        </div>
        @foreach ($extra as $label => $val)
            <div><div class="text-xs font-medium text-zinc-500">{{ $label }}</div><div class="font-medium">{{ $val }}</div></div>
        @endforeach
        <div><div class="text-xs font-medium text-zinc-500">Statut</div><div class="font-medium">{{ $statut }}</div></div>
    </div>

    <div class="overflow-x-auto rounded-lg border border-zinc-200 bg-white">
        <table class="min-w-full text-sm">
            <thead>
                <tr class="text-xs text-zinc-500 text-left">
                    <th class="px-3 py-2 font-medium">Produit</th>
                    <th class="px-3 py-2 font-medium text-right whitespace-nowrap">Qté</th>
                    <th class="hidden sm:table-cell px-3 py-2 font-medium text-right whitespace-nowrap">{{ $sansTva ? 'Prix d’achat' : 'Prix d’achat HT' }}</th>
                    <th class="px-3 py-2 font-medium text-right whitespace-nowrap">{{ $sansTva ? 'Total' : 'Total HT' }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-100">
                @forelse ($doc->items as $it)
                    <tr>
                        <td class="px-3 py-2">
                            <span class="font-medium text-zinc-900">{{ $it->product?->name ?? '—' }}</span>
                            @if ($it->product?->reference)<span class="block text-xs text-zinc-400">{{ $it->product->reference }}</span>@endif
                        </td>
                        <td class="px-3 py-2 text-right whitespace-nowrap tabular-nums">{{ \App\Support\Units::qtyText($it, $it->product?->unit) }}@if ($pt = \App\Support\Units::poidsText($it->quantity, $it->poids ?? null))<span class="block text-[11px] text-zinc-500">{{ $pt }}</span>@endif</td>
                        <td class="hidden sm:table-cell px-3 py-2 text-right whitespace-nowrap tabular-nums">{{ \App\Support\Fmt::money($it->unit_price) }}</td>
                        <td class="px-3 py-2 text-right whitespace-nowrap tabular-nums font-medium">{{ \App\Support\Fmt::money($it->total) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-3 py-4 text-center text-zinc-400">Aucune ligne.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="flex flex-wrap items-end justify-between gap-3">
        <div class="flex flex-wrap gap-2">
            <a href="{{ route($editRoute, $doc->id) }}" wire:navigate class="inline-flex items-center gap-1 h-8 px-3 rounded-md bg-[#ffcc00] text-zinc-900 text-xs font-bold hover:bg-[#ffd633]"><x-sp-icon name="pencil" class="w-3.5 h-3.5" />Modifier</a>
        </div>
        <dl class="text-sm space-y-0.5 min-w-[14rem]">
            @if ($ht !== null)
                @unless ($sansTva)
                <div class="flex justify-between gap-6"><dt class="text-zinc-500">Total HT</dt><dd class="tabular-nums">{{ \App\Support\Fmt::money($ht) }}</dd></div>
                <div class="flex justify-between gap-6"><dt class="text-zinc-500">TVA</dt><dd class="tabular-nums">{{ \App\Support\Fmt::money($tva) }}</dd></div>
                @endunless
            @endif
            <div class="flex justify-between gap-6 font-bold text-zinc-900"><dt>{{ $sansTva ? 'Total' : 'Total TTC' }}</dt><dd class="tabular-nums">{{ \App\Support\Fmt::money($ttc) }}</dd></div>
            @if ($isFa)
                <div class="flex justify-between gap-6"><dt class="text-zinc-500">Déjà payé</dt><dd class="tabular-nums">{{ \App\Support\Fmt::money($doc->montant_paye) }}</dd></div>
                <div class="flex justify-between gap-6 font-semibold {{ $doc->resteAPayer() > 0 ? 'text-red-600' : 'text-zinc-500' }}"><dt>Reste à payer</dt><dd class="tabular-nums">{{ \App\Support\Fmt::money($doc->resteAPayer()) }}</dd></div>
            @endif
        </dl>
    </div>
</div>
