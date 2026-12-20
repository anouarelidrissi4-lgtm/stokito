{{-- Magasins (2026-12-20) --}}
<div class="py-6 px-4 sm:px-6 lg:px-8 max-w-6xl">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-1">
        <h1 class="text-2xl font-bold text-gray-900">Magasins</h1>
        <div class="flex flex-wrap gap-2">
            @if ($enabled)
                <a href="{{ route('transferts.index') }}" wire:navigate data-sp="magasins-transferts" class="inline-flex items-center gap-1.5 h-10 px-4 rounded-lg bg-[#ffcc00] text-zinc-900 text-sm font-semibold hover:bg-[#ffd633]">Transferts de stock</a>
            @endif
            @if ($allowed && ! $full)
                <button type="button" wire:click="ajouter" data-sp="magasin-ajouter" class="inline-flex items-center gap-1.5 h-10 px-4 rounded-lg bg-[#16a34a] text-white text-sm font-semibold hover:bg-[#15803d]">+ Ajouter un magasin</button>
            @endif
        </div>
    </div>
    <p class="text-sm text-gray-500 mb-4">Chaque magasin a son propre stock. Le stock total d’un produit est la somme de ses magasins ; le magasin actif se choisit en haut de l’écran.</p>

    @if ($allowed && $full)
        <p class="mb-3 rounded-lg bg-amber-50 border border-amber-200 px-3 py-2 text-sm text-amber-900" data-sp="magasins-limite">Votre compte comprend {{ $limit }} magasins. Pour en ajouter d’autres, <a href="https://wa.me/212676035777?text={{ rawurlencode('Bonjour, je souhaite ajouter un magasin supplémentaire sur Stokito (compte : '.auth()->user()->identifiant().').') }}" target="_blank" rel="noopener" class="font-semibold underline">contactez-nous sur WhatsApp</a>.</p>
    @endif
    @if (session('success'))<p class="mb-3 rounded-lg bg-green-50 border border-green-200 px-3 py-2 text-sm text-green-800">{{ session('success') }}</p>@endif
    @if (session('error'))<p class="mb-3 rounded-lg bg-red-50 border border-red-200 px-3 py-2 text-sm text-red-800">{{ session('error') }}</p>@endif

    @if (! $allowed && ! $enabled)
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8 max-w-2xl" data-sp="magasins-locked">
            <p class="text-lg font-bold text-slate-900">Plusieurs magasins : plans Pro et Premium</p>
            <p class="mt-1 text-sm text-slate-500">Ajoutez un deuxième magasin, ou un dépôt : stock séparé pour chacun, transferts entre eux, caisse et documents au nom du magasin actif.</p>
            <a href="{{ route('abonnement') }}" wire:navigate class="mt-5 inline-flex items-center gap-2 h-11 px-5 rounded-lg bg-[#16a34a] text-white text-sm font-semibold hover:bg-[#15803d]">Voir les plans</a>
        </div>
    @else
        <div class="bg-white shadow rounded-lg overflow-hidden mb-6">
            <table class="min-w-full text-sm">
                <thead class="sp-head"><tr>
                    <th class="px-4 py-3 text-start text-xs font-semibold uppercase">Magasin</th>
                    <th class="px-4 py-3 text-start text-xs font-semibold uppercase hidden sm:table-cell">Adresse</th>
                    <th class="px-4 py-3 text-start text-xs font-semibold uppercase hidden sm:table-cell">Téléphone</th>
                    <th class="px-4 py-3"></th>
                </tr></thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($magasins as $m)
                        <tr wire:key="mg-{{ $m->id }}" class="{{ $m->actif ? '' : 'opacity-60' }}">
                            <td class="px-4 py-3 font-medium text-gray-900">{{ $m->name }}
                                @if ($m->is_default)<span class="ml-1 text-[11px] font-semibold px-1.5 py-0.5 rounded bg-zinc-100 text-zinc-700">principal</span>@endif
                                @unless ($m->actif)<span class="ml-1 text-[11px] font-semibold px-1.5 py-0.5 rounded bg-amber-100 text-amber-800">archivé</span>@endunless
                            </td>
                            <td class="px-4 py-3 text-gray-600 hidden sm:table-cell">{{ $m->address }}</td>
                            <td class="px-4 py-3 text-gray-600 hidden sm:table-cell">{{ $m->phone }}</td>
                            <td class="px-4 py-3 text-end whitespace-nowrap">
                                <button type="button" wire:click="editer({{ $m->id }})" class="text-sm font-semibold text-zinc-700 hover:underline">Modifier</button>
                                @unless ($m->is_default)
                                    @if ($m->actif)
                                        <button type="button" wire:click="archiver({{ $m->id }})" wire:confirm="Archiver ce magasin ?" class="ml-3 text-sm font-semibold text-red-700 hover:underline">Archiver</button>
                                    @else
                                        <button type="button" wire:click="restaurer({{ $m->id }})" class="ml-3 text-sm font-semibold text-green-700 hover:underline">Réactiver</button>
                                    @endif
                                @endunless
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-6 text-center text-gray-500">Un seul magasin pour le moment. Ajoutez-en un deuxième : le stock actuel reste dans le magasin principal.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($enabled)
            <h2 class="text-lg font-bold text-gray-900 mb-2">Stock par magasin</h2>
            <div class="bg-white shadow rounded-lg overflow-hidden" data-sp="magasins-stock">
                <div class="sp-band p-4 border-b"><input wire:model.live.debounce.300ms="search" type="search" placeholder="Chercher un produit…" class="w-full sm:w-72 rounded-md border-gray-300 text-sm"></div>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="sp-head"><tr>
                            <th class="px-4 py-3 text-start text-xs font-semibold uppercase">Produit</th>
                            @foreach ($magasins->where('actif', true) as $m)<th class="px-4 py-3 text-end text-xs font-semibold uppercase whitespace-nowrap">{{ $m->name }}</th>@endforeach
                            <th class="px-4 py-3 text-end text-xs font-semibold uppercase">Total</th>
                        </tr></thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($lignes as $l)
                                <tr wire:key="ps-{{ $l['p']->id }}">
                                    <td class="px-4 py-2.5"><span class="font-medium text-gray-900">{{ $l['p']->name }}</span> <span class="text-xs text-gray-500">{{ $l['p']->reference }}</span></td>
                                    @foreach ($magasins->where('actif', true) as $m)<td class="px-4 py-2.5 text-end tabular-nums {{ $l['par'][$m->id] <= 0 ? 'text-gray-400' : 'text-gray-900' }}">{{ \App\Support\Fmt::qty($l['par'][$m->id]) }}</td>@endforeach
                                    <td class="px-4 py-2.5 text-end tabular-nums font-semibold">{{ \App\Support\Fmt::qty($l['p']->stock_qty) }} <span class="text-xs font-normal text-gray-500">{{ $l['p']->unit }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="{{ 2 + $magasins->where('actif', true)->count() }}" class="px-4 py-6 text-center text-gray-500">Aucun produit.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    @endif

    @if ($showModal)
        <div class="fixed inset-0 bg-black/40 flex items-end sm:items-center justify-center z-50" x-data="{ bd: false }" @mousedown="bd = $event.target === $el" @click.self="if (bd) $wire.set('showModal', false); bd = false">
            <div class="bg-white rounded-t-2xl sm:rounded-xl shadow-xl p-5 w-full max-w-md max-h-[92vh] overflow-y-auto" data-sp="magasin-modal">
                <h2 class="text-lg font-semibold mb-4 text-gray-900">{{ $editId ? 'Modifier le magasin' : 'Nouveau magasin' }}</h2>
                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Nom</label>
                        <input wire:model="name" type="text" placeholder="Ex. Magasin Casablanca" class="w-full rounded-md border-gray-300 text-sm">
                        @error('name') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Adresse (facultatif)</label>
                        <input wire:model="address" type="text" class="w-full rounded-md border-gray-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Téléphone (facultatif)</label>
                        <input wire:model="phone" type="text" class="w-full rounded-md border-gray-300 text-sm">
                    </div>
                </div>
                @unless ($editId || $enabled)
                    <p class="mt-3 text-xs text-gray-500">Le stock que vous avez déjà reste dans le magasin principal ; vous le répartirez ensuite avec un transfert.</p>
                @endunless
                <div class="flex justify-end gap-2 mt-5">
                    <button type="button" wire:click="$set('showModal', false)" class="h-10 px-5 rounded-lg bg-[#d92d20] text-sm font-semibold text-white hover:bg-[#b42318]">Annuler</button>
                    <button type="button" wire:click="enregistrer" class="h-10 px-5 rounded-lg bg-[#16a34a] text-white text-sm font-semibold hover:bg-[#15803d]">Enregistrer</button>
                </div>
            </div>
        </div>
    @endif
</div>
