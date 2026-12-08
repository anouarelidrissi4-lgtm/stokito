<div class="py-6 px-4 sm:px-6">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4 pb-3 border-b border-zinc-200">
        <h1 class="text-2xl font-bold text-gray-900">Factures</h1>
        <a href="{{ $printUrl }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 h-10 px-4 rounded-md border border-zinc-300 bg-white text-sm font-semibold text-zinc-800 hover:border-zinc-900"><x-sp-icon name="printer" class="w-4 h-4" /> Imprimer</a>
    </div>

    <x-doc-filters number-label="Num facture" :client-options="$clientOptions" :product-options="$productOptions" />

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4" data-sp="doc-cards">
        @php $deux = array_values($totals); @endphp
        <div class="rounded-lg border border-zinc-200 bg-white px-5 py-4 shadow-sm">
            <p class="text-sm text-zinc-600">Nombre factures</p>
            <p class="mt-1 text-2xl font-bold tabular-nums text-zinc-900">{{ $deux[0] ?? 0 }}</p>
        </div>
        <div class="rounded-lg border border-zinc-200 bg-white px-5 py-4 shadow-sm">
            <p class="text-sm text-zinc-600">Total des factures</p>
            <p class="mt-1 text-2xl font-bold tabular-nums text-[#d92d20]">{{ $deux[1] ?? 0 }}</p>
        </div>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-2 mb-3" data-sp="bulk-bar">
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ $selected ? route('factures.pdf-selection', ['ids' => implode(',', $selected)]) : '#' }}" x-data="{ vide: false }" @if ($selected) target="_blank" rel="noopener" @else x-on:click.prevent="vide = true" @endif class="sp-dl inline-flex items-center gap-1.5 h-9 px-3 rounded-md text-sm font-semibold bg-[#ffcc00] text-zinc-900 hover:bg-[#ffd633]"><x-sp-icon name="printer" class="w-4 h-4" /> Factures<span x-show="vide && {{ $selected ? 'false' : 'true' }}" x-cloak class="font-normal">: cochez une ligne</span></a>
            @if (auth()->user()->hasPermission('factures_supprimer') && count($selected) > 0)
            <button type="button" wire:click="deleteSelected" wire:confirm="Supprimer les {{ count($selected) }} facture(s) sélectionnée(s) ?" class="inline-flex items-center gap-1.5 h-9 px-3 rounded-md text-sm font-semibold bg-[#d92d20] text-white hover:bg-[#b42318]"><x-sp-icon name="trash" class="w-4 h-4" /> Supprimer la sélection ({{ count($selected) }})</button>
            @endif
        </div>
        <a href="{{ route('factures.create') }}" wire:navigate class="inline-flex items-center h-10 px-4 rounded-md bg-[#16a34a] text-white text-sm font-semibold hover:bg-[#15803d]">+ Nouvelle facture</a>
    </div>

    <div class="bg-white shadow rounded-lg overflow-hidden">
        <div class="hidden md:block overflow-x-auto">
        <table class="sp-model min-w-full text-[13px]">
            <thead>
                <tr>
                    <th class="ps-4 pe-1 py-3 w-8"><input type="checkbox" wire:model.live="selectAll" aria-label="Tout sélectionner" class="h-4 w-4 rounded border-gray-300"></th>
                    <th class="px-3 py-3 text-start text-[13px] font-bold">Date</th>
                    <th class="px-3 py-3 text-start text-[13px] font-bold">Clients</th>
                    <th class="px-3 py-3 text-start text-[13px] font-bold">N°</th>
                    <th class="px-3 py-3 text-start text-[13px] font-bold">Tarif</th>
                    <th class="px-3 py-3 text-end text-[13px] font-bold">Total (TTC)</th>
                    <th class="px-3 py-3 text-end text-[13px] font-bold">Réduction</th>
                    <th class="px-3 py-3 text-end text-[13px] font-bold">Réglé</th>
                    <th class="px-3 py-3 text-end text-[13px] font-bold">Reste à payer</th>
                    <th class="px-3 py-3 text-center text-[13px] font-bold">Statut</th>
                    <th class="px-3 py-3 text-center text-[13px] font-bold">BL</th>
                    <th class="px-3 py-3 text-end text-[13px] font-bold">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @forelse ($factures as $facture)
                    @php $reste = (float) $facture->resteAPayer(); @endphp
                    <tr wire:key="fac-{{ $facture->id }}" x-on:click="if (! $event.target.closest('a,button,input,label')) $wire.toggleDetails({{ $facture->id }})" class="cursor-pointer {{ in_array($facture->id, $openDetails) ? 'bg-[#fff8d6]' : 'hover:bg-amber-50/60' }}">
                        <td class="ps-4 pe-1 py-3" x-on:click.stop><input type="checkbox" wire:model.live="selected" value="{{ $facture->id }}" aria-label="Sélectionner {{ $facture->numero }}" class="h-4 w-4 rounded border-gray-300"></td>
                        <x-doc-head :doc="$facture" />
                        <td class="px-3 py-3 whitespace-nowrap text-gray-900">{{ $facture->numero }}@if ($facture->remplacement)<span class="block text-[11px] text-gray-400">Refaite : {{ $facture->remplacement->numero }}</span>@endif</td>
                        <td class="px-3 py-3"><span class="rounded-md px-2 py-0.5 text-xs font-bold whitespace-nowrap bg-[#fff3c4] text-zinc-900">{{ $facture->tarif_gros ? 'Gros' : 'Normal' }}</span></td>
                        <td class="px-3 py-3 text-end tabular-nums whitespace-nowrap font-bold text-gray-900">{{ \App\Support\Fmt::money($facture->total_ttc) }}</td>
                        @php $remise = (float) $facture->montantRemise(); @endphp
                        <td class="px-3 py-3 text-end tabular-nums whitespace-nowrap text-gray-500">{{ $remise > 0.009 ? \App\Support\Fmt::money($remise) : '—' }}</td>
                        <td class="px-3 py-3 text-end tabular-nums whitespace-nowrap font-bold text-green-700">{{ \App\Support\Fmt::money($facture->montant_paye) }}</td>
                        <td class="px-3 py-3 text-end tabular-nums whitespace-nowrap font-bold {{ $reste > 0.009 ? 'text-red-600' : 'text-gray-400' }}">{{ \App\Support\Fmt::money($reste) }}</td>
                        <td class="px-3 py-3 text-center"><span @class(['rounded-md px-2 py-0.5 text-xs font-bold whitespace-nowrap', 'bg-gray-100 text-gray-600' => $facture->status === 'brouillon', 'bg-blue-100 text-blue-700' => $facture->status === 'envoyee', 'bg-amber-100 text-amber-700' => $facture->status === 'partiellement_payee', 'bg-green-100 text-green-700' => $facture->status === 'payee', 'bg-red-100 text-red-700' => $facture->status === 'en_retard'])>{{ $facture->status === 'partiellement_payee' ? 'Partielle' : \App\Support\Fmt::status($facture->status) }}</span></td>
                        <td class="px-3 py-3 text-center">@if ($facture->bonLivraison)<a href="{{ route('bon-livraisons.edit', $facture->bonLivraison->id) }}" wire:navigate class="rounded-md bg-green-100 px-2 py-0.5 text-xs font-bold text-green-700 whitespace-nowrap">{{ $facture->bonLivraison->numero }}</a>@else<span class="text-gray-400">—</span>@endif</td>
                        <td class="px-3 py-3 text-end whitespace-nowrap" x-on:click.stop>@include('livewire.factures._actions')</td>
                    </tr>
                @if (isset($details[$facture->id]))
                    <tr wire:key="fac-d-{{ $facture->id }}"><td colspan="12" class="p-0 border-b border-zinc-200"><x-doc-lines :doc="$details[$facture->id]" /></td></tr>
                @endif
                @empty
                    <tr><td colspan="12" class="px-6 py-8 text-center text-sm text-gray-400">Aucune facture trouvée.</td></tr>
                @endforelse
            </tbody>
        </table>
        </div>

        {{-- phone: one card per document (2026-11-26) --}}
        <div class="md:hidden divide-y divide-gray-100">
            @forelse ($factures as $facture)
                <div class="p-4" wire:key="fac-m-{{ $facture->id }}">
                    <div class="flex items-start justify-between gap-3">
                        <label class="min-w-0 flex items-center gap-3"><input type="checkbox" wire:model.live="selected" value="{{ $facture->id }}" class="h-4 w-4 rounded border-gray-300 text-zinc-900 focus:ring-zinc-900"><span class="font-semibold text-gray-900">{{ $facture->numero }}</span></label>
                        <div class="text-end shrink-0"><div class="font-bold text-gray-900 tabular-nums">{{ \App\Support\Fmt::money($facture->total_ttc) }}</div>@if ($facture->resteAPayer() > 0)<div class="text-xs font-semibold text-red-600">Reste {{ \App\Support\Fmt::money($facture->resteAPayer()) }}</div>@endif<div class="mt-1"><span @class([
                                'px-2 py-1 rounded-full text-xs font-semibold',
                                'bg-gray-100 text-gray-600' => $facture->status === 'brouillon',
                                'bg-blue-100 text-blue-700' => $facture->status === 'envoyee',
                                'bg-amber-100 text-amber-700' => $facture->status === 'partiellement_payee',
                                'bg-green-100 text-green-700' => $facture->status === 'payee',
                                'bg-red-100 text-red-700' => $facture->status === 'en_retard',
                            ])>{{ \App\Support\Fmt::status($facture->status) }}</span></div></div>
                    </div>
                    <div class="mt-1 text-sm text-gray-600">{{ \App\Support\SalesLists::clientLabel($facture->client) }}@if ($facture->client?->code)<span class="block text-xs text-gray-400">{{ $facture->client->code }}</span>@endif<span class="text-xs text-gray-400">{{ $facture->date->format('d/m/Y') }}@if ($facture->bonLivraison) · {{ $facture->bonLivraison->numero }}@endif</span></div>
                    <div class="mt-3 flex items-center justify-end gap-2"><button type="button" wire:click="toggleDetails({{ $facture->id }})" title="Voir les détails" @class(['inline-flex items-center justify-center w-8 h-8 rounded-md border hover:bg-[#ffcc00] hover:border-[#ffcc00] hover:text-zinc-900', 'border-zinc-300 bg-white text-zinc-700' => ! in_array($facture->id, $openDetails), 'border-[#ffcc00] bg-[#ffcc00] text-zinc-900' => in_array($facture->id, $openDetails)])><x-sp-icon name="eye" class="w-4 h-4" /><span class="sr-only">Voir les détails</span></button><a href="{{ route('factures.pdf', $facture->id) }}" target="_blank" title="Ouvrir le PDF" class="inline-flex items-center gap-1 bg-[#d92d20] text-white px-2 py-1 rounded-md text-xs font-bold hover:bg-[#b42318]"><svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h1.5a1.5 1.5 0 0 1 0 3H8v-3zm0 3v2M13 13v5h1a2 2 0 0 0 2-2v-1a2 2 0 0 0-2-2h-1z" stroke-width="1.4"/></svg>PDF</a>@include('livewire.factures._actions')</div>
                    @if (isset($details[$facture->id]))<div class="mt-3 border-t border-zinc-200 pt-3"><x-doc-details :doc="$details[$facture->id]" edit-route="factures.edit" /></div>@endif
                </div>
            @empty
                <div class="px-6 py-8 text-center text-sm text-gray-400">Aucun résultat.</div>
            @endforelse
        </div>

        <x-scroll-more :list="$factures" />
    </div>
    @include('livewire.partials.send-document-modal')

    <div class="mt-3 rounded-lg overflow-hidden bg-white shadow">
        <x-today-hint :start="$dateStart" :end="$dateEnd" today="Factures d’aujourd’hui" every="Toutes les factures, toutes dates." see-all="Voir toutes les factures" />
    </div>
</div>
