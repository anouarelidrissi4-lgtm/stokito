{{-- the next rows load when this line comes near the screen; the key restarts the watch after each load (2026-12-05) --}}
@props(['list', 'name' => 'more'])
@if ($list->hasMorePages())
    <div class="p-4 text-center print:hidden" wire:key="{{ $name }}-{{ $list->count() }}" x-intersect.margin.600px="$wire.loadMore()">
        <button type="button" wire:click="loadMore" class="text-sm font-semibold text-gray-600 hover:text-zinc-900 underline">
            <span wire:loading.remove wire:target="loadMore">Afficher la suite ({{ $list->count() }} / {{ $list->total() }})</span>
            <span wire:loading wire:target="loadMore">Chargement…</span>
        </button>
    </div>
@endif
