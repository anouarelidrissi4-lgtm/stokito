{{-- Écrire une traite: a GET form that opens the PDF (Premium, 2026-12-16) --}}
<div class="py-6 px-4 sm:px-6 lg:px-8 max-w-4xl">
    @include('livewire.partials.cheques-tabs', ['tab' => 'traites'])
    <h1 class="text-2xl font-bold text-gray-900 mb-1">Écrire une traite</h1>
    <p class="text-sm text-gray-500 mb-4">Remplissez, puis imprimez : le montant est écrit en lettres pour vous.</p>

    <div wire:ignore class="bg-white shadow rounded-lg p-6"
         x-data="{ list: @js($clients), sel: @js($v['client_id']), tire: @js($v['tire']), adresse: @js($v['adresse']), ice: @js($v['ice']),
                   papier: 'lcn', dx: localStorage.getItem('lcn_dx') || '0', dy: localStorage.getItem('lcn_dy') || '0',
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
                <input name="banque" value="{{ $v['banque'] }}" list="tr-banques" autocomplete="off" placeholder="Choisir la banque dans la liste, ou taper le RIB" class="w-full rounded-md border-gray-300 text-sm">
                <datalist id="tr-banques">@foreach (\App\Support\Banks::for() as $b)<option value="{{ $b }}">@endforeach</datalist>
            </div>
            <div class="sm:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1">La cause (facultatif)</label>
                <input name="motif" value="{{ $v['motif'] }}" placeholder="Facture n° 25558, vente de marchandises…" class="w-full rounded-md border-gray-300 text-sm">
            </div>
            <div class="sm:col-span-2 rounded-lg bg-[#fffbeb] border border-amber-200 p-3" data-sp="traite-papier">
                <p class="text-sm font-medium text-gray-800 mb-2">Papier</p>
                <label class="flex items-start gap-2 text-sm text-gray-800 cursor-pointer"><input type="radio" name="papier" value="lcn" x-model="papier" class="mt-1"> <span><b>LCN de la banque</b> (200 × 105 mm, format officiel de Bank Al-Maghrib) : seuls les champs à remplir sont imprimés, chacun à sa place.</span></label>
                <label class="flex items-start gap-2 text-sm text-gray-800 cursor-pointer mt-1"><input type="radio" name="papier" value="a4" x-model="papier" class="mt-1"> <span><b>Page A4</b> : une traite complète sur papier blanc.</span></label>
                <div x-show="papier === 'lcn'" class="mt-3 flex flex-wrap items-end gap-3">
                    <div><label class="block text-xs font-medium text-gray-600 mb-1">Décalage horizontal (mm)</label><input name="dx" x-model="dx" @input="localStorage.setItem('lcn_dx', dx)" inputmode="decimal" class="w-24 rounded-md border-gray-300 text-sm text-right"></div>
                    <div><label class="block text-xs font-medium text-gray-600 mb-1">Décalage vertical (mm)</label><input name="dy" x-model="dy" @input="localStorage.setItem('lcn_dy', dy)" inputmode="decimal" class="w-24 rounded-md border-gray-300 text-sm text-right"></div>
                    <label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer"><input type="checkbox" name="modele" value="1" class="rounded border-gray-300"> Dessiner les cases (pour tester sur papier blanc)</label>
                </div>
                <p x-show="papier === 'lcn'" class="mt-2 text-xs text-gray-500">Si l’impression est décalée sur le papier de votre banque, corrigez avec les décalages (en mm, positif = vers la droite / le bas) : ils sont gardés pour la prochaine fois.</p>
            </div>
            <div class="sm:col-span-2 flex justify-end">
                <button type="submit" class="inline-flex items-center gap-1.5 h-10 px-5 rounded-lg bg-[#16a34a] text-white text-sm font-semibold hover:bg-[#15803d]"><x-sp-icon name="printer" class="w-4 h-4" /> Imprimer la traite (PDF)</button>
            </div>
        </form>
    </div>
</div>
