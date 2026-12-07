<div x-data="{ open: false }" @keydown.escape.window="open = false" class="relative flex items-center gap-1.5 print:hidden">
    @if ($dedans)
        <button type="button" wire:click="revenir" title="Revenir à mon compte" class="hidden sm:flex h-9 px-3 items-center justify-center gap-1.5 rounded-lg bg-[#ffcc00] text-zinc-900 text-sm font-semibold whitespace-nowrap hover:brightness-95">
            <x-sp-icon name="user" class="w-4 h-4 shrink-0" /><span>Mon compte</span>
        </button>
    @endif
    <button type="button" @click="open = ! open; if (open) $wire.charger()" title="Changer de compte" :aria-expanded="open" class="h-9 w-9 xl:w-auto xl:px-3 flex items-center justify-center gap-1.5 rounded-lg border border-zinc-200 text-zinc-700 text-sm font-medium whitespace-nowrap hover:bg-zinc-100">
        <x-sp-icon name="switch" class="w-4 h-4 shrink-0" /><span class="hidden xl:inline">Changer de compte</span>
    </button>

    <div x-show="open" x-cloak @click.outside="open = false" class="fixed inset-x-3 top-16 sm:absolute sm:inset-x-auto sm:top-full sm:end-0 sm:mt-2 sm:w-80 rounded-xl border border-zinc-200 bg-white shadow-2xl z-50 overflow-hidden text-sm">
        <div class="p-2 border-b border-zinc-200">
            <input type="search" wire:model.live.debounce.250ms="q" placeholder="Chercher un compte…" class="w-full h-9 rounded-lg border-zinc-300 text-sm text-zinc-900">
        </div>
        @if ($dedans)
            <button type="button" wire:click="revenir" class="w-full flex items-center gap-2 px-3 py-2.5 text-start font-semibold text-zinc-900 border-b border-zinc-200 hover:bg-zinc-100">
                <x-sp-icon name="user" class="w-4 h-4 shrink-0" /> Revenir à mon compte
            </button>
        @endif
        <div class="max-h-[60vh] overflow-y-auto">
            @forelse ($comptes as $c)
                <button type="button" wire:key="cc-{{ $c->id }}" wire:click="entrer({{ $c->id }})" @disabled($c->id === $courant) class="w-full flex items-center justify-between gap-2 px-3 py-2 text-start hover:bg-zinc-100">
                    <span class="min-w-0">
                        <span class="block truncate font-medium text-zinc-900">{{ $c->name }}</span>
                        @if ($c->contact_phone)<span class="block truncate text-xs text-zinc-500">{{ $c->contact_phone }}</span>@endif
                    </span>
                    @if ($c->id === $courant)<x-sp-icon name="check" class="w-4 h-4 shrink-0 text-zinc-900" />@endif
                </button>
            @empty
                <p class="px-3 py-3 text-zinc-500">{{ $charge ? 'Aucun compte trouvé.' : 'Chargement…' }}</p>
            @endforelse
        </div>
    </div>
</div>
