{{-- Facture d'achat (2026-11-28): built by build_form_view.py from the purchase order form (lines, totals and product modal identical). --}}
<div class="py-6 px-4 sm:px-6 lg:px-8 max-w-6xl">
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-bold text-gray-900">{{ $facture ? 'Facture d’achat '.$facture->numero : 'Nouvelle facture d’achat' }}</h1>
        <div class="flex items-center gap-3">
            @if ($facture)
                <a href="{{ route('factures-achat.pdf', $facture->id) }}" target="_blank" rel="noopener" class="h-9 px-3 inline-flex items-center gap-1.5 rounded-lg bg-[#d92d20] text-white text-sm font-semibold hover:bg-[#b42318]"><x-sp-icon name="printer" class="w-4 h-4" /> PDF</a>
                <a href="{{ route('factures-achat.pdf', [$facture->id, 'format' => 'a5']) }}" target="_blank" rel="noopener" class="h-9 px-3 inline-flex items-center gap-1.5 rounded-lg bg-[#d92d20] text-white text-sm font-semibold hover:bg-[#b42318]"><x-sp-icon name="printer" class="w-4 h-4" /> A5</a>
            @endif
            <a href="{{ route('factures-achat.index') }}" wire:navigate class="text-sm text-gray-500 hover:underline">&larr; Retour</a>
        </div>
    </div>


    <div class="bg-white shadow rounded-lg p-6 space-y-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            <div class="lg:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1">Fournisseur</label>
                @php $supOptions = $fournisseurs->map(fn ($f) => ['id' => $f->id, 'label' => $f->name, 'sub' => implode(' · ', array_filter([$f->phone, $f->ice])), 'search' => trim($f->name.' '.$f->phone.' '.$f->ice.' '.$f->email.' '.$f->address)])->values(); @endphp
                <x-search-select model="fournisseur_id" :options="$supOptions" placeholder="Nom, téléphone, ICE…" empty="Aucun fournisseur trouvé." :live="true" :disabled="(bool) ($facture && $commandesLiees->isNotEmpty())" />
                @error('fournisseur_id') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">N° facture fournisseur</label>
                <input wire:model="numero_fournisseur" type="text" placeholder="Ex. F-2026-118" class="w-full rounded-md border-gray-300 text-sm">
                @error('numero_fournisseur') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Date</label>
                <input wire:model="date" type="date" class="w-full rounded-md border-gray-300 text-sm">
                @error('date') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Échéance</label>
                <input wire:model="due_date" type="date" class="w-full rounded-md border-gray-300 text-sm">
                @error('due_date') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
        </div>

        @if ($facture && $commandesLiees->isNotEmpty())
            <p class="rounded-lg bg-[#fff3c4] border border-[#ffcc00] px-3 py-2 text-sm text-zinc-800">
                Facture des bons <strong>{{ $commandesLiees->pluck('numero')->join(', ') }}</strong> : le stock est déjà entré à la réception, cette facture ne le change pas.
            </p>
        @elseif ($facture)
            <p class="rounded-lg bg-zinc-50 border border-zinc-200 px-3 py-2 text-sm text-zinc-700">Facture directe : ses produits sont entrés en stock à l’enregistrement (corrigé si vous modifiez les lignes).</p>
        @elseif ($fournisseur_id)
            <div class="rounded-lg border border-zinc-200 p-3">
                <p class="text-sm font-semibold text-gray-900">Bons de livraison et de commande reçus, pas encore facturés</p>
                @if ($commandesDispo->isEmpty())
                    <p class="text-sm text-gray-500 mt-1">Aucun pour ce fournisseur. Sans bon, les produits de la facture entrent en stock à l’enregistrement.</p>
                @else
                    <p class="text-xs text-gray-500 mt-0.5">Cochez les bons que cette facture règle : leurs lignes sont reprises et le stock ne bouge pas (il est déjà entré à la réception).</p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach ($commandesDispo as $c)
                            <label wire:key="bc-{{ $c->id }}" class="inline-flex items-center gap-2 rounded-md border px-3 py-1.5 text-sm cursor-pointer {{ in_array($c->id, $commandeIds, true) ? 'border-green-600 bg-green-50' : 'border-gray-300 bg-white' }}">
                                <input type="checkbox" wire:click="toggleCommande({{ $c->id }})" @checked(in_array($c->id, $commandeIds, true)) class="rounded border-gray-300">
                                <span class="font-semibold">{{ $c->numero }}</span>
                                <span class="text-gray-500">{{ $c->date->format('d/m/Y') }} · {{ \App\Support\Fmt::money($c->total) }}</span>
                            </label>
                        @endforeach
                    </div>
                    @if (! $commandeIds)
                        <p class="text-xs text-gray-500 mt-2">Sans bon coché, c’est une facture directe : ses produits entrent en stock à l’enregistrement.</p>
                    @endif
                @endif
            </div>
        @endif

        <div class="w-full sm:w-40">
            <label class="block text-sm font-medium text-gray-700 mb-1">TVA (%)</label>
            <input wire:model.live.debounce.400ms="tva_rate" type="number" step="0.01" min="0" max="100" class="w-full rounded-md border-gray-300 text-sm">
            @error('tva_rate') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
        </div>

        <div>
            <div class="sp-band-card rounded-lg px-3 py-2 flex items-center justify-between mb-2">
                <label class="block text-sm font-medium text-gray-700">Lignes</label>
                <div class="flex items-center gap-3">
                    <button type="button" wire:click="addItem" class="inline-flex items-center gap-1.5 h-10 px-4 rounded-lg bg-[#16a34a] !text-white hover:bg-[#15803d] text-sm font-semibold whitespace-nowrap">+ Ajouter une ligne</button>
                    <x-barcode-scanner on-scan="onBarcodeScanned" label="Scanner un produit" />
                </div>
            </div>
            @error('items') <p class="text-red-600 text-xs mb-2">{{ $message }}</p> @enderror

            <div class="border rounded-lg overflow-hidden">
                <div class="overflow-x-auto">
@php $useLength = $products->contains(fn ($p) => \App\Support\Units::dimensions($p->unit) > 0); @endphp
<table class="sp-head-cream min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase w-full min-w-[13rem] md:min-w-[15rem]">Produit</th>
                            <th class="px-1.5 py-2 text-right text-xs font-medium text-gray-500 uppercase">Quantité</th>
                            @if ($useLength)
                            <th class="px-1.5 py-2 text-right text-xs font-medium text-gray-500 uppercase">Longueur (m)</th>
                            @endif
                            <th class="px-1.5 py-2 text-right text-xs font-medium text-gray-500 uppercase">{{ $this->tauxAchat() > 0 ? 'Prix U. HT' : 'Prix Achat U.' }}</th>
                            @if ($this->tauxAchat() > 0)
                            <th class="px-1.5 py-2 text-right text-xs font-medium text-gray-500 uppercase">Prix U. TTC</th>
                            @endif
                            <th class="px-2 py-2 text-right text-xs font-medium text-gray-500 uppercase">{{ $this->tauxAchat() > 0 ? 'Total HT' : 'Total' }}</th>
                            <th class="w-8"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($items as $index => $item)
                            <tr class="align-top" wire:key="item-{{ implode('-', $commandeIds) }}-{{ $index }}">
                                <td class="px-4 py-2">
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
                                                        this.menuStyle = 'position:fixed; top:' + (rect.bottom + 4) + 'px; left:' + rect.left + 'px; width:' + rect.width + 'px;';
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
                                </td>
                                <td class="px-4 py-2">
                                    @include('livewire.partials.line-qty', ['cls' => 'w-full md:w-20 md:ml-auto md:block md:px-2 rounded-md border-gray-300 text-sm text-right'])
                                </td>
                                @if ($useLength)
                                    @include('livewire.partials.line-length-cell', ['pad' => 'px-1.5'])
                                @endif
                                <td class="px-4 py-2">
                                    <input wire:model.live="items.{{ $index }}.unit_price" type="number" step="0.01" class="w-full md:w-24 md:ml-auto md:block md:px-2 rounded-md border-gray-300 text-sm text-right">
                                </td>
                                @if ($this->tauxAchat() > 0)
                                    @include('livewire.partials.achat-ttc-cell')
                                @endif
                                <td class="px-2 py-2 pt-[1.05rem] text-right text-sm text-gray-900 whitespace-nowrap">
                                    {{ \App\Support\Fmt::money((float) ($item['quantity'] ?? 0) * (float) ($item['unit_price'] ?? 0)) }}
                                </td>
                                <td class="px-1 py-2 pt-[1.05rem] text-center">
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
                        <span class="text-gray-500">Total brut HT</span>
                        <span class="font-medium text-gray-900">{{ \App\Support\Fmt::money($this->brutHt) }}</span>
                    </div>
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-gray-500">Remise</span>
                        <span class="font-medium text-red-600">- {{ \App\Support\Fmt::money($this->montantRemise) }}</span>
                    </div>
                @endif
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-500">Total HT</span>
                    <span class="font-medium text-gray-900">{{ \App\Support\Fmt::money($this->totalHt) }}</span>
                </div>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-500">TVA ({{ rtrim(rtrim(number_format($tva_rate, 2), '0'), '.') }}%)</span>
                    <span class="font-medium text-gray-900">{{ \App\Support\Fmt::money($this->totalTtc - $this->totalHt) }}</span>
                </div>
                <div class="flex items-center justify-between text-base font-bold border-t pt-2">
                    <span>Total TTC</span>
                    <span>{{ \App\Support\Fmt::money($this->totalTtc) }}</span>
                </div>
            </div>
        </div>


        @if (($chs = \App\Models\Chantier::orderBy('nom')->get(['id', 'nom']))->isNotEmpty())
                <div class="mb-4 max-w-md">
            <label class="block text-sm font-medium text-gray-700 mb-1">Chantier <span class="text-gray-400 font-normal">(facultatif)</span></label>
            <select wire:model="chantier_id" class="w-full rounded-md border-gray-300 text-sm">
                <option value="">— Aucun chantier —</option>
                @foreach ($chs as $ch) <option value="{{ $ch->id }}">{{ $ch->nom }}</option> @endforeach
            </select>
        </div>
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
                <textarea wire:model="notes" rows="3" class="w-full rounded-md border-gray-300 text-sm" placeholder="Facultatif"></textarea>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Facture du fournisseur (photo ou PDF)</label>
                <div class="flex flex-wrap items-center gap-2">
                    <label class="cursor-pointer inline-flex items-center gap-1.5 rounded-md border border-gray-300 bg-white px-3 py-2 text-sm font-semibold hover:border-zinc-900">
                        <x-sp-icon name="doc" class="w-4 h-4" /> {{ $documentPath && ! $removeDocument ? 'Remplacer le fichier' : 'Joindre le fichier' }}
                        <input type="file" wire:model="document" accept="image/*,application/pdf" class="sr-only">
                    </label>
                    @if ($document)
                        <span class="text-sm text-green-700">{{ $document->getClientOriginalName() }}</span>
                    @elseif ($documentPath && ! $removeDocument && $facture)
                        <a href="{{ route('factures-achat.document', $facture->id) }}" target="_blank" rel="noopener" class="text-sm font-semibold underline">Voir le fichier</a>
                        <button type="button" wire:click="$set('removeDocument', true)" class="text-xs text-[#b42318] underline">Retirer</button>
                    @endif
                    <span wire:loading wire:target="document" class="text-xs text-gray-500">Envoi…</span>
                </div>
                @error('document') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
        </div>

        @if ($canPay)
            @include('livewire.bon-livraisons._payments', ['payLater' => 'Ils seront enregistrés avec la facture d’achat.'])
        @endif

        <div class="flex justify-end gap-2 pt-2 border-t">
            <a href="{{ route('factures-achat.index') }}" wire:navigate class="h-10 px-5 inline-flex items-center rounded-lg bg-[#d92d20] text-white text-sm font-semibold hover:bg-[#b42318]">Annuler</a>
            <button wire:click="save" class="bg-[#16a34a] text-white px-5 py-2 rounded-lg text-sm font-semibold hover:bg-[#15803d]">{{ $facture?->exists ? 'Mise à jour' : 'Enregistrer' }}</button>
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
