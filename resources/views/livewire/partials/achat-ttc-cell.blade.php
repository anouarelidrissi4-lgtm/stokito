{{-- « Prix U. TTC » of a supplier line (2026-12-29): typed or worked out from the HT price, with the VAT inside it --}}
@php
    $taux = $this->tauxAchat();
    $ht = (float) ($item['unit_price'] ?? 0);
    $ttc = round($ht * (1 + $taux / 100), 2);
@endphp
<td class="px-1.5 py-2" data-label="Prix U. TTC">
    <input wire:key="ttc-{{ $index }}-{{ $ht }}-{{ $taux }}" type="number" step="0.01" min="0" inputmode="decimal" value="{{ number_format($ttc, 2, '.', '') }}" @change="$wire.setPrixAchatTtc({{ $index }}, $event.target.value)" aria-label="Prix unitaire TTC" class="w-full md:w-24 md:ml-auto md:block md:px-2 rounded-md border-gray-300 text-sm text-right">
    @if ($ttc > 0)
        <p class="mt-1 md:w-24 md:ml-auto text-right text-[11px] leading-4 text-gray-500">TVA : <b class="tabular-nums whitespace-nowrap">{{ \App\Support\Fmt::money($ttc - $ht) }}</b></p>
    @endif
</td>
