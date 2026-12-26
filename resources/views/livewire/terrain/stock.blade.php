<div>
    <div class="mb-3 flex items-center justify-between gap-3">
        <h1 class="text-lg font-bold">Stock du magasin</h1>
        <a href="{{ route('terrain.stock') }}" class="inline-flex h-10 items-center rounded-lg border border-zinc-300 bg-white px-4 text-sm font-semibold">Actualiser</a>
    </div>
    <div x-data="{ produits: @js($produits), q: '',
            norm(s) { return (s || '').toString().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '') },
            get liste() { const q = this.norm(this.q).trim(); return this.produits.filter(p => ! q || this.norm(p.n + ' ' + p.r).includes(q)).slice(0, 200) },
            n(v) { return Number(v).toLocaleString('fr-FR', { maximumFractionDigits: 3 }) } }">
        <input type="search" x-model="q" placeholder="Chercher un produit" class="mb-3 h-12 w-full rounded-xl border-zinc-300">
        <div class="divide-y divide-zinc-100 rounded-xl border border-zinc-200 bg-white">
            <template x-for="p in liste" :key="p.id">
                <div class="flex items-center justify-between gap-3 px-4 py-3">
                    <div class="min-w-0"><p class="font-semibold leading-snug" x-text="p.n"></p><p class="text-sm text-zinc-500" x-text="p.r"></p></div>
                    <p class="shrink-0 text-end"><span x-show="p.s > 0"><span class="text-xl font-bold tabular-nums" x-text="n(p.s)"></span> <span class="text-sm text-zinc-500" x-text="p.u"></span></span><span x-show="p.s <= 0" class="font-semibold text-red-600">Rupture</span></p>
                </div>
            </template>
            <p x-show="! liste.length" class="px-4 py-8 text-center text-sm text-zinc-500">Aucun produit trouvé.</p>
        </div>
    </div>
</div>
