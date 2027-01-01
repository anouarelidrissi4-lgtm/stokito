<div class="py-6 px-4 sm:px-6 lg:px-8" data-xlsx @if (auth()->user()->hasPermission('produits_edition') && array_diff(\App\Support\ProductFormFields::OPT_IN, $hiddenFields)) data-lot @endif x-on:lot-applique.window="$store.rows.clear()" x-data="{
        printUrl() { return '{{ route('products.print') }}?' + new URLSearchParams({ q: this.$wire.search || '', categorie: this.$wire.categoryFilter || '', marque: this.$wire.brandFilter || '', serie: this.$wire.serieFilter || '', couleur: this.$wire.couleurFilter || '', depot: this.$wire.depotFilter || '', photo: this.$wire.photoFilter || '', cols: this.$wire.columns.filter(c => c.visible).map(c => c.key).join(',') }) }
    }">
    @php
        $canBuy = auth()->user()->hasPermission('produits_prix_achat');
        $canMarge = $canBuy && auth()->user()->hasPermission('marges');
        $fmtTot = fn ($v) => \App\Support\Fmt::money($v);
        $totNote = 'Stock actuel ('.$totals['n'].' produit(s)'.($search !== '' || $categoryFilter !== '' ? ', selon la recherche' : '').') : quantité × prix. Marge = vente HT − achat.';
    @endphp
    <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3 mb-4">
        <h1 class="text-2xl font-bold text-gray-900 shrink-0">{{ __('Produits') }}</h1>
        <div class="grid gap-2 grid-cols-1 sm:grid-cols-3 xl:flex xl:gap-3" title="{{ $totNote }}">
            @if ($canBuy)
            <div class="rounded-xl border border-zinc-200 bg-white shadow-sm px-4 py-2 flex sm:block items-baseline justify-between gap-2 xl:min-w-[190px]">
                <div class="text-xs font-medium text-zinc-500">Total d'achat</div>
                <div class="text-base sm:text-lg font-bold text-zinc-900 tabular-nums whitespace-nowrap">{{ $fmtTot($totals['achat']) }} <span class="text-xs font-medium text-zinc-400">{{ $currency }}</span></div>
            </div>
            @endif
            <div class="rounded-xl border border-zinc-200 bg-white shadow-sm px-4 py-2 flex sm:block items-baseline justify-between gap-2 xl:min-w-[190px]">
                <div class="text-xs font-medium text-zinc-500">Total prix de vente TTC</div>
                <div class="text-base sm:text-lg font-bold text-zinc-900 tabular-nums whitespace-nowrap">{{ $fmtTot($totals['vente']) }} <span class="text-xs font-medium text-zinc-400">{{ $currency }}</span></div>
            </div>
            @if ($canMarge)
            <div class="rounded-xl border border-zinc-200 bg-white shadow-sm px-4 py-2 flex sm:block items-baseline justify-between gap-2 xl:min-w-[190px]">
                <div class="text-xs font-medium text-zinc-500">Total marge <span class="text-zinc-400">(HT)</span></div>
                <div class="text-base sm:text-lg font-bold tabular-nums whitespace-nowrap {{ $totals['marge'] < 0 ? 'text-red-600' : 'text-emerald-700' }}">{{ $fmtTot($totals['marge']) }} <span class="text-xs font-medium text-zinc-400">{{ $currency }}</span></div>
            </div>
            @endif
        </div>
    </div>


    <div class="bg-white shadow rounded-lg">
        <div class="sp-band rounded-t-lg p-4 border-b flex flex-col lg:flex-row lg:items-center justify-between gap-3 print:hidden">
            <div>
                <h2 class="text-lg font-bold text-gray-900">{{ __('Liste des produits') }}</h2>
                <p class="text-sm text-gray-400">{{ $totals['n'] }} produit(s)</p>
            </div>
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 w-full lg:w-auto">
                <div class="flex items-center gap-2 w-full sm:w-auto">
                    <span class="hidden xl:inline text-sm text-gray-500 whitespace-nowrap">Recherche :</span>
                    <x-search-input type="search" placeholder="Référence, désignation ou code-barres" class="flex-1 min-w-0 w-full sm:w-72 rounded-md border-gray-300 text-sm" />
                    <x-barcode-scanner on-scan="onBarcodeSearch" label="Scanner" compact />
                </div>
                @if ($depots)
                <select wire:model.live="depotFilter" aria-label="Filtrer par dépôt" class="w-full sm:w-44 rounded-md border-gray-300 text-sm">
                    <option value="">Tous les dépôts</option>
                    @foreach ($depots as $d)<option value="{{ $d }}">{{ $d }}</option>@endforeach
                    <option value="__none">Sans dépôt</option>
                </select>
                @endif
                @if ($hasPhotos)
                <select wire:model.live="photoFilter" aria-label="Filtrer par photo" class="w-full sm:w-44 rounded-md border-gray-300 text-sm">
                    <option value="">Photo : tous</option>
                    <option value="avec">Avec photo</option>
                    <option value="sans">Sans photo</option>
                </select>
                @endif
                @if (! in_array('serie', $hiddenFields) || ! in_array('couleur', $hiddenFields))
                    @if (! in_array('brand', $hiddenFields))
                    <select wire:model.live="brandFilter" aria-label="Filtrer par marque" class="w-full sm:w-44 rounded-md border-gray-300 text-sm">
                        <option value="">Toutes les marques</option>
                        @foreach ($brands as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach
                    </select>
                    @endif
                    @unless (in_array('serie', $hiddenFields))
                    <select wire:model.live="serieFilter" wire:key="serie-f-{{ $brandFilter }}" aria-label="Filtrer par série" class="w-full sm:w-44 rounded-md border-gray-300 text-sm">
                        <option value="">Toutes les séries</option>
                        @foreach ($series as $v)<option value="{{ $v }}">{{ $v }}</option>@endforeach
                    </select>
                    @endunless
                    @unless (in_array('couleur', $hiddenFields))
                    <select wire:model.live="couleurFilter" wire:key="couleur-f-{{ $brandFilter }}-{{ $serieFilter }}" aria-label="Filtrer par couleur" class="w-full sm:w-44 rounded-md border-gray-300 text-sm">
                        <option value="">Toutes les couleurs</option>
                        @foreach ($couleurs as $v)<option value="{{ $v }}">{{ $v }}</option>@endforeach
                    </select>
                    @endunless
                @endif
                <div class="w-full sm:w-64" wire:key="cat-filter-{{ $categories->count() }}">
                    <x-search-select model="categoryFilter" :options="$categories->map(fn ($c) => ['id' => $c->id, 'label' => $c->name])" placeholder="Chercher une catégorie…" empty="Aucune catégorie trouvée." :live="true" />
                </div>
            </div>
        </div>

        <div class="sp-band p-4 border-b grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2 print:hidden">
            <button wire:click="create" class="col-span-2 sm:col-span-1 justify-center flex items-center gap-1.5 bg-[#16a34a] text-white px-3 py-2 rounded-lg text-sm font-semibold hover:bg-[#15803d]">
                <span>+</span> Ajouter un produit
            </button>
            <button wire:click="exportExcel" class="sp-dl justify-center flex items-center gap-1.5 bg-[#107c41] text-white border border-[#107c41] px-3 py-2 text-sm font-semibold hover:bg-[#0c6634] rounded-lg">
                <svg class="h-4 w-4" viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="3" width="20" height="18" rx="3" fill="currentColor" opacity=".25"/><path d="M8 8l8 8M16 8l-8 8" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg>
                Exporter Excel
            </button>
            <button wire:click="openImport" class="justify-center flex items-center gap-1.5 bg-white text-[#107c41] border border-[#107c41] px-3 py-2 rounded-lg text-sm font-semibold hover:bg-[#107c41]/10">
                <svg class="h-4 w-4" viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="3" width="20" height="18" rx="3" fill="currentColor" opacity=".25"/><path d="M8 8l8 8M16 8l-8 8" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg>
                Importer Excel
            </button>
            <a :href="printUrl()" target="_blank" rel="noopener" class="sp-dl justify-center flex items-center gap-1.5 bg-white text-zinc-900 border border-zinc-200 px-3 py-2 text-sm font-semibold hover:bg-zinc-100 rounded-lg">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path d="M5 4v3H4a2 2 0 00-2 2v3a2 2 0 002 2h1v2a1 1 0 001 1h8a1 1 0 001-1v-2h1a2 2 0 002-2V9a2 2 0 00-2-2h-1V4a1 1 0 00-1-1H6a1 1 0 00-1 1zm2 0h6v3H7V4zm6 10v3H7v-5h6v2z" /></svg>
                Imprimer
            </a>
            <a href="{{ route('products.labels') }}" wire:navigate class="justify-center flex items-center gap-1.5 bg-white text-zinc-900 border border-zinc-200 px-3 py-2 text-sm font-semibold hover:bg-zinc-100 rounded-lg">
                <x-sp-icon name="barcode" class="h-4 w-4" />
                Étiquettes
            </a>

            <div class="relative col-span-2 sm:col-span-1 sm:ms-auto" x-data="{ open: false, saving: false, draft: [], haut: 320,
                    show() { this.draft = JSON.parse(JSON.stringify(this.$wire.columns)); this.haut = Math.max(220, window.innerHeight - this.$el.getBoundingClientRect().bottom - 150); this.open = !this.open },
                    move(i, d) { const j = i + d; if (j < 0 || j >= this.draft.length) return; const t = this.draft[i]; this.draft[i] = this.draft[j]; this.draft[j] = t },
                    async save() { this.saving = true; await this.$wire.saveColumns(this.draft); this.saving = false; this.open = false } }">
                <button @click="show()" type="button" class="w-full sm:w-auto justify-center flex items-center gap-1.5 border border-gray-300 text-gray-700 px-3 py-2 rounded-lg text-sm font-semibold hover:bg-gray-50">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path d="M3 4a1 1 0 011-1h3a1 1 0 011 1v12a1 1 0 01-1 1H4a1 1 0 01-1-1V4zM8 4a1 1 0 011-1h3a1 1 0 011 1v12a1 1 0 01-1 1H9a1 1 0 01-1-1V4zM13 4a1 1 0 011-1h3a1 1 0 011 1v12a1 1 0 01-1 1h-3a1 1 0 01-1-1V4z" /></svg>
                    Colonnes
                    <svg class="h-3.5 w-3.5 transition-transform" :class="open && 'rotate-180'" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M5.5 7.5 10 12l4.5-4.5z"/></svg>
                </button>
                <div x-show="open" x-cloak x-transition.opacity class="sm:hidden fixed inset-0 z-40 bg-black/40" @click="open = false"></div>
                <div x-show="open" @click.outside="open = false" @keydown.escape.window="open = false" x-cloak x-transition.origin.top.right
                    class="fixed inset-x-3 top-16 bottom-4 flex flex-col sm:block sm:absolute sm:inset-x-auto sm:top-auto sm:bottom-auto sm:end-0 sm:mt-2 sm:w-[24rem] bg-white rounded-xl shadow-2xl border border-zinc-200 z-50 text-sm">
                    <div class="px-4 pt-4 pb-2">
                        <div class="font-semibold text-zinc-900">Colonnes à afficher</div>
                        <div class="text-xs text-zinc-500 mt-0.5">Cochez les colonnes et utilisez les flèches pour changer l'ordre.</div>
                    </div>
                    <ul class="px-2 flex-1 sm:flex-none min-h-0 sm:max-h-[60vh] overflow-y-auto space-y-1" :style="window.innerWidth >= 640 ? `max-height: ${haut}px` : ''">
                        <template x-for="(c, i) in draft" :key="c.key">
                            <li class="flex items-center gap-2 rounded-lg border px-2.5 py-1.5 transition-colors" :class="c.visible ? 'border-zinc-200 bg-white' : 'border-transparent bg-zinc-50'">
                                <label class="flex-1 flex items-center gap-2.5 cursor-pointer min-w-0">
                                    <input type="checkbox" x-model="c.visible" class="rounded border-zinc-300 text-zinc-900 focus:ring-[#ffcc00]">
                                    <span class="truncate" :class="c.visible ? 'text-zinc-900 font-medium' : 'text-zinc-400'" x-text="c.label"></span>
                                </label>
                                <button type="button" @click="move(i, -1)" :disabled="i === 0" class="grid place-items-center w-8 h-8 rounded-md border border-zinc-200 text-zinc-600 hover:bg-zinc-100 disabled:opacity-30" title="Monter">&uarr;</button>
                                <button type="button" @click="move(i, 1)" :disabled="i === draft.length - 1" class="grid place-items-center w-8 h-8 rounded-md border border-zinc-200 text-zinc-600 hover:bg-zinc-100 disabled:opacity-30" title="Descendre">&darr;</button>
                            </li>
                        </template>
                    </ul>
                    <div class="p-3 flex gap-2">
                        <button type="button" @click="open = false" class="px-3 py-2 rounded-lg text-zinc-600 hover:bg-zinc-100">Annuler</button>
                        <button type="button" @click="save()" :disabled="saving" class="flex-1 py-2 rounded-lg bg-[#16a34a] text-white font-semibold hover:bg-[#15803d] disabled:opacity-60" x-text="saving ? 'Enregistrement...' : 'Enregistrer'">Enregistrer</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="overflow-x-auto" style="border-radius: 0 0 .5rem .5rem">
<table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="ps-4 pe-0 py-3 w-8 print:hidden"><x-row-check-all /></th>
                    @foreach ($columns as $c)
                        @continue(! $c['visible'])
                        <th class="px-4 py-3 text-{{ $c['align'] === 'right' ? 'right' : 'left' }} text-xs font-medium text-gray-500 uppercase whitespace-nowrap">{{ $c['label'] }}</th>
                    @endforeach
                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase print:hidden">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse ($products as $product)
                    <tr wire:key="prod-{{ $product->id }}" class="{{ $loop->even ? 'bg-[#fffbeb]' : 'bg-white' }}">
                        <td class="ps-4 pe-0 py-3 w-8 print:hidden"><x-row-check :id="$product->id" /></td>
                        @foreach ($columns as $c)
                            @continue(! $c['visible'])
                            <td class="px-4 py-3 text-sm {{ $c['align'] === 'right' ? 'text-right whitespace-nowrap text-gray-700' : ($c['key'] === 'ref' ? 'font-medium text-gray-900 whitespace-nowrap' : ($c['key'] === 'name' ? 'text-gray-900 min-w-[200px]' : 'text-gray-500')) }}">@include('livewire.products.cell', ['key' => $c['key'], 'p' => $product])</td>
                        @endforeach
                        <td class="px-4 py-3 text-right print:hidden">
                            <div class="flex items-center justify-end gap-1.5">
                                <button wire:click="edit({{ $product->id }})" title="Modifier" class="h-8 w-8 flex items-center justify-center rounded-md bg-amber-400 text-white hover:bg-amber-500">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path d="M13.586 3.586a2 2 0 112.828 2.828l-.793.793-2.828-2.828.793-.793zM11.379 5.793L3 14.172V17h2.828l8.38-8.379-2.83-2.828z" /></svg>
                                </button>
                                <button wire:click="delete({{ $product->id }})" wire:confirm="Supprimer ce produit ?" title="Supprimer" class="h-8 w-8 flex items-center justify-center rounded-md bg-red-500 text-white hover:bg-red-600">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M9 2a1 1 0 00-.894.553L7.382 4H4a1 1 0 000 2v10a2 2 0 002 2h8a2 2 0 002-2V6a1 1 0 100-2h-3.382l-.724-1.447A1 1 0 0011 2H9zM7 8a1 1 0 012 0v6a1 1 0 11-2 0V8zm4-1a1 1 0 00-1 1v6a1 1 0 102 0V8a1 1 0 00-1-1z" clip-rule="evenodd" /></svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="20" class="px-6 py-8 text-center text-sm text-gray-400">Aucun produit.</td></tr>
                @endforelse
            </tbody>
        </table>
</div>
        {{-- the next rows load when this line comes near the screen; the key restarts the watch after each load --}}
        @if ($products->count() < $totals['n'])
            <div class="p-4 text-center print:hidden" wire:key="more-{{ $products->count() }}" x-intersect.margin.600px="$wire.loadMore()">
                <button type="button" wire:click="loadMore" class="text-sm font-semibold text-gray-600 hover:text-zinc-900 underline">
                    <span wire:loading.remove wire:target="loadMore">Afficher la suite ({{ $products->count() }} / {{ $totals['n'] }})</span>
                    <span wire:loading wire:target="loadMore">Chargement…</span>
                </button>
            </div>
        @endif
    </div>

    @if ($showModal)
        <div class="fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4" x-data="{ bd: false }" @mousedown="bd = $event.target === $el" @click.self="if (bd) $wire.set('showModal', false); bd = false">
            <div class="bg-white rounded-lg shadow-xl p-6 w-full max-w-2xl max-h-[90vh] overflow-y-auto">
                <div class="flex items-start justify-between gap-3 mb-4">
                    <h2 class="text-lg font-semibold text-gray-900">{{ $editingId ? 'Modifier' : 'Nouveau' }} produit</h2>
                    @if (auth()->user()->hasPermission('gestion_societe'))
                        <a href="{{ route('societe.edit') }}#champs-produit" wire:navigate class="shrink-0 text-xs font-semibold text-gray-600 underline hover:text-gray-900">Choisir les champs</a>
                        <button type="button" wire:click="basculerSimple" class="shrink-0 text-xs font-semibold text-gray-600 underline hover:text-gray-900">{{ array_diff($hiddenFields, \App\Support\ProductFormFields::OPT_IN) ? 'Tous les champs' : 'Formulaire simple' }}</button>
                    @endif
                </div>
                <div class="grid grid-cols-2 gap-3">
                    @unless (in_array('reference', $hiddenFields))
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Référence</label>
                        <input wire:model="reference" type="text" placeholder="Automatique si vide" class="w-full rounded-md border-gray-300 text-sm">
                        @error('reference') <p class="text-red-600 text-xs">{{ $message }}</p> @enderror
                    </div>
                    @endunless
                    @unless (in_array('barcode', $hiddenFields))
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Code-barres</label>
                        <div class="flex gap-2">
                            <input wire:model="barcode" type="text" class="w-full rounded-md border-gray-300 text-sm">
                            <x-barcode-scanner on-scan="onBarcodeField" label="" />
                        </div>
                        @error('barcode') <p class="text-red-600 text-xs">{{ $message }}</p> @enderror
                    </div>
                    @endunless
                    @unless (in_array('category', $hiddenFields))
                    <div x-data="{ adding: false }" x-on:quick-added.window="adding = false">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Catégorie</label>
                        <div x-show="!adding" class="flex gap-1.5 sm:gap-2">
                            <div class="flex-1 min-w-0" wire:key="cat-form-{{ $categories->count() }}">
                                <x-search-select model="category_id" :options="$categories->map(fn ($c) => ['id' => $c->id, 'label' => $c->name])" placeholder="Aucune (écrire pour chercher)" empty="Aucune catégorie trouvée." />
                            </div>
                            <button type="button" x-on:click="adding = true; $nextTick(() => $refs.nouveau.focus())" title="Ajouter une catégorie"
                                class="shrink-0 rounded-md border border-green-600 bg-transparent px-2.5 sm:px-3 text-sm font-semibold text-green-700 whitespace-nowrap hover:bg-green-50"><span class="sm:hidden" aria-hidden="true">+</span><span class="hidden sm:inline">+ Nouvelle</span></button>
                        </div>
                        <div x-show="adding" x-cloak class="flex gap-1.5 sm:gap-2">
                            <input x-ref="nouveau" wire:model="newCategory" wire:keydown.enter.prevent="addCategory" x-on:keydown.escape.stop="adding = false" type="text" maxlength="255"
                                placeholder="Nom de la nouvelle catégorie" class="w-full rounded-md border-gray-300 text-sm">
                            <button type="button" wire:click="addCategory" class="shrink-0 rounded-md bg-green-600 px-2.5 sm:px-3 text-sm font-semibold text-white hover:bg-green-700"><span class="sm:hidden" aria-hidden="true">✓</span><span class="hidden sm:inline">Ajouter</span></button>
                            <button type="button" x-on:click="adding = false" title="Annuler" class="shrink-0 rounded-md border border-gray-300 bg-white px-2.5 sm:px-3 text-sm font-semibold text-gray-700 hover:border-zinc-900">✕</button>
                        </div>
                        @error('newCategory') <p class="text-red-600 text-xs">{{ $message }}</p> @enderror
                    </div>
                    @endunless
                    @unless (in_array('brand', $hiddenFields))
                    <div x-data="{ adding: false }" x-on:quick-added.window="adding = false">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Marque</label>
                        <div x-show="!adding" class="flex gap-1.5 sm:gap-2">
                            <select wire:model.live="brand_id" class="w-full rounded-md border-gray-300 text-sm">
                                <option value="">Sans marque</option>
                                @foreach ($brands as $brand)
                                    <option value="{{ $brand->id }}">{{ $brand->name }}</option>
                                @endforeach
                            </select>
                            <button type="button" x-on:click="adding = true; $nextTick(() => $refs.nouveau.focus())" title="Ajouter une marque"
                                class="shrink-0 rounded-md border border-green-600 bg-transparent px-2.5 sm:px-3 text-sm font-semibold text-green-700 whitespace-nowrap hover:bg-green-50"><span class="sm:hidden" aria-hidden="true">+</span><span class="hidden sm:inline">+ Nouvelle</span></button>
                        </div>
                        <div x-show="adding" x-cloak class="flex gap-1.5 sm:gap-2">
                            <input x-ref="nouveau" wire:model="newBrand" wire:keydown.enter.prevent="addBrand" x-on:keydown.escape.stop="adding = false" type="text" maxlength="255"
                                placeholder="Nom de la nouvelle marque" class="w-full rounded-md border-gray-300 text-sm">
                            <button type="button" wire:click="addBrand" class="shrink-0 rounded-md bg-green-600 px-2.5 sm:px-3 text-sm font-semibold text-white hover:bg-green-700"><span class="sm:hidden" aria-hidden="true">✓</span><span class="hidden sm:inline">Ajouter</span></button>
                            <button type="button" x-on:click="adding = false" title="Annuler" class="shrink-0 rounded-md border border-gray-300 bg-white px-2.5 sm:px-3 text-sm font-semibold text-gray-700 hover:border-zinc-900">✕</button>
                        </div>
                        @error('newBrand') <p class="text-red-600 text-xs">{{ $message }}</p> @enderror
                    </div>
                    @endunless
                    @unless (in_array('serie', $hiddenFields))
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Série</label>
                        <input wire:model="serie" type="text" list="liste-series" maxlength="100" autocomplete="off" placeholder="Ex. : Galaxy, Omega…" class="w-full rounded-md border-gray-300 text-sm">
                        <datalist id="liste-series">@foreach ($seriesForm as $v)<option value="{{ $v }}"></option>@endforeach</datalist>
                        @error('serie') <p class="text-red-600 text-xs">{{ $message }}</p> @enderror
                    </div>
                    @endunless
                    @unless (in_array('couleur', $hiddenFields))
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Couleur</label>
                        <input wire:model="couleur" type="text" list="liste-couleurs" maxlength="60" autocomplete="off" placeholder="Ex. : Blanc, Gris…" class="w-full rounded-md border-gray-300 text-sm">
                        <datalist id="liste-couleurs">@foreach ($couleursForm as $v)<option value="{{ $v }}"></option>@endforeach</datalist>
                        @error('couleur') <p class="text-red-600 text-xs">{{ $message }}</p> @enderror
                    </div>
                    @endunless
                    <div class="col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Désignation</label>
                        <input wire:model="name" type="text" class="w-full rounded-md border-gray-300 text-sm">
                        @unless (in_array('photo', $hiddenFields))
                        <div class="mt-3 flex items-center gap-3">
                            @if ($image && method_exists($image, 'temporaryUrl'))
                                <img src="{{ $image->temporaryUrl() }}" alt="" class="w-16 h-16 object-cover border border-zinc-200 rounded-lg">
                            @elseif ($imagePath && ! $removeImage)
                                <img src="{{ asset('storage/'.$imagePath) }}" alt="" class="w-16 h-16 object-cover border border-zinc-200 rounded-lg">
                            @endif
                            <label class="cursor-pointer inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold bg-[#16a34a] !text-white hover:bg-[#15803d] rounded-lg">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 0 1 2-2h.93a2 2 0 0 0 1.66-.9l.82-1.2A2 2 0 0 1 10.07 4h3.86a2 2 0 0 1 1.66.9l.82 1.2a2 2 0 0 0 1.66.9H19a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V9Z"/><circle cx="12" cy="13" r="3"/></svg>
                                {{ ($imagePath && ! $removeImage) || $image ? 'Changer la photo' : 'Ajouter une photo' }}
                                <input type="file" wire:model="image" accept="image/*" class="sr-only">
                            </label>
                            @if (($imagePath && ! $removeImage) || $image)
                                <button type="button" wire:click="$set('image', null); $set('removeImage', true)" class="text-xs text-[#b42318] underline">Retirer</button>
                            @endif
                            <span wire:loading wire:target="image" class="text-xs text-gray-500">Envoi…</span>
                        </div>
                        @error('image') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                        @endunless
                        @error('name') <p class="text-red-600 text-xs">{{ $message }}</p> @enderror
                    </div>
                    @unless (in_array('supplier', $hiddenFields))
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Fournisseur</label>
                        @php $supOptions = $fournisseurs->map(fn ($f) => ['id' => $f->id, 'label' => $f->name, 'sub' => implode(' · ', array_filter([$f->phone, $f->ice])), 'search' => trim($f->name.' '.$f->phone.' '.$f->ice.' '.$f->email.' '.$f->address)])->values(); @endphp
<x-search-select model="fournisseur_id" :options="$supOptions" placeholder="Aucun — ou chercher un fournisseur…" empty="Aucun fournisseur trouvé." />
                    </div>
                    @endunless
                    @if ($depots)
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1" for="produit_depot">Dépôt du produit</label>
                        <select id="produit_depot" wire:model="depot" class="w-full rounded-md border-gray-300 text-sm">
                            <option value="">— Aucun —</option>
                            @foreach (array_unique(array_filter(array_merge($depots, [$depot]))) as $d)<option value="{{ $d }}">{{ $d }}</option>@endforeach
                        </select>
                    </div>
                    @endif
                    @unless (in_array('unit', $hiddenFields))
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Unité</label>
                        <x-unit-select model="unit" :value="$unit" />
                    </div>
                    @endunless
                    @unless (in_array('stock_alert', $hiddenFields))
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Seuil d'alerte</label>
                        <input wire:model="stock_alert_threshold" type="number" class="w-full rounded-md border-gray-300 text-sm">
                    </div>
                    @endunless
                    @unless (in_array('type', $hiddenFields))
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Type</label>
                        <input wire:model="type" type="text" list="product-types" placeholder="Ex. : Tube, Tôle, Profilé…" class="w-full rounded-md border-gray-300 text-sm">
                        <datalist id="product-types">@foreach ($types as $t)<option value="{{ $t }}">@endforeach</datalist>
                        @error('type') <p class="text-red-600 text-xs">{{ $message }}</p> @enderror
                    </div>
                    @endunless
                    @unless (in_array('conditionnement', $hiddenFields))
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Conditionnement</label>
                        <input wire:model="conditionnement" type="text" placeholder="Ex. : Barre de 6 m, Carton de 100…" class="w-full rounded-md border-gray-300 text-sm">
                        @error('conditionnement') <p class="text-red-600 text-xs">{{ $message }}</p> @enderror
                    </div>
                    @endunless
                    @unless (in_array('poids', $hiddenFields))
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Poids (KG/ML)</label>
                        <input wire:model.live.debounce.400ms="poids" type="number" step="0.001" min="0" placeholder="Poids par unité ou par mètre" class="w-full rounded-md border-gray-300 text-sm">
                        @error('poids') <p class="text-red-600 text-xs">{{ $message }}</p> @enderror
                    </div>
                    @endunless
                    @unless (in_array('longueur', $hiddenFields))
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Longueur (m)</label>
                        <input wire:model="longueur" type="number" step="0.001" min="0" placeholder="Produit en m² ou mètre linéaire" class="w-full rounded-md border-gray-300 text-sm">
                        @error('longueur') <p class="text-red-600 text-xs">{{ $message }}</p> @enderror
                    </div>
                    @endunless
                    @unless (in_array('largeur', $hiddenFields))
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Largeur (m)</label>
                        <input wire:model="largeur" type="number" step="0.001" min="0" placeholder="Produit en m²" class="w-full rounded-md border-gray-300 text-sm">
                        @error('largeur') <p class="text-red-600 text-xs">{{ $message }}</p> @enderror
                    </div>
                    @endunless
                    @unless (in_array('prix_achat_kg', $hiddenFields))
                    @if (auth()->user()->hasPermission('produits_prix_achat'))
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Prix d'achat au KG</label>
                        <input wire:model.live.debounce.400ms="prix_achat_kg" type="number" step="0.001" min="0" class="w-full rounded-md border-gray-300 text-sm">
                        <p class="text-xs text-gray-400 mt-0.5">Avec le poids, le prix d'achat se calcule (poids × prix au KG).</p>
                        @error('prix_achat_kg') <p class="text-red-600 text-xs">{{ $message }}</p> @enderror
                    </div>
                    @endif
                    @endunless
                    @unless (in_array('purchase_price', $hiddenFields))
                    @if (auth()->user()->hasPermission('produits_prix_achat'))
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Prix d'achat</label>
                        <input wire:model="purchase_price" type="number" step="0.01" class="w-full rounded-md border-gray-300 text-sm">
                    </div>
                    @endif
                    @endunless
                    @unless (in_array('sale_price', $hiddenFields))
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Prix de vente TTC</label>
                        <input wire:model="sale_price" type="number" step="0.01" class="w-full rounded-md border-gray-300 text-sm">
                    </div>
                    @endunless
                    @unless (in_array('wholesale_price', $hiddenFields))
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Prix de vente Gros</label>
                        <input wire:model="wholesale_price" type="number" step="0.01" class="w-full rounded-md border-gray-300 text-sm">
                    </div>
                    @endunless
                    @unless (in_array('tva_rate', $hiddenFields))
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">TVA du produit (%)</label>
                        <input wire:model="tva_rate" type="number" step="0.01" min="0" max="100" list="tva-rates-product" placeholder="Par défaut : {{ \App\Support\DocTotals::label(\App\Models\Societe::current()->tva_rate_default) }} %" class="w-full rounded-md border-gray-300 text-sm">
                        <datalist id="tva-rates-product">@foreach (\App\Support\Countries::for(\App\Models\Societe::current())['rates'] ?? [] as $r)<option value="{{ $r }}"></option>@endforeach</datalist>
                        @error('tva_rate') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    @endunless
                    @unless (in_array('stock_qty', $hiddenFields))
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Stock {{ $editingId ? '' : 'initial' }}</label>
                        <input wire:model="stock_qty" type="number" class="w-full rounded-md border-gray-300 text-sm">
                    </div>
                    @endunless
                </div>
                <div class="flex justify-end gap-2 mt-4">
                    <button wire:click="$set('showModal', false)" class="px-4 py-2 text-sm text-gray-600">Annuler</button>
                    <button wire:click="save" class="bg-[#16a34a] text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-[#15803d]">{{ $editingId ? 'Mise à jour' : 'Enregistrer' }}</button>
                </div>
            </div>
        </div>
    @endif

    @if ($showLot)
        <div class="fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4" x-data="{ bd: false }" @mousedown="bd = $event.target === $el" @click.self="if (bd) $wire.set('showLot', false)">
            <form wire:submit="appliquerLot" class="bg-white rounded-lg shadow-xl p-6 w-full max-w-md space-y-3">
                <h2 class="text-lg font-semibold text-gray-900">{{ count($lotIds) }} produit(s) sélectionné(s)</h2>
                <p class="text-sm text-gray-500">Remplissez seulement ce que vous voulez changer. Un champ vide reste comme il est.</p>
                @unless (in_array('brand', $hiddenFields))
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Marque</label>
                    <select wire:model="lotBrand" class="w-full rounded-md border-gray-300 text-sm">
                        <option value="">Ne pas changer</option>
                        @foreach ($brands as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach
                    </select>
                </div>
                @endunless
                @unless (in_array('serie', $hiddenFields))
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Série</label>
                    <input wire:model="lotSerie" type="text" list="lot-series" maxlength="100" autocomplete="off" placeholder="Ex. : Galaxy, Omega…" class="w-full rounded-md border-gray-300 text-sm">
                    <datalist id="lot-series">@foreach ($series as $v)<option value="{{ $v }}"></option>@endforeach</datalist>
                </div>
                @endunless
                @unless (in_array('couleur', $hiddenFields))
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Couleur</label>
                    <input wire:model="lotCouleur" type="text" list="lot-couleurs" maxlength="60" autocomplete="off" placeholder="Ex. : Blanc, Gris…" class="w-full rounded-md border-gray-300 text-sm">
                    <datalist id="lot-couleurs">@foreach ($couleurs as $v)<option value="{{ $v }}"></option>@endforeach</datalist>
                </div>
                @endunless
                @error('lotBrand') <p class="text-red-600 text-xs">{{ $message }}</p> @enderror
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="$set('showLot', false)" class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700">Annuler</button>
                    <button type="submit" class="rounded-lg bg-[#16a34a] px-4 py-2 text-sm font-semibold text-white hover:bg-[#15803d]">Enregistrer</button>
                </div>
            </form>
        </div>
    @endif

    @if ($showImportModal)
        <div class="fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4" x-data="{ bd: false }" @mousedown="bd = $event.target === $el" @click.self="if (bd) $wire.set('showImportModal', false); bd = false">
            <div class="bg-white rounded-lg shadow-xl p-6 w-full max-w-md">
                <h2 class="text-lg font-semibold mb-2 text-gray-900">Importer des produits (Excel)</h2>
                <p class="text-sm text-gray-500 mb-3">Fichier Excel (.xlsx), LibreOffice (.ods) ou CSV. Le plus simple : cliquez sur <button type="button" wire:click="exportExcel" class="sp-dl underline font-semibold text-gray-800">Exporter Excel</button>, complétez le fichier puis importez-le. Un produit est retrouvé par sa <b>référence</b> ; s'il n'existe pas, il est créé. Une case vide ne change rien. <span>Sans référence, le produit est retrouvé par sa désignation et Stokito lui donne une référence.</span></p>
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
                        @if (! empty($importReport['depots_added']))
                            <p class="mt-1 text-xs">Dépôts ajoutés à votre liste : {{ implode(', ', array_slice($importReport['depots_added'], 0, 8)) }}</p>
                        @endif
                        @if ($importReport['unknown'])
                            <p class="mt-1 text-xs">Colonnes non reconnues (ignorées) : {{ implode(', ', array_slice($importReport['unknown'], 0, 6)) }}</p>
                        @endif
                    </div>
                @endif
                <div class="flex justify-end gap-2 mt-4">
                    <button wire:click="$set('showImportModal', false)" class="px-4 py-2 text-sm text-gray-600">{{ $importReport ? 'Fermer' : 'Annuler' }}</button>
                    <button wire:click="importExcel" wire:loading.attr="disabled" class="!bg-[#107c41] hover:!bg-[#0c6634] text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-indigo-700">Importer</button>
                </div>
            </div>
        </div>
    @endif
    {{-- the photo of a product, bigger (2026-12-25) --}}
    <div x-data="{ src: '', name: '' }" x-on:photo-zoom.window="src = $event.detail.src; name = $event.detail.name" x-on:keydown.escape.window="src = ''" x-show="src" x-cloak x-on:click="src = ''"
        class="fixed inset-0 z-50 bg-black/40 flex items-center justify-center p-4 print:hidden" role="dialog" aria-label="Photo">
        <div class="bg-white rounded-xl shadow-2xl p-4 text-center" style="max-width:min(92vw,460px)" x-on:click.stop>
            <img :src="src || null" :alt="name" style="max-width:100%;max-height:65vh;margin:0 auto;object-fit:contain">
            <div class="mt-3 text-sm font-semibold text-zinc-900" x-text="name"></div>
            <button type="button" x-on:click="src = ''" class="mt-3 px-4 py-2 rounded-lg border border-zinc-200 text-sm text-zinc-700 hover:bg-zinc-100">Fermer</button>
        </div>
    </div>
</div>
