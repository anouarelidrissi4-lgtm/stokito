<div class="py-6 px-4 sm:px-6" x-data="{ msg: '' }">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4 pb-3 border-b border-zinc-200">
        <h1 class="text-2xl font-bold text-gray-900">Factures d’achat</h1>
        <button type="button" onclick="window.print()" class="sp-dl inline-flex items-center gap-1.5 h-10 px-4 rounded-md border border-zinc-300 bg-white text-sm font-semibold text-zinc-800 hover:border-zinc-900 print:hidden"><x-sp-icon name="printer" class="w-4 h-4" /> Imprimer</button>
    </div>

    <div class="print:hidden"><x-doc-filters number-label="Num facture" party-label="Fournisseur" :client-options="$clientOptions" :product-options="$productOptions" :choix="\App\Livewire\FacturesAchat\Index::FILTRES" choix-label="Paiement" /></div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4" data-sp="doc-cards">
        <div class="rounded-lg border border-zinc-200 bg-white px-5 py-4 shadow-sm"><p class="text-sm text-zinc-600">Nombre de factures</p><p class="mt-1 text-2xl font-bold tabular-nums text-zinc-900">{{ $totals['Factures'] }}</p></div>
        <div class="rounded-lg border border-zinc-200 bg-white px-5 py-4 shadow-sm"><p class="text-sm text-zinc-600">Total des factures</p><p class="mt-1 text-2xl font-bold tabular-nums text-[#d92d20]">{{ $totals['Total TTC'] }}</p></div>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-2 mb-3 print:hidden" data-sp="bulk-bar">
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" x-on:click="$store.rows.ids.length ? (msg = '', $store.rows.print()) : (msg = 'Cochez au moins une ligne.')" class="sp-dl inline-flex items-center gap-1.5 h-9 px-3 rounded-md text-sm font-semibold bg-[#ffcc00] text-zinc-900 hover:bg-[#ffd633]"><x-sp-icon name="printer" class="w-4 h-4" /> Factures</button>
            <span x-show="msg" x-cloak x-text="msg" class="text-sm font-semibold text-red-600"></span>
        </div>
        <a href="{{ route('factures-achat.create') }}" wire:navigate class="inline-flex items-center h-10 px-4 rounded-md bg-[#16a34a] text-white text-sm font-semibold hover:bg-[#15803d]">+ Nouvelle facture d’achat</a>
    </div>

    <div class="bg-white shadow rounded-lg overflow-hidden">
        <div class="hidden md:block overflow-x-auto">
        <table class="sp-model min-w-full text-[13px]">
            <thead>
                <tr>
                    <th class="ps-4 pe-1 py-3 w-8"><x-row-check-all /></th>
                    <th class="px-3 py-3 text-start text-[13px] font-bold">Date</th>
                    <th class="px-3 py-3 text-start text-[13px] font-bold">Fournisseurs</th>
                    <th class="px-3 py-3 text-start text-[13px] font-bold">N°</th>
                    <th class="px-3 py-3 text-end text-[13px] font-bold">Total (TTC)</th>
                    <th class="px-3 py-3 text-end text-[13px] font-bold">Réduction</th>
                    <th class="px-3 py-3 text-end text-[13px] font-bold">Réglé</th>
                    <th class="px-3 py-3 text-end text-[13px] font-bold">Reste à payer</th>
                    <th class="px-3 py-3 text-center text-[13px] font-bold">Statut</th>
                    <th class="px-3 py-3 text-center text-[13px] font-bold">Bon de commande</th>
                    <th class="px-3 py-3 text-end text-[13px] font-bold">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @forelse ($factures as $f)
                    @php $reste = (float) $f->resteAPayer(); $remise = (float) $f->montantRemise(); @endphp
                    <tr wire:key="fa-{{ $f->id }}" data-pick="{{ $f->id }}"  x-on:click="if (! $event.target.closest('a,button,input,label')) $wire.toggleDetails({{ $f->id }})" class="cursor-pointer {{ in_array($f->id, $openDetails) ? 'bg-[#fff8d6]' : 'hover:bg-amber-50/60' }}">
                        <td class="ps-4 pe-1 py-3" x-on:click.stop><x-row-check :id="$f->id" /></td>
                        <x-doc-head :doc="$f" :party="$f->fournisseur" :sous-date="$f->due_date ? 'éch. '.$f->due_date->format('d/m/Y') : null" />
                        <td class="px-3 py-3 whitespace-nowrap text-gray-900">{{ $f->numero }}@if ($f->numero_fournisseur)<span class="block text-[11px] text-gray-400">Fourn. : {{ $f->numero_fournisseur }}</span>@endif</td>
                        <td class="px-3 py-3 text-end tabular-nums whitespace-nowrap font-bold text-gray-900">{{ \App\Support\Fmt::money($f->total_ttc) }}</td>
                        <td class="px-3 py-3 text-end tabular-nums whitespace-nowrap text-gray-500">{{ $remise > 0.009 ? \App\Support\Fmt::money($remise) : '—' }}</td>
                        <td class="px-3 py-3 text-end tabular-nums whitespace-nowrap font-bold text-green-700">{{ \App\Support\Fmt::money($f->montant_paye) }}</td>
                        <td class="px-3 py-3 text-end tabular-nums whitespace-nowrap font-bold {{ $reste > 0.009 ? 'text-red-600' : 'text-gray-400' }}">{{ \App\Support\Fmt::money($reste) }}</td>
                        <td class="px-3 py-3 text-center"><span @class(['rounded-md px-2 py-0.5 text-xs font-bold whitespace-nowrap', 'bg-gray-100 text-gray-600' => $f->status === 'non_payee', 'bg-amber-100 text-amber-700' => $f->status === 'partielle', 'bg-green-100 text-green-700' => $f->status === 'payee'])>{{ $f->status === 'partielle' ? 'Partielle' : (\App\Models\FactureAchat::STATUTS[$f->status] ?? $f->status) }}</span></td>
                        <td class="px-3 py-3 text-center">@forelse ($f->commandes as $cf)<span class="rounded-md bg-green-100 px-2 py-0.5 text-xs font-bold text-green-700 whitespace-nowrap">{{ $cf->numero }}</span>@empty<span class="rounded-md px-2 py-0.5 text-xs font-bold whitespace-nowrap bg-zinc-200 text-zinc-700">Directe</span>@endforelse</td>
                        <td class="px-3 py-3 text-end whitespace-nowrap" x-on:click.stop>@include('livewire.factures-achat._actions')</td>
                    </tr>
                @if (isset($details[$f->id]))
                    <tr wire:key="fa-d-{{ $f->id }}"><td colspan="11" class="p-0 border-b border-zinc-200"><x-doc-lines :doc="$details[$f->id]" /></td></tr>
                @endif
                @empty
                    <tr><td colspan="11" class="px-6 py-8 text-center text-sm text-gray-400">Aucune facture d’achat. Créez-la depuis un bon de commande reçu (« Facturer ») ou avec « + Nouvelle facture d’achat ».</td></tr>
                @endforelse
            </tbody>
        </table>
        </div>

        <div class="md:hidden divide-y divide-gray-100">
            @forelse ($factures as $f)
                <div class="p-4" wire:key="fa-m-{{ $f->id }}">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0"><x-row-check :id="$f->id" /><span class="font-semibold text-gray-900">{{ $f->numero }}</span>
                            <div class="text-sm text-gray-700">{{ $f->fournisseur->name ?? '—' }}</div><div class="text-xs text-gray-400">{{ $f->date->format('d/m/Y') }} · {{ \App\Models\FactureAchat::STATUTS[$f->status] ?? $f->status }}</div></div>
                        <div class="text-end shrink-0"><div class="font-bold tabular-nums">{{ \App\Support\Fmt::money($f->total_ttc) }}</div></div>
                    </div>
                    <div class="mt-2 flex justify-end">@include('livewire.factures-achat._actions')</div>
                    @if (isset($details[$f->id]))<div class="mt-3 border-t border-zinc-200 pt-3"><x-achat-details :doc="$details[$f->id]" edit-route="factures-achat.edit" kind="fa" /></div>@endif
                </div>
            @empty
                <p class="p-6 text-center text-sm text-gray-400">Aucune facture d’achat.</p>
            @endforelse
        </div>

        <x-scroll-more :list="$factures" />
    </div>
</div>
