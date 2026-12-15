{{-- « Importer Excel » window of the customers / suppliers lists (2026-12-15). Lives inside a Livewire component using ImportsParties. --}}
@props(['title', 'hint' => null, 'export' => true])
@if ($this->showImportModal)
    <div class="fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4" x-data="{ bd: false }" @mousedown="bd = $event.target === $el" @click.self="if (bd) $wire.set('showImportModal', false); bd = false" data-sp="party-import">
        <div class="bg-white rounded-lg shadow-xl p-6 w-full max-w-md">
            <h2 class="text-lg font-semibold mb-2 text-gray-900">{{ $title }}</h2>
            <p class="text-sm text-gray-500 mb-3">Fichier Excel (.xlsx), LibreOffice (.ods) ou CSV. Les colonnes sont reconnues par leur titre. Le plus simple : <button type="button" wire:click="modele" class="underline font-semibold text-gray-800">télécharger le modèle</button>@if ($export && auth()->user()->hasPermission('telecharger')) ou <button type="button" wire:click="exportExcel" class="sp-dl underline font-semibold text-gray-800">exporter la liste</button>@endif, le remplir, puis le réimporter. Une ligne qui existe déjà est mise à jour (une cellule vide ne change rien) ; un chèque déjà enregistré est ignoré.</p>
            @if ($hint)<p class="text-xs text-gray-500 mb-3">{{ $hint }}</p>@endif
            <input wire:model="importFile" type="file" accept=".xlsx,.ods,.csv" class="w-full rounded-md border-gray-300 text-sm mb-1">
            @error('importFile') <p class="text-red-600 text-xs mb-2">{{ $message }}</p> @enderror
            <div wire:loading wire:target="importFile" class="text-xs text-gray-400">Téléversement...</div>
            <div wire:loading wire:target="importExcel" class="text-xs text-gray-500">Import en cours...</div>
            @if ($importReport)
                <div class="mt-3 rounded-lg border px-3 py-2 text-sm {{ $importReport['created'] || $importReport['updated'] ? 'border-green-200 bg-green-50 text-green-800' : 'border-amber-200 bg-amber-50 text-amber-800' }}">
                    @if ($importReport['empty'])
                        Aucune ligne trouvée dans le fichier.
                    @else
                        <b>{{ $importReport['created'] }}</b> créé(s), <b>{{ $importReport['updated'] }}</b> mis à jour{{ $importReport['errors'] ? ', '.count($importReport['errors']).' ignoré(s)' : '' }}.
                    @endif
                    @if ($importReport['errors'])
                        <ul class="mt-1 list-disc ps-5 text-xs">
                            @foreach (array_slice($importReport['errors'], 0, 6) as $err)<li>{{ $err }}</li>@endforeach
                            @if (count($importReport['errors']) > 6)<li>…</li>@endif
                        </ul>
                    @endif
                    @if ($importReport['unknown'])
                        <p class="mt-1 text-xs">Colonnes non reconnues (ignorées) : {{ implode(', ', array_slice($importReport['unknown'], 0, 6)) }}</p>
                    @endif
                </div>
            @endif
            <div class="flex justify-end gap-2 mt-4">
                <button wire:click="$set('showImportModal', false)" class="px-4 py-2 text-sm text-gray-600">{{ $importReport ? 'Fermer' : 'Annuler' }}</button>
                <button wire:click="importExcel" wire:loading.attr="disabled" class="!bg-[#107c41] hover:!bg-[#0c6634] text-white px-4 py-2 rounded-lg text-sm font-semibold">Importer</button>
            </div>
        </div>
    </div>
@endif
