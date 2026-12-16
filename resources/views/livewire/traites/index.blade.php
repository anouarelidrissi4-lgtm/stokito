@php
    $money = fn ($v) => \App\Support\Fmt::money($v);
@endphp
<div class="py-6 px-4 sm:px-6 lg:px-8 max-w-6xl">
    @include('livewire.partials.cheques-tabs', ['tab' => 'traites'])
    <div class="flex flex-wrap items-center justify-between gap-3 mb-1">
        <h1 class="text-2xl font-bold text-gray-900">Traites</h1>
        <a href="{{ route('traites.ecrire') }}" wire:navigate data-sp="traite-ecrire" class="inline-flex items-center gap-1.5 h-10 px-4 rounded-lg bg-[#ffcc00] text-zinc-900 text-sm font-semibold hover:bg-[#ffd633]"><x-sp-icon name="printer" class="w-4 h-4" /> Écrire une traite</a>
    </div>
    <p class="text-sm text-gray-500 mb-4">Les traites (effets) reçues de vos clients et données à vos fournisseurs, les plus urgentes en premier. Elles viennent des règlements enregistrés en « Effet ».</p>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-4">
        <div class="bg-white shadow rounded-lg px-4 py-3">
            <p class="text-xs text-gray-500">À encaisser des clients ({{ $stats['clients'][0] }})</p>
            <p class="mt-1 text-lg font-bold tabular-nums text-green-700">{{ $money($stats['clients'][1]) }}</p>
        </div>
        <div class="bg-white shadow rounded-lg px-4 py-3">
            <p class="text-xs text-gray-500">À payer aux fournisseurs ({{ $stats['fournisseurs'][0] }})</p>
            <p class="mt-1 text-lg font-bold tabular-nums text-gray-900">{{ $money($stats['fournisseurs'][1]) }}</p>
        </div>
        <div class="bg-white shadow rounded-lg px-4 py-3">
            <p class="text-xs text-gray-500">Échéance dépassée</p>
            <p class="mt-1 text-lg font-bold tabular-nums {{ $stats['retard'] ? 'text-red-600' : 'text-gray-900' }}">{{ $stats['retard'] }}</p>
        </div>
    </div>

    <div class="bg-white shadow rounded-lg overflow-hidden">
        <div class="sp-band p-4 border-b flex flex-wrap items-center gap-3">
            <div class="flex rounded-lg border border-zinc-300 overflow-hidden bg-white">
                @foreach (\App\Livewire\Traites\Index::STATUTS as $key => $label)
                    <button type="button" wire:click="$set('statut', '{{ $key }}')" class="px-3 h-9 text-sm font-semibold {{ $statut === $key ? 'bg-[#ffcc00] text-zinc-900' : 'text-zinc-600 hover:bg-zinc-100' }}">{{ $label }}</button>
                @endforeach
            </div>
            <div class="flex rounded-lg border border-zinc-300 overflow-hidden bg-white">
                @foreach (\App\Livewire\Traites\Index::SENS as $key => $label)
                    <button type="button" wire:click="$set('sens', '{{ $key }}')" class="px-3 h-9 text-sm font-semibold {{ $sens === $key ? 'bg-[#ffcc00] text-zinc-900' : 'text-zinc-600 hover:bg-zinc-100' }}">{{ $label }}</button>
                @endforeach
            </div>
            <x-search-input type="text" placeholder="Client, fournisseur, n°, banque…" class="flex-1 min-w-[12rem] rounded-md border-gray-300 text-sm" />
        </div>
        <div class="divide-y divide-gray-100">
            @forelse ($rows as $r)
                @php $late = $r['etat'] === 'attente' && $r['echeance'] && $r['echeance']->lt($today); @endphp
                <div class="px-4 py-3 flex flex-wrap items-center gap-x-4 gap-y-2 {{ $loop->even ? 'bg-[#fffbeb]' : 'bg-white' }}" wire:key="tr-{{ $r['sens'] }}-{{ $r['id'] }}">
                    <div class="w-28 shrink-0">
                        <p class="text-sm font-bold {{ $late ? 'text-red-600' : 'text-gray-900' }}">{{ $r['echeance']?->format('d/m/Y') ?? 'Sans date' }}</p>
                        @if ($late)<p class="text-xs text-red-600">En retard</p>@endif
                        @if ($r['etat'] === 'regle')<p class="text-xs text-green-700">{{ $r['date_reglee'] ? 'Encaissée le '.$r['date_reglee']->format('d/m/Y') : 'Payée' }}</p>@endif
                        @if ($r['etat'] === 'rejete')<p class="text-xs text-red-600">Rejetée</p>@endif
                    </div>
                    <div class="flex-1 min-w-[10rem]">
                        <p class="text-sm font-semibold text-gray-900">{{ $r['tiers'] }}</p>
                        <p class="text-xs text-gray-500">{{ $r['sens'] === 'clients' ? 'Reçue d’un client' : 'Donnée à un fournisseur' }}@if ($r['ref']) · {{ $r['ref'] }}@endif</p>
                    </div>
                    <p class="text-sm font-bold tabular-nums text-gray-900 whitespace-nowrap">{{ $money($r['montant']) }}</p>
                    <div class="flex items-center gap-2">
                        @if ($r['imprimer'])
                            <a href="{{ $r['imprimer'] }}" wire:navigate data-sp="traite-imprimer" class="h-8 px-3 inline-flex items-center rounded-md border border-zinc-300 bg-white text-xs font-bold text-zinc-700 hover:border-zinc-900">Écrire la traite</a>
                        @endif
                        @if ($r['etat'] === 'regle')
                            <button type="button" wire:click="annuler('{{ $r['sens'] }}', {{ $r['id'] }})" class="h-8 px-3 rounded-md border border-zinc-300 bg-white text-xs font-bold text-zinc-700 hover:border-zinc-900">Annuler</button>
                        @elseif ($r['etat'] === 'attente')
                            <button type="button" wire:click="regler('{{ $r['sens'] }}', {{ $r['id'] }})" wire:confirm="Marquer cette traite comme {{ $r['sens'] === 'clients' ? 'encaissée' : 'payée' }} aujourd’hui ?" class="h-8 px-3 rounded-md bg-[#16a34a] text-white text-xs font-bold hover:bg-[#15803d]">{{ $r['sens'] === 'clients' ? 'Marquer encaissée' : 'Marquer payée' }}</button>
                        @endif
                    </div>
                </div>
            @empty
                <p class="px-4 py-10 text-center text-sm text-gray-400">Aucune traite ici. Elles apparaissent dès qu’un règlement est enregistré en « Effet ».</p>
            @endforelse
        </div>
        @if ($total > $rows->count())<p class="px-4 py-3 text-xs text-gray-500 border-t">{{ $rows->count() }} traites affichées sur {{ $total }} : précisez la recherche pour voir les autres.</p>@endif
    </div>
</div>
