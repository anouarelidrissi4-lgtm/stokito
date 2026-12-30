{{-- a passing customer: the client stays compulsory unless this is ticked --}}
<div class="flex flex-wrap items-center justify-end gap-x-3 gap-y-1">
    @if ($sans_client)
        <span class="text-sm font-medium text-amber-700">{{ $texte }}</span>
    @endif
    <label class="inline-flex items-center gap-2 text-sm font-medium text-gray-700 cursor-pointer">
        <input type="checkbox" wire:model.live="sans_client" class="rounded border-gray-300">
        Sans client
    </label>
</div>
