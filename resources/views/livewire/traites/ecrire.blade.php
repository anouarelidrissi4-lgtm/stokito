{{-- Écrire une traite: a GET form that opens the PDF (Premium, 2026-12-16) --}}
<div class="py-6 px-4 sm:px-6 lg:px-8 max-w-4xl">
    @include('livewire.partials.cheques-tabs', ['tab' => 'traites'])
    <h1 class="text-2xl font-bold text-gray-900 mb-1">Écrire une traite</h1>
    <p class="text-sm text-gray-500 mb-4">Remplissez, puis imprimez : le montant est écrit en lettres pour vous.</p>

    <div wire:ignore class="bg-white shadow rounded-lg p-6"
         x-data="{ list: @js($clients), sel: @js($v['client_id']), tire: @js($v['tire']), adresse: @js($v['adresse']), ice: @js($v['ice']),
                   pick() { const c = this.list.find(x => x.id == this.sel); if (c) { this.tire = c.nom; this.adresse = c.adresse; this.ice = c.ice } } }">
        <form method="GET" action="{{ route('traites.imprimer') }}" target="_blank" class="grid grid-cols-1 sm:grid-cols-2 gap-4" data-sp="traite-form">
            <div class="sm:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1">Client (le tiré)</label>
                <select x-model="sel" @change="pick()" class="w-full rounded-md border-gray-300 text-sm">
                    <option value="">— Choisir un client, ou taper le nom plus bas —</option>
                    <template x-for="c in list" :key="c.id"><option :value="c.id" x-text="c.nom"></option></template>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Nom du tiré</label>
                <input name="tire" x-model="tire" required class="w-full rounded-md border-gray-300 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">ICE du tiré</label>
                <input name="ice" x-model="ice" class="w-full rounded-md border-gray-300 text-sm">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1">Adresse du tiré</label>
                <input name="adresse" x-model="adresse" class="w-full rounded-md border-gray-300 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Montant ({{ \App\Models\Societe::current()->currency }})</label>
                <input name="montant" value="{{ $v['montant'] }}" inputmode="decimal" required class="w-full rounded-md border-gray-300 text-sm text-right">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Échéance</label>
                <input name="echeance" type="date" value="{{ $v['echeance'] }}" required class="w-full rounded-md border-gray-300 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Lieu de création</label>
                <input name="lieu" value="{{ $v['lieu'] }}" class="w-full rounded-md border-gray-300 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Date de création</label>
                <input name="date" type="date" value="{{ $v['date'] }}" class="w-full rounded-md border-gray-300 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">N° de la traite</label>
                <input name="numero" value="{{ $v['numero'] }}" class="w-full rounded-md border-gray-300 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Domiciliation du tiré (banque / RIB)</label>
                <input name="banque" value="{{ $v['banque'] }}" class="w-full rounded-md border-gray-300 text-sm">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1">Valeur en (facultatif)</label>
                <input name="motif" value="{{ $v['motif'] }}" placeholder="Marchandises, facture n°…" class="w-full rounded-md border-gray-300 text-sm">
            </div>
            <div class="sm:col-span-2 flex justify-end">
                <button type="submit" class="inline-flex items-center gap-1.5 h-10 px-5 rounded-lg bg-[#16a34a] text-white text-sm font-semibold hover:bg-[#15803d]"><x-sp-icon name="printer" class="w-4 h-4" /> Imprimer la traite (PDF)</button>
            </div>
        </form>
    </div>
</div>
