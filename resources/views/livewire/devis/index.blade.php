<div class="py-6 px-4 sm:px-6"
     x-data="{ sel: [], msg: '', url: @js(route('devis.pdf-selection')),
        toggle(id) { this.sel = this.sel.includes(id) ? this.sel.filter(x => x !== id) : [...this.sel, id] },
        all(ids, on) { this.sel = on ? [...new Set([...this.sel, ...ids])] : this.sel.filter(x => !ids.includes(x)) } }">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4 pb-3 border-b border-zinc-200">
        <h1 class="text-2xl font-bold text-gray-900">Devis</h1>
        <a href="{{ $printUrl }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 h-10 px-4 rounded-md border border-zinc-300 bg-white text-sm font-semibold text-zinc-800 hover:border-zinc-900"><x-sp-icon name="printer" class="w-4 h-4" /> Imprimer</a>
    </div>

    <x-doc-filters number-label="Num devis" :client-options="$clientOptions" :product-options="$productOptions" />

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4" data-sp="doc-cards">
        @php $deux = array_values($totals); @endphp
        <div class="rounded-lg border border-zinc-200 bg-white px-5 py-4 shadow-sm">
            <p class="text-sm text-zinc-600">Nombre devis</p>
            <p class="mt-1 text-2xl font-bold tabular-nums text-zinc-900">{{ $deux[0] ?? 0 }}</p>
        </div>
        <div class="rounded-lg border border-zinc-200 bg-white px-5 py-4 shadow-sm">
            <p class="text-sm text-zinc-600">Total des devis</p>
            <p class="mt-1 text-2xl font-bold tabular-nums text-[#d92d20]">{{ $deux[1] ?? 0 }}</p>
        </div>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-2 mb-3" data-sp="bulk-bar">
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" x-on:click="if (! sel.length) { msg = 'Cochez au moins une ligne.'; return } msg = ''; window.open(url + '?ids=' + sel.join(','), '_blank')" class="sp-dl inline-flex items-center gap-1.5 h-9 px-3 rounded-md text-sm font-semibold bg-[#ffcc00] text-zinc-900 hover:bg-[#ffd633]"><x-sp-icon name="printer" class="w-4 h-4" /> Devis</button>
            @if (auth()->user()->hasPermission('devis_valider'))
            <button type="button" x-on:click="if (sel.length !== 1) { msg = 'Cochez un seul devis.'; return } msg = ''; $wire.convertToFacture(sel[0])" class="inline-flex items-center gap-1.5 h-9 px-3 rounded-md text-sm font-semibold border border-zinc-800 bg-white text-zinc-900 hover:bg-zinc-100"><x-sp-icon name="doc" class="w-4 h-4" /> Générer facture</button>
            <button type="button" x-on:click="if (sel.length !== 1) { msg = 'Cochez un seul devis.'; return } msg = ''; $wire.convertToBonLivraison(sel[0])"  class="inline-flex items-center gap-1.5 h-9 px-3 rounded-md text-sm font-semibold bg-zinc-900 text-white hover:bg-zinc-700"><x-sp-icon name="truck" class="w-4 h-4" /> Générer BL</button>
            @endif
            <span x-show="msg" x-cloak x-text="msg" class="text-sm font-semibold text-red-600"></span>
        </div>
        <a href="{{ route('devis.create') }}" wire:navigate class="inline-flex items-center h-10 px-4 rounded-md bg-[#16a34a] text-white text-sm font-semibold hover:bg-[#15803d]">+ Nouveau devis</a>
    </div>

    <div class="bg-white shadow rounded-lg overflow-hidden">
        <div class="hidden md:block overflow-x-auto">
        <table class="sp-model min-w-full text-[13px]">
            <thead>
                <tr>
                    <th class="ps-4 pe-1 py-3 w-8"><input type="checkbox" class="h-4 w-4 rounded border-gray-300 text-zinc-900 focus:ring-zinc-900" title="Tout sélectionner" aria-label="Tout sélectionner"
                        :checked="@js($devisList->pluck('id')->values()).length && @js($devisList->pluck('id')->values()).every(i => sel.includes(i))"
                        @change="all(@js($devisList->pluck('id')->values()), $event.target.checked)"></th>
                    <th class="px-3 py-3 text-start text-[13px] font-bold">Date</th>
                    <th class="px-3 py-3 text-start text-[13px] font-bold">Clients</th>
                    <th class="px-3 py-3 text-start text-[13px] font-bold">N°</th>
                    <th class="px-3 py-3 text-start text-[13px] font-bold">Tarif</th>
                    <th class="px-3 py-3 text-end text-[13px] font-bold">Total (TTC)</th>
                    <th class="px-3 py-3 text-end text-[13px] font-bold">Réduction</th>
                    <th class="px-3 py-3 text-center text-[13px] font-bold">Statut</th>
                    <th class="px-3 py-3 text-center text-[13px] font-bold">BL</th>
                    <th class="px-3 py-3 text-center text-[13px] font-bold">Facture</th>
                    <th class="px-3 py-3 text-end text-[13px] font-bold">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @forelse ($devisList as $devis)
                    @php $bonDuDevis = $devis->bonLivraisons()->orderByDesc('id')->first(); $factureDuDevis = $devis->facturesDefinitives()->orderByDesc('id')->first(); @endphp
                    <tr wire:key="devis-{{ $devis->id }}" class="{{ $loop->even ? 'bg-[#fffbeb]' : 'bg-[#ffe680]' }}">
                        <td class="ps-4 pe-1 py-3" x-on:click.stop><input type="checkbox" class="h-4 w-4 rounded border-gray-300 text-zinc-900 focus:ring-zinc-900" aria-label="Sélectionner {{ $devis->numero }}" :checked="sel.includes({{ $devis->id }})" @change="toggle({{ $devis->id }})"></td>
                        <x-doc-head :doc="$devis" />
                        <td class="px-3 py-3 whitespace-nowrap text-gray-900">{{ $devis->numero }}</td>
                        <td class="px-3 py-3"><span class="rounded-md px-2 py-0.5 text-xs font-bold whitespace-nowrap bg-[#fff3c4] text-zinc-900">{{ $devis->tarif_gros ? 'Gros' : 'Normal' }}</span></td>
                        <td class="px-3 py-3 text-end tabular-nums whitespace-nowrap font-bold text-gray-900">{{ \App\Support\Fmt::money($devis->total_ttc) }}</td>
                        @php $remise = (float) $devis->montantRemise(); @endphp
                        <td class="px-3 py-3 text-end tabular-nums whitespace-nowrap text-gray-500">{{ $remise > 0.009 ? \App\Support\Fmt::money($remise) : '—' }}</td>
                        <td class="px-3 py-3 text-center"><span class="relative inline-block"><span @class(['rounded-md px-2 py-0.5 text-xs font-bold whitespace-nowrap', 'bg-gray-100 text-gray-600' => $devis->status === 'draft', 'bg-blue-100 text-blue-700' => $devis->status === 'sent', 'bg-green-100 text-green-700' => $devis->status === 'accepted', 'bg-red-100 text-red-700' => $devis->status === 'rejected'])>{{ \App\Support\Fmt::status($devis->status) }}</span>@if ($bonDuDevis || $factureDuDevis)<span class="absolute inset-x-0 top-full text-[11px] font-bold text-emerald-700" data-sp="devis-transfere">Transféré</span>@elseif ($devis->isExpired())<span class="absolute inset-x-0 top-full text-[11px] font-bold text-amber-700">Expiré</span>@endif</span></td>
                        <td class="px-3 py-3 text-center">@if ($bonDuDevis)<a href="{{ route('bon-livraisons.edit', $bonDuDevis->id) }}" wire:navigate class="rounded-md bg-green-100 px-2 py-0.5 text-xs font-bold text-green-700 whitespace-nowrap">{{ $bonDuDevis->numero }}</a>@else<span class="rounded-md px-2 py-0.5 text-xs font-bold whitespace-nowrap bg-zinc-200 text-zinc-700">Pas de BL</span>@endif</td>
                        <td class="px-3 py-3 text-center">@if ($factureDuDevis)<a href="{{ route('factures.edit', $factureDuDevis->id) }}" wire:navigate class="rounded-md bg-green-100 px-2 py-0.5 text-xs font-bold text-green-700 whitespace-nowrap">{{ $factureDuDevis->numero }}</a>@else<span class="rounded-md px-2 py-0.5 text-xs font-bold whitespace-nowrap bg-zinc-600 text-white">Non facturé</span>@endif</td>
                        <td class="px-3 py-3 text-end whitespace-nowrap" x-on:click.stop>@include('livewire.devis._actions')</td>
                    </tr>
                                    <tr wire:key="devis-d-{{ $devis->id }}"><td colspan="11" class="p-0 border-b border-zinc-200"><x-doc-lines :doc="$devis" /></td></tr>
                @empty
                    <tr><td colspan="11" class="px-6 py-8 text-center text-sm text-gray-400">Aucun devis.</td></tr>
                @endforelse
            </tbody>
        </table>
        </div>

        {{-- phone: one card per document (2026-11-26) --}}
        <div class="md:hidden divide-y divide-gray-100">
            @forelse ($devisList as $devis)
                <div class="p-4" wire:key="devis-m-{{ $devis->id }}">
                    <div class="flex items-start justify-between gap-3 -mx-4 -mt-4 mb-3 px-4 pt-4 pb-3 bg-[#ffe680]">
                        <label class="min-w-0 flex items-center gap-3"><input type="checkbox" class="h-4 w-4 rounded border-gray-300 text-zinc-900 focus:ring-zinc-900" :checked="sel.includes({{ $devis->id }})" @change="toggle({{ $devis->id }})"><span class="font-semibold text-gray-900">{{ $devis->numero }}</span></label>
                        <div class="text-end shrink-0"><div class="font-bold text-gray-900 tabular-nums">{{ \App\Support\Fmt::money($devis->total_ttc) }}</div><div class="mt-1"><span @class([
                                'px-2 py-1 rounded-full text-xs font-semibold',
                                'bg-gray-100 text-gray-600' => $devis->status === 'draft',
                                'bg-blue-100 text-blue-700' => $devis->status === 'sent',
                                'bg-green-100 text-green-700' => $devis->status === 'accepted',
                                'bg-red-100 text-red-700' => $devis->status === 'rejected',
                            ])>{{ \App\Support\Fmt::status($devis->status) }}</span>@if ($devis->bonLivraisons()->exists() || $devis->facturesDefinitives()->exists())<span class="ms-1 px-2 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">Transféré</span>@endif</div></div>
                    </div>
                    <div class="mt-1 text-sm text-gray-600">{{ \App\Support\SalesLists::clientLabel($devis->client) }}@if ($devis->client?->code)<span class="block text-xs text-gray-400">{{ $devis->client->code }}</span>@endif<span class="text-xs text-gray-400">{{ $devis->date->format('d/m/Y') }}</span>@if ($par = \App\Support\Createurs::nom($devis))<span class="block text-xs text-gray-500">par {{ $par }}</span>@endif</div>
                    <div class="mt-3 flex items-center justify-end gap-2"><button type="button" wire:click="toggleDetails({{ $devis->id }})" title="Voir les détails" @class(['inline-flex items-center justify-center w-8 h-8 rounded-md border hover:bg-[#ffcc00] hover:border-[#ffcc00] hover:text-zinc-900', 'border-zinc-300 bg-white text-zinc-700' => ! in_array($devis->id, $openDetails), 'border-[#ffcc00] bg-[#ffcc00] text-zinc-900' => in_array($devis->id, $openDetails)])><x-sp-icon name="eye" class="w-4 h-4" /><span class="sr-only">Voir les détails</span></button><a href="{{ route('devis.pdf', $devis->id) }}" target="_blank" title="Ouvrir le PDF" class="inline-flex items-center gap-1 bg-[#d92d20] text-white px-2 py-1 rounded-md text-xs font-bold hover:bg-[#b42318]"><svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h1.5a1.5 1.5 0 0 1 0 3H8v-3zm0 3v2M13 13v5h1a2 2 0 0 0 2-2v-1a2 2 0 0 0-2-2h-1z" stroke-width="1.4"/></svg>PDF</a>@include('livewire.devis._actions')</div>
                    @if (isset($details[$devis->id]))<div class="mt-3 border-t border-zinc-200 pt-3"><x-doc-details :doc="$details[$devis->id]" edit-route="devis.edit" /></div>@endif
                </div>
            @empty
                <div class="px-6 py-8 text-center text-sm text-gray-400">Aucun résultat.</div>
            @endforelse
        </div>

        <x-scroll-more :list="$devisList" />
    </div>
    @include('livewire.partials.send-document-modal')

    @if ($acompteDevis)
        <div class="fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4" x-data="{ bd: false }" @mousedown="bd = $event.target === $el" @click.self="if (bd) $wire.set('acompteDevisId', null); bd = false">
            <div class="bg-white rounded-lg shadow-xl p-6 w-full max-w-md">
                <h2 class="text-lg font-semibold text-gray-900">Facture d’acompte</h2>
                <p class="mt-1 text-sm text-gray-500">Devis {{ $acompteDevis->numero }} · {{ \App\Support\Fmt::money($acompteDevis->total_ttc) }} · maximum {{ \App\Support\Fmt::money($acompteDisponible) }}</p>

                <label class="block text-sm font-medium text-gray-700 mb-1 mt-4">Acompte demandé</label>
                <div class="flex gap-2">
                    <input wire:model="acompteValeur" type="text" inputmode="decimal" class="flex-1 rounded-md border-gray-300 text-sm">
                    <select wire:model="acompteMode" class="rounded-md border-gray-300 text-sm">
                        <option value="percent">%</option>
                        <option value="montant">Montant TTC</option>
                    </select>
                </div>
                @error('acompteValeur') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                <p class="mt-3 text-xs text-gray-500">La facture reçoit un numéro dans la suite de vos factures. Elle sera déduite automatiquement de la facture finale.</p>

                <div class="flex justify-end gap-2 mt-5">
                    <button type="button" wire:click="$set('acompteDevisId', null)" class="px-4 py-2 text-sm text-gray-600">Annuler</button>
                    <button type="button" wire:click="creerAcompte" wire:loading.attr="disabled" class="bg-indigo-600 text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-indigo-700">Créer la facture</button>
                </div>
            </div>
        </div>
    @endif

    <div class="mt-3 rounded-lg overflow-hidden bg-white shadow">
        <x-today-hint :start="$dateStart" :end="$dateEnd" today="Devis d’aujourd’hui" every="Tous les devis, toutes dates." see-all="Voir tous les devis" />
    </div>
</div>
