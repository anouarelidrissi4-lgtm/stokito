@php
    $money = fn ($v) => \App\Support\Fmt::money($v);
    $devise = \App\Models\Societe::current()->currency === 'MAD' ? 'DH' : \App\Models\Societe::current()->currency;
    $qte = fn ($v) => \App\Support\Fmt::qty($v);
@endphp
{{-- the list refreshes by itself; not while a delivery is being typed --}}
<div @if (! $ouverte) wire:poll.20s @endif>
    @include('livewire.terrain._message')
    <div class="mb-5 grid grid-cols-3 gap-2 text-center">
        <div class="rounded-xl border border-zinc-200 bg-white p-3"><p class="text-2xl font-bold tabular-nums">{{ $aCharger->count() }}</p><p class="text-xs text-zinc-600">À charger</p></div>
        <div class="rounded-xl border border-zinc-200 bg-white p-3"><p class="text-2xl font-bold tabular-nums">{{ $chargees->count() }}</p><p class="text-xs text-zinc-600">À livrer</p></div>
        <div class="rounded-xl border border-zinc-200 bg-white p-3"><p class="text-lg font-bold leading-8 tabular-nums" data-sp="encaisse">{{ $money($encaisse) }}</p><p class="text-xs text-zinc-600">Encaissé aujourd’hui</p></div>
    </div>

    <h2 class="mb-2 text-lg font-bold">À charger</h2>
    <div class="mb-6 space-y-3">
        @forelse ($aCharger as $c)
            <article wire:key="ac-{{ $c->id }}" class="rounded-xl border border-zinc-200 bg-white p-4">
                @include('livewire.terrain._client')
                <ul class="mt-3 divide-y divide-zinc-100 border-t border-zinc-100">
                    @foreach ($c->items as $i)<li class="flex justify-between gap-3 py-2"><span>{{ $i->product?->name }}</span><span class="shrink-0 font-bold tabular-nums">{{ $qte($i->quantity) }} {{ $i->product?->unit }}</span></li>@endforeach
                </ul>
                <button type="button" wire:click="charger({{ $c->id }})" wire:loading.attr="disabled" class="mt-3 h-12 w-full rounded-xl bg-zinc-900 font-bold text-white disabled:opacity-60">Marquer comme chargée</button>
            </article>
        @empty
            <p class="rounded-xl border border-zinc-200 bg-white px-4 py-6 text-center text-sm text-zinc-500">Aucune commande à charger.</p>
        @endforelse
    </div>

    <h2 class="mb-2 text-lg font-bold">À livrer</h2>
    @if ($vehicule->isNotEmpty())
        <details class="mb-3 rounded-xl border border-zinc-200 bg-white p-4">
            <summary class="cursor-pointer font-semibold">Dans mon véhicule</summary>
            <ul class="mt-2 divide-y divide-zinc-100">@foreach ($vehicule as $v)<li class="flex justify-between gap-3 py-2"><span>{{ $v['nom'] }}</span><span class="shrink-0 font-bold tabular-nums">{{ $qte($v['quantite']) }} {{ $v['unite'] }}</span></li>@endforeach</ul>
        </details>
    @endif
    <div class="mb-6 space-y-3">
        @forelse ($chargees as $c)
            <article wire:key="al-{{ $c->id }}" class="rounded-xl border bg-white p-4 {{ $ouverte === $c->id ? 'border-zinc-900' : 'border-zinc-200' }}">
                @include('livewire.terrain._client')
                @if ($ouverte !== $c->id)
                    <ul class="mt-3 divide-y divide-zinc-100 border-t border-zinc-100">
                        @foreach ($c->items as $i)<li class="flex justify-between gap-3 py-2"><span>{{ $i->product?->name }}</span><span class="shrink-0 font-bold tabular-nums">{{ $qte($i->quantity) }} {{ $i->product?->unit }}</span></li>@endforeach
                    </ul>
                    <button type="button" wire:click="livraison({{ $c->id }})" class="mt-3 h-12 w-full rounded-xl bg-[#16a34a] font-bold text-white">Livrer et encaisser</button>
                    <div class="mt-2 flex justify-between text-sm font-semibold">
                        <button type="button" wire:click="livraison({{ $c->id }}, true)" class="h-10 text-red-600 underline">Client a refusé</button>
                        <button type="button" wire:click="decharger({{ $c->id }})" wire:confirm="Remettre cette commande à charger ?" class="h-10 text-zinc-600 underline">Pas encore chargée</button>
                    </div>
                @elseif ($refus)
                    <label class="mt-3 block"><span class="text-sm font-medium text-zinc-700">Pourquoi ? (facultatif)</span><input type="text" wire:model="motif" maxlength="200" class="mt-1 h-11 w-full rounded-lg border-zinc-300"></label>
                    <div class="mt-3 grid grid-cols-2 gap-2">
                        <button type="button" wire:click="fermer" class="h-12 rounded-xl border border-zinc-300 font-bold">Retour</button>
                        <button type="button" wire:click="refuser" wire:loading.attr="disabled" class="h-12 rounded-xl bg-red-600 font-bold text-white disabled:opacity-60">Confirmer le refus</button>
                    </div>
                @else
                    {{-- the amount follows the quantities in the phone itself: an answer of the server that arrives late would erase the amount just typed --}}
                    <div x-data="{ l: @js($c->items->map(fn ($i) => [$i->id, (float) $i->unit_price, (float) $i->tva_rate])->values()),
                            calc() { const r = x => Math.round((x + Number.EPSILON) * 100) / 100, t = {}; for (const [id, pu, tx] of this.l) t[tx] = (t[tx] || 0) + r(Math.max(0, parseFloat($wire.quantites[id]) || 0) * pu);
                                $wire.montant = r(Object.entries(t).reduce((s, [tx, ht]) => s + r(ht) + r(ht * tx / 100), 0)) } }">
                    <div class="mt-3 divide-y divide-zinc-100 border-t border-zinc-100">
                        @foreach ($c->items as $i)
                            <label class="flex items-center justify-between gap-3 py-2"><span class="min-w-0">{{ $i->product?->name }}</span>
                                <span class="flex shrink-0 items-center gap-2" dir="ltr"><input type="number" inputmode="decimal" min="0" max="{{ (float) $i->quantity }}" step="any" wire:model="quantites.{{ $i->id }}" x-on:input="$nextTick(() => calc())" class="h-11 w-20 rounded-lg border-zinc-300 text-center font-bold tabular-nums"><span class="text-sm text-zinc-500">/ {{ $qte($i->quantity) }}</span></span></label>
                        @endforeach
                    </div>
                    <div class="mt-3 grid grid-cols-2 gap-3">
                        <label class="block"><span class="text-sm font-medium text-zinc-700">Montant reçu</span><input type="text" inputmode="decimal" wire:model="montant" class="mt-1 h-12 w-full rounded-lg border-zinc-300 font-bold tabular-nums"></label>
                        <label class="block"><span class="text-sm font-medium text-zinc-700">Paiement</span><select wire:model="mode" class="mt-1 h-12 w-full rounded-lg border-zinc-300">@foreach (\App\Support\Prevente::MODES as $k => $lib)<option value="{{ $k }}">{{ $lib }}</option>@endforeach</select></label>
                    </div>
                    <label x-show="$wire.mode === 'cheque'" x-cloak class="mt-3 block"><span class="text-sm font-medium text-zinc-700">N° du chèque</span><input type="text" wire:model="cheque" maxlength="50" class="mt-1 h-11 w-full rounded-lg border-zinc-300"></label>
                    <p class="mt-2 text-sm text-zinc-500">Si le client paie moins, le reste s’ajoute à son solde.</p>
                    <div class="mt-3 grid grid-cols-2 gap-2">
                        <button type="button" wire:click="fermer" class="h-12 rounded-xl border border-zinc-300 font-bold">Retour</button>
                        <button type="button" wire:click="livrer" wire:loading.attr="disabled" class="h-12 rounded-xl bg-[#16a34a] font-bold text-white disabled:opacity-60">Confirmer</button>
                    </div>
                    </div>
                @endif
            </article>
        @empty
            <p class="rounded-xl border border-zinc-200 bg-white px-4 py-6 text-center text-sm text-zinc-500">Aucune commande à livrer.</p>
        @endforelse
    </div>

    @if ($livrees->isNotEmpty())
        <h2 class="mb-2 text-lg font-bold">Livrées aujourd’hui</h2>
        <div class="divide-y divide-zinc-100 rounded-xl border border-zinc-200 bg-white">
            @foreach ($livrees as $c)
                <div wire:key="lv-{{ $c->id }}" class="flex items-center justify-between gap-3 px-4 py-3">
                    <div class="min-w-0"><p class="truncate font-semibold">{{ \App\Support\SalesLists::clientLabel($c->client) }}</p><p class="text-sm text-zinc-500">{{ $c->bonLivraison->numero }}</p></div>
                    <div class="shrink-0 text-end"><p class="font-bold tabular-nums">{{ $money($c->bonLivraison->reglements->sum('montant')) }}</p><p class="text-sm text-zinc-500 tabular-nums">/ {{ $money($c->bonLivraison->total) }}</p></div>
                </div>
            @endforeach
        </div>
    @endif
</div>
