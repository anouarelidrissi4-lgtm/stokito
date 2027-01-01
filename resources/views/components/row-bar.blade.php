{{-- what to do with the selected rows --}}
<div x-data x-cloak x-show="$store.rows.ids.length" class="sp-pick-bar fixed z-[65] inset-x-3 {{ \App\Support\Impersonation::active() ? 'bottom-24' : 'bottom-3' }} sm:inset-x-auto sm:left-1/2 sm:-translate-x-1/2 sm:w-max sm:max-w-[95vw] flex flex-wrap items-center justify-center gap-2 rounded-xl bg-zinc-900 px-4 py-2.5 text-sm text-white shadow-2xl print:hidden">
    <span class="font-semibold me-1" x-text="$store.rows.ids.length + ($store.rows.ids.length > 1 ? ' sélectionnés' : ' sélectionné')"></span>
    <button type="button" x-show="$store.rows.ids.length < $store.rows.total()" x-on:click="$store.rows.all(true)" class="h-9 px-3 rounded-lg border border-zinc-600 font-semibold">Tout sélectionner</button>
    {{-- products list of a company that uses série / couleur: set them on all the ticked rows --}}
    <button type="button" x-show="$store.rows.ids.length && document.querySelector('main [data-lot]')" x-on:click="window.Livewire.find(document.querySelector('main [data-lot]').getAttribute('wire:id')).call('ouvrirLot', $store.rows.ids.map(Number))" class="inline-flex items-center gap-1.5 h-9 px-3 rounded-lg bg-[#ffcc00] text-zinc-900 font-semibold">Marque / Série / Couleur</button>
    <button type="button" x-on:click="$store.rows.print()" class="sp-dl inline-flex items-center gap-1.5 h-9 px-3 rounded-lg bg-white text-zinc-900 font-semibold"><x-sp-icon name="printer" class="w-4 h-4" /> Imprimer</button>
    <button type="button" x-on:click="$store.rows.excel()" class="sp-dl inline-flex items-center gap-1.5 h-9 px-3 rounded-lg bg-[#107c41] font-semibold">Exporter Excel</button>
    <button type="button" x-show="$store.rows.deletable().length" x-on:click="$store.rows.remove()" class="inline-flex items-center gap-1.5 h-9 px-3 rounded-lg bg-[#d92d20] font-semibold"><x-sp-icon name="trash" class="w-4 h-4" /> Supprimer</button>
    <button type="button" x-on:click="$store.rows.clear()" class="h-9 px-2 underline text-zinc-300">Désélectionner</button>
</div>
