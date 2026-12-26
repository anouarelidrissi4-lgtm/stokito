@php
    $money = fn ($v) => \App\Support\Fmt::money($v);
    $devise = \App\Models\Societe::current()->currency === 'MAD' ? 'DH' : \App\Models\Societe::current()->currency;
    $tab = fn ($on) => 'h-11 rounded-lg text-sm font-bold '.($on ? 'bg-zinc-900 text-white' : 'text-zinc-600');
@endphp
<div>
    <div class="mb-4 grid grid-cols-2 gap-1 rounded-xl border border-zinc-200 bg-white p-1">
        <button type="button" wire:click="ouvrir('commander')" class="{{ $tab($onglet === 'commander') }}">Nouvelle commande</button>
        <button type="button" wire:click="ouvrir('commandes')" class="{{ $tab($onglet === 'commandes') }}">Mes commandes</button>
    </div>
    @include('livewire.terrain._message')

    @if ($onglet === 'commander')
        <section class="mb-4 rounded-xl border border-zinc-200 bg-white p-4" wire:key="client-{{ $client_id }}-{{ count($clients) }}">
            <div class="mb-2 flex items-center justify-between gap-2">
                <h2 class="font-bold">Client</h2>
                <button type="button" wire:click="$toggle('nouveau')" class="text-sm font-semibold text-zinc-700 underline">{{ $nouveau ? 'Annuler' : 'Nouveau client' }}</button>
            </div>
            @if ($nouveau)
                <form wire:submit="ajouterClient" class="space-y-3">
                    @foreach ([['nom', 'Nom', 'text'], ['telephone', 'Téléphone', 'tel'], ['adresse', 'Adresse', 'text']] as [$f, $lib, $type])
                        <label class="block"><span class="text-sm font-medium text-zinc-700">{{ $lib }}</span>
                            <input wire:model="{{ $f }}" type="{{ $type }}" class="mt-1 h-11 w-full rounded-lg border-zinc-300"></label>
                        @error($f)<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                    @endforeach
                    <button type="submit" class="h-11 w-full rounded-lg bg-[#16a34a] font-bold text-white">Ajouter le client</button>
                </form>
            @else
                <x-search-select model="client_id" :options="$clients" placeholder="Nom ou téléphone du client" empty="Aucun client trouvé." />
            @endif
        </section>

        {{-- everything below works in the browser: nothing is sent before « Envoyer », and the draft survives a lost connection --}}
        <section wire:ignore wire:key="panier-{{ auth()->id() }}" x-data="{
                produits: @js($produits), panier: {}, q: '', gros: false, nt: '', prevue: '', envoi: false, voir: false, cle: 'stk-prevente-{{ auth()->id() }}',
                init() {
                    try { const d = JSON.parse(localStorage.getItem(this.cle) || '{}'); this.panier = (d.panier && ! Array.isArray(d.panier)) ? d.panier : {}; this.gros = !! d.gros; this.nt = d.nt || '' } catch (e) {}
                    for (const id of Object.keys(this.panier)) { if (! this.produits.some(p => p.id == id)) delete this.panier[id] }
                    {{-- no French word between quotes in here: the Arabic interface would translate it --}}this.$watch(() => [this.panier, this.gros, this.nt], () => this.garder());
                },
                garder() { localStorage.setItem(this.cle, JSON.stringify({ panier: this.panier, gros: this.gros, nt: this.nt })) },
                norm(s) { return (s || '').toString().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '') },
                get liste() { const q = this.norm(this.q).trim(); return (this.voir ? this.produits.filter(p => this.panier[p.id] > 0) : this.produits.filter(p => ! q || this.norm(p.n + ' ' + p.r).includes(q))).slice(0, 80) },
                prix(p) { return this.gros ? p.g : p.p },
                qte(p, v) { v = Math.round((parseFloat(String(v).replace(',', '.')) || 0) * 100) / 100; v = Math.max(0, Math.min(v, p.s)); const n = { ...this.panier }; if (v > 0) n[p.id] = v; else delete n[p.id]; this.panier = n },
                get nb() { return Object.keys(this.panier).length },
                get total() { return this.produits.reduce((t, p) => t + Math.round((this.panier[p.id] || 0) * this.prix(p) * 100) / 100, 0) },
                f(v) { return Number(v).toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) },
                n(v) { return Number(v).toLocaleString('fr-FR', { maximumFractionDigits: 3 }) },
                async envoyer() {
                    if (this.envoi) return; this.envoi = true;
                    try { if (await $wire.envoyer(this.panier, this.gros, this.nt, this.prevue)) { this.panier = {}; localStorage.removeItem(this.cle) } } finally { this.envoi = false; window.scrollTo({ top: 0 }) }
                } }" class="pb-32">
            <div class="mb-3 grid grid-cols-2 gap-1 rounded-xl border border-zinc-200 bg-white p-1">
                <button type="button" @click="gros = false" :class="gros ? 'text-zinc-600' : 'bg-[#ffcc00] text-zinc-900'" class="h-10 rounded-lg text-sm font-bold">Prix détail</button>
                <button type="button" @click="gros = true" :class="gros ? 'bg-[#ffcc00] text-zinc-900' : 'text-zinc-600'" class="h-10 rounded-lg text-sm font-bold">Prix de gros</button>
            </div>
            <input type="search" x-model="q" @input="voir = false" placeholder="Chercher un produit" class="mb-3 h-12 w-full rounded-xl border-zinc-300">
            <div class="divide-y divide-zinc-100 rounded-xl border border-zinc-200 bg-white">
                <template x-for="p in liste" :key="p.id">
                    <div class="flex items-center gap-3 px-4 py-3" :class="panier[p.id] ? 'bg-[#fffbeb]' : ''">
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold leading-snug" x-text="p.n"></p>
                            <p class="mt-0.5 text-sm text-zinc-600"><span class="text-base font-bold tabular-nums text-zinc-900" x-text="f(prix(p))"></span> <span>{{ $devise }}</span>
                                <span x-show="p.s > 0" class="block"><span>Stock :</span> <span class="tabular-nums" x-text="n(p.s)"></span> <span x-text="p.u"></span></span>
                                <span x-show="p.s <= 0" class="block font-semibold text-red-600">Rupture</span></p>
                        </div>
                        <div class="flex shrink-0 items-center gap-1" x-show="p.s > 0" dir="ltr">
                            <button type="button" @click="qte(p, (panier[p.id] || 0) - 1)" class="h-11 w-11 rounded-lg border border-zinc-300 text-xl font-bold" aria-label="Moins">−</button>
                            <input type="text" inputmode="decimal" :value="panier[p.id] || ''" @change="qte(p, $event.target.value); $event.target.value = panier[p.id] || ''" placeholder="0" aria-label="Quantité" class="h-11 w-14 rounded-lg border-zinc-300 px-1 text-center font-bold tabular-nums">
                            <button type="button" @click="qte(p, (panier[p.id] || 0) + 1)" class="h-11 w-11 rounded-lg bg-zinc-900 text-xl font-bold text-white" aria-label="Plus">+</button>
                        </div>
                    </div>
                </template>
                <p x-show="! liste.length" class="px-4 py-8 text-center text-sm text-zinc-500">Aucun produit trouvé.</p>
            </div>

            <div x-show="nb > 0" class="mt-4 space-y-3 rounded-xl border border-zinc-200 bg-white p-4">
                <label class="block"><span class="text-sm font-medium text-zinc-700">À livrer le (facultatif)</span><input type="date" x-model="prevue" min="{{ now()->toDateString() }}" class="mt-1 h-11 w-full rounded-lg border-zinc-300"></label>
                <label class="block"><span class="text-sm font-medium text-zinc-700">Note pour le livreur (facultatif)</span><input type="text" x-model="nt" maxlength="500" class="mt-1 h-11 w-full rounded-lg border-zinc-300"></label>
            </div>

            <div x-show="nb > 0" x-cloak class="fixed inset-x-0 bottom-0 z-20 border-t border-zinc-200 bg-white">
                <div class="mx-auto flex max-w-2xl items-center gap-3 px-4 py-3">
                    <button type="button" @click="voir = ! voir" class="min-w-0 flex-1 text-start leading-tight">
                        <span class="block text-lg font-bold tabular-nums"><span x-text="f(total)"></span> <span>{{ $devise }}</span></span>
                        <span class="block text-sm text-zinc-600 underline"><span x-text="nb"></span> <span x-show="! voir">Voir le panier</span><span x-show="voir">Voir tous les produits</span></span>
                    </button>
                    <button type="button" @click="envoyer()" :disabled="envoi" class="h-12 shrink-0 rounded-xl bg-[#16a34a] px-6 font-bold text-white disabled:opacity-60">Envoyer au livreur</button>
                </div>
            </div>
        </section>
    @else
        <div class="mb-4 grid grid-cols-2 gap-3">
            <div class="rounded-xl border border-zinc-200 bg-white p-4"><p class="text-sm text-zinc-600">Ma commission ce mois</p><p class="mt-1 text-2xl font-bold tabular-nums" data-sp="commission">{{ $money($livrees->sum('commission')) }} <span class="text-sm font-medium text-zinc-500">{{ $devise }}</span></p></div>
            <div class="rounded-xl border border-zinc-200 bg-white p-4"><p class="text-sm text-zinc-600">Livré ce mois</p><p class="mt-1 text-2xl font-bold tabular-nums">{{ $livrees->count() }}</p><p class="text-sm text-zinc-500"><span>En cours :</span> <span class="tabular-nums">{{ $enCours }}</span></p></div>
        </div>
        <div class="space-y-3" wire:poll.30s>
            @forelse ($commandes as $c)
                <details wire:key="mc-{{ $c->id }}" class="rounded-xl border border-zinc-200 bg-white p-4">
                    <summary class="flex cursor-pointer list-none items-start justify-between gap-3">
                        <span class="min-w-0"><span class="block truncate font-bold">{{ \App\Support\SalesLists::clientLabel($c->client) }}</span><span class="block text-sm text-zinc-500">{{ $c->numero }} · {{ $c->date->format('d/m/Y') }}</span></span>
                        <span class="shrink-0 text-end"><span class="block font-bold tabular-nums">{{ $money($c->total) }}</span>@include('livewire.terrain._statut', ['s' => $c->status])</span>
                    </summary>
                    <ul class="mt-3 divide-y divide-zinc-100 border-t border-zinc-100 text-sm">
                        @foreach ($c->items as $i)<li class="flex justify-between gap-3 py-2"><span>{{ $i->product?->name }}</span><span class="shrink-0 font-semibold tabular-nums" dir="ltr">{{ \App\Support\Fmt::qty($i->quantity) }} × {{ $money($i->unit_price) }}</span></li>@endforeach
                    </ul>
                    @if ($c->notes)<p class="mt-2 whitespace-pre-line text-sm text-zinc-600">{{ $c->notes }}</p>@endif
                    @if ($c->status === 'attente')<button type="button" wire:click="annuler({{ $c->id }})" wire:confirm="Annuler cette commande ?" class="mt-3 h-10 text-sm font-semibold text-red-600 underline">Annuler la commande</button>@endif
                </details>
            @empty
                <p class="rounded-xl border border-zinc-200 bg-white px-4 py-8 text-center text-sm text-zinc-500">Aucune commande pour le moment.</p>
            @endforelse
        </div>
    @endif
</div>
