<div class="py-6 px-4 sm:px-6 lg:px-8">
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Rappels</h1>
        <button wire:click="create" class="bg-[#16a34a] text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-[#15803d]">+ Ajouter un rappel</button>
    </div>


    <div class="bg-white shadow rounded-lg overflow-hidden">
        <div class="overflow-x-auto">
<table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase w-10"></th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase"><x-row-check-all />Titre</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Échéance</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse ($rappels as $rappel)
                    <tr wire:key="rp-{{ $rappel->id }}" class="{{ $rappel->is_done ? 'opacity-50' : '' }}">
                        <td class="px-6 py-4">
                            <input type="checkbox" wire:click="toggleDone({{ $rappel->id }})" @checked($rappel->is_done) class="rounded border-gray-300">
                        </td>
                        <td class="px-6 py-4 text-sm {{ $rappel->is_done ? 'line-through text-gray-400' : 'text-gray-900' }}"><x-row-check :id="$rappel->id" />
                            {{ $rappel->title }}
                            @if ($rappel->description)
                                <div class="text-xs text-gray-400">{{ $rappel->description }}</div>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-sm {{ $rappel->isEnRetard() ? 'text-red-600 font-semibold' : 'text-gray-500' }} whitespace-nowrap">{{ $rappel->due_date->format('d/m/Y') }}</td>
                        <td class="px-6 py-4 text-right text-sm whitespace-nowrap">
                            <div class="inline-flex items-center justify-end gap-2">
                            <button wire:click="edit({{ $rappel->id }})" class="inline-flex items-center gap-1 h-8 px-3 rounded-md bg-[#ffcc00] text-zinc-900 text-xs font-bold hover:bg-[#ffd633]"><x-sp-icon name="pencil" class="w-3.5 h-3.5" />Modifier</button>
                            <button wire:click="delete({{ $rappel->id }})" wire:confirm="Supprimer ce rappel ?" title="Supprimer" class="sp-keep-del inline-flex items-center justify-center w-8 h-8 rounded-md border border-red-200 text-red-600 hover:bg-red-50"><x-sp-icon name="trash" class="w-4 h-4" /><span class="sr-only">Supprimer</span></button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-6 py-8 text-center text-sm text-gray-400">Aucun rappel.</td></tr>
                @endforelse
            </tbody>
        </table>
</div>
        <x-scroll-more :list="$rappels" />
    </div>

    @if ($showModal)
        <div class="fixed inset-0 bg-black/40 flex items-center justify-center z-50" x-data="{ bd: false }" @mousedown="bd = $event.target === $el" @click.self="if (bd) $wire.set('showModal', false); bd = false">
            <div class="bg-white rounded-lg shadow-xl p-6 w-full max-w-md">
                <h2 class="text-lg font-semibold mb-4 text-gray-900">{{ $editingId ? 'Modifier' : 'Nouveau' }} rappel</h2>

                <label class="block text-sm font-medium text-gray-700 mb-1">Titre</label>
                <input wire:model="title" type="text" class="w-full rounded-md border-gray-300 text-sm mb-1">
                @error('title') <p class="text-red-600 text-xs mb-2">{{ $message }}</p> @enderror

                <label class="block text-sm font-medium text-gray-700 mb-1 mt-2">Description</label>
                <textarea wire:model="description" rows="2" class="w-full rounded-md border-gray-300 text-sm"></textarea>

                <label class="block text-sm font-medium text-gray-700 mb-1 mt-2">Échéance</label>
                <input wire:model="due_date" type="date" class="w-full rounded-md border-gray-300 text-sm mb-1">
                @error('due_date') <p class="text-red-600 text-xs mb-2">{{ $message }}</p> @enderror

                <div class="flex justify-end gap-2 mt-4">
                    <button wire:click="$set('showModal', false)" class="px-4 py-2 text-sm text-gray-600">Annuler</button>
                    <button wire:click="save" class="bg-[#16a34a] text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-[#15803d]">{{ $editingId ? 'Mise à jour' : 'Enregistrer' }}</button>
                </div>
            </div>
        </div>
    @endif
</div>
