<div class="py-6">
    <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-2xl font-bold text-gray-900">Catégories</h1>
            <button wire:click="create" class="bg-[#16a34a] text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-[#15803d]">+ Ajouter une catégorie</button>
        </div>


        <div class="bg-white shadow rounded-lg overflow-hidden">
            <div class="sp-band p-4 border-b">
                <x-search-input type="text" placeholder="Rechercher..." class="w-full rounded-md border-gray-300 text-sm" />
            </div>
            <div class="overflow-x-auto">
<table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase"><x-row-check-all />Nom</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Produits</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse ($categories as $category)
                        <tr wire:key="cat-{{ $category->id }}" class="{{ $loop->even ? 'bg-[#fffbeb]' : 'bg-white' }}">
                            <td class="px-6 py-4 text-sm text-gray-900"><x-row-check :id="$category->id" />{{ $category->name }}</td>
                            <td class="px-6 py-4 text-sm text-gray-500">{{ $category->products_count }}</td>
                            <td class="px-6 py-4 text-right text-sm whitespace-nowrap space-x-1">
                                <button wire:click="edit({{ $category->id }})" class="h-8 px-3 inline-flex items-center gap-1 rounded-md bg-[#ffcc00] text-xs font-semibold text-zinc-900 hover:bg-[#ffd633] align-middle"><x-sp-icon name="pencil" class="w-3.5 h-3.5" /> Modifier</button>
                                <button wire:click="delete({{ $category->id }})" wire:confirm="Supprimer cette categorie ?" title="Supprimer" class="h-8 w-8 inline-flex items-center justify-center rounded-md text-[#d92d20] hover:bg-red-50 align-middle"><x-sp-icon name="trash" class="w-4 h-4" /></button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="px-6 py-8 text-center text-sm text-gray-400">Aucune catégorie.</td></tr>
                    @endforelse
                </tbody>
            </table>
</div>
            <x-scroll-more :list="$categories" />
        </div>
    </div>

    @if ($showModal)
        <div class="fixed inset-0 bg-black/40 flex items-center justify-center z-50" x-data="{ bd: false }" @mousedown="bd = $event.target === $el" @click.self="if (bd) $wire.set('showModal', false); bd = false">
            <div class="bg-white rounded-lg shadow-xl p-6 w-full max-w-md">
                <h2 class="text-lg font-semibold mb-4">{{ $editingId ? 'Modifier' : 'Nouvelle' }} categorie</h2>
                <label class="block text-sm font-medium text-gray-700 mb-1">Nom</label>
                <input wire:model="name" type="text" class="w-full rounded-md border-gray-300 text-sm mb-1">
                @error('name') <p class="text-red-600 text-xs mb-2">{{ $message }}</p> @enderror
                <div class="flex justify-end gap-2 mt-4">
                    <button wire:click="$set('showModal', false)" class="px-4 py-2 text-sm text-gray-600">Annuler</button>
                    <button wire:click="save" class="bg-[#16a34a] text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-[#15803d]">{{ $editingId ? 'Mise à jour' : 'Enregistrer' }}</button>
                </div>
            </div>
        </div>
    @endif
</div>
