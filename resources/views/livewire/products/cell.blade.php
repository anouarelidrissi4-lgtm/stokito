{{-- one cell of the products list / print page (2026-11-25), $key = column key from App\Support\ProductColumns --}}
@switch($key)
    @case('photo')
        @if ($p->image_path)
            <button type="button" x-on:click="$dispatch('photo-zoom', { src: $el.dataset.src, name: $el.dataset.name })" data-src="{{ $p->imageUrl() }}" data-name="{{ $p->name }}" title="Agrandir la photo" class="block rounded-lg border border-zinc-200 bg-white overflow-hidden" style="width:44px;height:44px;cursor:zoom-in">
                <img src="{{ $p->imageUrl() }}" alt="{{ $p->name }}" width="44" height="44" loading="lazy" decoding="async" style="width:100%;height:100%;object-fit:contain">
            </button>
        @else
            <button type="button" wire:click="edit({{ $p->id }})" title="Ajouter une photo" class="grid place-items-center rounded-lg border border-dashed border-zinc-300 text-zinc-400 hover:bg-zinc-100" style="width:44px;height:44px">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" aria-hidden="true"><path d="M4 8h3l1.6-2.5h6.8L17 8h3v11H4z"/><circle cx="12" cy="13" r="3.3"/></svg>
            </button>
        @endif
        @break
    @case('ref'){{ $p->reference }}@break
    @case('name'){{ $p->name }}@break
    @case('barcode'){{ $p->barcode ?: '—' }}@break
    @case('categorie'){{ $p->category?->name ?? '—' }}@break
    @case('marque'){{ $p->brand?->name ?? '—' }}@break
    @case('serie'){{ $p->serie ?: '—' }}@break
    @case('couleur'){{ $p->couleur ?: '—' }}@break
    @case('fournisseur'){{ $p->fournisseur?->name ?? '—' }}@break
    @case('depot'){{ $p->depot ?: '—' }}@break
    @case('unit'){{ $p->unit ?: '—' }}@break
    @case('type'){{ $p->type ?: '—' }}@break
    @case('conditionnement'){{ $p->conditionnement ?: '—' }}@break
    @case('poids'){{ $p->poids !== null ? rtrim(rtrim(number_format((float) $p->poids, 3, ',', ' '), '0'), ',') : '—' }}@break
    @case('achat_kg'){{ $p->prix_achat_kg !== null ? rtrim(rtrim(number_format((float) $p->prix_achat_kg, 3, ',', ' '), '0'), ',') : '—' }}@break
    @case('achat'){{ \App\Support\Fmt::money($p->purchase_price) }}@break
    @case('vente'){{ \App\Support\Fmt::money($p->sale_price) }}@break
    @case('gros'){{ $p->wholesale_price !== null ? \App\Support\Fmt::money($p->wholesale_price) : '—' }}@break
    @case('tva'){{ $p->tva_rate !== null ? rtrim(rtrim(number_format((float) $p->tva_rate, 2, ',', ''), '0'), ',').' %' : ($tvaDefault !== null ? rtrim(rtrim(number_format((float) $tvaDefault, 2, ',', ''), '0'), ',').' %' : '—') }}@break
    @case('stock')@php $sa = $p->stock_actif; @endphp<span class="font-semibold {{ $sa <= 0 ? 'text-red-600' : ($p->isLowStock() ? 'text-amber-600' : 'text-green-600') }}">{{ \App\Support\Fmt::qty($sa) }}</span>@if (\App\Support\Magasins::enabled()) <span class="text-[11px] text-zinc-400">(total {{ \App\Support\Fmt::qty($p->stock_qty) }})</span>@endif@break
    @case('seuil'){{ $p->stock_alert_threshold !== null ? \App\Support\Fmt::qty($p->stock_alert_threshold) : '—' }}@break
@endswitch
