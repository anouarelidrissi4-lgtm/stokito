{{-- « Faut-il diminuer le stock ? » (App\Livewire\Concerns\AsksStock) --}}
@if ($existe && $concerne && (\App\Models\Societe::current()->demander_stock || $sans_stock))
    <label class="flex items-center justify-end gap-2 text-sm text-gray-700">
        <input type="checkbox" wire:model="sans_stock" class="h-4 w-4 rounded border-gray-300 text-zinc-900 focus:ring-zinc-900">
        <span>Ne pas diminuer le stock avec ce document</span>
    </label>
@endif
@if ($askStock)
    <div class="fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4" x-data @keydown.escape.window="$wire.annulerStock()">
        <div role="dialog" aria-modal="true" aria-labelledby="stock-q" class="bg-white rounded-xl shadow-xl w-full max-w-md overflow-hidden">
            <div class="h-1.5 bg-[#ffcc00]"></div>
            <div class="p-6">
                <h2 id="stock-q" class="text-lg font-bold text-gray-900">Faut-il diminuer le stock ?</h2>
                <p class="mt-2 text-sm text-gray-600">La marchandise de ce document sort-elle de votre stock ?</p>
                <div class="mt-5 grid grid-cols-2 gap-3">
                    <button type="button" wire:click="choisirStock('oui')" wire:loading.attr="disabled" class="bg-[#16a34a] text-white h-12 rounded-lg text-sm font-semibold hover:bg-[#15803d]">Oui, diminuer</button>
                    <button type="button" wire:click="choisirStock('non')" wire:loading.attr="disabled" class="border border-zinc-300 text-zinc-900 h-12 rounded-lg text-sm font-semibold hover:bg-zinc-100">Non</button>
                </div>
                <button type="button" wire:click="annulerStock" class="mt-4 w-full text-center text-sm text-gray-500 hover:underline">Annuler</button>
            </div>
        </div>
    </div>
@endif
