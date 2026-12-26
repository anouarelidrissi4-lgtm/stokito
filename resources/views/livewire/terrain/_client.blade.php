{{-- who and where: call and map in one touch --}}
<div class="flex items-start justify-between gap-3">
    <div class="min-w-0"><p class="text-lg font-bold leading-snug">{{ \App\Support\SalesLists::clientLabel($c->client) }}</p>
        <p class="text-sm text-zinc-500">{{ $c->numero }}@if ($c->date_prevue) · {{ $c->date_prevue->format('d/m/Y') }}@endif</p>
        @if ($c->client?->address)<p class="text-sm text-zinc-700">{{ $c->client->address }}</p>@endif</div>
    <p class="shrink-0 text-lg font-bold tabular-nums">{{ $money($c->total) }} <span class="text-sm font-medium text-zinc-500">{{ $devise }}</span></p>
</div>
@if ($c->client?->phone || $c->client?->address)
    <div class="mt-3 flex gap-2">
        @if ($c->client->phone)<a href="tel:{{ preg_replace('/[^\d+]/', '', $c->client->phone) }}" class="inline-flex h-10 items-center rounded-lg border border-zinc-300 px-4 text-sm font-semibold">Appeler</a>@endif
        @if ($c->client->address)<a href="https://www.google.com/maps/search/?api=1&query={{ rawurlencode($c->client->address) }}" target="_blank" rel="noopener" class="inline-flex h-10 items-center rounded-lg border border-zinc-300 px-4 text-sm font-semibold">Itinéraire</a>@endif
    </div>
@endif
@if ($c->notes)<p class="mt-3 whitespace-pre-line rounded-lg bg-[#fffbeb] px-3 py-2 text-sm">{{ $c->notes }}</p>@endif
