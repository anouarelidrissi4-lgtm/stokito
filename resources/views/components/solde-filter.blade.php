{{-- « Tout / Débiteurs / Créditeurs » filter of the balance lists (2026-12-15). Lives inside a Livewire component with a $solde property. --}}
@props(['current' => 'tous'])
<div class="flex flex-wrap gap-2 mb-3" data-sp="solde-filter">
    @foreach (['tous' => 'Tout', 'debiteur' => 'Débiteurs', 'crediteur' => 'Créditeurs'] as $k => $lib)
        <button type="button" wire:click="$set('solde', '{{ $k }}')" class="h-9 px-4 rounded-full text-sm font-semibold border {{ $current === $k ? 'bg-[#ffcc00] border-[#ffcc00] text-zinc-900' : 'bg-white border-zinc-200 text-zinc-600 hover:bg-zinc-100' }}">{{ $lib }}</button>
    @endforeach
</div>
