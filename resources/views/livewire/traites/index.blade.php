@php
    $money = fn ($v) => \App\Support\Fmt::money($v);
@endphp
<div class="py-6 px-4 sm:px-6 lg:px-8 max-w-6xl">
    @include('livewire.partials.cheques-tabs', ['tab' => 'traites'])
    <div class="flex flex-wrap items-center justify-between gap-3 mb-1">
        <h1 class="text-2xl font-bold text-gray-900">Traites</h1>
        <div class="flex flex-wrap gap-2">
            <button type="button" wire:click="ajouter" data-sp="traite-ajouter" class="inline-flex items-center gap-1.5 h-10 px-4 rounded-lg bg-[#16a34a] text-white text-sm font-semibold hover:bg-[#15803d]">+ Ajouter une traite</button>
            <a href="{{ route('traites.ecrire') }}" wire:navigate data-sp="traite-ecrire" class="inline-flex items-center gap-1.5 h-10 px-4 rounded-lg bg-[#ffcc00] text-zinc-900 text-sm font-semibold hover:bg-[#ffd633]"><x-sp-icon name="printer" class="w-4 h-4" /> Écrire une traite</a>
        </div>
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
    @if ($showModal)
        @php $field = 'rounded-md border-gray-300 text-sm'; @endphp
        <div class="fixed inset-0 bg-black/40 flex items-end sm:items-center justify-center z-50" x-data="{ bd: false }" @mousedown="bd = $event.target === $el" @click.self="if (bd) $wire.set('showModal', false); bd = false">
            <div class="bg-white rounded-t-2xl sm:rounded-xl shadow-xl p-5 w-full max-w-md max-h-[92vh] overflow-y-auto" data-sp="traite-modal">
                <h2 class="text-lg font-semibold mb-4 text-gray-900">Nouvelle traite</h2>
                @if ($nouvSens === 'clients' && ! auth()->user()->isDemo())
                    <div class="mb-3 rounded-lg border border-amber-300 bg-amber-50 p-3" data-sp="traite-scan">
                        <label for="tr-photo" class="block text-sm font-semibold text-zinc-900">Scanner la traite (IA)</label>
                        @if (! \App\Support\Plans::premium())
                            <p class="text-xs text-zinc-700">Réservé au plan Premium. <a href="{{ route('abonnement') }}" wire:navigate class="font-semibold underline">Voir l’abonnement</a></p>
                        @else
                            <p class="text-xs text-zinc-600 mb-2">Prenez-la en photo, bien à plat : les champs se remplissent, vous vérifiez.</p>
                            <input id="tr-photo" wire:model="traitePhoto" type="file" accept="image/*,application/pdf" class="block w-full text-sm">
                            <p wire:loading wire:target="traitePhoto" class="mt-1 text-xs font-semibold text-zinc-700">Lecture de la traite…</p>
                            @error('traitePhoto') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            @if ($scanResume)<p class="mt-2 text-xs text-zinc-800">{{ $scanResume }}</p>@endif
                            @foreach ($scanAlertes as [$couleur, $texte])
                                <p class="mt-1 rounded px-2 py-1 text-xs font-semibold {{ $couleur === 'rouge' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-900' }}">{{ $texte }}</p>
                            @endforeach
                        @endif
                    </div>
                @endif
                <div class="grid grid-cols-2 gap-3">
                    <div class="col-span-2">
                        <div class="flex rounded-lg border border-zinc-300 overflow-hidden bg-white">
                            <button type="button" wire:click="$set('nouvSens', 'clients')" class="flex-1 px-3 h-9 text-sm font-semibold {{ $nouvSens === 'clients' ? 'bg-[#ffcc00] text-zinc-900' : 'text-zinc-600 hover:bg-zinc-100' }}">Reçue d’un client</button>
                            <button type="button" wire:click="$set('nouvSens', 'fournisseurs')" class="flex-1 px-3 h-9 text-sm font-semibold {{ $nouvSens === 'fournisseurs' ? 'bg-[#ffcc00] text-zinc-900' : 'text-zinc-600 hover:bg-zinc-100' }}">Donnée à un fournisseur</button>
                        </div>
                    </div>
                    <div class="col-span-2" wire:key="tiers-{{ $nouvSens }}">
                        <label class="block text-xs font-medium text-gray-500 mb-1">{{ $nouvSens === 'fournisseurs' ? 'Fournisseur' : 'Client' }}</label>
                        <x-search-select model="tiers_id" :options="$options" placeholder="Nom, téléphone…" empty="Aucun résultat." />
                        @error('tiers_id') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">N° de la traite</label>
                        <input wire:model="numero" type="text" class="w-full {{ $field }}">
                        @error('numero') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Montant</label>
                        <input wire:model="montant" type="number" step="0.01" min="0" class="w-full {{ $field }} text-right">
                        @error('montant') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="col-span-2">
                        <label class="block text-xs font-medium text-gray-500 mb-1">Banque</label>
                        <input wire:model="banque" type="text" list="tr-banques" autocomplete="off" placeholder="Choisir ou taper la banque" class="w-full {{ $field }}">
                        <datalist id="tr-banques">@foreach (\App\Support\Banks::for() as $b)<option value="{{ $b }}">@endforeach</datalist>
                    </div>
                    @if ($nouvSens === 'clients')
                        <div class="col-span-2">
                            <label class="block text-xs font-medium text-gray-500 mb-1">Tireur (facultatif)</label>
                            <input wire:model="tireur" type="text" class="w-full {{ $field }}">
                        </div>
                    @endif
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Date</label>
                        <input wire:model="date_creation" type="date" class="w-full {{ $field }}">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Échéance</label>
                        <input wire:model="date_echeance" type="date" class="w-full {{ $field }}">
                        @error('date_echeance') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
                @if ($nouvSens === 'clients')
                    <p class="mt-3 text-xs text-gray-500">Une traite reçue compte comme un règlement du client (comme un chèque), à encaisser à l’échéance.</p>
                @endif
                <div class="flex justify-end gap-2 mt-5">
                    <button type="button" wire:click="$set('showModal', false)" class="h-10 px-5 rounded-lg bg-[#d92d20] text-sm font-semibold text-white hover:bg-[#b42318]">Annuler</button>
                    <button type="button" wire:click="enregistrer" class="h-10 px-5 rounded-lg bg-[#16a34a] text-white text-sm font-semibold hover:bg-[#15803d]">Enregistrer</button>
                </div>
            </div>
        </div>
    @endif
</div>
