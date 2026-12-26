{{-- USB / Bluetooth barcode reader on the till (2026-12-26): scan caught wherever the cursor is, how to pair, test. JS: lecteurCodes in resources/js/app.js --}}
<div x-data="lecteurCodes" wire:ignore class="inline-block shrink-0">
    <button type="button" x-on:click="lu = null; help = true" title="Lecteur Bluetooth" aria-label="Lecteur Bluetooth" class="h-9 px-2.5 sm:px-3 flex items-center gap-1.5 rounded-md border border-gray-300 text-sm font-semibold text-gray-700 hover:bg-gray-50 whitespace-nowrap">
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m7 7 10 10-5 5V2l5 5L7 17"/></svg>
        <span class="hidden sm:inline">Lecteur Bluetooth</span>
    </button>
    <div x-show="help" style="display:none" class="fixed inset-0 z-50 bg-black/50 flex items-end sm:items-center justify-center sm:p-4" x-on:keydown.escape.window="help = false" data-sp="lecteur">
        <div class="w-full sm:max-w-md bg-white border border-zinc-200 shadow-xl max-h-[95vh] overflow-y-auto rounded-xl" x-on:click.outside="help = false">
            <div class="px-4 py-3 border-b border-zinc-200 flex items-center justify-between gap-3">
                <span class="font-semibold text-zinc-900">Connecter un lecteur Bluetooth</span>
                <button type="button" x-on:click="help = false" class="text-sm underline">Fermer</button>
            </div>
            <div class="p-4 space-y-3 text-sm text-zinc-700">
                <ol class="list-decimal ps-5 space-y-2">
                    <li>Allumez le lecteur et mettez-le en mode Bluetooth clavier (HID). Le code à scanner pour cela est dans sa notice.</li>
                    <li>Ouvrez les réglages Bluetooth du téléphone, de la tablette ou de l’ordinateur, puis choisissez le lecteur.</li>
                    <li>Revenez ici et scannez un produit pour essayer.</li>
                </ol>
                <div class="border-2 rounded-lg p-3 text-center" x-bind:class="lu ? 'border-[#16a34a] bg-[#dff3e6]' : 'border-dashed border-zinc-300'">
                    <p x-show="!lu" class="text-zinc-500">En attente d’un scan…</p>
                    <div x-show="lu" style="display:none"><p class="font-semibold text-zinc-900">Le lecteur marche.</p><p class="ind-mono text-lg break-all" x-text="lu"></p></div>
                </div>
                <p class="text-xs text-zinc-500">À faire une seule fois : le lecteur se reconnecte ensuite tout seul. Un lecteur USB marche aussi, sans réglage.</p>
            </div>
            <div class="p-4 pt-0"><button type="button" x-on:click="help = false" class="w-full rounded-lg bg-[#ffcc00] px-4 py-3 font-semibold text-zinc-900">Terminé</button></div>
        </div>
    </div>
</div>
