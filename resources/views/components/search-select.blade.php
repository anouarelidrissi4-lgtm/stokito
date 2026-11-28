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
            return this.list.filter(o => !q || this.norm(o.label + ' ' + (o.search || '')).includes(q)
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
                <span x-show="o.sub" class="block text-xs text-zinc-500" x-text="o.sub"></span>
            </button>
        </template>
        <p x-show="!results.length" class="px-3 py-2 text-sm text-zinc-500">{{ $empty }}</p>
    </div>
</div>
