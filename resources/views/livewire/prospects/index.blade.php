<div class="p-4 sm:p-6 lg:p-8 space-y-5 max-w-7xl">
    <div>
        <p class="ind-mono text-xs text-zinc-500">Superadmin</p>
        <h1 class="ind-h text-4xl leading-none mt-1">Prospects</h1>
    </div>

    <form wire:submit="ajouter" class="bg-white border border-zinc-200 rounded-xl p-4 space-y-3">
        <div>
            <label for="lignes" class="block text-sm font-semibold text-slate-800 mb-1">Ajouter des numéros <span class="font-normal text-slate-500">(un magasin par ligne : nom et numéro, l’email si vous l’avez)</span></label>
            <textarea wire:model="lignes" id="lignes" rows="3" placeholder="Droguerie Saidi 06 61 60 83 04" class="w-full rounded-md border-gray-300 text-sm"></textarea>
            @error('lignes') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
            @if ($refusees)
                <p class="text-red-600 text-xs mt-1">{{ count($refusees) }} ligne(s) non lue(s), restée(s) dans la case : il faut un seul numéro par ligne.</p>
            @endif
        </div>
        <div class="grid grid-cols-2 sm:flex sm:items-end gap-3">
            <label class="text-xs font-medium text-slate-500">Ville
                <input wire:model="ville" type="text" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
            </label>
            <label class="text-xs font-medium text-slate-500">Métier
                <input wire:model="type" type="text" list="metiers" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
            </label>
            <datalist id="metiers"><option value="Droguerie"></option><option value="Quincaillerie"></option><option value="Fer / Métal"></option><option value="Bois"></option><option value="Céramique / Sanitaire"></option><option value="Matériaux de construction"></option><option value="Plomberie"></option></datalist>
            <button type="submit" class="col-span-2 sm:col-span-1 h-10 px-5 rounded-lg bg-[#16a34a] text-sm font-semibold !text-white hover:bg-[#15803d]">+ Ajouter</button>
        </div>
    </form>

    <div class="flex flex-wrap items-center gap-2">
        @foreach (['' => 'Tous'] + \App\Models\Prospect::STATUTS as $key => $label)
            <button type="button" wire:key="f-{{ $key }}" wire:click="$set('statut', '{{ $key }}')" class="h-9 px-3 rounded-full text-sm font-semibold border {{ $statut === $key ? 'bg-zinc-900 text-white border-zinc-900' : 'bg-white text-slate-700 border-zinc-200 hover:border-zinc-900' }}">{{ $label }} · {{ $key === '' ? $counts->sum() : ($counts[$key] ?? 0) }}</button>
        @endforeach
        <x-search-input type="search" placeholder="Nom, numéro, email, ville…" class="flex-1 min-w-[200px] rounded-md border-gray-300 text-sm" />
    </div>

    {{-- one section per trade: each has its own message (2026-12-12) --}}
    @if ($metiers->count() > 1)
        <div class="flex flex-wrap items-center gap-2 -mt-2">
            <span class="text-xs font-semibold text-slate-500">Métier</span>
            @foreach (['' => $metiers->sum()] + $metiers->all() as $key => $n)
                <button type="button" wire:key="m-{{ $key }}" wire:click="$set('metier', '{{ addslashes($key) }}')" class="h-8 px-3 rounded-full text-xs font-semibold border {{ $metier === (string) $key ? 'bg-[#ffcc00] text-zinc-900 border-[#ffcc00]' : 'bg-white text-slate-700 border-zinc-200 hover:border-zinc-900' }}">{{ $key === '' ? 'Tous les métiers' : $key }} · {{ $n }}</button>
            @endforeach
        </div>
    @endif

    <div class="hidden lg:block bg-white border border-zinc-200 rounded-lg overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="bg-zinc-50 text-zinc-500 text-xs border-b border-zinc-200">
                <tr>
                    <th class="text-start px-3 py-3">Magasin</th>
                    <th class="text-start px-3 py-3">Numéro · Email</th>
                    <th class="text-start px-3 py-3">WhatsApp</th>
                    <th class="text-start px-3 py-3">Réponse</th>
                    <th class="text-start px-3 py-3">Envoyé le</th>
                    <th class="text-start px-3 py-3 w-1/4">Note</th>
                    <th class="px-3 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($rows as $p)
                    <tr wire:key="t-{{ $p->id }}" class="{{ $loop->even ? 'bg-[#fffbeb]' : 'bg-white' }}">
                        <td class="px-3 py-2.5"><div class="font-semibold text-slate-900">{{ $p->nom }}</div><div class="text-xs text-slate-500">{{ collect([$p->type, $p->ville])->filter()->join(' · ') }}</div></td>
                        <td class="px-3 py-2.5"><div class="whitespace-nowrap">{{ $p->telephone }}</div><input type="email" value="{{ $p->email }}" maxlength="150" wire:change="courriel({{ $p->id }}, $event.target.value)" placeholder="Email" class="mt-1 w-44 rounded-md border-gray-300 text-xs"></td>
                        <td class="px-3 py-2.5"><a href="{{ $p->whatsappUrl() }}" target="_blank" rel="noopener" wire:click="envoyer({{ $p->id }})" class="inline-flex h-8 px-3 items-center rounded-md bg-[#25d366] text-xs font-semibold !text-white whitespace-nowrap">Écrire</a></td>
                        <td class="px-3 py-2.5">
                            <select wire:key="s-{{ $p->id }}-{{ $p->statut }}" wire:change="changerStatut({{ $p->id }}, $event.target.value)" class="rounded-md border-gray-300 text-sm">
                                @foreach (\App\Models\Prospect::STATUTS as $key => $label)<option value="{{ $key }}" @selected($p->statut === $key)>{{ $label }}</option>@endforeach
                            </select>
                        </td>
                        <td class="px-3 py-2.5 whitespace-nowrap text-slate-600">{{ $p->contacted_at?->format('d/m/Y') ?: '—' }}</td>
                        <td class="px-3 py-2.5"><input type="text" value="{{ $p->note }}" maxlength="500" wire:change="noter({{ $p->id }}, $event.target.value)" placeholder="Ce qu’il a dit…" class="w-full rounded-md border-gray-300 text-sm"></td>
                        <td class="px-3 py-2.5 text-end"><button type="button" wire:click="supprimer({{ $p->id }})" wire:confirm="Supprimer {{ $p->nom }} de la liste ?" class="h-8 px-3 rounded-md bg-[#d92d20] text-xs font-semibold text-white hover:bg-[#b42318]">Supprimer</button></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-10 text-center text-slate-400">Aucun prospect.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="lg:hidden space-y-3">
        @forelse ($rows as $p)
            <div wire:key="c-{{ $p->id }}" class="bg-white border border-zinc-200 rounded-xl p-3 space-y-2">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="font-semibold text-slate-900 break-words">{{ $p->nom }}</div>
                        <div class="text-xs text-slate-500">{{ collect([$p->telephone, $p->type, $p->ville])->filter()->join(' · ') }}</div>
                        @if ($p->contacted_at)<div class="text-xs text-slate-400">Envoyé le {{ $p->contacted_at->format('d/m/Y') }}</div>@endif
                    </div>
                    <a href="{{ $p->whatsappUrl() }}" target="_blank" rel="noopener" wire:click="envoyer({{ $p->id }})" class="shrink-0 inline-flex h-10 px-4 items-center rounded-lg bg-[#25d366] text-sm font-semibold !text-white">Écrire</a>
                </div>
                <div class="flex gap-2">
                    <select wire:key="sm-{{ $p->id }}-{{ $p->statut }}" wire:change="changerStatut({{ $p->id }}, $event.target.value)" class="flex-1 rounded-md border-gray-300 text-sm">
                        @foreach (\App\Models\Prospect::STATUTS as $key => $label)<option value="{{ $key }}" @selected($p->statut === $key)>{{ $label }}</option>@endforeach
                    </select>
                    <button type="button" wire:click="supprimer({{ $p->id }})" wire:confirm="Supprimer {{ $p->nom }} de la liste ?" class="h-10 px-3 rounded-md bg-[#d92d20] text-xs font-semibold text-white">Supprimer</button>
                </div>
                <input type="email" value="{{ $p->email }}" maxlength="150" wire:change="courriel({{ $p->id }}, $event.target.value)" placeholder="Email" class="w-full rounded-md border-gray-300 text-sm">
                <input type="text" value="{{ $p->note }}" maxlength="500" wire:change="noter({{ $p->id }}, $event.target.value)" placeholder="Ce qu’il a dit…" class="w-full rounded-md border-gray-300 text-sm">
            </div>
        @empty
            <p class="py-8 text-center text-sm text-slate-400">Aucun prospect.</p>
        @endforelse
    </div>
    <x-scroll-more :list="$rows" />
</div>
