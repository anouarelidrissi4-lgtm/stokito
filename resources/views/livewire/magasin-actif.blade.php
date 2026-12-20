<div x-data="{ open: false }" @keydown.escape.window="open = false" class="relative print:hidden" data-sp="magasin-actif">
    @if ($magasins->count() >= 2)
        <button type="button" @click="open = ! open" :aria-expanded="open" title="Magasin actif" class="h-9 px-2.5 flex items-center gap-1.5 rounded-lg border border-zinc-200 text-zinc-700 text-sm font-medium hover:bg-zinc-100 max-w-[11rem]">
            <x-sp-icon name="home" class="w-4 h-4 shrink-0" /><span class="truncate">{{ $magasins->firstWhere('id', $actif)?->name }}</span>
        </button>
        <div x-show="open" x-cloak @click.outside="open = false" class="fixed inset-x-3 top-16 sm:absolute sm:inset-x-auto sm:top-full sm:end-0 sm:mt-2 sm:w-64 rounded-xl border border-zinc-200 bg-white shadow-2xl z-50 overflow-hidden text-sm">
            <p class="px-3 py-2 text-xs text-zinc-500 border-b border-zinc-200">Les ventes, documents et stocks se font dans le magasin actif.</p>
            @foreach ($magasins as $m)
                <button type="button" wire:key="ma-{{ $m->id }}" wire:click="choisir({{ $m->id }})" class="w-full flex items-center justify-between gap-2 px-3 py-2.5 text-start hover:bg-zinc-100">
                    <span class="truncate font-medium text-zinc-900">{{ $m->name }}</span>
                    @if ($m->id === $actif)<x-sp-icon name="check" class="w-4 h-4 shrink-0 text-zinc-900" />@endif
                </button>
            @endforeach
        </div>
    @endif
</div>
