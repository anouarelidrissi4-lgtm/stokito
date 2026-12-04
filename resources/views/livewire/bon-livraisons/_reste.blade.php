{{-- under the total: what is still due, and a one-click way to record the payment (2026-12-04) --}}
@php
    $sit = $bl->situationPaiement();
    $regler = $bl->facture
        ? (auth()->user()->hasPermission('gestion_reglements_clients') ? route('reglements-clients.create', $bl->facture->id) : null)
        : (auth()->user()->hasPermission('bl_edition') ? route('bon-livraisons.edit', [$bl->id, 'regler' => 1]) : null);
@endphp
@if ($sit['reste'] > 0.009)
    <div class="mt-1 text-xs font-semibold text-red-600 whitespace-nowrap">Reste {{ \App\Support\Fmt::money($sit['reste']) }}</div>
    @if ($regler)
        <a href="{{ $regler }}" wire:navigate data-sp="bl-regler" class="mt-1 inline-flex items-center gap-1 h-7 px-2.5 rounded-md bg-[#16a34a] text-white text-xs font-bold hover:bg-[#15803d]"><x-sp-icon name="coins" class="w-3.5 h-3.5" />Régler</a>
    @endif
@elseif ((float) $bl->total > 0)
    <div class="mt-1 text-xs font-semibold text-green-700">Payé</div>
@endif
