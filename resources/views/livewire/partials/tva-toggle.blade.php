{{-- « TVA » box of a document, companies in Morocco (2026-12-02) --}}
@if (\App\Support\Plans::currency() === 'MAD')
    <label class="inline-flex items-center gap-2 text-sm font-semibold text-gray-800 cursor-pointer">
        <input wire:model.live="avecTva" type="checkbox" class="rounded border-gray-300">
        TVA
    </label>
    @unless ($avecTva)
        <span class="text-xs text-gray-500">Document sans TVA</span>
    @endunless
@endif
