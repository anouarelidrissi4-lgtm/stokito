@php $chargement = \App\Support\Chargement::enabled(); @endphp
<div class="py-6 px-4 sm:px-6"
     x-data="{ sel: [], msg: '', url: @js(route('bon-livraisons.pdf-selection')), slipUrl: @js(route('bons-de-chargement.pdf-selection')),
        toggle(id) { this.sel = this.sel.includes(id) ? this.sel.filter(x => x !== id) : [...this.sel, id] },
        all(ids, on) { this.sel = on ? [...new Set([...this.sel, ...ids])] : this.sel.filter(x => !ids.includes(x)) },
        row(id) { return this.$root.querySelector('input[data-bl=&quot;' + id + '&quot;]') },
        shown() { return this.sel.filter(i => this.row(i)) },
        print(extra) { const ids = this.shown(); if (! ids.length) { this.msg = 'Cochez au moins une ligne.'; return } this.msg = ''; window.open(this.url + '?' + extra + 'ids=' + ids.join(','), '_blank') },
        invoice() { const ids = this.shown(); if (ids.length !== 1) { this.msg = 'Cochez un seul bon : une facture se fait à partir d’un bon de livraison.'; return } const to = this.row(ids[0]).dataset.invoice; if (! to) { this.msg = 'Ce bon a déjà sa facture.'; return } window.location = to },
        load() { const ids = this.shown().map(i => this.row(i).dataset.slip).filter(Boolean); if (! ids.length) { this.msg = 'Cochez des bons qui ont un bon de chargement.'; return } this.msg = ''; window.open(this.slipUrl + '?ids=' + ids.join(','), '_blank') } }">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4 pb-3 border-b border-zinc-200">
        <h1 class="text-2xl font-bold text-gray-900">Bons de livraison</h1>
        <a href="{{ $printUrl }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 h-10 px-4 rounded-md border border-zinc-300 bg-white text-sm font-semibold text-zinc-800 hover:border-zinc-900"><x-sp-icon name="printer" class="w-4 h-4" /> Imprimer</a>
    </div>

    <x-doc-filters number-label="Num BL" :client-options="$clientOptions" :product-options="$productOptions" />

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4" data-sp="doc-cards">
        @php $deux = array_values($totals); @endphp
        <div class="rounded-lg border border-zinc-200 bg-white px-5 py-4 shadow-sm">
            <p class="text-sm text-zinc-600">Nombre BL</p>
            <p class="mt-1 text-2xl font-bold tabular-nums text-zinc-900">{{ $deux[0] ?? 0 }}</p>
        </div>
        <div class="rounded-lg border border-zinc-200 bg-white px-5 py-4 shadow-sm">
            <p class="text-sm text-zinc-600">Total des BL</p>
            <p class="mt-1 text-2xl font-bold tabular-nums text-[#d92d20]">{{ $deux[1] ?? 0 }}</p>
        </div>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-2 mb-3" data-sp="bulk-bar">
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" x-on:click="print('')" class="sp-dl inline-flex items-center gap-1.5 h-9 px-3 rounded-md text-sm font-semibold bg-[#ffcc00] text-zinc-900 hover:bg-[#ffd633]"><x-sp-icon name="printer" class="w-4 h-4" /> Bons livraison</button>
            <button type="button" x-on:click="print('sans_prix=1&amp;')" class="sp-dl inline-flex items-center gap-1.5 h-9 px-3 rounded-md text-sm font-semibold border border-[#d4a900] bg-white text-zinc-900 hover:bg-[#fff3c4]"><x-sp-icon name="printer" class="w-4 h-4" /> BL sans prix</button>
            @if (auth()->user()->hasPermission('bl_facturer'))
            <button type="button" x-on:click="invoice()" class="inline-flex items-center gap-1.5 h-9 px-3 rounded-md text-sm font-semibold border border-zinc-800 bg-white text-zinc-900 hover:bg-zinc-100"><x-sp-icon name="doc" class="w-4 h-4" /> Générer facture</button>
            @endif
            @if ($chargement)
            <button type="button" x-on:click="load()" class="sp-dl inline-flex items-center gap-1.5 h-9 px-3 rounded-md text-sm font-semibold bg-zinc-900 text-white hover:bg-zinc-700"><x-sp-icon name="printer" class="w-4 h-4" /> Bons chargement</button>
            @endif
            <span x-show="msg" x-cloak x-text="msg" class="text-sm font-semibold text-red-600"></span>
        </div>
        <a href="{{ route('bon-livraisons.create') }}" wire:navigate class="inline-flex items-center h-10 px-4 rounded-md bg-[#16a34a] text-white text-sm font-semibold hover:bg-[#15803d]">+ Nouveau bon de livraison</a>
    </div>

    <div class="bg-white shadow rounded-lg overflow-hidden">
        <div class="hidden md:block overflow-x-auto">
        <table class="sp-model min-w-full text-[13px]">
            <thead>
                <tr>
                    <th class="ps-4 pe-1 py-3 w-8"><input type="checkbox" class="h-4 w-4 rounded border-gray-300 text-zinc-900 focus:ring-zinc-900" title="Tout sélectionner" aria-label="Tout sélectionner"
                        :checked="@js($bonLivraisons->pluck('id')->values()).length && @js($bonLivraisons->pluck('id')->values()).every(i => sel.includes(i))"
                        @change="all(@js($bonLivraisons->pluck('id')->values()), $event.target.checked)"></th>
                    <th class="px-3 py-3 text-start text-[13px] font-bold">Date</th>
                    <th class="px-3 py-3 text-start text-[13px] font-bold">Clients</th>
                    <th class="px-3 py-3 text-start text-[13px] font-bold">N°</th>
                    <th class="px-3 py-3 text-start text-[13px] font-bold">Tarif</th>
                    <th class="px-3 py-3 text-end text-[13px] font-bold">Total (TTC)</th>
                    <th class="px-3 py-3 text-end text-[13px] font-bold">Réduction</th>
                    <th class="px-3 py-3 text-end text-[13px] font-bold">Réglé</th>
                    <th class="px-3 py-3 text-end text-[13px] font-bold">Reste à payer</th>
                    @if ($chargement)<th class="px-3 py-3 text-center text-[13px] font-bold">Chargement</th>@endif
                    <th class="px-3 py-3 text-center text-[13px] font-bold">Facture</th>
                    <th class="px-3 py-3 text-end text-[13px] font-bold">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @forelse ($bonLivraisons as $bl)
                    @php $sit = $bl->situationPaiement(); $lines = $chargement ? $bl->chargementAuto?->lignes : null; @endphp
                    <tr wire:key="bl-{{ $bl->id }}" x-on:click="if (! $event.target.closest('a,button,input,label')) $wire.toggleDetails({{ $bl->id }})" class="cursor-pointer {{ in_array($bl->id, $openDetails) ? 'bg-[#fff8d6]' : 'hover:bg-amber-50/60' }}">
                        <td class="ps-4 pe-1 py-3" x-on:click.stop><input type="checkbox" class="h-4 w-4 rounded border-gray-300 text-zinc-900 focus:ring-zinc-900" aria-label="Sélectionner {{ $bl->numero }}" data-bl="{{ $bl->id }}" data-slip="{{ $chargement ? $bl->chargementAuto?->id : '' }}" data-invoice="{{ ! $bl->facture && auth()->user()->hasPermission('bl_facturer') ? route('factures.create', ['blId' => $bl->id]) : '' }}" :checked="sel.includes({{ $bl->id }})" @change="toggle({{ $bl->id }})"></td>
                        <x-doc-head :doc="$bl" />
                        <td class="px-3 py-3 whitespace-nowrap text-gray-900">{{ $bl->numero }}@if ($bl->status === 'draft')<span class="block text-[11px] font-semibold text-amber-700">Brouillon</span>@endif</td>
                        <td class="px-3 py-3"><span class="rounded-md px-2 py-0.5 text-xs font-bold whitespace-nowrap bg-[#fff3c4] text-zinc-900">{{ $bl->tarif_gros ? 'Gros' : 'Normal' }}</span></td>
                        <td class="px-3 py-3 text-end tabular-nums whitespace-nowrap font-bold text-gray-900">{{ \App\Support\Fmt::money($bl->total) }}</td>
                        @php $remise = (float) $bl->montantRemise(); @endphp
                        <td class="px-3 py-3 text-end tabular-nums whitespace-nowrap text-gray-500">{{ $remise > 0.009 ? \App\Support\Fmt::money($remise) : '—' }}</td>
                        <td class="px-3 py-3 text-end tabular-nums whitespace-nowrap font-bold text-green-700">{{ \App\Support\Fmt::money($sit['paye']) }}</td>
                        <td class="px-3 py-3 text-end tabular-nums whitespace-nowrap font-bold {{ $sit['reste'] > 0.009 ? 'text-red-600' : 'text-gray-400' }}">{{ \App\Support\Fmt::money($sit['reste']) }}</td>
                        @if ($chargement)<td class="px-3 py-3 text-center">@if ($lines && $lines->isNotEmpty())<x-load-badge bas :done="(float) $lines->sum('quantite_chargee')" :total="(float) $lines->sum('quantite_commandee')" :href="auth()->user()->hasPermission('bons_chargement') ? route('bons-de-chargement.show', $bl->chargementAuto->id) : null" />@else<span class="text-gray-400">—</span>@endif</td>@endif
                        <td class="px-3 py-3 text-center">@if ($bl->facture)<a href="{{ route('factures.edit', $bl->facture->id) }}" wire:navigate class="rounded-md bg-green-100 px-2 py-0.5 text-xs font-bold text-green-700 whitespace-nowrap">{{ $bl->facture->numero }}</a>@else<span class="rounded-md px-2 py-0.5 text-xs font-bold whitespace-nowrap bg-zinc-600 text-white">Non facturé</span>@endif</td>
                        <td class="px-3 py-3 text-end whitespace-nowrap" x-on:click.stop>@include('livewire.bon-livraisons._actions')</td>
                    </tr>
                @if (isset($details[$bl->id]))
                    <tr wire:key="bl-d-{{ $bl->id }}"><td colspan="{{ $chargement ? 12 : 11 }}" class="p-0 border-b border-zinc-200"><x-doc-lines :doc="$details[$bl->id]" :charges="$lines ? $lines->pluck('quantite_chargee')->values()->all() : null" /></td></tr>
                @endif
                @empty
                    <tr><td colspan="{{ $chargement ? 12 : 11 }}" class="px-6 py-8 text-center text-sm text-gray-400">Aucun bon de livraison.</td></tr>
                @endforelse
            </tbody>
        </table>
        </div>

        {{-- phone: one card per document (2026-11-26) --}}
        <div class="md:hidden divide-y divide-gray-100">
            @forelse ($bonLivraisons as $bl)
                <div class="p-4" wire:key="bl-m-{{ $bl->id }}">
                    <div class="flex items-start justify-between gap-3">
                        <label class="min-w-0 flex items-center gap-3"><input type="checkbox" class="h-4 w-4 rounded border-gray-300 text-zinc-900 focus:ring-zinc-900" :checked="sel.includes({{ $bl->id }})" @change="toggle({{ $bl->id }})"><span class="font-semibold text-gray-900">{{ $bl->numero }}</span></label>
                        <div class="text-end shrink-0"><div class="font-bold text-gray-900 tabular-nums">{{ \App\Support\Fmt::money($bl->total) }}</div>@include('livewire.bon-livraisons._reste')<div class="mt-1"><span @class([
                                'px-2 py-1 rounded-full text-xs font-semibold',
                                'bg-gray-100 text-gray-600' => $bl->status === 'draft',
                                'bg-green-100 text-green-700' => $bl->status === 'delivered',
                            ])>{{ \App\Support\Fmt::status($bl->status) }}</span></div></div>
                    </div>
                    <div class="mt-1 text-sm text-gray-600">{{ \App\Support\SalesLists::clientLabel($bl->client) }}@if ($bl->client?->code)<span class="block text-xs text-gray-400">{{ $bl->client->code }}</span>@endif<span class="text-xs text-gray-400">{{ $bl->date->format('d/m/Y') }}</span></div>
                    <div class="mt-3 flex items-center justify-end gap-2"><button type="button" wire:click="toggleDetails({{ $bl->id }})" title="Voir les détails" @class(['inline-flex items-center justify-center w-8 h-8 rounded-md border hover:bg-[#ffcc00] hover:border-[#ffcc00] hover:text-zinc-900', 'border-zinc-300 bg-white text-zinc-700' => ! in_array($bl->id, $openDetails), 'border-[#ffcc00] bg-[#ffcc00] text-zinc-900' => in_array($bl->id, $openDetails)])><x-sp-icon name="eye" class="w-4 h-4" /><span class="sr-only">Voir les détails</span></button><a href="{{ route('bon-livraisons.pdf', $bl->id) }}" target="_blank" title="Ouvrir le PDF" class="inline-flex items-center gap-1 bg-[#d92d20] text-white px-2 py-1 rounded-md text-xs font-bold hover:bg-[#b42318]"><svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h1.5a1.5 1.5 0 0 1 0 3H8v-3zm0 3v2M13 13v5h1a2 2 0 0 0 2-2v-1a2 2 0 0 0-2-2h-1z" stroke-width="1.4"/></svg>PDF</a><a href="{{ route('bon-livraisons.pdf', [$bl->id, 'sans_prix' => 1]) }}" target="_blank" title="BL sans prix (quantités seulement)" class="inline-flex items-center gap-1 border border-gray-300 bg-white text-gray-800 px-2 py-1 rounded-md text-xs font-bold hover:border-zinc-900"><x-sp-icon name="printer" class="w-3.5 h-3.5" />Sans prix</a>@include('livewire.bon-livraisons._actions')</div>
                    @if (isset($details[$bl->id]))<div class="mt-3 border-t border-zinc-200 pt-3"><x-doc-details :doc="$details[$bl->id]" edit-route="bon-livraisons.edit" /></div>@endif
                </div>
            @empty
                <div class="px-6 py-8 text-center text-sm text-gray-400">Aucun résultat.</div>
            @endforelse
        </div>

        <x-scroll-more :list="$bonLivraisons" />
    </div>

    <div class="mt-3 rounded-lg overflow-hidden bg-white shadow">
        <x-today-hint :start="$dateStart" :end="$dateEnd" today="Bons d’aujourd’hui" every="Tous les bons, toutes dates." see-all="Voir tous les bons" />
    </div>
</div>
