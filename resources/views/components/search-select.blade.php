{{--
    Searchable picker (type to filter) bound to a Livewire property — replaces a plain <select>.
    options = list of ['id' =>, 'label' =>, 'sub' => (small grey line), 'search' => (extra searchable text: phone, ICE, email, code…)]
    2026-11-28, same behaviour as the client picker of the BL/devis forms.
--}}
@props(['model', 'options', 'placeholder' => 'Rechercher…', 'empty' => 'Aucun résultat.', 'disabled' => false, 'live' => false])
<div class="relative" @click.outside="close()"
     x-data="{ list: @js(collect($options)->values()), sel: @if ($live) @entangle($model).live @else @entangle($model) @endif, q: '', open: false, hi: 0,
        norm(s) { return (s || '').toString().toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '') },
        digits(s) { return (s || '').toString().replace(/[\s.\-+()]/g, '') },
        get results() {
            const q = this.norm(this.q).trim(), qd = this.digits(q), num = qd.length > 1 && /^\d+$/.test(qd);
            const words = q.split(' ').filter(w => w);
            return this.list.filter(o => !q || words.every(w => this.norm(o.label + ' ' + (o.search || '')).includes(w))
                || (num && this.digits(o.search).includes(qd))).slice(0, 30);
        },
        show(v) { const o = this.list.find(x => x.id == v); this.q = o ? o.label : '' },
        pick(o) { if (!o) return; this.sel = o.id; this.q = o.label; this.open = false },
        close() { this.open = false; this.show(this.sel) },
        move(d) { this.open = true; this.hi = Math.max(0, Math.min(this.results.length - 1, this.hi + d)) },
        init() { this.show(this.sel); this.$watch('sel', v => this.show(v)) } }">
    <input type="text" x-model="q" @focus="open = true; hi = 0; $el.select()" @input="open = true; hi = 0; if (!q) sel = ''"
           @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)"
           @keydown.enter.prevent="pick(results[hi])" @keydown.escape="close()" @keydown.tab="close()"
           placeholder="{{ $placeholder }}" autocomplete="off" @disabled($disabled)
           class="w-full rounded-md border-gray-300 text-sm disabled:bg-gray-100">
    <div x-show="open" x-cloak class="absolute z-30 mt-1 w-full max-h-72 overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-lg">
        <template x-for="(o, i) in results" :key="o.id">
            <button type="button" @click="pick(o)" @mouseenter="hi = i" :class="i === hi ? 'bg-zinc-100' : ''" class="block w-full px-3 py-2 text-start">
                <span class="block text-sm font-medium text-zinc-900" x-text="o.label"></span>
                <span x-show="o.sub && !o.chips" class="block text-xs text-zinc-500" x-text="o.sub"></span>
                <span x-show="o.chips" class="flex flex-wrap gap-1.5 mt-1">
                    <template x-for="c in (o.chips || [])" :key="c[0]">
                        <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-semibold"
                              :class="{ 'bg-blue-100 text-blue-800': c[2] === 'blue', 'bg-green-100 text-green-800': c[2] === 'green', 'bg-red-100 text-red-700': c[2] === 'red' }">
                            <span class="font-medium opacity-75" x-text="c[0]"></span><span x-text="c[1]"></span>
                        </span>
                    </template>
                </span>
            </button>
        </template>
        <p x-show="!results.length" class="px-3 py-2 text-sm text-zinc-500">{{ $empty }}</p>
    </div>
</div>
