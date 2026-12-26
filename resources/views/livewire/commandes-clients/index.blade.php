<div class="py-6 px-4 sm:px-6" x-data="{ msg: '' }">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4 pb-3 border-b border-zinc-200">
        <h1 class="text-2xl font-bold text-gray-900">Commandes clients</h1>
        <button type="button" onclick="window.print()" class="sp-dl inline-flex items-center gap-1.5 h-10 px-4 rounded-md border border-zinc-300 bg-white text-sm font-semibold text-zinc-800 hover:border-zinc-900 print:hidden"><x-sp-icon name="printer" class="w-4 h-4" /> Imprimer</button>
    </div>

    <div class="print:hidden"><x-doc-filters number-label="Num commande" :client-options="$clientOptions" :product-options="$productOptions" :choix="\App\Models\CommandeClient::statuts() + ['toutes' => 'Toutes']" /></div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4" data-sp="doc-cards">
        <div class="rounded-lg border border-zinc-200 bg-white px-5 py-4 shadow-sm"><p class="text-sm text-zinc-600">Nombre de commandes</p><p class="mt-1 text-2xl font-bold tabular-nums text-zinc-900">{{ $totals[0] }}</p></div>
        <div class="rounded-lg border border-zinc-200 bg-white px-5 py-4 shadow-sm"><p class="text-sm text-zinc-600">Total des commandes</p><p class="mt-1 text-2xl font-bold tabular-nums text-[#d92d20]">{{ $totals[1] }}</p></div>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-2 mb-3 print:hidden" data-sp="bulk-bar">
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" x-on:click="$store.rows.ids.length ? (msg = '', $store.rows.print()) : (msg = 'Cochez au moins une ligne.')" class="sp-dl inline-flex items-center gap-1.5 h-9 px-3 rounded-md text-sm font-semibold bg-[#ffcc00] text-zinc-900 hover:bg-[#ffd633]"><x-sp-icon name="printer" class="w-4 h-4" /> Commandes</button>
            <button type="button" x-on:click="if ($store.rows.ids.length !== 1) { msg = 'Cochez une seule ligne.'; return } const tr = $root.querySelector('tr[data-pick=&quot;' + $store.rows.ids[0] + '&quot;]'); if (! tr || ! tr.dataset.livrer) { msg = 'Seule une commande en attente peut être livrée.'; return } window.location = tr.dataset.livrer" class="inline-flex items-center gap-1.5 h-9 px-3 rounded-md text-sm font-semibold border border-zinc-800 bg-white text-zinc-900 hover:bg-zinc-100"><x-sp-icon name="truck" class="w-4 h-4" /> Livrer</button>
            <span x-show="msg" x-cloak x-text="msg" class="text-sm font-semibold text-red-600"></span>
        </div>
        @if (auth()->user()->hasPermission('bl_creer'))<a href="{{ route('commandes-clients.create') }}" wire:navigate class="inline-flex items-center h-10 px-4 rounded-md bg-[#16a34a] text-white text-sm font-semibold hover:bg-[#15803d]">+ Ajouter une commande client</a>@endif
    </div>

    <div class="bg-white shadow rounded-lg overflow-hidden">
        <div class="hidden md:block overflow-x-auto">
        <table class="sp-model min-w-full text-[13px]">
            <thead>
                <tr>
                    <th class="ps-4 pe-1 py-3 w-8"><x-row-check-all /></th>
                    <th class="px-3 py-3 text-start text-[13px] font-bold">Date</th>
                    <th class="px-3 py-3 text-start text-[13px] font-bold">Clients</th>
                    <th class="px-3 py-3 text-start text-[13px] font-bold">N°</th>
                    <th class="px-3 py-3 text-start text-[13px] font-bold">À livrer le</th>
                    <th class="px-3 py-3 text-end text-[13px] font-bold">Total (TTC)</th>
                    <th class="px-3 py-3 text-center text-[13px] font-bold">Statut</th>
                    <th class="px-3 py-3 text-center text-[13px] font-bold">Bon de livraison</th>
                    <th class="px-3 py-3 text-end text-[13px] font-bold">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @forelse ($commandes as $c)
                    <tr wire:key="cmd-{{ $c->id }}" data-pick="{{ $c->id }}" data-livrer="{{ $c->status === 'attente' && auth()->user()->hasPermission('bl_creer') ? route('bon-livraisons.create', ['commande' => $c->id]) : '' }}" class="{{ $loop->even ? 'bg-[#fffbeb]' : 'bg-[#ffe680]' }}">
                        <td class="ps-4 pe-1 py-3" x-on:click.stop><x-row-check :id="$c->id" /></td>
                        <x-doc-head :doc="$c" />
                        <td class="px-3 py-3 whitespace-nowrap text-gray-900">{{ $c->numero }}</td>
                        <td class="px-3 py-3 whitespace-nowrap text-gray-700">{{ $c->date_prevue?->format('d/m/Y') ?? '—' }}</td>
                        <td class="px-3 py-3 text-end tabular-nums whitespace-nowrap font-bold text-gray-900">{{ \App\Support\Fmt::money($c->total) }}</td>
                        <td class="px-3 py-3 text-center"><span @class(['rounded-md px-2 py-0.5 text-xs font-bold whitespace-nowrap', 'bg-amber-100 text-amber-700' => $c->status === 'attente', 'bg-blue-100 text-blue-800' => $c->status === 'chargee', 'bg-green-100 text-green-700' => $c->status === 'livree', 'bg-red-100 text-red-700' => $c->status === 'annulee'])>{{ \App\Models\CommandeClient::STATUTS[$c->status] ?? $c->status }}</span></td>
                        <td class="px-3 py-3 text-center">@if ($c->bonLivraison)<a href="{{ route('bon-livraisons.edit', $c->bonLivraison->id) }}" wire:navigate class="rounded-md bg-green-100 px-2 py-0.5 text-xs font-bold text-green-700 whitespace-nowrap">{{ $c->bonLivraison->numero }}</a>@else<span class="rounded-md px-2 py-0.5 text-xs font-bold whitespace-nowrap bg-zinc-600 text-white">Non livrée</span>@endif</td>
                        <td class="px-3 py-3 text-end whitespace-nowrap" x-on:click.stop>@include('livewire.commandes-clients._actions')</td>
                    </tr>
                                    <tr wire:key="cmd-d-{{ $c->id }}"><td colspan="9" class="p-0 border-b border-zinc-200"><x-doc-lines :doc="$c" /></td></tr>
                @empty
                    <tr><td colspan="9" class="px-6 py-8 text-center text-sm text-gray-400">Aucune commande ici.</td></tr>
                @endforelse
            </tbody>
        </table>
        </div>

        <div class="md:hidden divide-y divide-gray-100">
            @forelse ($commandes as $c)
                <div class="p-4" wire:key="cmd-m-{{ $c->id }}">
                    <div class="flex items-start justify-between gap-3 -mx-4 -mt-4 mb-3 px-4 pt-4 pb-3 bg-[#ffe680]">
                        <div class="min-w-0"><x-row-check :id="$c->id" /><span class="font-semibold text-gray-900">{{ $c->numero }}</span>
                            <div class="text-sm text-gray-700">{{ \App\Support\SalesLists::clientLabel($c->client) }}</div><div class="text-xs text-gray-400">{{ $c->date->format('d/m/Y') }} · {{ \App\Models\CommandeClient::STATUTS[$c->status] ?? $c->status }}</div></div>
                        <div class="text-end shrink-0"><div class="font-bold tabular-nums">{{ \App\Support\Fmt::money($c->total) }}</div></div>
                    </div>
                    <div class="mt-2 flex justify-end">@include('livewire.commandes-clients._actions')</div>
                    @if (isset($details[$c->id]))<div class="mt-3 border-t border-zinc-200 pt-3"><x-doc-lines :doc="$details[$c->id]" /></div>@endif
                </div>
            @empty
                <p class="p-6 text-center text-sm text-gray-400">Aucune commande ici.</p>
            @endforelse
        </div>

        <x-scroll-more :list="$commandes" />
    </div>

    <div class="mt-3 rounded-lg overflow-hidden bg-white shadow print:hidden">
        <x-today-hint :start="$dateStart" :end="$dateEnd" today="Commandes d’aujourd’hui" every="Toutes les commandes, toutes dates." see-all="Voir toutes les commandes" />
    </div>
</div>
