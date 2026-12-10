{{-- The lines under an opened row, laid out like the owner's model: Article, Qté, Prix, Réduction, Total, Chargement (2026-12-08) --}}
@props(['doc', 'charges' => null])
@php
    $money = fn ($v) => \App\Support\Fmt::money($v);
    $q = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, ',', ' '), '0'), ',');
@endphp
<div class="bg-white px-3 sm:px-5 py-1 overflow-x-auto" data-sp="doc-details">
    <table class="sp-keep min-w-full text-[13px] text-zinc-800">
        <thead class="bg-white">
            <tr class="border-b border-zinc-200 text-zinc-500 bg-white">
                <th class="py-2.5 pe-3 text-start font-medium !bg-transparent !text-zinc-500">Article</th>
                <th class="px-3 py-2.5 text-end font-medium !bg-transparent !text-zinc-500">Qté</th>
                <th class="px-3 py-2.5 text-end font-medium !bg-transparent !text-zinc-500">Prix</th>
                <th class="px-3 py-2.5 text-center font-medium !bg-transparent !text-zinc-500">Réduction</th>
                <th class="px-3 py-2.5 text-end font-medium !bg-transparent !text-zinc-500">Total</th>
                @if ($charges !== null)<th class="px-3 py-2.5 text-center font-medium !bg-transparent !text-zinc-500">Chargement</th>@endif
            </tr>
        </thead>
        <tbody class="divide-y divide-zinc-100">
            @forelse ($doc->items as $it)
                @php
                    $discount = method_exists($it, 'remiseLabel') ? trim(str_replace('remise ', '', (string) $it->remiseLabel())) : '';
                    $total = (float) $it->total ?: round((float) $it->quantity * (float) $it->unit_price - (method_exists($it, 'remiseMontant') ? (float) $it->remiseMontant() : 0), 2);
                @endphp
                <tr>
                    <td class="py-3 pe-3">{{ $it->product?->name ?? $it->designation ?? '—' }}</td>
                    <td class="px-3 py-3 text-end whitespace-nowrap tabular-nums">{{ \App\Support\Units::qtyText($it, $it->product?->unit) }}</td>
                    <td class="px-3 py-3 text-end whitespace-nowrap tabular-nums">{{ $money($it->unit_price) }}</td>
                    <td class="px-3 py-3 text-center whitespace-nowrap text-zinc-500">{{ $discount !== '' ? $discount : '—' }}</td>
                    <td class="px-3 py-3 text-end whitespace-nowrap tabular-nums font-semibold">{{ $money($total) }}</td>
                    @if ($charges !== null)
                        <td class="px-3 py-2 text-center"><x-load-badge :done="(float) ($charges[$loop->index] ?? 0)" :total="(float) $it->quantity" :unit="$it->product?->unit" /></td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="6" class="py-4 text-center text-zinc-400">Aucune ligne.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
