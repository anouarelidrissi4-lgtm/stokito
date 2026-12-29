<div class="py-6 px-4 sm:px-6 lg:px-8 max-w-6xl">
<style>
    @media (max-width: 767px) {
        table.sp-lines, table.sp-lines tbody { display: block; width: 100%; min-width: 0 !important; }
        table.sp-lines thead { display: none; }
        table.sp-lines tr { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .6rem .75rem; padding: .85rem .75rem; }
        table.sp-lines td { display: block; padding: 0 !important; min-width: 0; text-align: start !important; }
        table.sp-lines td[data-label]:not([data-label=""])::before { content: attr(data-label); display: block; margin-bottom: .25rem; font-size: .7rem; font-weight: 600; letter-spacing: .02em; text-transform: uppercase; color: #71717a; }
        table.sp-lines td.sp-line-main { grid-column: 1 / -1; }
        table.sp-lines td.sp-no-len { display: none; }
        table.sp-lines td[data-label=""] { grid-column: 1 / -1; text-align: end !important; }
        table.sp-lines td input, table.sp-lines td select { min-width: 0 !important; width: 100%; }
        table.sp-lines td input[type=checkbox] { width: auto; }
    }
</style>
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-bold text-gray-900">{{ $bl ? __($commande ? 'Modifier le bon de livraison fournisseur' : 'Nouveau bon de livraison fournisseur') : ($commande ? __('Modifier le bon de commande') : ($scannerPage ? __('Scanner une facture fournisseur') : __('Nouveau bon de commande'))) }}</h1>
        <a href="{{ route($bl ? 'bl-achats.index' : 'commande-fournisseurs.index') }}" wire:navigate class="text-sm text-gray-500 hover:underline">&larr; Retour</a>
    </div>

    @if ($bl && ! $commande)
        <p class="mb-4 rounded-lg border border-zinc-200 bg-white px-4 py-3 text-sm text-gray-700">Marchandise déjà saisie dans un bon de commande « Reçue » ? Ne la saisissez pas une deuxième fois : dans la liste des bons de commande, choisissez « Transformer en bon de livraison ».</p>
    @endif


    @if (! $commande && ! auth()->user()->isDemo())
        {{-- Scanner IA d'une facture fournisseur (2026-11-24) --}}
        <div class="bg-[#fff3c4] border border-zinc-200 rounded-lg p-4 mb-4"
            x-data="{ uploading: false, progress: 0 }"
            x-on:livewire-upload-start="uploading = true; progress = 0"
            x-on:livewire-upload-finish="uploading = false"
            x-on:livewire-upload-cancel="uploading = false"
            x-on:livewire-upload-error="uploading = false"
            x-on:livewire-upload-progress="progress = $event.detail.progress">
            <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                <div class="flex-1">
                    <p class="font-bold text-gray-900">Scanner une facture fournisseur
                        <span class="ml-1 align-middle text-[10px] font-bold uppercase tracking-wide bg-zinc-900 text-white px-1.5 py-0.5 rounded">IA</span></p>
                    <p class="text-sm text-gray-700 mt-0.5">Prenez la facture en photo ou choisissez un PDF : le fournisseur, la date et les lignes se remplissent. Vous vérifiez, puis vous enregistrez.</p>
                    <p class="text-xs text-gray-500 mt-1">{{ auth()->user()->isDemo() ? 'Désactivé dans la démo. Inclus dans le plan Premium.' : ($scansLeft === null ? 'Scans illimités.' : (\App\Support\Plans::limit('scans') === 0 ? 'Réservé au plan Premium.' : $scansLeft.' scan(s) restant(s) ce mois-ci.')) }}</p>
                </div>
                <label class="shrink-0 cursor-pointer inline-flex items-center justify-center gap-2 bg-zinc-900 text-white px-4 py-2.5 rounded-lg text-sm font-semibold hover:bg-black"
                    wire:loading.class="opacity-50 pointer-events-none" wire:target="scanFile">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 0 1 2-2h.93a2 2 0 0 0 1.66-.9l.82-1.2A2 2 0 0 1 10.07 4h3.86a2 2 0 0 1 1.66.9l.82 1.2a2 2 0 0 0 1.66.9H19a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V9Z"/><circle cx="12" cy="13" r="3"/></svg>
                    Photo ou PDF
                    <input type="file" wire:model="scanFile" accept="image/*,application/pdf" class="sr-only">
                </label>
            </div>
            <div x-show="uploading && progress < 100" x-cloak class="mt-3 text-sm text-gray-700">Envoi du fichier… <span x-text="progress"></span> %</div>
            <div wire:loading.flex wire:target="scanFile" class="mt-3 items-center gap-2 text-sm font-medium text-gray-900">
                <svg class="w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-25"/><path d="M22 12a10 10 0 0 0-10-10" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                Lecture de la facture en cours (10 à 40 secondes)…
            </div>
            @error('scanFile') <p class="mt-3 text-sm text-red-700 font-medium">{{ $message }}</p> @enderror
            @if ($scanMessage)
                <p class="mt-3 text-sm text-gray-900 font-medium">✓ {{ $scanMessage }}</p>
            @endif
        </div>

        <div class="bg-white shadow rounded-lg p-4 mb-4 {{ $bl ? 'hidden' : '' }}">
            <label class="block text-sm font-medium text-gray-700 mb-1">Rechercher une commande existante par numéro</label>
            <form wire:submit.prevent="searchByNumero" class="flex gap-2">
                <input wire:model="numeroSearch" type="text" placeholder="N&deg; de commande..." class="w-full sm:w-64 rounded-md border-gray-300 text-sm">
                <button type="submit" class="shrink-0 bg-gray-100 text-gray-700 px-3 py-2 rounded-md text-sm font-medium hover:bg-gray-200">Rechercher</button>
                @if ($numeroSearchPerformed)
                    <button type="button" wire:click="clearNumeroSearch" title="Effacer" class="shrink-0 px-2 text-gray-400 hover:text-gray-600">&times;</button>
                @endif
            </form>

            @if ($numeroSearchPerformed)
                <div class="mt-3 border rounded-md divide-y divide-gray-100 max-h-56 overflow-y-auto">
                    @forelse ($numeroSearchResults as $result)
                        <a href="{{ route('commande-fournisseurs.edit', $result['id']) }}" wire:navigate class="flex items-center justify-between px-3 py-2 text-sm hover:bg-[#fff3c4]">
                            <span>
                                <span class="font-medium text-gray-900">{{ $result['numero'] }}</span>
                                <span class="text-gray-500"> &middot; {{ $result['fournisseur'] }} &middot; {{ $result['date'] }}</span>
                            </span>
                            <span class="text-gray-700">{{ \App\Support\Fmt::money($result['total']) }}</span>
                        </a>
                    @empty
                        <div class="px-3 py-2 text-sm text-gray-400">Aucune commande trouvee pour "{{ $numeroSearch }}".</div>
                    @endforelse
                </div>
            @endif
        </div>
    @endif

    <div class="bg-white shadow rounded-lg p-6 space-y-6">
        @if ($scanSupplier)
            <div class="flex flex-col sm:flex-row sm:items-center gap-2 bg-[#fff3c4] border border-amber-300 rounded-md px-3 py-2 text-sm">
                <span class="flex-1">Fournisseur lu sur la facture : <strong>{{ $scanSupplier['nom'] }}</strong>@if (! empty($scanSupplier['identifiant'])) ({{ $scanSupplier['identifiant'] }})@endif. Il n’est pas encore dans votre liste.</span>
                <button type="button" wire:click="createScannedSupplier" class="shrink-0 bg-zinc-900 text-white px-3 py-1.5 rounded-md text-xs font-semibold hover:bg-black">Créer ce fournisseur</button>
            </div>
        @endif
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Fournisseur</label>
                @php $supOptions = $fournisseurs->map(fn ($f) => ['id' => $f->id, 'label' => $f->name, 'sub' => implode(' · ', array_filter([$f->phone, $f->ice])), 'search' => trim($f->name.' '.$f->phone.' '.$f->ice.' '.$f->email.' '.$f->address)])->values(); @endphp
                <x-search-select model="fournisseur_id" :options="$supOptions" placeholder="Nom, téléphone, ICE…" empty="Aucun fournisseur trouvé." />
                @error('fournisseur_id') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">{{ $bl ? 'N° BL / facture fournisseur' : 'N° facture fournisseur' }}</label>
                <input wire:model="reference_fournisseur" type="text" placeholder="Facultatif" class="w-full rounded-md border-gray-300 text-sm">
                @error('reference_fournisseur') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Date</label>
                <input wire:model="date" type="date" class="w-full rounded-md border-gray-300 text-sm">
                @error('date') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
            @if ($bl)
            <div>
                <span class="block text-sm font-medium text-gray-700 mb-1">Stock</span>
                <p class="text-xs text-gray-500">En enregistrant, les quantités entrent en stock et le prix d’achat des produits est mis à jour.</p>
            </div>
            @else
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Statut</label>
                <select wire:model="status" class="w-full rounded-md border-gray-300 text-sm">
                    <option value="draft">Brouillon</option>
                    <option value="ordered">Commandee</option>
                    <option value="received">Reçue</option>
                </select>
                <p class="text-xs text-gray-500 mt-1">« Reçue » : les quantités entrent en stock et le prix d’achat des produits est mis à jour.</p>
            </div>
            @endif
        </div>

        <div>
            <div class="sp-band-card rounded-lg px-3 py-2 flex flex-wrap gap-2 items-center justify-between mb-2">
                <div class="flex flex-wrap items-center gap-4"><label class="block text-sm font-medium text-gray-700">Lignes</label>@include('livewire.partials.tva-toggle', ['force' => true])
                    @if ($avecTva)
                        <label class="inline-flex items-center gap-1.5 text-sm text-gray-700">Taux
                            <input wire:model.live.debounce.400ms="tva_rate" type="number" step="0.01" min="0" max="100" class="w-24 h-8 rounded-md border-gray-300 text-sm text-right"> %
                        </label>
                        @error('tva_rate') <span class="text-red-600 text-xs">{{ $message }}</span> @enderror
                    @endif
                </div>
                <div class="flex flex-wrap gap-2 items-center gap-3">
                    <button type="button" wire:click="addItem" class="inline-flex items-center gap-1.5 h-10 px-4 rounded-lg border-2 border-[#16a34a] text-sm font-semibold bg-[#16a34a] !text-white hover:bg-[#15803d] transition whitespace-nowrap">+ Ajouter une ligne</button>
                    <x-barcode-scanner on-scan="onBarcodeScanned" label="Scanner un produit" />
                </div>
            </div>
            @error('items') <p class="text-red-600 text-xs mb-2">{{ $message }}</p> @enderror

            <div class="border rounded-lg overflow-hidden">
                <div class="overflow-x-auto">
@php $useLength = $products->contains(fn ($p) => \App\Support\Units::dimensions($p->unit) > 0); @endphp
<table class="sp-lines min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase w-full min-w-[15rem]">Produit</th>
                            @if ($useWeight)
                            <th class="px-1.5 py-2 text-right text-xs font-medium text-gray-500 uppercase">Poids KG/ML</th>
                            <th class="px-1.5 py-2 text-right text-xs font-medium text-gray-500 uppercase">Prix achat KG</th>
                            @endif
                            <th class="px-1.5 py-2 text-right text-xs font-medium text-gray-500 uppercase">Quantité</th>
                            @if ($useLength)
                            <th class="px-1.5 py-2 text-right text-xs font-medium text-gray-500 uppercase">Longueur (m)</th>
                            @endif
                            <th class="px-1.5 py-2 text-right text-xs font-medium text-gray-500 uppercase">{{ $avecTva ? 'Prix U. HT' : 'Prix Achat U.' }}</th>
                            @if ($avecTva)
                            <th class="px-1.5 py-2 text-right text-xs font-medium text-gray-500 uppercase">Prix U. TTC</th>
                            @endif
                            <th class="px-2 py-2 text-right text-xs font-medium text-gray-500 uppercase">{{ $avecTva ? 'Total HT' : 'Total' }}</th>
                            <th class="w-8"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($items as $index => $item)
                            <tr class="align-top" wire:key="item-{{ $scanRun }}-{{ $index }}">
                                <td class="px-3 py-2 sp-line-main" data-label="Produit">
                                    <div class="flex gap-1">
                                        <button type="button" wire:click="openProductModal({{ $index }})" title="Ajouter un produit" class="shrink-0 h-9 w-9 flex items-center justify-center rounded-md border border-gray-300 text-gray-600 hover:bg-gray-50">+</button>
                                        <div class="relative flex-1"
                                            x-data="{
                                                query: @js(optional($products->firstWhere('id', $item['product_id'] ?: null))->name ?? ''),
                                                allProducts: @js($products->map(fn ($p) => [
                                                    'id' => $p->id,
                                                    'name' => $p->name,
                                                    'reference' => $p->reference ?? '',
                                                    'search' => mb_strtolower($p->name.' '.($p->reference ?? '').' '.($p->brand->name ?? '')),
                                                ])->values()),
                                                open: false,
                                                highlighted: 0,
                                                menuStyle: '',
                                                get filtered() {
                                                    const q = this.query.toLowerCase();
                                                    return q === '' ? this.allProducts : this.allProducts.filter(p => p.search.includes(q));
                                                },
                                                openMenu() {
                                                    this.open = true;
                                                    this.highlighted = 0;
                                                    this.$nextTick(() => {
                                                        const rect = this.$refs.productInput.getBoundingClientRect();
                                                        const mw = Math.min(Math.max(rect.width, 340), window.innerWidth - 16); this.menuStyle = 'position:fixed; top:' + (rect.bottom + 4) + 'px; left:' + Math.max(8, Math.min(rect.left, window.innerWidth - mw - 8)) + 'px; width:' + mw + 'px;';
                                                    });
                                                },
                                                moveDown() {
                                                    if (! this.open) { this.openMenu(); return; }
                                                    this.highlighted = Math.min(this.highlighted + 1, this.filtered.length - 1);
                                                    this.scrollToHighlighted();
                                                },
                                                moveUp() {
                                                    if (! this.open) { this.openMenu(); return; }
                                                    this.highlighted = Math.max(this.highlighted - 1, 0);
                                                    this.scrollToHighlighted();
                                                },
                                                scrollToHighlighted() {
                                                    this.$nextTick(() => {
                                                        const el = this.$refs['opt' + this.highlighted];
                                                        if (el) el.scrollIntoView({ block: 'nearest' });
                                                    });
                                                },
                                                selectHighlighted() {
                                                    if (! this.open || ! this.filtered.length) { return; }
                                                    const p = this.filtered[this.highlighted];
                                                    if (! p) { return; }
                                                    this.query = p.name;
                                                    this.open = false;
                                                    $wire.set('items.{{ $index }}.product_id', p.id);
                                                }
                                            }">
                                            <input x-ref="productInput" type="text" x-model="query" @focus="openMenu()" @input="openMenu()"
                                                @keydown.arrow-down.prevent="moveDown()" @keydown.arrow-up.prevent="moveUp()"
                                                @keydown.enter.prevent="selectHighlighted()" @keydown.escape="open = false"
                                                placeholder="Rechercher référence, désignation, marque..." class="w-full rounded-md border-gray-300 text-sm" autocomplete="off">
                                            <template x-teleport="body">
                                                <div x-show="open" @click.outside="open = false" x-cloak :style="menuStyle"
                                                    class="z-50 bg-white border border-gray-200 rounded-md shadow-lg max-h-56 overflow-y-auto">
                                                    <template x-for="(p, idx) in filtered" :key="p.id">
                                                        <div :x-ref="'opt' + idx"
                                                            @click="query = p.name; open = false; $wire.set('items.{{ $index }}.product_id', p.id)"
                                                            @mouseenter="highlighted = idx"
                                                            :class="{ 'bg-[#fff3c4] font-medium': idx === highlighted }"
                                                            class="px-3 py-2 text-sm hover:bg-[#fff3c4] cursor-pointer">
                                                            <span x-text="p.name"></span>
                                                            <span class="text-gray-400 text-xs" x-text="p.reference"></span>
                                                        </div>
                                                    </template>
                                                    <div x-show="filtered.length === 0" class="px-3 py-2 text-sm text-gray-400">Aucun produit.</div>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                    @if (! empty($item['scan']))
                                        @php($sc = $item['scan'])
                                        @if ($sc['status'] === 'new')
                                            <p class="text-xs mt-1 text-amber-800">Lu sur la facture : « {{ $sc['text'] }} »{{ $sc['reference'] ? ' · réf. '.$sc['reference'] : '' }} — produit introuvable.
                                                <button type="button" wire:click="openProductModal({{ $index }})" class="font-semibold underline">Créer ce produit</button> ou choisissez-le dans la liste.</p>
                                        @elseif ($sc['status'] === 'check')
                                            <p class="text-xs mt-1 text-amber-800">À vérifier — lu sur la facture : « {{ $sc['text'] }} »</p>
                                        @else
                                            <p class="text-xs mt-1 text-gray-500">Lu sur la facture : « {{ $sc['text'] }} »</p>
                                        @endif
                                    @endif
                                    @error("items.{$index}.product_id") <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                                    @php($last = ! empty($item['product_id']) ? ($lastBuys[(int) $item['product_id']] ?? null) : null)
                                    @if ($last)
                                        <p class="mt-1 text-xs text-gray-500">Fournisseur : {{ $last['fournisseur'] }} | Date : {{ $last['date'] }}</p>
                                    @endif
                                </td>
                                @if ($useWeight)
                                <td class="px-1.5 py-2" data-label="Poids KG/ML">
                                    <input wire:model.live.debounce.500ms="items.{{ $index }}.poids" type="number" step="0.001" min="0" inputmode="decimal" aria-label="Poids KG/ML" class="w-full md:w-20 md:ml-auto md:block md:px-2 rounded-md border-gray-300 text-sm text-right">
                                </td>
                                <td class="px-1.5 py-2" data-label="Prix achat KG">
                                    <input wire:model.live.debounce.500ms="items.{{ $index }}.prix_achat_kg" type="number" step="0.001" min="0" inputmode="decimal" aria-label="Prix achat KG" class="w-full md:w-20 md:ml-auto md:block md:px-2 rounded-md border-gray-300 text-sm text-right">
                                </td>
                                @endif
                                <td class="px-1.5 py-2" data-label="Quantité">
                                    @include('livewire.partials.line-qty', ['cls' => 'w-full md:w-20 md:ml-auto md:block md:px-2 rounded-md border-gray-300 text-sm text-right'])
                                    @if ($useWeight && ($pt = \App\Support\Units::poidsText($item['quantity'] ?? 0, $item['poids'] ?? 0)))
                                        <p class="mt-1 text-right text-[11px] leading-4 font-semibold text-zinc-700 whitespace-nowrap" data-sp="poids-total">{{ $pt }}</p>
                                    @endif
                                    @php($lp = ! empty($item['product_id']) ? $products->firstWhere('id', $item['product_id']) : null)
                                    @if ($lp)
                                        <p class="mt-1 md:w-20 md:ml-auto text-right text-[11px] leading-4 text-gray-500"><span>Stock actuel : <b class="tabular-nums whitespace-nowrap">{{ rtrim(rtrim(number_format((float) $lp->stock_actif, 2, ',', ' '), '0'), ',') }}</b>{{ $lp->unit ? ' '.$lp->unit : '' }}</span></p>
                                    @endif
                                </td>
                                @if ($useLength)
                                    @include('livewire.partials.line-length-cell', ['pad' => 'px-1.5'])
                                @endif
                                <td class="px-1.5 py-2" data-label="{{ $avecTva ? 'Prix U. HT' : 'Prix Achat U.' }}">
                                    <input wire:model.live="items.{{ $index }}.unit_price" type="number" step="0.01" class="w-full md:w-24 md:ml-auto md:block md:px-2 rounded-md border-gray-300 text-sm text-right">
                                    @if (! empty($item['product_id']) && ($lastBuys[(int) $item['product_id']] ?? null))
                                        <p class="mt-1 md:w-24 md:ml-auto text-right text-[11px] leading-4 text-gray-500">Dernier P.U. : <b class="tabular-nums whitespace-nowrap">{{ \App\Support\Fmt::money($lastBuys[(int) $item['product_id']]['unit_price']) }}</b></p>
                                    @endif
                                    @if (! empty($lp) && auth()->user()->hasPermission('produits_prix_achat') && abs((float) $lp->purchase_price - (float) ($item['unit_price'] ?? 0)) > 0.004)
                                        <button type="button" wire:click="applyCataloguePrice({{ $index }})" title="Remettre le prix d’achat du catalogue sur la ligne" class="mt-1 block w-full md:w-24 md:ml-auto text-right text-[11px] leading-4 text-gray-500 hover:text-gray-900 hover:underline">Prix d’achat catalogue : <b class="tabular-nums whitespace-nowrap">{{ \App\Support\Fmt::money($lp->purchase_price) }}</b> <span class="text-gray-400">HT</span></button>
                                    @endif
                                </td>
                                @if ($avecTva)
                                    @include('livewire.partials.achat-ttc-cell')
                                @endif
                                <td class="px-2 py-2 text-right text-sm text-gray-900 pt-[1.05rem] whitespace-nowrap" data-label="{{ $avecTva ? 'Total HT' : 'Total' }}">
                                    {{ \App\Support\Fmt::money((float) ($item['quantity'] ?? 0) * (float) ($item['unit_price'] ?? 0)) }}
                                </td>
                                <td class="px-1 py-2 text-center pt-[1.05rem]" data-label="">
                                    <button type="button" wire:click="removeItem({{ $index }})" class="text-red-500 hover:text-red-700">&times;</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
</div>
            </div>
        </div>

        <div class="flex flex-col sm:flex-row justify-between gap-6">
            <div class="w-full sm:w-72">
                <label class="block text-sm font-medium text-gray-700 mb-1">Remise</label>
                <div class="flex gap-2">
                    <select wire:model.live="remise_type" class="rounded-md border-gray-300 text-sm">
                        <option value="fixed">{{ \App\Models\Societe::current()->currency }}</option>
                        <option value="percent">%</option>
                    </select>
                    <input wire:model.live="remise_value" type="number" step="0.01" min="0" class="w-full rounded-md border-gray-300 text-sm">
                </div>
                @error('remise_value') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="w-full sm:w-64 space-y-2">
                @if ($this->montantRemise > 0)
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-gray-500">{{ $avecTva ? 'Total brut HT' : 'Total brut' }}</span>
                        <span class="font-medium text-gray-900">{{ \App\Support\Fmt::money($this->brutHt) }}</span>
                    </div>
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-gray-500">Remise</span>
                        <span class="font-medium text-red-600">- {{ \App\Support\Fmt::money($this->montantRemise) }}</span>
                    </div>
                @endif
                @if ($avecTva)
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-500">Total HT</span>
                    <span class="font-medium text-gray-900">{{ \App\Support\Fmt::money($this->totalHt) }}</span>
                </div>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-500">TVA ({{ rtrim(rtrim(number_format($tva_rate, 2), '0'), '.') }}%)</span>
                    <span class="font-medium text-gray-900">{{ \App\Support\Fmt::money($this->totalTtc - $this->totalHt) }}</span>
                </div>
                @endif
                <div class="flex items-center justify-between text-base font-bold border-t pt-2">
                    <span>{{ $avecTva ? 'Total TTC' : 'Total' }}</span>
                    <span>{{ \App\Support\Fmt::money($this->totalTtc) }}</span>
                </div>
            </div>
        </div>

        @if ($canPay)
            @include('livewire.bon-livraisons._payments', ['payLater' => $bl ? 'Ils seront enregistrés avec le bon de livraison.' : 'Ils seront enregistrés avec le bon de commande.'])
        @endif

        <div class="flex justify-end gap-2 pt-2 border-t">
            <a href="{{ route($bl ? 'bl-achats.index' : 'commande-fournisseurs.index') }}" wire:navigate class="px-4 py-2 text-sm text-gray-600">Annuler</a>
            <button wire:click="save" class="bg-[#16a34a] text-white px-5 py-2 rounded-lg text-sm font-semibold hover:bg-[#15803d]">{{ $commande?->exists ? 'Mise à jour' : 'Enregistrer' }}</button>
        </div>
    </div>

    @if ($showProductModal)
        <div class="fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4" x-data="{ bd: false }" @mousedown="bd = $event.target === $el" @click.self="if (bd) $wire.set('showProductModal', false); bd = false">
            <div class="bg-white rounded-lg shadow-xl p-6 w-full max-w-2xl max-h-[90vh] overflow-y-auto">
                <h2 class="text-lg font-semibold mb-4 text-gray-900">Nouveau produit</h2>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Référence</label>
                        <input wire:model="new_product_reference" type="text" class="w-full rounded-md border-gray-300 text-sm">
                        @error('new_product_reference') <p class="text-red-600 text-xs">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Code-barres</label>
                        <div class="flex gap-2">
                            <input wire:model="new_product_barcode" type="text" class="w-full rounded-md border-gray-300 text-sm">
                            <x-barcode-scanner on-scan="onNewProductBarcodeScanned" label="" />
                        </div>
                        @error('new_product_barcode') <p class="text-red-600 text-xs">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Catégorie</label>
                        <select wire:model="new_product_category_id" class="w-full rounded-md border-gray-300 text-sm">
                            <option value="">-- Aucune --</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Désignation</label>
                        <input wire:model="new_product_name" type="text" class="w-full rounded-md border-gray-300 text-sm">
                        @error('new_product_name') <p class="text-red-600 text-xs">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Marque</label>
                        <select wire:model="new_product_brand_id" class="w-full rounded-md border-gray-300 text-sm">
                            <option value="">Sans marque</option>
                            @foreach ($brands as $brand)
                                <option value="{{ $brand->id }}">{{ $brand->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Fournisseur</label>
                        <select wire:model="new_product_fournisseur_id" class="w-full rounded-md border-gray-300 text-sm">
                            <option value="">-- Aucun --</option>
                            @foreach ($fournisseurs as $f)
                                <option value="{{ $f->id }}">{{ $f->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Unité</label>
                        <x-unit-select model="new_product_unit" :value="$new_product_unit" />
                        @error('new_product_unit') <p class="text-red-600 text-xs">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Seuil d'alerte</label>
                        <input wire:model="new_product_stock_alert_threshold" type="number" class="w-full rounded-md border-gray-300 text-sm">
                        @error('new_product_stock_alert_threshold') <p class="text-red-600 text-xs">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Prix d'achat</label>
                        <input wire:model="new_product_purchase_price" type="number" step="0.01" class="w-full rounded-md border-gray-300 text-sm">
                        @error('new_product_purchase_price') <p class="text-red-600 text-xs">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Prix de vente TTC</label>
                        <input wire:model="new_product_sale_price" type="number" step="0.01" class="w-full rounded-md border-gray-300 text-sm">
                        @error('new_product_sale_price') <p class="text-red-600 text-xs">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Prix de vente Gros</label>
                        <input wire:model="new_product_wholesale_price" type="number" step="0.01" class="w-full rounded-md border-gray-300 text-sm">
                        @error('new_product_wholesale_price') <p class="text-red-600 text-xs">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Stock initial</label>
                        <input wire:model="new_product_stock_qty" type="number" class="w-full rounded-md border-gray-300 text-sm">
                        <p class="text-xs text-gray-500 mt-1">Laissez 0 : la quantité de ce bon s’ajoute toute seule.</p>
                        @error('new_product_stock_qty') <p class="text-red-600 text-xs">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="flex justify-end gap-2 mt-4">
                    <button wire:click="$set('showProductModal', false)" class="px-4 py-2 text-sm text-gray-600">Annuler</button>
                    <button wire:click="saveProduct" class="bg-indigo-600 text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-indigo-700">Créer et ajouter</button>
                </div>
            </div>
        </div>
    @endif
</div>
