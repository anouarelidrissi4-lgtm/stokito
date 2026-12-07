@php
    $money = fn ($v) => \App\Support\Fmt::money($v);
    $today = now()->startOfDay();
@endphp
<div class="py-6 px-4 sm:px-6 lg:px-8 max-w-6xl">
    @include('livewire.partials.cheques-tabs', ['tab' => 'clients'])
    <h1 class="text-2xl font-bold text-gray-900 mb-1">Chèques / Effets clients</h1>
    <p class="text-sm text-gray-500 mb-5">Les chèques et effets reçus de vos clients, les plus urgents en premier. Ils viennent des règlements enregistrés en chèque ou en effet.</p>

    <div class="grid grid-cols-2 gap-3 mb-4">
        <div class="bg-white shadow rounded-lg px-4 py-3">
            <p class="text-xs text-gray-500">{{ \App\Livewire\ChequesClients\Index::FILTRES[$statut] ?? 'Total' }}</p>
            <p class="mt-1 text-lg font-bold tabular-nums text-gray-900">{{ $money($total) }}</p>
        </div>
        <div class="bg-white shadow rounded-lg px-4 py-3">
            <p class="text-xs text-gray-500">Échéance dépassée ({{ $nbRetard }})</p>
            <p class="mt-1 text-lg font-bold tabular-nums {{ $nbRetard ? 'text-red-600' : 'text-gray-900' }}">{{ $money($totalRetard) }}</p>
        </div>
    </div>

    <div class="bg-white shadow rounded-lg overflow-hidden">
        <div class="sp-band p-4 border-b flex flex-wrap items-center gap-3">
            <div class="flex rounded-lg border border-zinc-300 overflow-hidden bg-white">
                @foreach (\App\Livewire\ChequesClients\Index::FILTRES as $key => $label)
                    <button type="button" wire:click="$set('statut', '{{ $key }}')" class="px-3 h-9 text-sm font-semibold {{ $statut === $key ? 'bg-[#ffcc00] text-zinc-900' : 'text-zinc-600 hover:bg-zinc-100' }}">{{ $label }}</button>
                @endforeach
            </div>
            <x-search-input type="text" placeholder="Client, n° de chèque, banque…" class="flex-1 min-w-[12rem] rounded-md border-gray-300 text-sm" />
        </div>
        <div class="divide-y divide-gray-100">
            @forelse ($cheques as $r)
                @php $late = ! $r->encaisse_le && $r->date_echeance && $r->date_echeance->lt($today); @endphp
                <div class="px-4 py-3 flex flex-wrap items-center gap-x-4 gap-y-2" wire:key="chq-{{ $r->id }}"><x-row-check :id="$r->id" />
                    <div class="w-28 shrink-0">
                        <p class="text-sm font-bold {{ $late ? 'text-red-600' : 'text-gray-900' }}">{{ $r->date_echeance?->format('d/m/Y') ?? 'Sans date' }}</p>
                        @if ($late)<p class="text-xs text-red-600">En retard</p>@endif
                        @if ($r->encaisse_le)<p class="text-xs text-green-700">Encaissé le {{ $r->encaisse_le->format('d/m/Y') }}</p>@endif
                    </div>
                    <div class="flex-1 min-w-[10rem]">
                        <p class="text-sm font-semibold text-gray-900">{{ \App\Support\SalesLists::clientLabel($r->client) }}</p>
                        <p class="text-xs text-gray-500">{{ implode(' · ', array_filter([$r->modeLabel(), $r->numero_cheque ? 'n° '.$r->numero_cheque : null, $r->banque, $r->tireur, $r->documentNumero()])) }}</p>
                    </div>
                    <p class="text-sm font-bold tabular-nums text-gray-900 whitespace-nowrap">{{ $money($r->montant) }}</p>
                    @if ($r->encaisse_le)
                        <button type="button" wire:click="annuler({{ $r->id }})" class="h-8 px-3 rounded-md border border-zinc-300 bg-white text-xs font-bold text-zinc-700 hover:border-zinc-900">Annuler</button>
                    @else
                        <button type="button" wire:click="encaisser({{ $r->id }})" wire:confirm="Marquer ce chèque / effet comme encaissé aujourd’hui ?" class="h-8 px-3 rounded-md bg-[#16a34a] text-white text-xs font-bold hover:bg-[#15803d]">Marquer encaissé</button>
                    @endif
                </div>
            @empty
                <p class="px-4 py-10 text-center text-sm text-gray-400">Aucun chèque ni effet ici.</p>
            @endforelse
        </div>
        <x-scroll-more :list="$cheques" />
    </div>
</div>
