{{-- Factures d'achat (2026-11-28) --}}
@php
    $badge = ['non_payee' => 'bg-gray-100 text-gray-600', 'partielle' => 'bg-amber-100 text-amber-700', 'payee' => 'bg-green-100 text-green-700'];
    $label = \App\Models\FactureAchat::STATUTS;
@endphp
<div class="py-6 px-4 sm:px-6 lg:px-8">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Factures d’achat</h1>
        <a href="{{ route('factures-achat.create') }}" wire:navigate class="bg-[#16a34a] text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-[#15803d]">+ Ajouter une facture d’achat</a>
    </div>


    <x-list-totals :totals="$totals" />

    <div class="bg-white shadow rounded-lg overflow-hidden">
        <div class="sp-band p-4 border-b border-zinc-200 grid grid-cols-2 md:flex md:flex-wrap md:items-end gap-2">
            <div class="col-span-2 md:flex-1 md:min-w-[220px]">
                <label class="block text-xs font-medium text-zinc-700 mb-1">Recherche</label>
                <x-search-input type="search" placeholder="N° de facture, n° fournisseur, fournisseur, bon de commande…" class="w-full rounded-md border-gray-300 text-sm" />
            </div>
            <div>
                <label class="block text-xs font-medium text-zinc-700 mb-1">Du</label>
                <input wire:model.live="dateStart" type="date" class="w-full rounded-md border-gray-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-zinc-700 mb-1">Au</label>
                <input wire:model.live="dateEnd" type="date" class="w-full rounded-md border-gray-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-zinc-700 mb-1">Paiement</label>
                <select wire:model.live="statut" class="w-full rounded-md border-gray-300 text-sm">
                    @foreach (\App\Livewire\FacturesAchat\Index::FILTRES as $k => $l)
                        <option value="{{ $k }}">{{ $l }}</option>
                    @endforeach
                </select>
            </div>
            <button type="button" wire:click="resetFilters" class="h-[38px] px-3 rounded-md border border-gray-300 text-sm font-medium text-gray-700 hover:bg-gray-50">Réinitialiser</button>
        </div>

        <div class="hidden md:block overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase"><x-row-check-all />N° facture</th>
                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">Fournisseur</th>
                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">Bon(s) de commande</th>
                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                        <th class="px-3 py-3 text-right text-xs font-medium text-gray-500 uppercase">Total TTC</th>
                        <th class="px-3 py-3 text-right text-xs font-medium text-gray-500 uppercase">Reste</th>
                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase">Statut</th>
                        <th class="px-3 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse ($factures as $f)
                        <tr wire:key="fa-{{ $f->id }}">
                            <td class="px-3 py-4 text-sm whitespace-nowrap"><x-row-check :id="$f->id" />
                                <span class="font-medium text-gray-900">{{ $f->numero }}</span>
                                @if ($f->numero_fournisseur)<span class="block text-xs text-gray-400">Fourn. : {{ $f->numero_fournisseur }}</span>@endif
                            </td>
                            <td class="px-3 py-4 text-sm text-gray-700">{{ $f->fournisseur->name ?? '—' }}</td>
                            <td class="px-3 py-4 text-sm text-gray-500 whitespace-nowrap">{{ $f->commandes->pluck('numero')->join(', ') ?: 'Directe' }}</td>
                            <td class="px-3 py-4 text-sm text-gray-500 whitespace-nowrap">{{ $f->date->format('d/m/Y') }}
                                @if ($f->due_date)<span class="block text-xs {{ $f->enRetard() ? 'text-red-600 font-semibold' : 'text-gray-400' }}">éch. {{ $f->due_date->format('d/m/Y') }}</span>@endif
                            </td>
                            <td class="px-3 py-4 text-sm text-right text-gray-900 whitespace-nowrap">{{ \App\Support\Fmt::money($f->total_ttc) }}</td>
                            <td class="px-3 py-4 text-sm text-right whitespace-nowrap {{ $f->resteAPayer() > 0 ? 'text-red-600 font-semibold' : 'text-gray-400' }}">{{ \App\Support\Fmt::money($f->resteAPayer()) }}</td>
                            <td class="px-3 py-4 text-sm"><span class="px-2 py-1 rounded-full text-xs font-semibold whitespace-nowrap {{ $badge[$f->status] ?? '' }}">{{ $label[$f->status] ?? $f->status }}</span></td>
                            <td class="px-3 py-4 text-right text-sm whitespace-nowrap">
                                <div class="inline-flex items-center gap-1">
                                    <button type="button" wire:click="toggleDetails({{ $f->id }})" title="Voir les détails" @class(['inline-flex items-center justify-center w-8 h-8 rounded-md border hover:bg-[#ffcc00] hover:border-[#ffcc00] hover:text-zinc-900', 'border-zinc-300 bg-white text-zinc-700' => ! in_array($f->id, $openDetails), 'border-[#ffcc00] bg-[#ffcc00] text-zinc-900' => in_array($f->id, $openDetails)])><x-sp-icon name="eye" class="w-4 h-4" /><span class="sr-only">Voir les détails</span></button>
                                    <a href="{{ route('factures-achat.pdf', $f->id) }}" target="_blank" rel="noopener" title="Ouvrir le PDF" class="h-7 px-2 inline-flex items-center gap-1 rounded-md bg-[#d92d20] text-white text-xs font-bold hover:bg-[#b42318]"><x-sp-icon name="printer" class="w-3.5 h-3.5" /> PDF</a>
                                    @if ($f->resteAPayer() > 0)
                                        <a href="{{ route('factures-achat.edit', ['factureId' => $f->id, 'payer' => 1]) }}" wire:navigate class="h-7 px-2 inline-flex items-center rounded-md bg-[#16a34a] text-white text-xs font-semibold hover:bg-[#15803d]">Payer</a>
                                    @endif
                                    <a href="{{ route('factures-achat.edit', $f->id) }}" wire:navigate class="h-7 px-2 inline-flex items-center gap-1 rounded-md bg-[#ffcc00] text-xs font-semibold text-zinc-900 hover:bg-[#ffd633]"><x-sp-icon name="pencil" class="w-3.5 h-3.5" /> Modifier</a>
                                    @if ($f->document_path)
                                        <a href="{{ route('factures-achat.document', $f->id) }}" target="_blank" rel="noopener" title="Facture du fournisseur (photo / PDF)" class="h-7 px-2 inline-flex items-center rounded-md border border-gray-300 text-gray-700 hover:border-zinc-900"><x-sp-icon name="doc" class="w-4 h-4" /></a>
                                    @endif
                                    <button wire:click="delete({{ $f->id }})" wire:confirm="Supprimer la facture d’achat {{ $f->numero }} ?" class="p-1 rounded text-red-600 hover:text-red-700" title="Supprimer"><x-sp-icon name="trash" class="w-4 h-4" /></button>
                                </div>
                            </td>
                        </tr>
                    @if (isset($details[$f->id]))
                        <tr wire:key="fa-d-{{ $f->id }}"><td colspan="8" class="p-0 bg-zinc-50 border-b border-zinc-200"><x-achat-details :doc="$details[$f->id]" edit-route="factures-achat.edit" kind="fa" /></td></tr>
                    @endif
                    @empty
                        <tr><td colspan="8" class="px-4 py-10 text-center text-sm text-gray-400">Aucune facture d’achat. Créez-la depuis un bon de commande reçu (« Facturer ») ou avec « + Ajouter une facture d’achat ».</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- phone: cards --}}
        <div class="md:hidden divide-y divide-gray-200">
            @forelse ($factures as $f)
                <div class="p-4" wire:key="fam-{{ $f->id }}">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0"><x-row-check :id="$f->id" />
                            <div class="font-semibold text-gray-900">{{ $f->numero }} <span class="text-xs font-normal text-gray-400">{{ $f->date->format('d/m/Y') }}</span></div>
                            <div class="text-sm text-gray-700 truncate">{{ $f->fournisseur->name ?? '—' }}</div>
                            <div class="text-xs text-gray-400">{{ $f->numero_fournisseur ? 'Fourn. : '.$f->numero_fournisseur.' · ' : '' }}{{ $f->commandes->pluck('numero')->join(', ') ?: 'Directe' }}</div>
                        </div>
                        <div class="text-right shrink-0">
                            <div class="font-semibold tabular-nums">{{ \App\Support\Fmt::money($f->total_ttc) }}</div>
                            @if ($f->resteAPayer() > 0)<div class="text-xs text-red-600 font-semibold tabular-nums">Reste {{ \App\Support\Fmt::money($f->resteAPayer()) }}</div>@endif
                            <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-xs font-semibold {{ $badge[$f->status] ?? '' }}">{{ $label[$f->status] ?? $f->status }}</span>
                        </div>
                    </div>
                    <div class="mt-2 flex justify-end gap-2">
                        <button type="button" wire:click="toggleDetails({{ $f->id }})" title="Voir les détails" @class(['inline-flex items-center justify-center w-8 h-8 rounded-md border hover:bg-[#ffcc00] hover:border-[#ffcc00] hover:text-zinc-900', 'border-zinc-300 bg-white text-zinc-700' => ! in_array($f->id, $openDetails), 'border-[#ffcc00] bg-[#ffcc00] text-zinc-900' => in_array($f->id, $openDetails)])><x-sp-icon name="eye" class="w-4 h-4" /><span class="sr-only">Voir les détails</span></button>
                        <a href="{{ route('factures-achat.pdf', $f->id) }}" target="_blank" rel="noopener" class="h-8 px-3 inline-flex items-center gap-1 rounded-md bg-[#d92d20] text-white text-xs font-bold"><x-sp-icon name="printer" class="w-3.5 h-3.5" /> PDF</a>
                        @if ($f->resteAPayer() > 0)
                            <a href="{{ route('factures-achat.edit', ['factureId' => $f->id, 'payer' => 1]) }}" wire:navigate class="h-8 px-3 inline-flex items-center rounded-md bg-[#16a34a] text-white text-xs font-semibold">Payer</a>
                        @endif
                        <a href="{{ route('factures-achat.edit', $f->id) }}" wire:navigate class="h-8 px-3 inline-flex items-center gap-1 rounded-md bg-[#ffcc00] text-xs font-semibold text-zinc-900"><x-sp-icon name="pencil" class="w-3.5 h-3.5" /> Modifier</a>
                        @if ($f->document_path)
                            <a href="{{ route('factures-achat.document', $f->id) }}" target="_blank" rel="noopener" class="h-8 px-2 inline-flex items-center rounded-md border border-gray-300 text-gray-700"><x-sp-icon name="doc" class="w-4 h-4" /></a>
                        @endif
                        <button wire:click="delete({{ $f->id }})" wire:confirm="Supprimer la facture d’achat {{ $f->numero }} ?" class="h-8 px-2 rounded-md text-red-600" title="Supprimer"><x-sp-icon name="trash" class="w-4 h-4" /></button>
                    </div>
                    @if (isset($details[$f->id]))<div class="mt-3 border-t border-zinc-200 pt-3"><x-achat-details :doc="$details[$f->id]" edit-route="factures-achat.edit" kind="fa" /></div>@endif
                </div>
            @empty
                <p class="p-6 text-center text-sm text-gray-400">Aucune facture d’achat.</p>
            @endforelse
        </div>

        <x-scroll-more :list="$factures" />
    </div>
</div>
