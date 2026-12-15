<div class="py-6">
    <div class="max-w-6xl mx-auto sm:px-6 lg:px-8">
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-2xl font-bold text-gray-900">Fournisseurs</h1>
            <div class="flex items-center gap-2"><button wire:click="openImport" type="button" class="flex items-center gap-1.5 bg-white text-zinc-900 border border-zinc-200 px-3 py-2 text-sm font-semibold hover:bg-zinc-100 rounded-lg"><svg class="h-4 w-4" viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="3" width="20" height="18" rx="3" fill="#107c41"/><path d="M8 8l8 8M16 8l-8 8" stroke="#fff" stroke-width="2.4" stroke-linecap="round"/></svg> Importer Excel</button>
                <button wire:click="create" class="bg-[#16a34a] text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-[#15803d]">+ Ajouter un fournisseur</button></div>
        </div>


        <div class="bg-white shadow rounded-lg overflow-hidden">
            <div class="sp-band p-4 border-b">
                <x-search-input type="text" placeholder="Rechercher..." class="w-full rounded-md border-gray-300 text-sm" />
            </div>
            <div class="overflow-x-auto">
<table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase"><x-row-check-all />Nom</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ \App\Support\Countries::for(\App\Models\Societe::current())['client'] }}</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Téléphone</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Email</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse ($fournisseurs as $f)
                        <tr wire:key="four-{{ $f->id }}" class="{{ $loop->even ? 'bg-[#fffbeb]' : 'bg-white' }}">
                            <td class="px-4 py-3 text-sm text-gray-900"><x-row-check :id="$f->id" />{{ $f->name }}</td>
                            <td class="px-4 py-3 text-sm text-gray-500">{{ $f->ice ?? '-' }}</td>
                            <td class="px-4 py-3 text-sm text-gray-500">{{ $f->phone ?? '-' }}</td>
                            <td class="px-4 py-3 text-sm text-gray-500">{{ $f->email ?? '-' }}</td>
                            <td class="px-4 py-3 text-right text-sm whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-2">
                                <button wire:click="edit({{ $f->id }})" class="inline-flex items-center gap-1 h-8 px-3 rounded-md bg-[#ffcc00] text-zinc-900 text-xs font-bold hover:bg-[#ffd633]"><x-sp-icon name="pencil" class="w-3.5 h-3.5" />Modifier</button>
                                <button wire:click="delete({{ $f->id }})" wire:confirm="Supprimer ce fournisseur ?" title="Supprimer" class="inline-flex items-center justify-center w-8 h-8 rounded-md border border-red-200 text-red-600 hover:bg-red-50"><x-sp-icon name="trash" class="w-4 h-4" /><span class="sr-only">Supprimer</span></button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-6 py-8 text-center text-sm text-gray-400">Aucun fournisseur.</td></tr>
                    @endforelse
                </tbody>
            </table>
</div>
            <x-scroll-more :list="$fournisseurs" />
        </div>
    </div>

    @if ($showModal)
        <div class="fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4" x-data="{ bd: false }" @mousedown="bd = $event.target === $el" @click.self="if (bd) $wire.set('showModal', false); bd = false">
            <div class="bg-white rounded-lg shadow-xl p-6 w-full max-w-lg">
                <h2 class="text-lg font-semibold mb-4">{{ $editingId ? 'Modifier' : 'Nouveau' }} fournisseur</h2>
                <div class="grid grid-cols-2 gap-3">
                    <div class="col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Nom</label>
                        <input wire:model="name" type="text" class="w-full rounded-md border-gray-300 text-sm">
                        @error('name') <p class="text-red-600 text-xs">{{ $message }}</p> @enderror
                        @include('livewire.partials.company-lookup')
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">{{ \App\Support\Countries::for(\App\Models\Societe::current())['client'] }}</label>
                        <input wire:model="ice" type="text" class="w-full rounded-md border-gray-300 text-sm">
                        @if (\App\Models\Societe::current()->country_code === 'MA')<x-ice-hint />@endif
                    </div>
                    @if (\App\Models\Societe::current()->country_code === 'MA')
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">RC</label>
                        <input wire:model="rc" type="text" class="w-full rounded-md border-gray-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Forme juridique</label>
                        <input wire:model="forme_juridique" type="text" placeholder="SARL, SA…" class="w-full rounded-md border-gray-300 text-sm">
                    </div>
                    @endif
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Téléphone</label>
                        <input wire:model="phone" type="text" class="w-full rounded-md border-gray-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                        <input wire:model="email" type="email" class="w-full rounded-md border-gray-300 text-sm">
                        @error('email') <p class="text-red-600 text-xs">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Solde d’ouverture</label>
                        <input wire:model="solde_ouverture" type="number" step="0.01" inputmode="decimal" placeholder="0" class="w-full rounded-md border-gray-300 text-sm">
                        <p class="mt-1 text-xs text-gray-500">Ce que vous lui deviez déjà avant Stokito (carnet, ancien logiciel).</p>
                        @error('solde_ouverture') <p class="text-red-600 text-xs">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Date de ce solde</label>
                        <input wire:model="solde_ouverture_date" type="date" class="w-full rounded-md border-gray-300 text-sm">
                    </div>
                    <div class="col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Adresse</label>
                        <textarea wire:model="address" rows="2" class="w-full rounded-md border-gray-300 text-sm"></textarea>
                    </div>
                </div>
                <div class="flex justify-end gap-2 mt-4">
                    <button wire:click="$set('showModal', false)" class="px-4 py-2 text-sm text-gray-600">Annuler</button>
                    <button wire:click="save" class="bg-[#16a34a] text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-[#15803d]">{{ $editingId ? 'Mise à jour' : 'Enregistrer' }}</button>
                </div>
            </div>
        </div>
    @endif
    <x-party-import title="Importer des fournisseurs (Excel)" />
</div>
