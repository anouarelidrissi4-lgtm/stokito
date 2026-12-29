<div class="py-6 px-4 sm:px-6" x-data="{ msg: '' }">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4 pb-3 border-b border-zinc-200">
        <h1 class="text-2xl font-bold text-gray-900">{{ $bl ? 'Bons de livraison fournisseur' : 'Bons de commande' }}</h1>
        <button type="button" onclick="window.print()" class="sp-dl inline-flex items-center gap-1.5 h-10 px-4 rounded-md border border-zinc-300 bg-white text-sm font-semibold text-zinc-800 hover:border-zinc-900 print:hidden"><x-sp-icon name="printer" class="w-4 h-4" /> Imprimer</button>
    </div>

    <div class="print:hidden"><x-doc-filters :number-label="$bl ? 'Num BL' : 'Num commande'" party-label="Fournisseur" :client-options="$clientOptions" :product-options="$productOptions" :choix="$bl ? ['' => 'Tous'] : \App\Livewire\CommandeFournisseurs\Index::FILTRES" /></div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4" data-sp="doc-cards">
        <div class="rounded-lg border border-zinc-200 bg-white px-5 py-4 shadow-sm"><p class="text-sm text-zinc-600">Nombre de bons</p><p class="mt-1 text-2xl font-bold tabular-nums text-zinc-900">{{ $totals[0] }}</p></div>
        <div class="rounded-lg border border-zinc-200 bg-white px-5 py-4 shadow-sm"><p class="text-sm text-zinc-600">Total des bons</p><p class="mt-1 text-2xl font-bold tabular-nums text-[#d92d20]">{{ $totals[1] }}</p></div>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-2 mb-3 print:hidden" data-sp="bulk-bar">
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" x-on:click="$store.rows.ids.length ? (msg = '', $store.rows.print()) : (msg = 'Cochez au moins une ligne.')" class="sp-dl inline-flex items-center gap-1.5 h-9 px-3 rounded-md text-sm font-semibold bg-[#ffcc00] text-zinc-900 hover:bg-[#ffd633]"><x-sp-icon name="printer" class="w-4 h-4" /> {{ $bl ? 'Bons de livraison' : 'Bons de commande' }}</button>
            <button type="button" x-on:click="if ($store.rows.ids.length !== 1) { msg = 'Cochez une seule ligne.'; return } const tr = $root.querySelector('tr[data-pick=&quot;' + $store.rows.ids[0] + '&quot;]'); if (! tr || ! tr.dataset.facturer) { msg = 'Seul un bon reçu et pas encore facturé peut être facturé.'; return } window.location = tr.dataset.facturer" class="inline-flex items-center gap-1.5 h-9 px-3 rounded-md text-sm font-semibold border border-zinc-800 bg-white text-zinc-900 hover:bg-zinc-100"><x-sp-icon name="doc" class="w-4 h-4" /> Générer facture</button>
            <span x-show="msg" x-cloak x-text="msg" class="text-sm font-semibold text-red-600"></span>
        </div>
        <a href="{{ route($bl ? 'bl-achats.create' : 'commande-fournisseurs.create') }}" wire:navigate class="inline-flex items-center h-10 px-4 rounded-md bg-[#16a34a] text-white text-sm font-semibold hover:bg-[#15803d]">+ {{ $bl ? 'Nouveau bon de livraison' : 'Nouveau bon de commande' }}</a>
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
                    <th class="px-3 py-3 text-center text-[13px] font-bold">Facture</th>
                    <th class="px-3 py-3 text-end text-[13px] font-bold">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @forelse ($commandes as $commande)
                    @php
                        $paye = (float) $commande->reglements->sum('montant');
                        $reste = max(0, round((float) $commande->total - $paye, 2));
                        $remise = (float) $commande->montantRemise();
                    @endphp
                    <tr wire:key="cf-{{ $commande->id }}" data-pick="{{ $commande->id }}" data-facturer="{{ $commande->status === 'received' && ! $commande->facture_achat_id ? route('factures-achat.create', ['bc' => $commande->id]) : '' }}" class="{{ $loop->even ? 'bg-[#fffbeb]' : 'bg-[#ffe680]' }}">
                        <td class="ps-4 pe-1 py-3" x-on:click.stop><x-row-check :id="$commande->id" /></td>
                        <x-doc-head :doc="$commande" :party="$commande->fournisseur" />
                        <td class="px-3 py-3 whitespace-nowrap text-gray-900">{{ $commande->numero }}@if ($commande->reference_fournisseur)<span class="block text-[11px] text-gray-400">Fourn. : {{ $commande->reference_fournisseur }}</span>@endif @if ($commande->bc_numero)<span class="block text-[11px] text-gray-400">BC : {{ $commande->bc_numero }}</span>@endif</td>
                        <td class="px-3 py-3 text-end tabular-nums whitespace-nowrap font-bold text-gray-900">{{ \App\Support\Fmt::money($commande->total) }}</td>
                        <td class="px-3 py-3 text-end tabular-nums whitespace-nowrap text-gray-500">{{ $remise > 0.009 ? \App\Support\Fmt::money($remise) : '—' }}</td>
                        <td class="px-3 py-3 text-end tabular-nums whitespace-nowrap font-bold text-green-700">{{ $commande->facture_achat_id ? '—' : \App\Support\Fmt::money($paye) }}</td>
                        <td class="px-3 py-3 text-end tabular-nums whitespace-nowrap font-bold {{ $reste > 0.009 ? 'text-red-600' : 'text-gray-400' }}">@if ($commande->facture_achat_id)<span class="text-xs font-normal text-gray-400">sur la facture</span>@else{{ \App\Support\Fmt::money($reste) }}@endif</td>
                        <td class="px-3 py-3 text-center"><span @class(['rounded-md px-2 py-0.5 text-xs font-bold whitespace-nowrap', 'bg-gray-100 text-gray-600' => $commande->status === 'draft', 'bg-blue-100 text-blue-700' => $commande->status === 'ordered', 'bg-green-100 text-green-700' => $commande->status === 'received'])>{{ \App\Support\Fmt::status($commande->status) }}</span></td>
                        <td class="px-3 py-3 text-center">@if ($commande->factureAchat)<a href="{{ route('factures-achat.edit', $commande->facture_achat_id) }}" wire:navigate class="rounded-md bg-green-100 px-2 py-0.5 text-xs font-bold text-green-700 whitespace-nowrap">{{ $commande->factureAchat->numero }}</a>@else<span class="rounded-md px-2 py-0.5 text-xs font-bold whitespace-nowrap bg-zinc-600 text-white">Non facturé</span>@endif</td>
                        <td class="px-3 py-3 text-end whitespace-nowrap" x-on:click.stop>@include('livewire.commande-fournisseurs._actions')</td>
                    </tr>
                                    <tr wire:key="cf-d-{{ $commande->id }}"><td colspan="11" class="p-0 border-b border-zinc-200"><x-doc-lines :doc="$commande" /></td></tr>
                @empty
                    <tr><td colspan="11" class="px-6 py-8 text-center text-sm text-gray-400">{{ $bl ? 'Aucun bon de livraison.' : 'Aucune commande.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
        </div>

        <div class="md:hidden divide-y divide-gray-100">
            @forelse ($commandes as $commande)
                <div class="p-4" wire:key="cf-m-{{ $commande->id }}">
                    <div class="flex items-start justify-between gap-3 -mx-4 -mt-4 mb-3 px-4 pt-4 pb-3 bg-[#ffe680]">
                        <div class="min-w-0"><x-row-check :id="$commande->id" /><span class="font-semibold text-gray-900">{{ $commande->numero }}</span>
                            <div class="text-sm text-gray-700">{{ $commande->fournisseur->name ?? '—' }}</div><div class="text-xs text-gray-400">{{ $commande->date->format('d/m/Y') }} · {{ \App\Support\Fmt::status($commande->status) }}</div></div>
                        <div class="text-end shrink-0"><div class="font-bold tabular-nums">{{ \App\Support\Fmt::money($commande->total) }}</div></div>
                    </div>
                    <div class="mt-2 flex justify-end">@include('livewire.commande-fournisseurs._actions')</div>
                    @if (isset($details[$commande->id]))<div class="mt-3 border-t border-zinc-200 pt-3"><x-achat-details :doc="$details[$commande->id]" :edit-route="$bl ? 'bl-achats.edit' : 'commande-fournisseurs.edit'" kind="cf" /></div>@endif
                </div>
            @empty
                <p class="p-6 text-center text-sm text-gray-400">{{ $bl ? 'Aucun bon de livraison.' : 'Aucune commande.' }}</p>
            @endforelse
        </div>

        <x-scroll-more :list="$commandes" />
    </div>
</div>
