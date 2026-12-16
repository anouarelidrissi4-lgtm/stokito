{{-- one click between the cheques received and the cheques given (2026-12-07) --}}
<div data-sp="cheques-tabs" class="inline-flex rounded-lg border border-zinc-300 overflow-hidden bg-white mb-3">
    @if (auth()->user()->hasPermission('gestion_reglements_clients'))
        <a href="{{ route('cheques-clients.index') }}" wire:navigate class="inline-flex items-center px-3 h-9 text-sm font-semibold {{ $tab === 'clients' ? 'bg-[#ffcc00] text-zinc-900' : 'text-zinc-600 hover:bg-zinc-100' }}">Clients (reçus)</a>
    @endif
    <a href="{{ route('cheques-fournisseurs.index') }}" wire:navigate class="inline-flex items-center px-3 h-9 text-sm font-semibold {{ $tab === 'fournisseurs' ? 'bg-[#ffcc00] text-zinc-900' : 'text-zinc-600 hover:bg-zinc-100' }}">Fournisseurs (donnés)</a>
    @if (auth()->user()->hasPermission('gestion_reglements_clients'))
        <a href="{{ route('traites.index') }}" wire:navigate data-sp="tab-traites" class="inline-flex items-center px-3 h-9 text-sm font-semibold {{ $tab === 'traites' ? 'bg-[#ffcc00] text-zinc-900' : 'text-zinc-600 hover:bg-zinc-100' }}">Traites</a>
    @endif
</div>
