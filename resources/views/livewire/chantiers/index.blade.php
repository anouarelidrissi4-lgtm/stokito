<div class="p-4 sm:p-6 lg:p-8 max-w-6xl">
    @php $money = fn ($v) => \App\Support\Fmt::money($v); @endphp
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Chantiers</h1>
            <p class="text-sm text-slate-500">Suivez ce que chaque chantier rapporte et coûte : factures, achats, dépenses et main d’œuvre.</p>
        </div>
        <button type="button" wire:click="create" class="inline-flex items-center gap-1.5 rounded-lg bg-[#16a34a] px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-[#15803d]">
            <x-sp-icon name="plus" class="w-4 h-4" /> Ajouter un chantier
        </button>
    </div>

    @if (session('success'))
        <div class="mb-4 rounded-lg bg-green-50 border border-green-200 px-4 py-2 text-sm text-green-800">{{ session('success') }}</div>
    @endif

    @error('delete') <div class="mb-4 rounded-lg bg-red-50 border border-red-200 px-4 py-2 text-sm text-red-800">{{ $message }}</div> @enderror

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-4">
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-xs font-semibold text-slate-500">Facturé HT</div>
            <div class="mt-1 text-2xl font-bold text-slate-900">{{ $money($tot['revenus']) }} <span class="text-sm font-medium text-slate-400">{{ $currency }}</span></div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-xs font-semibold text-slate-500">Coûts HT</div>
            <div class="mt-1 text-2xl font-bold text-slate-900">{{ $money($tot['couts']) }} <span class="text-sm font-medium text-slate-400">{{ $currency }}</span></div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-xs font-semibold text-slate-500">Marge</div>
            <div class="mt-1 text-2xl font-bold {{ $tot['marge'] < 0 ? 'text-red-600' : 'text-green-700' }}">{{ $money($tot['marge']) }} <span class="text-sm font-medium text-slate-400">{{ $currency }}</span></div>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="sp-band p-4 border-b border-slate-100 flex flex-wrap gap-2">
            <select wire:model.live="filtre" class="rounded-md border-gray-300 text-sm" aria-label="Statut">
                <option value="en_cours">En cours</option>
                <option value="termine">Terminés</option>
                <option value="tout">Tous</option>
            </select>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-4 py-3 text-start text-xs font-semibold text-slate-500">Chantier</th>
                        <th class="px-4 py-3 text-end text-xs font-semibold text-slate-500">Facturé HT</th>
                        <th class="px-4 py-3 text-end text-xs font-semibold text-slate-500">Coûts HT</th>
                        <th class="px-4 py-3 text-end text-xs font-semibold text-slate-500">Marge</th>
                        <th class="px-4 py-3 text-start text-xs font-semibold text-slate-500">Budget</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($rows as $r)
                        @php $c = $r['c']; $s = $r['s']; @endphp
                        <tr wire:key="ch-{{ $c->id }}" class="hover:bg-slate-50">
                            <td class="px-4 py-3 text-sm">
                                <a href="{{ route('chantiers.show', $c->id) }}" wire:navigate class="font-semibold text-slate-900 hover:underline">{{ $c->nom }}</a>
                                @if ($c->statut === 'termine') <span class="ms-1 rounded bg-slate-100 px-1.5 py-0.5 text-[11px] font-semibold text-slate-600">Terminé</span> @endif
                                <div class="text-xs text-slate-400">{{ collect([$c->client?->name, $c->adresse])->filter()->implode(' · ') }}</div>
                            </td>
                            <td class="px-4 py-3 text-sm text-end whitespace-nowrap">{{ $money($s['revenus_ht']) }}</td>
                            <td class="px-4 py-3 text-sm text-end whitespace-nowrap">{{ $money($s['couts']) }}</td>
                            <td class="px-4 py-3 text-sm text-end whitespace-nowrap font-semibold {{ $s['marge'] < 0 ? 'text-red-600' : 'text-green-700' }}">{{ $money($s['marge']) }}</td>
                            <td class="px-4 py-3 text-sm whitespace-nowrap">
                                @if ($s['budget'] === null)
                                    <span class="text-slate-400">—</span>
                                @else
                                    <div class="text-xs text-slate-600">{{ $money($s['budget']) }}</div>
                                    <div class="mt-1 h-1.5 w-28 rounded bg-slate-100"><div class="h-1.5 rounded {{ $s['alerte'] === 'depasse' ? 'bg-red-500' : ($s['alerte'] === 'proche' ? 'bg-[#ffcc00]' : 'bg-green-500') }}" style="width: {{ min(100, (float) $s['budget_pct']) }}%"></div></div>
                                    @if ($s['alerte'] === 'depasse') <div class="mt-0.5 text-[11px] font-semibold text-red-600" data-sp="budget-depasse">Budget dépassé</div>
                                    @elseif ($s['alerte'] === 'proche') <div class="mt-0.5 text-[11px] font-semibold text-amber-700" data-sp="budget-proche">Budget presque atteint</div> @endif
                                @endif
                            </td>
                            <td class="px-4 py-3 text-end whitespace-nowrap text-sm">
                                <a href="{{ route('chantiers.show', $c->id) }}" wire:navigate class="font-semibold text-slate-700 hover:underline">Voir</a>
                                <button type="button" wire:click="edit({{ $c->id }})" class="ms-3 text-slate-600 hover:underline">Modifier</button>
                                <button type="button" wire:click="delete({{ $c->id }})" wire:confirm="Supprimer ce chantier ? Les factures, dépenses et pointages liés restent, sans chantier." class="ms-3 text-red-600 hover:underline">Supprimer</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-10 text-center text-sm text-slate-400">Aucun chantier pour le moment.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($showModal)
        <div class="fixed inset-0 bg-black/40 flex items-start sm:items-center justify-center z-50 overflow-y-auto p-4" x-data="{ bd: false }" @mousedown="bd = $event.target === $el" @click.self="if (bd) $wire.set('showModal', false); bd = false">
            <form wire:submit="save" class="bg-white rounded-lg shadow-xl p-6 w-full max-w-lg">
                <h2 class="text-lg font-semibold mb-4 text-gray-900">{{ $editId ? 'Modifier le chantier' : 'Nouveau chantier' }}</h2>
                <div class="grid grid-cols-2 gap-3">
                    <div class="col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Nom du chantier</label>
                        <input wire:model="nom" type="text" maxlength="150" class="w-full rounded-md border-gray-300 text-sm" autofocus>
                        @error('nom') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Client (facultatif)</label>
                        <select wire:model="client_id" class="w-full rounded-md border-gray-300 text-sm">
                            <option value="">—</option>
                            @foreach ($clients as $cl) <option value="{{ $cl->id }}">{{ $cl->name }}</option> @endforeach
                        </select>
                        @error('client_id') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Adresse</label>
                        <input wire:model="adresse" type="text" maxlength="255" class="w-full rounded-md border-gray-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Début</label>
                        <input wire:model="date_debut" type="date" class="w-full rounded-md border-gray-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Fin</label>
                        <input wire:model="date_fin" type="date" class="w-full rounded-md border-gray-300 text-sm">
                        @error('date_fin') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Budget (coûts prévus, HT)</label>
                        <input wire:model="budget" type="number" step="0.01" min="0" class="w-full rounded-md border-gray-300 text-sm">
                        @error('budget') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Statut</label>
                        <select wire:model="statut" class="w-full rounded-md border-gray-300 text-sm">
                            <option value="en_cours">En cours</option>
                            <option value="termine">Terminé</option>
                        </select>
                    </div>
                    <div class="col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
                        <textarea wire:model="notes" rows="2" class="w-full rounded-md border-gray-300 text-sm"></textarea>
                    </div>
                </div>
                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" wire:click="$set('showModal', false)" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Annuler</button>
                    <button type="submit" class="rounded-lg bg-[#16a34a] px-4 py-2 text-sm font-semibold text-white hover:bg-[#15803d]">Enregistrer</button>
                </div>
            </form>
        </div>
    @endif
</div>
