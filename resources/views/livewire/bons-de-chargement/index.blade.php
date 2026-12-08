{{-- Bons de chargement (2026-11-27): one per delivery note, created automatically; select and print --}}
@php
    $badge = ['preparation' => 'bg-gray-100 text-gray-600', 'partiel' => 'bg-[#ffcc00]/30 text-zinc-900', 'charge' => 'bg-green-100 text-green-700', 'livre' => 'bg-zinc-900 text-white'];
    $labels = \App\Models\BonDeChargement::STATUTS;
    $cb = 'h-4 w-4 rounded border-gray-300 text-zinc-900 focus:ring-zinc-900';
    $ids = $chargements->pluck('id')->values();
    $pdfBtn = 'inline-flex items-center gap-1 bg-[#d92d20] text-white px-2 py-1 rounded-md text-xs font-bold hover:bg-[#b42318]';
@endphp
<div class="py-6 px-4 sm:px-6 lg:px-8"
     x-data="{ sel: [], url: @js(route('bons-de-chargement.pdf-selection')),
        toggle(id) { this.sel = this.sel.includes(id) ? this.sel.filter(x => x !== id) : [...this.sel, id] },
        all(ids, on) { this.sel = on ? [...new Set([...this.sel, ...ids])] : this.sel.filter(x => !ids.includes(x)) } }">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Bons de chargement</h1>
            <p class="mt-1 text-sm text-gray-500">Un bon de chargement est créé automatiquement avec chaque bon de livraison. Vous pouvez aussi en créer un pour plusieurs BL (un camion).</p>
        </div>
        <button type="button" wire:click="create" data-sp="bc-add" class="inline-flex items-center gap-1.5 h-10 px-4 rounded-lg bg-[#16a34a] text-white text-sm font-semibold hover:bg-[#15803d]">
            <x-sp-icon name="plus" class="w-4 h-4" /> Ajouter un bon de chargement
        </button>
    </div>


    <div class="bg-white shadow rounded-lg overflow-hidden">
        <div class="sp-band p-4 border-b border-gray-200">
            <x-search-input type="search" placeholder="N° de chargement, N° de BL, client, code client…" class="w-full md:max-w-md rounded-md border-gray-300 text-sm" />
        </div>
        <div x-show="sel.length" x-cloak class="flex flex-wrap items-center gap-3 px-4 py-3 bg-[#ffcc00]/20 border-b border-amber-300">
            <span class="text-sm font-semibold text-zinc-900" x-text="sel.length + (sel.length > 1 ? ' bons de chargement sélectionnés' : ' bon de chargement sélectionné')"></span>
            <a :href="url + '?ids=' + sel.join(',')" target="_blank" rel="noopener" class="sp-dl inline-flex items-center gap-1.5 h-9 px-4 rounded-lg bg-zinc-900 text-white text-sm font-semibold hover:bg-zinc-700">
                <x-sp-icon name="printer" class="w-4 h-4" /> Imprimer la sélection
            </a>
            <button type="button" @click="if (confirm('Supprimer ' + sel.length + ' bon(s) de chargement ? C’est définitif.')) { $wire.deleteSelection(sel); sel = [] }" class="inline-flex items-center gap-1.5 h-9 px-4 rounded-lg bg-[#d92d20] text-white text-sm font-semibold hover:bg-[#b42318]">
                <x-sp-icon name="trash" class="w-4 h-4" /> Supprimer la sélection
            </button>
            <button type="button" @click="sel = []" class="text-sm text-zinc-600 underline">Tout désélectionner</button>
        </div>

        <div class="hidden md:block overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="ps-4 pe-1 xl:ps-6 xl:pe-2 py-3 w-8"><input type="checkbox" class="{{ $cb }}" aria-label="Tout sélectionner"
                            :checked="@js($ids).length && @js($ids).every(i => sel.includes(i))" @change="all(@js($ids), $event.target.checked)"></th>
                        <th class="px-2 xl:px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">N°</th>
                        <th class="px-2 xl:px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">BL</th>
                        <th class="px-2 xl:px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">Client</th>
                        <th class="px-2 xl:px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                        <th class="px-2 xl:px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">Chauffeur · immat.<span class="2xl:hidden"> · com.</span></th>
                        <th class="hidden 2xl:table-cell px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">Commercial</th>
                        <th class="px-2 xl:px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">Chargement</th>
                        <th class="px-2 xl:px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">Statut</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse ($chargements as $bc)
                        @php
                            $bl = $bc->bonLivraison ?? $bc->bonLivraisons->first();
                            $tot = $bc->lignes->count(); $done = $bc->lignes->filter(fn ($l) => $l->statut() === 'charge')->count();
                        @endphp
                        <tr wire:key="bc-{{ $bc->id }}" :class="sel.includes({{ $bc->id }}) ? 'bg-[#ffcc00]/10' : ''">
                            <td class="ps-4 pe-1 xl:ps-6 xl:pe-2 py-4"><input type="checkbox" class="{{ $cb }}" aria-label="Sélectionner {{ $bc->numero }}" :checked="sel.includes({{ $bc->id }})" @change="toggle({{ $bc->id }})"></td>
                            <td class="px-2 xl:px-2 xl:px-3 py-4 text-sm font-semibold text-gray-900 whitespace-nowrap"><a href="{{ route('bons-de-chargement.show', $bc->id) }}" wire:navigate class="hover:underline">{{ $bc->numero }}</a></td>
                            <td class="px-2 xl:px-2 xl:px-3 py-4 text-sm text-gray-600 whitespace-nowrap">{{ $bl?->numero ?? '—' }}@if ($bc->bonLivraisons->count() > 1)<span class="text-xs text-gray-400"> +{{ $bc->bonLivraisons->count() - 1 }}</span>@endif</td>
                            <td class="px-2 xl:px-2 xl:px-3 py-4 text-sm text-gray-700">{{ $bl?->client ? \App\Support\SalesLists::clientLabel($bl->client) : '—' }}</td>
                            <td class="px-2 xl:px-2 xl:px-3 py-4 text-sm text-gray-500 whitespace-nowrap">{{ $bc->date?->format('d/m/Y') }}</td>
                            <td class="px-2 xl:px-2 xl:px-3 py-4 text-sm text-gray-700">{{ $bc->chauffeur ?: '—' }}@if ($bc->vehicule)<span class="block text-xs font-mono text-gray-500 whitespace-nowrap">{{ $bc->vehicule }}</span>@endif @if ($bc->commercial)<span class="2xl:hidden block text-xs text-gray-500">Com. : {{ $bc->commercial }}</span>@endif</td>
                            <td class="hidden 2xl:table-cell px-2 xl:px-3 py-4 text-sm text-gray-700">{{ $bc->commercial ?: '—' }}</td>
                            <td class="px-2 xl:px-2 xl:px-3 py-4 text-sm text-gray-600 whitespace-nowrap">
                                <span class="relative inline-block">{{ $done }} / {{ $tot }} ligne{{ $tot > 1 ? 's' : '' }}
                                <span class="absolute start-0 top-full mt-0.5 block h-1.5 w-20 rounded-full bg-gray-200"><span class="block h-1.5 rounded-full bg-[#ffcc00]" style="width: {{ $tot ? round($done / $tot * 100) : 0 }}%"></span></span></span>
                            </td>
                            <td class="px-2 xl:px-2 xl:px-3 py-4 text-sm"><span class="whitespace-nowrap px-2 py-1 rounded-full text-xs font-semibold {{ $badge[$bc->status] ?? 'bg-gray-100 text-gray-600' }}">{{ $labels[$bc->status] ?? $bc->status }}</span></td>
                            <td class="px-2 xl:px-2 xl:px-3 py-4 text-right text-sm whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <button type="button" wire:click="delete({{ $bc->id }})" wire:confirm="Supprimer {{ $bc->numero }} ?{{ $bc->bon_livraison_id ? ' Il ne sera pas recréé pour ce bon de livraison.' : '' }}" class="p-1 rounded text-red-600 hover:text-red-700" title="Supprimer"><x-sp-icon name="trash" class="w-4 h-4" /></button>
                                    <button type="button" wire:click="toggleDetails({{ $bc->id }})" title="Voir les détails" @class(['inline-flex items-center justify-center w-8 h-8 rounded-md border hover:bg-[#ffcc00] hover:border-[#ffcc00] hover:text-zinc-900', 'border-zinc-300 bg-white text-zinc-700' => ! in_array($bc->id, $openDetails), 'border-[#ffcc00] bg-[#ffcc00] text-zinc-900' => in_array($bc->id, $openDetails)])><x-sp-icon name="eye" class="w-4 h-4" /><span class="sr-only">Voir les détails</span></button>
                                    <a href="{{ route('bons-de-chargement.pdf', $bc->id) }}" target="_blank" class="{{ $pdfBtn }}"><x-sp-icon name="printer" class="w-3.5 h-3.5" />PDF</a>
                                    <a href="{{ route('bons-de-chargement.show', $bc->id) }}" wire:navigate class="inline-flex items-center gap-1 border border-gray-300 bg-white px-2 py-1 rounded-md text-xs font-bold text-gray-800 hover:border-zinc-900">Charger</a>
                                </div>
                            </td>
                        </tr>
                    @if (isset($details[$bc->id]))
                        <tr wire:key="bc-d-{{ $bc->id }}"><td colspan="10" class="p-0 bg-zinc-50 border-b border-zinc-200"><x-chargement-details :bc="$details[$bc->id]" /></td></tr>
                    @endif
                    @empty
                        <tr><td colspan="10" class="px-6 py-8 text-center text-sm text-gray-400">Aucun bon de chargement.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- phone --}}
        <div class="md:hidden divide-y divide-gray-100">
            @forelse ($chargements as $bc)
                @php $bl = $bc->bonLivraison ?? $bc->bonLivraisons->first(); $tot = $bc->lignes->count(); $done = $bc->lignes->filter(fn ($l) => $l->statut() === 'charge')->count(); @endphp
                <div class="p-4" wire:key="bc-m-{{ $bc->id }}">
                    <div class="flex items-start justify-between gap-3">
                        <label class="flex items-center gap-3"><input type="checkbox" class="{{ $cb }}" :checked="sel.includes({{ $bc->id }})" @change="toggle({{ $bc->id }})"><span class="font-semibold text-gray-900">{{ $bc->numero }}</span></label>
                        <span class="px-2 py-1 rounded-full text-xs font-semibold {{ $badge[$bc->status] ?? 'bg-gray-100 text-gray-600' }}">{{ $labels[$bc->status] ?? $bc->status }}</span>
                    </div>
                    <div class="mt-1 text-sm text-gray-600">{{ $bl?->numero }} · {{ $bl?->client ? \App\Support\SalesLists::clientLabel($bl->client) : '' }} <span class="text-xs text-gray-400">{{ $bc->date?->format('d/m/Y') }} · {{ $done }}/{{ $tot }} chargée(s)</span>
                        @if ($bc->chauffeur || $bc->vehicule || $bc->commercial)<span class="block text-xs text-gray-500">{{ implode(' · ', array_filter([$bc->chauffeur, $bc->vehicule, $bc->commercial ? 'Commercial : '.$bc->commercial : null])) }}</span>@endif</div>
                    <div class="mt-3 flex justify-end gap-2">
                        <button type="button" wire:click="delete({{ $bc->id }})" wire:confirm="Supprimer {{ $bc->numero }} ?{{ $bc->bon_livraison_id ? ' Il ne sera pas recréé pour ce bon de livraison.' : '' }}" class="p-1 rounded text-red-600 hover:text-red-700" title="Supprimer"><x-sp-icon name="trash" class="w-4 h-4" /></button>
                        <button type="button" wire:click="toggleDetails({{ $bc->id }})" title="Voir les détails" @class(['inline-flex items-center justify-center w-8 h-8 rounded-md border hover:bg-[#ffcc00] hover:border-[#ffcc00] hover:text-zinc-900', 'border-zinc-300 bg-white text-zinc-700' => ! in_array($bc->id, $openDetails), 'border-[#ffcc00] bg-[#ffcc00] text-zinc-900' => in_array($bc->id, $openDetails)])><x-sp-icon name="eye" class="w-4 h-4" /><span class="sr-only">Voir les détails</span></button>
                        <a href="{{ route('bons-de-chargement.pdf', $bc->id) }}" target="_blank" class="{{ $pdfBtn }}"><x-sp-icon name="printer" class="w-3.5 h-3.5" />PDF</a>
                        <a href="{{ route('bons-de-chargement.show', $bc->id) }}" wire:navigate class="inline-flex items-center border border-gray-300 bg-white px-2 py-1 rounded-md text-xs font-bold text-gray-800">Charger</a>
                    </div>
                    @if (isset($details[$bc->id]))<div class="mt-3 border-t border-zinc-200 pt-3"><x-chargement-details :bc="$details[$bc->id]" /></div>@endif
                </div>
            @empty
                <div class="px-6 py-8 text-center text-sm text-gray-400">Aucun bon de chargement.</div>
            @endforelse
        </div>

        <x-scroll-more :list="$chargements" />
    </div>

    {{-- manual loading slip (2026-11-27): several delivery notes in one truck, lines merged by product --}}
    @if ($showModal)
        @php $f = 'w-full rounded-md border-gray-300 text-sm'; @endphp
        <div class="fixed inset-0 bg-black/40 flex items-end sm:items-center justify-center z-50" x-data="{ bd: false }" @mousedown="bd = $event.target === $el" @click.self="if (bd) $wire.set('showModal', false); bd = false">
            <div class="bg-white rounded-t-2xl sm:rounded-xl shadow-xl p-5 w-full max-w-lg max-h-[92vh] overflow-y-auto" x-data="{ q: '' }">
                <h2 class="text-lg font-semibold text-gray-900">Nouveau bon de chargement</h2>
                <p class="text-xs text-gray-500 mb-4">Choisissez les bons de livraison à charger : les produits sont regroupés sur un seul bon.</p>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Date</label>
                        <input wire:model="date" type="date" class="{{ $f }}">
                        @error('date') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Immatriculation</label>
                        <input wire:model="vehicule" type="text" maxlength="120" placeholder="Ex. 12345-A-6" class="{{ $f }}">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Nom du chauffeur</label>
                        <input wire:model="chauffeur" type="text" maxlength="120" class="{{ $f }}">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Commercial responsable</label>
                        <input wire:model="commercial" type="text" maxlength="120" class="{{ $f }}">
                    </div>
                </div>

                <div class="mt-4 flex items-center justify-between gap-2">
                    <label class="text-xs font-medium text-gray-500">Bons de livraison à charger</label>
                    <span class="text-xs font-semibold text-zinc-900">{{ count($selectedBonLivraisons) }} sélectionné(s)</span>
                </div>
                @error('selectedBonLivraisons') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                <input x-model="q" type="search" placeholder="N° de BL, client…" class="{{ $f }} mt-1">
                <div class="mt-2 border border-gray-200 rounded-md max-h-56 overflow-y-auto divide-y divide-gray-100">
                    @forelse ($availableBonLivraisons as $bl)
                        @php $cl = $bl->client ? \App\Support\SalesLists::clientLabel($bl->client) : ''; @endphp
                        <label class="flex items-center gap-3 px-3 py-2 text-sm cursor-pointer hover:bg-gray-50" wire:key="abl-{{ $bl->id }}"
                               data-s="{{ \Illuminate\Support\Str::lower($bl->numero.' '.$cl.' '.($bl->client->code ?? '')) }}" x-show="! q || $el.dataset.s.includes(q.toLowerCase())">
                            <input type="checkbox" wire:model.live="selectedBonLivraisons" value="{{ $bl->id }}" class="h-4 w-4 rounded border-gray-300 text-zinc-900 focus:ring-zinc-900">
                            <span class="flex-1 min-w-0"><span class="font-semibold text-gray-900">{{ $bl->numero }}</span> <span class="text-gray-600">· {{ $cl ?: '—' }}</span></span>
                            <span class="text-xs text-gray-400 whitespace-nowrap">{{ $bl->date?->format('d/m/Y') }}</span>
                        </label>
                    @empty
                        <div class="px-3 py-4 text-sm text-gray-400">Aucun bon de livraison.</div>
                    @endforelse
                </div>

                <label class="block text-xs font-medium text-gray-500 mb-1 mt-4">Notes</label>
                <textarea wire:model="notes" rows="2" maxlength="1000" class="{{ $f }}"></textarea>

                <div class="flex justify-end gap-2 mt-4">
                    <button type="button" wire:click="$set('showModal', false)" class="px-4 py-2 text-sm text-gray-600">Annuler</button>
                    <button type="button" wire:click="save" class="h-10 px-5 rounded-lg bg-[#16a34a] text-white text-sm font-semibold hover:bg-[#15803d]">Enregistrer</button>
                </div>
            </div>
        </div>
    @endif
</div>
