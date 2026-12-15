<div class="py-6 px-4 sm:px-6 lg:px-8">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Règlements Clients</h1>
        <button wire:click="create" class="bg-[#16a34a] text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-[#15803d]">+ Ajouter un règlement</button>
    </div>


    <x-list-totals :totals="$totals" />

    <div class="bg-white shadow rounded-lg overflow-hidden">
        <x-list-toolbar :print-url="$printUrl" placeholder="Client, code client, n° de facture…" />
        <div class="hidden md:block overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase"><x-row-check-all />Date</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Client</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Document</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Mode</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Montant</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse ($reglements as $reglement)
                    <tr wire:key="rc-{{ $reglement->id }}" class="{{ $loop->even ? 'bg-[#fffbeb]' : 'bg-white' }}">
                        <td class="px-6 py-4 text-sm text-gray-500 whitespace-nowrap"><x-row-check :id="$reglement->id" />{{ $reglement->date->format('d/m/Y') }}</td>
                        <td class="px-6 py-4 text-sm text-gray-900">{{ \App\Support\SalesLists::clientLabel($reglement->client) }}@if ($reglement->client?->code)<span class="block text-xs text-gray-400">{{ $reglement->client->code }}</span>@endif</td>
                        <td class="px-6 py-4 text-sm text-gray-500 whitespace-nowrap">{{ $reglement->documentNumero() ?? '-' }}</td>
                        <td class="px-6 py-4 text-sm text-gray-500">{{ $reglement->modeLabel() }}@if ($reglement->banque || $reglement->numero_cheque)<span class="block text-xs text-gray-400">{{ implode(' · ', array_filter([$reglement->banque, $reglement->numero_cheque ? 'N° '.$reglement->numero_cheque : null, $reglement->tireur])) }}</span>@endif@if ($reglement->observation())<span class="block text-xs italic text-gray-400">{{ $reglement->observation() }}</span>@endif</td>
                        <td class="px-6 py-4 text-sm text-right font-semibold text-green-700 whitespace-nowrap">{{ \App\Support\Fmt::money($reglement->montant) }}</td>
                        <td class="px-6 py-4 text-right text-sm">@include('livewire.reglements-clients._actions')</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-6 py-8 text-center text-sm text-gray-400">Aucun règlement.</td></tr>
                @endforelse
            </tbody>
        </table>
        </div>

        {{-- phone: one card per document (2026-11-26) --}}
        <div class="md:hidden divide-y divide-gray-100">
            @forelse ($reglements as $reglement)
                <div class="p-4" wire:key="rc-m-{{ $reglement->id }}">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0"><x-row-check :id="$reglement->id" /><div class="font-semibold text-gray-900">{{ \App\Support\SalesLists::clientLabel($reglement->client) }}@if ($reglement->client?->code)<span class="block text-xs text-gray-400">{{ $reglement->client->code }}</span>@endif</div></div>
                        <div class="text-end shrink-0"><div class="font-bold text-green-700 tabular-nums">{{ \App\Support\Fmt::money($reglement->montant) }}</div></div>
                    </div>
                    <div class="mt-1 text-sm text-gray-600"><span class="text-xs text-gray-500">{{ $reglement->date->format('d/m/Y') }} · {{ $reglement->modeLabel() }}@if ($reglement->documentNumero()) · {{ $reglement->documentNumero() }}@endif</span></div>
                    <div class="mt-3 flex items-center justify-end gap-2">@include('livewire.reglements-clients._actions')</div>
                </div>
            @empty
                <div class="px-6 py-8 text-center text-sm text-gray-400">Aucun résultat.</div>
            @endforelse
        </div>

        <x-scroll-more :list="$reglements" />
    </div>

    @if ($showModal)
        <div class="fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4" x-data="{ bd: false }" @mousedown="bd = $event.target === $el" @click.self="if (bd) $wire.set('showModal', false); bd = false">
            <div class="bg-white rounded-xl shadow-xl p-6 w-full max-w-md max-h-[90vh] overflow-y-auto">
                <h2 class="text-lg font-semibold mb-4 text-gray-900">{{ $editId ? 'Modifier le règlement' : 'Nouveau règlement client' }}</h2>

                @unless ($editId || auth()->user()->isDemo())
                    <div class="mb-3 rounded-lg border border-amber-300 bg-amber-50 p-3">
                        <label for="chq-photo" class="block text-sm font-semibold text-zinc-900">Scanner un chèque ou un effet (IA)</label>
                        @if (! \App\Support\Plans::premium())
                            <p class="text-xs text-zinc-700">Réservé au plan Premium. <a href="{{ route('abonnement') }}" wire:navigate class="font-semibold underline">Voir l’abonnement</a></p>
                        @else
                        <p class="text-xs text-zinc-600 mb-2">Prenez-le en photo, bien à plat : les champs se remplissent, vous vérifiez.</p>
                        <input id="chq-photo" wire:model="chequePhoto" type="file" accept="image/*,application/pdf" class="block w-full text-sm">
                        <p wire:loading wire:target="chequePhoto" class="mt-1 text-xs font-semibold text-zinc-700">Lecture du chèque…</p>
                        @error('chequePhoto') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        @if ($scanResume)<p class="mt-2 text-xs text-zinc-800">{{ $scanResume }}</p>@endif
                        @foreach ($scanAlertes as [$couleur, $texte])
                            <p class="mt-1 rounded px-2 py-1 text-xs font-semibold {{ $couleur === 'rouge' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-900' }}">{{ $texte }}</p>
                        @endforeach
                        @endif
                    </div>
                @endunless

                <label class="block text-sm font-medium text-gray-700 mb-1">Client</label>
                @php $cliOptions = $clients->map(fn ($c) => ['id' => $c->id, 'label' => trim($c->name.' '.($c->prenom ?? '')), 'sub' => implode(' · ', array_filter([$c->code, $c->phone])), 'search' => trim($c->code.' '.$c->phone.' '.$c->ice.' '.$c->email)])->values(); @endphp
<x-search-select model="client_id" :options="$cliOptions" placeholder="Nom, prénom, code ou téléphone…" empty="Aucun client trouvé." />
                @error('client_id') <p class="text-red-600 text-xs mb-2">{{ $message }}</p> @enderror

                {{-- which delivery note / invoice is being paid, with Total / Réglé / Reste (2026-12-14) --}}
                @if ($client_id)
                    <label class="block text-sm font-medium text-gray-700 mb-1 mt-2">Bon de livraison ou facture payé <span class="font-normal text-gray-400">(facultatif)</span></label>
                    <div data-sp="reglement-document" wire:key="doc-pick-{{ $client_id }}-{{ $editId }}">
                        <x-search-select model="document" :options="$documentOptions" placeholder="Rechercher un bon de livraison ou une facture…" empty="Rien à régler pour ce client." />
                    </div>
                    @php $docChoisi = $document ? collect($documentOptions)->firstWhere('id', $document) : null; @endphp
                    @if ($docChoisi && ! empty($docChoisi['chips']))
                        <div class="flex flex-wrap gap-1.5 mt-2" data-sp="reglement-document-chips">
                            @foreach ($docChoisi['chips'] as [$lib, $val, $col])
                                <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-semibold {{ ['blue' => 'bg-blue-100 text-blue-800', 'green' => 'bg-green-100 text-green-800', 'red' => 'bg-red-100 text-red-700'][$col] }}"><span class="font-medium opacity-75">{{ $lib }}</span> {{ $val }}</span>
                            @endforeach
                        </div>
                    @endif
                    @error('facture_id') <p class="text-red-600 text-xs mb-2">{{ $message }}</p> @enderror
                    @if (! empty($repartition))
                        <div class="mt-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm" data-sp="reglement-repartition">
                            <label class="flex items-start gap-2 font-medium text-amber-900"><input type="checkbox" wire:model.live="repartir" class="mt-0.5 rounded border-gray-300"> Le montant dépasse le reste : répartir sur les autres bons / factures impayés (du plus ancien)</label>
                            @if ($repartir)
                                <ul class="mt-1.5 ms-6 text-xs text-amber-900 space-y-0.5">
                                    @foreach ($repartition as $part)
                                        <li><span class="font-semibold">{{ $part['label'] }}</span> : {{ \App\Support\Fmt::money($part['montant']) }}</li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    @endif
                @endif

                <label class="block text-sm font-medium text-gray-700 mb-1 mt-2">Compte trésorerie</label>
                <select wire:model="tresorerie_compte_id" class="w-full rounded-md border-gray-300 text-sm mb-1">
                    <option value="">-- Aucun --</option>
                    @foreach ($comptes as $compte)
                        <option value="{{ $compte->id }}">{{ $compte->name }}</option>
                    @endforeach
                </select>

                <label class="block text-sm font-medium text-gray-700 mb-1 mt-2">Montant</label>
                <input wire:model.blur="montant" type="number" step="0.01" class="w-full rounded-md border-gray-300 text-sm mb-1">
                @error('montant') <p class="text-red-600 text-xs mb-2">{{ $message }}</p> @enderror

                <label class="block text-sm font-medium text-gray-700 mb-1 mt-2">Date</label>
                <input wire:model="date" type="date" class="w-full rounded-md border-gray-300 text-sm mb-1">
                @error('date') <p class="text-red-600 text-xs mb-2">{{ $message }}</p> @enderror

                <label class="block text-sm font-medium text-gray-700 mb-1 mt-2">Mode</label>
                <select wire:model.live="mode" class="w-full rounded-md border-gray-300 text-sm mb-1">
                    @foreach (\App\Support\SalesLists::MODES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach
                </select>
                @error('mode') <p class="text-red-600 text-xs">{{ $message }}</p> @enderror

                @if (in_array($mode, ['cheque', 'effet', 'virement', 'versement'], true))
                    <label class="block text-sm font-medium text-gray-700 mb-1 mt-2">Banque</label>
                    <input wire:model="banque" list="stk-banks-r" type="text" maxlength="100" placeholder="Choisir ou écrire une banque" class="w-full rounded-md border-gray-300 text-sm mb-1">
                    <datalist id="stk-banks-r">@foreach ($banks as $b)<option value="{{ $b }}"></option>@endforeach</datalist>
                @endif
                @if (in_array($mode, ['cheque', 'effet', 'virement', 'versement', 'transfert'], true))
                    <label class="block text-sm font-medium text-gray-700 mb-1 mt-2">{{ in_array($mode, ['cheque', 'effet'], true) ? 'Numéro '.($mode === 'cheque' ? 'du chèque' : 'de l’effet') : 'Référence' }}</label>
                    <input wire:model="numero_cheque" type="text" maxlength="60" class="w-full rounded-md border-gray-300 text-sm mb-1">
                @endif
                @if (in_array($mode, ['cheque', 'effet'], true))
                    <label class="block text-sm font-medium text-gray-700 mb-1 mt-2">Date d’échéance</label>
                    <input wire:model="date_echeance" type="date" class="w-full rounded-md border-gray-300 text-sm mb-1">
                    <label class="block text-sm font-medium text-gray-700 mb-1 mt-2">{{ $mode === 'effet' ? 'Nom du tireur' : 'Nom sur le chèque' }}</label>
                    <input wire:model="tireur" type="text" maxlength="120" placeholder="Ex. Martin SARL" class="w-full rounded-md border-gray-300 text-sm mb-1">
                @endif

                <label class="block text-sm font-medium text-gray-700 mb-1 mt-2">Observation <span class="font-normal text-gray-400">(facultatif)</span></label>
                <textarea wire:model="notes" rows="2" maxlength="500" placeholder="Ex. remis par le chauffeur, payé au dépôt…" class="w-full rounded-md border-gray-300 text-sm mb-1"></textarea>

                <div class="flex justify-end gap-2 mt-4">
                    <button wire:click="$set('showModal', false)" class="px-4 py-2 text-sm text-gray-600">Annuler</button>
                    <button wire:click="save" class="bg-[#16a34a] text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-[#15803d]">{{ $editId ? 'Mise à jour' : 'Enregistrer' }}</button>
                </div>
            </div>
        </div>
    @endif
</div>
