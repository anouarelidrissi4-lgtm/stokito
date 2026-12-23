<div class="p-4 sm:p-6 lg:p-8 max-w-6xl">
    @php $money = fn ($v) => \App\Support\Fmt::money($v); $th = 'px-4 py-3 text-start text-xs font-semibold text-slate-500'; $thr = 'px-4 py-3 text-end text-xs font-semibold text-slate-500'; @endphp
    <div class="flex flex-wrap items-center justify-between gap-2">
        <a href="{{ route('chantiers.index') }}" wire:navigate class="text-sm text-slate-500 hover:underline">← Tous les chantiers</a>
        <a href="{{ route('chantiers.pdf', $c->id) }}" target="_blank" class="sp-dl inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Rapport PDF</a>
    </div>
    @if (session('success'))
        <div class="mt-3 rounded-lg bg-green-50 border border-green-200 px-4 py-2 text-sm text-green-800">{{ session('success') }}</div>
    @endif
    <div class="mt-2 mb-6">
        <h1 class="text-2xl font-bold text-slate-900">{{ $c->nom }} @if ($c->statut === 'termine') <span class="ms-1 align-middle rounded bg-slate-100 px-1.5 py-0.5 text-xs font-semibold text-slate-600">Terminé</span> @endif</h1>
        <p class="text-sm text-slate-500">{{ collect([$c->client?->name, $c->adresse, $c->date_debut?->format('d/m/Y'), $c->date_fin?->format('d/m/Y')])->filter()->implode(' · ') }}</p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-xs font-semibold text-slate-500">Facturé HT</div>
            <div class="mt-1 text-2xl font-bold text-slate-900">{{ $money($s['revenus_ht']) }} <span class="text-sm font-medium text-slate-400">{{ $currency }}</span></div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-xs font-semibold text-slate-500">Coûts HT</div>
            <div class="mt-1 text-2xl font-bold text-slate-900">{{ $money($s['couts']) }} <span class="text-sm font-medium text-slate-400">{{ $currency }}</span></div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-xs font-semibold text-slate-500">Marge</div>
            <div class="mt-1 text-2xl font-bold {{ $s['marge'] < 0 ? 'text-red-600' : 'text-green-700' }}">{{ $money($s['marge']) }} <span class="text-sm font-medium text-slate-400">{{ $currency }}</span></div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-xs font-semibold text-slate-500">Budget</div>
            @if ($s['budget'] === null)
                <div class="mt-1 text-2xl font-bold text-slate-300">—</div>
            @else
                <div class="mt-1 text-2xl font-bold text-slate-900">{{ $money($s['budget']) }} <span class="text-sm font-medium text-slate-400">{{ $currency }}</span></div>
                @if ($s['alerte'] === 'depasse') <div class="mt-1 text-xs font-semibold text-red-600" data-sp="budget-depasse">Budget dépassé</div>
                @elseif ($s['alerte'] === 'proche') <div class="mt-1 text-xs font-semibold text-amber-700" data-sp="budget-proche">Budget presque atteint</div> @endif
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-6">
        <div class="bg-white rounded-xl border border-slate-200 p-4 flex items-center justify-between">
            <span class="text-sm text-slate-600">Encaissé</span><span class="font-semibold">{{ $money($s['encaisse']) }} {{ $currency }}</span>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 flex items-center justify-between">
            <span class="text-sm text-slate-600">Reste à encaisser</span><span class="font-semibold">{{ $money($s['reste']) }} {{ $currency }}</span>
        </div>
    </div>

    {{-- sales --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden mb-5">
        <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between"><h2 class="font-semibold text-slate-900">Factures de vente</h2><span class="text-sm text-slate-500">{{ $money($s['revenus_ht']) }} HT</span></div>
        <div class="overflow-x-auto"><table class="min-w-full divide-y divide-slate-100"><thead class="bg-slate-50"><tr>
            <th class="{{ $th }}">N°</th><th class="{{ $th }}">Date</th><th class="{{ $th }}">Client</th><th class="{{ $thr }}">HT</th><th class="{{ $thr }}">TTC</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
            @forelse ($factures as $f)
                <tr><td class="px-4 py-2 text-sm"><a class="font-semibold hover:underline" href="{{ route('factures.edit', $f->id) }}" wire:navigate>{{ $f->numero }}</a></td>
                    <td class="px-4 py-2 text-sm text-slate-600">{{ $f->date?->format('d/m/Y') }}</td><td class="px-4 py-2 text-sm text-slate-600">{{ $f->client?->name }}</td>
                    <td class="px-4 py-2 text-sm text-end">{{ $money($f->total_ht) }}</td><td class="px-4 py-2 text-sm text-end">{{ $money($f->total_ttc) }}</td></tr>
            @empty
                <tr><td colspan="5" class="px-4 py-6 text-center text-sm text-slate-400">Aucune facture liée à ce chantier.</td></tr>
            @endforelse
        </tbody></table></div>
    </div>

    {{-- purchases --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden mb-5">
        <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between"><h2 class="font-semibold text-slate-900">Achats fournisseurs</h2><span class="text-sm text-slate-500">{{ $money($s['achats']) }} HT</span></div>
        <div class="overflow-x-auto"><table class="min-w-full divide-y divide-slate-100"><thead class="bg-slate-50"><tr>
            <th class="{{ $th }}">N°</th><th class="{{ $th }}">Date</th><th class="{{ $th }}">Fournisseur</th><th class="{{ $thr }}">HT</th><th class="{{ $thr }}">TTC</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
            @forelse ($achats as $a)
                <tr><td class="px-4 py-2 text-sm"><a class="font-semibold hover:underline" href="{{ route('factures-achat.edit', $a->id) }}" wire:navigate>{{ $a->numero }}</a></td>
                    <td class="px-4 py-2 text-sm text-slate-600">{{ $a->date?->format('d/m/Y') }}</td><td class="px-4 py-2 text-sm text-slate-600">{{ $a->fournisseur?->name }}</td>
                    <td class="px-4 py-2 text-sm text-end">{{ $money($a->total_ht) }}</td><td class="px-4 py-2 text-sm text-end">{{ $money($a->total_ttc) }}</td></tr>
            @empty
                <tr><td colspan="5" class="px-4 py-6 text-center text-sm text-slate-400">Aucun achat lié à ce chantier.</td></tr>
            @endforelse
        </tbody></table></div>
    </div>

    {{-- expenses --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden mb-5">
        <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between"><h2 class="font-semibold text-slate-900">Dépenses</h2><span class="text-sm text-slate-500">{{ $money($s['depenses']) }} HT</span></div>
        <div class="overflow-x-auto"><table class="min-w-full divide-y divide-slate-100"><thead class="bg-slate-50"><tr>
            <th class="{{ $th }}">Date</th><th class="{{ $th }}">Libellé</th><th class="{{ $th }}">Catégorie</th><th class="{{ $thr }}">HT</th><th class="{{ $thr }}">TTC</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
            @forelse ($depenses as $d)
                <tr><td class="px-4 py-2 text-sm text-slate-600">{{ $d->date?->format('d/m/Y') }}</td><td class="px-4 py-2 text-sm font-semibold">{{ $d->libelle }}</td>
                    <td class="px-4 py-2 text-sm text-slate-600">{{ $d->categorieLabel() }}</td>
                    <td class="px-4 py-2 text-sm text-end">{{ $money($d->montant_ht) }}</td><td class="px-4 py-2 text-sm text-end">{{ $money($d->montant_ttc) }}</td></tr>
            @empty
                <tr><td colspan="5" class="px-4 py-6 text-center text-sm text-slate-400">Aucune dépense liée à ce chantier.</td></tr>
            @endforelse
        </tbody></table></div>
    </div>

    {{-- labour --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden mb-5">
        <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between"><h2 class="font-semibold text-slate-900">Main d’œuvre</h2><span class="text-sm text-slate-500">{{ $money($s['main_oeuvre']) }}</span></div>
        <div class="overflow-x-auto"><table class="min-w-full divide-y divide-slate-100"><thead class="bg-slate-50"><tr>
            <th class="{{ $th }}">Employé</th><th class="{{ $thr }}">Jours</th><th class="{{ $thr }}">Tarif / jour</th><th class="{{ $thr }}">Coût</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
            @forelse ($mo['rows'] as $r)
                <tr><td class="px-4 py-2 text-sm"><span class="font-semibold">{{ $r['nom'] }}</span> <span class="text-xs text-slate-400">{{ $r['poste'] }}</span></td>
                    <td class="px-4 py-2 text-sm text-end">{{ \App\Support\Fmt::qty($r['jours']) }}</td><td class="px-4 py-2 text-sm text-end">{{ $money($r['tarif']) }}</td><td class="px-4 py-2 text-sm text-end">{{ $money($r['cout']) }}</td></tr>
            @empty
                <tr><td colspan="4" class="px-4 py-6 text-center text-sm text-slate-400">Aucun pointage lié à ce chantier.</td></tr>
            @endforelse
        </tbody></table></div>
        <p class="px-4 py-3 text-xs text-slate-500 border-t border-slate-100">Main d’œuvre estimée : jours pointés sur ce chantier × tarif journalier de l’employé (semaine ÷ 6, mois ÷ 26).</p>
    </div>

    {{-- stock exits --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden mb-5" data-sp="sorties">
        <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between"><h2 class="font-semibold text-slate-900">Sorties de stock</h2><span class="text-sm text-slate-500">{{ $money($s['sorties']) }}</span></div>
        <form wire:submit="sortir" class="p-4 grid grid-cols-1 sm:grid-cols-12 gap-3 items-start border-b border-slate-100">
            <div class="sm:col-span-5">
                <label class="block text-xs font-semibold text-slate-500 mb-1">Produit</label>
                <x-search-select model="product_id" :options="$productOptions" placeholder="Rechercher un produit…" empty="Aucun produit trouvé." />
                @error('product_id') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-500 mb-1">Quantité</label>
                <input wire:model="quantite" type="number" step="0.001" min="0" class="w-full rounded-md border-gray-300 text-sm">
                @error('quantite') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-500 mb-1">Date</label>
                <input wire:model="date_sortie" type="date" class="w-full rounded-md border-gray-300 text-sm">
            </div>
            <div class="sm:col-span-3 sm:pt-5">
                <button type="submit" class="w-full rounded-lg bg-[#16a34a] px-4 py-2 text-sm font-semibold text-white hover:bg-[#15803d]">Sortir du stock</button>
            </div>
        </form>
        <div class="overflow-x-auto"><table class="min-w-full divide-y divide-slate-100"><thead class="bg-slate-50"><tr>
            <th class="{{ $th }}">Date</th><th class="{{ $th }}">Produit</th><th class="{{ $thr }}">Quantité</th><th class="{{ $thr }}">Coût unitaire</th><th class="{{ $thr }}">Coût</th><th class="px-4 py-3"></th></tr></thead>
            <tbody class="divide-y divide-slate-100">
            @forelse ($sorties as $so)
                <tr wire:key="so-{{ $so->id }}"><td class="px-4 py-2 text-sm text-slate-600">{{ $so->date?->format('d/m/Y') }}</td><td class="px-4 py-2 text-sm font-semibold">{{ $so->product?->name }}</td>
                    <td class="px-4 py-2 text-sm text-end">{{ \App\Support\Fmt::qty($so->quantity) }}</td><td class="px-4 py-2 text-sm text-end">{{ $money($so->cout_unitaire) }}</td><td class="px-4 py-2 text-sm text-end">{{ $money($so->cout) }}</td>
                    <td class="px-4 py-2 text-end"><button type="button" wire:click="supprimerSortie({{ $so->id }})" wire:confirm="Supprimer cette sortie ? Le stock sera remis." class="text-sm text-red-600 hover:underline">Supprimer</button></td></tr>
            @empty
                <tr><td colspan="6" class="px-4 py-6 text-center text-sm text-slate-400">Aucune sortie de stock pour ce chantier.</td></tr>
            @endforelse
        </tbody></table></div>
        <p class="px-4 py-3 text-xs text-slate-500 border-t border-slate-100">Matériaux pris dans le stock pour ce chantier, valorisés au prix d’achat du jour. Ne comptez pas deux fois un achat déjà lié au chantier.</p>
    </div>
</div>
