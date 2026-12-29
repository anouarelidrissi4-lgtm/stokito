<div class="py-6 px-4 sm:px-6 lg:px-8">
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Avoirs Clients</h1>
        <button wire:click="create" class="bg-[#16a34a] text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-[#15803d]">+ Ajouter un avoir</button>
    </div>


    <div class="bg-white shadow rounded-lg overflow-hidden">
        <div class="sp-band p-4 border-b">
            <x-search-input type="text" placeholder="Rechercher..." class="w-full rounded-md border-gray-300 text-sm" />
        </div>
        <div class="overflow-x-auto">
<table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase"><x-row-check-all />Numéro</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Client</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Motif</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Montant</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse ($avoirs as $avoir)
                    <tr wire:key="avc-{{ $avoir->id }}" class="{{ $loop->even ? 'bg-[#fffbeb]' : 'bg-white' }}">
                        <td class="px-6 py-4 text-sm font-medium text-gray-900 whitespace-nowrap"><x-row-check :id="$avoir->id" />{{ $avoir->numero }}</td>
                        <td class="px-6 py-4 text-sm text-gray-700">{{ $avoir->client->name ?? '-' }}</td>
                        <td class="px-6 py-4 text-sm text-gray-500 whitespace-nowrap">{{ $avoir->date->format('d/m/Y') }}</td>
                        <td class="px-6 py-4 text-sm text-gray-500">{{ $avoir->motif }}@if ($avoir->facture)<span class="block text-xs text-gray-400">Facture {{ $avoir->facture->numero }}</span>@endif @if (isset($enStock[$avoir->id]))<span class="block text-xs font-semibold text-emerald-700">Marchandise remise en stock</span>@endif</td>
                        <td class="px-6 py-4 text-sm text-right font-semibold text-red-600 whitespace-nowrap">-{{ \App\Support\Fmt::money($avoir->montant) }}</td>
                        <td class="px-6 py-4 text-right text-sm whitespace-nowrap">
                            <div class="inline-flex items-center justify-end gap-2">
                            @if ($avoir->facture_id)
                                <a href="{{ route('avoirs-clients.pdf', $avoir->id) }}" target="_blank" rel="noopener" class="inline-flex items-center h-8 px-3 rounded-md bg-red-600 text-white text-xs font-bold hover:bg-red-700">PDF</a>
                                <a href="{{ route('avoirs-clients.pdf', [$avoir->id, 'format' => 'a5']) }}" target="_blank" rel="noopener" class="inline-flex items-center h-8 px-3 rounded-md bg-red-600 text-white text-xs font-bold hover:bg-red-700">A5</a>
                            @endif
                            <button wire:click="edit({{ $avoir->id }})" class="inline-flex items-center gap-1 h-8 px-3 rounded-md bg-[#ffcc00] text-zinc-900 text-xs font-bold hover:bg-[#ffd633]"><x-sp-icon name="pencil" class="w-3.5 h-3.5" />Modifier</button>
                            <button wire:click="delete({{ $avoir->id }})" wire:confirm="{{ isset($enStock[$avoir->id]) ? 'Supprimer cet avoir ? La marchandise remise en stock en sera retirée.' : 'Supprimer cet avoir ?' }}" title="Supprimer" class="inline-flex items-center justify-center w-8 h-8 rounded-md border border-red-200 text-red-600 hover:bg-red-50"><x-sp-icon name="trash" class="w-4 h-4" /><span class="sr-only">Supprimer</span></button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-6 py-8 text-center text-sm text-gray-400">Aucun avoir.</td></tr>
                @endforelse
            </tbody>
        </table>
</div>
        <x-scroll-more :list="$avoirs" />
    </div>

    @if ($showModal)
        <div class="fixed inset-0 bg-black/40 flex items-center justify-center z-50" x-data="{ bd: false }" @mousedown="bd = $event.target === $el" @click.self="if (bd) $wire.set('showModal', false); bd = false">
            <div class="bg-white rounded-lg shadow-xl p-6 w-full max-w-xl max-h-[92vh] overflow-y-auto">
                <h2 class="text-lg font-semibold mb-4 text-gray-900">{{ $editingId ? 'Modifier' : 'Nouvel' }} avoir client</h2>

                <label class="block text-sm font-medium text-gray-700 mb-1">Client</label>
                @php $cliOptions = $clients->map(fn ($c) => ['id' => $c->id, 'label' => trim($c->name.' '.($c->prenom ?? '')), 'sub' => implode(' · ', array_filter([$c->code, $c->phone])), 'search' => trim($c->code.' '.$c->phone.' '.$c->ice.' '.$c->email)])->values(); @endphp
<x-search-select model="client_id" :live="true" :options="$cliOptions" placeholder="Nom, prénom, code ou téléphone…" empty="Aucun client trouvé." />
                @error('client_id') <p class="text-red-600 text-xs mb-2">{{ $message }}</p> @enderror

                <label class="block text-sm font-medium text-gray-700 mb-1 mt-2">Facture concernée</label>
                <select wire:model.live="facture_id" class="w-full rounded-md border-gray-300 text-sm mb-1" @disabled(! $client_id)>
                    <option value="">Aucune (pas de document PDF)</option>
                    @foreach ($factures as $f)
                        <option value="{{ $f->id }}">{{ $f->numero }} · {{ $f->date->format('d/m/Y') }} · {{ \App\Support\Fmt::money($f->total_ttc) }}</option>
                    @endforeach
                </select>
                @error('facture_id') <p class="text-red-600 text-xs mb-2">{{ $message }}</p> @enderror
                @if ($creditable !== null)
                    <p class="text-xs text-gray-500">Reste à créditer : {{ \App\Support\Fmt::money($creditable) }} ·
                        <button type="button" wire:click="reprendreFacture" class="font-semibold underline">reprendre ce montant</button></p>
                @endif

                @if (count($lignesRetour))
            {{-- product, quantity, selling price and total of each line (2026-12-14) --}}
            <div class="mt-2 border border-gray-200 rounded-md overflow-hidden" data-sp="avoir-lignes">
                <div class="hidden sm:grid grid-cols-[minmax(0,1fr)_5.5rem_5rem_5.5rem] gap-2 px-3 py-2 bg-[#ffe680] text-xs font-semibold text-zinc-800">
                    <span>Produit</span><span class="text-center">Quantité</span><span class="text-end">Prix vente</span><span class="text-end">Total</span>
                </div>
                <div class="divide-y divide-gray-100">
                @foreach ($lignesRetour as $l)
                    <div class="grid grid-cols-3 sm:grid-cols-[minmax(0,1fr)_5.5rem_5rem_5.5rem] items-center gap-x-2 gap-y-1 px-3 py-2" wire:key="ret-{{ $l['id'] }}">
                        <span class="col-span-3 sm:col-span-1 min-w-0 text-sm text-gray-800 break-words">{{ $l['nom'] }}
                            <span class="block text-xs text-gray-400">{{ \App\Support\Fmt::qty($l['max']) }} {{ $l['unite'] }} au maximum</span></span>
                        <input wire:model.live.debounce.400ms="retour.{{ $l['id'] }}" type="number" step="0.01" min="0" max="{{ $l['max'] }}" placeholder="0" aria-label="Quantité à remettre en stock : {{ $l['nom'] }}" class="w-full rounded-md border-gray-300 text-sm text-center px-1">
                        <span class="text-sm tabular-nums text-end text-gray-700"><span class="sm:hidden text-gray-400">× </span>{{ \App\Support\Fmt::money($l['prix']) }}</span>
                        <span class="text-sm tabular-nums text-end font-semibold text-gray-900"><span class="sm:hidden font-normal text-gray-400">= </span>{{ \App\Support\Fmt::money($l['total']) }}</span>
                    </div>
                @endforeach
                </div>
                <div class="grid grid-cols-[minmax(0,1fr)_auto] gap-2 px-3 py-2 border-t border-gray-200 bg-white text-sm font-bold text-gray-900">
                    <span>Total de la vente</span><span class="tabular-nums">{{ \App\Support\Fmt::money($totalRetour) }}</span>
                </div>
            </div>
                    <div class="mt-1 mb-1 flex items-center justify-between gap-3">
                        <button type="button" wire:click="toutRemettre" class="text-xs font-semibold text-gray-600 underline">tout sélectionner</button>
                        <span class="text-xs text-gray-400">le montant se calcule tout seul</span>
                    </div>
                @endif

                <label class="block text-sm font-medium text-gray-700 mb-1 mt-2">Montant{{ $facture_id ? ' TTC' : '' }}</label>
                <input wire:model.live.blur="montant" type="number" step="0.01" class="w-full rounded-md border-gray-300 text-sm mb-1">
                @error('montant') <p class="text-red-600 text-xs mb-2">{{ $message }}</p> @enderror

                @if (count($taux))
                    <label class="block text-sm font-medium text-gray-700 mb-1 mt-2">TVA de la partie créditée</label>
                    <select wire:model="tva_rate" class="w-full rounded-md border-gray-300 text-sm mb-1">
                        <option value="">Choisir le taux…</option>
                        @foreach ($taux as $r)
                            <option value="{{ \App\Support\DocTotals::key($r) }}">{{ \App\Support\DocTotals::label($r) }} %</option>
                        @endforeach
                    </select>
                @endif
                @error('tva_rate') <p class="text-red-600 text-xs mb-2">{{ $message }}</p> @enderror

                @if (count($lignesRetour))
                    <label class="flex items-center gap-2 mt-3 text-sm font-medium text-gray-700 cursor-pointer">
                        <input type="checkbox" wire:model.live="retour_stock" class="rounded border-gray-300">
                        La marchandise revient : la remettre en stock
                    </label>
                    @if ($infoMontant)<p class="mt-1 text-xs font-semibold text-emerald-700">{{ $infoMontant }}</p>@endif
                @elseif ($choisie)
                    <p class="mt-3 text-xs text-gray-400">{{ $choisie->caisse_ticket_id ? 'Vente de caisse : pour remettre la marchandise en stock, annulez le ticket.' : 'Aucune marchandise de cette facture à remettre en stock.' }}</p>
                @endif
                @error('retour') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror

                <label class="block text-sm font-medium text-gray-700 mb-1 mt-2">Date</label>
                <input wire:model="date" type="date" class="w-full rounded-md border-gray-300 text-sm mb-1">

                <label class="block text-sm font-medium text-gray-700 mb-1 mt-2">Motif</label>
                <input wire:model="motif" type="text" class="w-full rounded-md border-gray-300 text-sm mb-1">

                <div class="flex justify-end gap-2 mt-4">
                    <button wire:click="$set('showModal', false)" class="px-4 py-2 text-sm text-gray-600">Annuler</button>
                    <button wire:click="save" class="bg-[#16a34a] text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-[#15803d]">{{ $editingId ? 'Mise à jour' : 'Enregistrer' }}</button>
                </div>
            </div>
        </div>
    @endif
</div>
