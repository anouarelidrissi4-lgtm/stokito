<div class="py-6 px-4 sm:px-6 lg:px-8"
     x-data="{ sel: [], url: @js(route('devis.pdf-selection')),
        toggle(id) { this.sel = this.sel.includes(id) ? this.sel.filter(x => x !== id) : [...this.sel, id] },
        all(ids, on) { this.sel = on ? [...new Set([...this.sel, ...ids])] : this.sel.filter(x => !ids.includes(x)) } }">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Devis Clients</h1>
        <a href="{{ route('devis.create') }}" wire:navigate class="bg-[#16a34a] text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-[#15803d]">+ Ajouter un devis</a>
    </div>


    <x-list-totals :totals="$totals" />

    <div class="bg-white shadow rounded-lg overflow-hidden">
        <x-list-toolbar :print-url="$printUrl" placeholder="N° de devis, client, code client…" />
        <x-today-hint :start="$dateStart" :end="$dateEnd" today="Devis d’aujourd’hui" every="Tous les devis, toutes dates." see-all="Voir tous les devis" />
        {{-- selected quotes -> one PDF, one per page (2026-11-27) --}}
        <div x-show="sel.length" x-cloak class="flex flex-wrap items-center gap-3 px-4 py-3 bg-[#ffcc00]/20 border-b border-amber-300">
            <span class="text-sm font-semibold text-zinc-900" x-text="sel.length + (sel.length > 1 ? ' devis sélectionnés' : ' devis sélectionné')"></span>
            <a :href="url + '?ids=' + sel.join(',')" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 h-9 px-4 rounded-lg bg-zinc-900 text-white text-sm font-semibold hover:bg-zinc-700">
                <x-sp-icon name="printer" class="w-4 h-4" /> Imprimer la sélection
            </a>
            <button type="button" @click="sel = []" class="text-sm text-zinc-600 underline">Tout désélectionner</button>
        </div>
        <div class="hidden md:block overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="ps-6 pe-2 py-3 w-8"><input type="checkbox" class="h-4 w-4 rounded border-gray-300 text-zinc-900 focus:ring-zinc-900" title="Tout sélectionner" aria-label="Tout sélectionner"
                        :checked="@js($devisList->pluck('id')->values()).length && @js($devisList->pluck('id')->values()).every(i => sel.includes(i))"
                        @change="all(@js($devisList->pluck('id')->values()), $event.target.checked)"></th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Numéro</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Client</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Total TTC</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Statut</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse ($devisList as $devis)
                    <tr wire:key="devis-{{ $devis->id }}" :class="sel.includes({{ $devis->id }}) ? 'bg-[#ffcc00]/10' : ''">
                        <td class="ps-6 pe-2 py-4"><input type="checkbox" class="h-4 w-4 rounded border-gray-300 text-zinc-900 focus:ring-zinc-900" aria-label="Sélectionner {{ $devis->numero }}" :checked="sel.includes({{ $devis->id }})" @change="toggle({{ $devis->id }})"></td>
                        <td class="px-6 py-4 text-sm font-medium text-gray-900 whitespace-nowrap">{{ $devis->numero }}</td>
                        <td class="px-6 py-4 text-sm text-gray-700">{{ \App\Support\SalesLists::clientLabel($devis->client) }}@if ($devis->client?->code)<span class="block text-xs text-gray-400">{{ $devis->client->code }}</span>@endif</td>
                        <td class="px-6 py-4 text-sm text-gray-500 whitespace-nowrap">{{ $devis->date->format('d/m/Y') }}</td>
                        <td class="px-6 py-4 text-sm text-right text-gray-900 whitespace-nowrap">{{ \App\Support\Fmt::money($devis->total_ttc) }}</td>
                        <td class="px-6 py-4 text-sm">
                            <span @class([
                                'px-2 py-1 rounded-full text-xs font-semibold',
                                'bg-gray-100 text-gray-600' => $devis->status === 'draft',
                                'bg-blue-100 text-blue-700' => $devis->status === 'sent',
                                'bg-green-100 text-green-700' => $devis->status === 'accepted',
                                'bg-red-100 text-red-700' => $devis->status === 'rejected',
                            ])>{{ \App\Support\Fmt::status($devis->status) }}</span>
                            @if ($devis->isExpired())<span class="ms-1 px-2 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">Expiré</span>@endif
                        </td>
                        <td class="px-6 py-4 text-right text-sm whitespace-nowrap"><div class="inline-flex items-center gap-2"><button type="button" wire:click="toggleDetails({{ $devis->id }})" title="Voir les détails" @class(['inline-flex items-center justify-center w-8 h-8 rounded-md border hover:bg-[#ffcc00] hover:border-[#ffcc00] hover:text-zinc-900', 'border-zinc-300 bg-white text-zinc-700' => ! in_array($devis->id, $openDetails), 'border-[#ffcc00] bg-[#ffcc00] text-zinc-900' => in_array($devis->id, $openDetails)])><x-sp-icon name="eye" class="w-4 h-4" /><span class="sr-only">Voir les détails</span></button><a href="{{ route('devis.pdf', $devis->id) }}" target="_blank" title="Ouvrir le PDF" class="inline-flex items-center gap-1 bg-[#d92d20] text-white px-2 py-1 rounded-md text-xs font-bold hover:bg-[#b42318]"><svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h1.5a1.5 1.5 0 0 1 0 3H8v-3zm0 3v2M13 13v5h1a2 2 0 0 0 2-2v-1a2 2 0 0 0-2-2h-1z" stroke-width="1.4"/></svg>PDF</a>@include('livewire.devis._actions')</div></td>
                    </tr>
                @if (isset($details[$devis->id]))
                    <tr wire:key="devis-d-{{ $devis->id }}"><td colspan="7" class="p-0 bg-zinc-50 border-b border-zinc-200"><x-doc-details :doc="$details[$devis->id]" edit-route="devis.edit" /></td></tr>
                @endif
                @empty
                    <tr><td colspan="7" class="px-6 py-8 text-center text-sm text-gray-400">Aucun devis.</td></tr>
                @endforelse
            </tbody>
        </table>
        </div>

        {{-- phone: one card per document (2026-11-26) --}}
        <div class="md:hidden divide-y divide-gray-100">
            @forelse ($devisList as $devis)
                <div class="p-4" wire:key="devis-m-{{ $devis->id }}">
                    <div class="flex items-start justify-between gap-3">
                        <label class="min-w-0 flex items-center gap-3"><input type="checkbox" class="h-4 w-4 rounded border-gray-300 text-zinc-900 focus:ring-zinc-900" :checked="sel.includes({{ $devis->id }})" @change="toggle({{ $devis->id }})"><span class="font-semibold text-gray-900">{{ $devis->numero }}</span></label>
                        <div class="text-end shrink-0"><div class="font-bold text-gray-900 tabular-nums">{{ \App\Support\Fmt::money($devis->total_ttc) }}</div><div class="mt-1"><span @class([
                                'px-2 py-1 rounded-full text-xs font-semibold',
                                'bg-gray-100 text-gray-600' => $devis->status === 'draft',
                                'bg-blue-100 text-blue-700' => $devis->status === 'sent',
                                'bg-green-100 text-green-700' => $devis->status === 'accepted',
                                'bg-red-100 text-red-700' => $devis->status === 'rejected',
                            ])>{{ \App\Support\Fmt::status($devis->status) }}</span></div></div>
                    </div>
                    <div class="mt-1 text-sm text-gray-600">{{ \App\Support\SalesLists::clientLabel($devis->client) }}@if ($devis->client?->code)<span class="block text-xs text-gray-400">{{ $devis->client->code }}</span>@endif<span class="text-xs text-gray-400">{{ $devis->date->format('d/m/Y') }}</span></div>
                    <div class="mt-3 flex items-center justify-end gap-2"><button type="button" wire:click="toggleDetails({{ $devis->id }})" title="Voir les détails" @class(['inline-flex items-center justify-center w-8 h-8 rounded-md border hover:bg-[#ffcc00] hover:border-[#ffcc00] hover:text-zinc-900', 'border-zinc-300 bg-white text-zinc-700' => ! in_array($devis->id, $openDetails), 'border-[#ffcc00] bg-[#ffcc00] text-zinc-900' => in_array($devis->id, $openDetails)])><x-sp-icon name="eye" class="w-4 h-4" /><span class="sr-only">Voir les détails</span></button><a href="{{ route('devis.pdf', $devis->id) }}" target="_blank" title="Ouvrir le PDF" class="inline-flex items-center gap-1 bg-[#d92d20] text-white px-2 py-1 rounded-md text-xs font-bold hover:bg-[#b42318]"><svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h1.5a1.5 1.5 0 0 1 0 3H8v-3zm0 3v2M13 13v5h1a2 2 0 0 0 2-2v-1a2 2 0 0 0-2-2h-1z" stroke-width="1.4"/></svg>PDF</a>@include('livewire.devis._actions')</div>
                    @if (isset($details[$devis->id]))<div class="mt-3 border-t border-zinc-200 pt-3"><x-doc-details :doc="$details[$devis->id]" edit-route="devis.edit" /></div>@endif
                </div>
            @empty
                <div class="px-6 py-8 text-center text-sm text-gray-400">Aucun résultat.</div>
            @endforelse
        </div>

        <div class="p-4">{{ $devisList->links() }}</div>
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
</div>
