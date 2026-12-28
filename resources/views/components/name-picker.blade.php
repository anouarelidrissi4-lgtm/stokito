{{--
    A name typed freely or picked from the list (suppliers and clients): the whole list shows as soon as the field
    is touched, typing filters it. options = list of ['key' =>, 'label' =>, 'type' => 'Fournisseur'|'Client', 'sub' =>, 'search' =>].
--}}
@props(['model', 'options', 'id' => null])
<div class="relative" @click.outside="open = false"
     x-data="{ list: @js(collect($options)->values()), q: '', open: false, typed: false, hi: -1,
        norm(s) { return (s || '').toString().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '') },
        get results() {
            const q = this.typed ? this.norm(this.q).trim() : '';
            return this.list.filter(o => !q || this.norm(o.label + ' ' + (o.search || '')).includes(q)).slice(0, 60);
        },
        show() { this.open = true; this.typed = false; this.hi = -1 },
        pick(o) { this.q = o.label; this.open = false; $wire.set(@js($model), o.label) },
        enter() { if (this.open && this.results[this.hi]) return this.pick(this.results[this.hi]); this.open = false; $wire.set(@js($model), this.q) },
        move(d) { this.open = true; this.hi = Math.max(0, Math.min(this.results.length - 1, this.hi + d)) },
        init() { this.q = $wire.get(@js($model)) || ''; $wire.$watch(@js($model), v => this.q = v || '') } }">
    <input type="text" @if ($id) id="{{ $id }}" @endif x-model="q" maxlength="80" autocomplete="off" placeholder="Choisir dans la liste, ou écrire le nom"
           @focus="show(); $el.select()" @click="open = true" @input="open = true; typed = true; hi = -1" @input.debounce.500ms="$wire.set(@js($model), q)"
           @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)" @keydown.enter.prevent="enter()"
           @keydown.escape="open = false" @keydown.tab="open = false"
           {{ $attributes->merge(['class' => 'w-full rounded-md border-gray-300 text-sm']) }}>
    <div x-show="open && results.length" x-cloak class="absolute z-30 mt-1 w-full max-h-64 overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-lg">
        <template x-for="(o, i) in results" :key="o.key">
            <button type="button" @click="pick(o)" :class="i === hi ? 'bg-zinc-100' : ''" class="flex w-full items-center justify-between gap-2 px-3 py-2 text-start hover:bg-zinc-100">
                <span class="min-w-0"><span class="block truncate text-sm font-medium text-zinc-900" x-text="o.label"></span><span x-show="o.sub" class="block text-xs text-zinc-500" x-text="o.sub"></span></span>
                <span class="shrink-0 rounded-full px-2 py-0.5 text-[11px] font-semibold" :class="o.type === 'Client' ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-900'" x-text="o.type"></span>
            </button>
        </template>
    </div>
</div>
