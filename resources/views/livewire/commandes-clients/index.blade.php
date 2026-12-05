@php $money = fn ($v) => \App\Support\Fmt::money($v); $me = auth()->user(); @endphp
<div class="py-6 px-4 sm:px-6 lg:px-8 max-w-5xl">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-1">
        <h1 class="text-2xl font-bold text-gray-900">Commandes clients</h1>
        @if ($me->hasPermission('bl_creer'))<a href="{{ route('commandes-clients.create') }}" wire:navigate class="bg-[#16a34a] text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-[#15803d]">+ Ajouter une commande</a>@endif
    </div>
    <p class="text-sm text-gray-500 mb-5">Ce que vos clients ont commandé. Le stock et leur compte ne changent qu’à la livraison.</p>

    <div class="bg-white shadow rounded-lg overflow-hidden">
        <div class="sp-band p-4 border-b flex flex-wrap items-center gap-3">
            <div class="flex rounded-lg border border-zinc-300 overflow-hidden bg-white">
                @foreach (\App\Models\CommandeClient::STATUTS + ['toutes' => 'Toutes'] as $key => $label)
                    <button type="button" wire:click="$set('statut', '{{ $key }}')" class="px-3 h-9 text-sm font-semibold {{ $statut === $key ? 'bg-[#ffcc00] text-zinc-900' : 'text-zinc-600 hover:bg-zinc-100' }}">{{ $label }}</button>
                @endforeach
            </div>
            <x-search-input type="text" placeholder="N° de commande, client…" class="flex-1 min-w-[12rem] rounded-md border-gray-300 text-sm" />
        </div>
        <div class="divide-y divide-gray-100">
            @forelse ($commandes as $c)
                <div class="px-4 py-3 flex flex-wrap items-center gap-x-3 gap-y-2" wire:key="cmd-{{ $c->id }}"><x-row-check :id="$c->id" />
                    <div class="flex-1 min-w-[12rem]">
                        <p class="text-sm font-semibold text-gray-900">{{ $c->numero }} · {{ \App\Support\SalesLists::clientLabel($c->client) }}</p>
                        <p class="text-xs text-gray-500">{{ $c->date->format('d/m/Y') }}@if ($c->date_prevue) · à livrer le {{ $c->date_prevue->format('d/m/Y') }}@endif · {{ \App\Models\CommandeClient::STATUTS[$c->status] ?? $c->status }}@if ($c->bonLivraison) ({{ $c->bonLivraison->numero }})@endif</p>
                    </div>
                    <p class="text-sm font-bold tabular-nums text-gray-900">{{ $money($c->total) }}</p>
                    @if ($c->status === 'attente' && $me->hasPermission('bl_creer'))
                        <a href="{{ route('bon-livraisons.create', ['commande' => $c->id]) }}" wire:navigate class="h-8 inline-flex items-center px-3 rounded-md bg-[#16a34a] text-white text-xs font-bold hover:bg-[#15803d]">Livrer</a>
                        <a href="{{ route('commandes-clients.edit', $c->id) }}" wire:navigate class="inline-flex items-center gap-1 h-8 px-3 rounded-md bg-[#ffcc00] text-zinc-900 text-xs font-bold hover:bg-[#ffd633]"><x-sp-icon name="pencil" class="w-3.5 h-3.5" />Modifier</a>
                        <button type="button" wire:click="changer({{ $c->id }}, 'annulee')" wire:confirm="Annuler cette commande ?" class="h-8 px-3 rounded-md border border-zinc-300 bg-white text-xs font-bold text-zinc-700">Annuler</button>
                    @elseif ($c->status === 'annulee' && $me->hasPermission('bl_creer'))
                        <button type="button" wire:click="changer({{ $c->id }}, 'attente')" class="h-8 px-3 rounded-md border border-zinc-300 bg-white text-xs font-bold text-zinc-700">Rouvrir</button>
                    @endif
                    <a href="{{ route('commandes-clients.pdf', $c->id) }}" target="_blank" rel="noopener" class="h-8 inline-flex items-center px-3 rounded-md bg-[#d92d20] text-white text-xs font-bold hover:bg-[#b42318]">PDF</a>
                    @if ($me->hasPermission('bl_supprimer'))
                        <button type="button" wire:click="supprimer({{ $c->id }})" wire:confirm="Supprimer cette commande ?" title="Supprimer" class="inline-flex items-center justify-center w-8 h-8 rounded-md border border-red-200 text-red-600 hover:bg-red-50"><x-sp-icon name="trash" class="w-4 h-4" /></button>
                    @endif
                </div>
            @empty
                <p class="px-4 py-10 text-center text-sm text-gray-400">Aucune commande ici.</p>
            @endforelse
        </div>
        <x-scroll-more :list="$commandes" />
    </div>
</div>
