{{-- small « TVA » button of a document: checked = with VAT, unchecked = without (2026-12-02) --}}
<label class="inline-flex items-center gap-2 h-8 px-3 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-800 cursor-pointer">
    <input wire:model.live="avecTva" type="checkbox" class="rounded border-gray-300">
    TVA
</label>
@unless ($avecTva)
    <span class="text-xs text-gray-500">Document sans TVA</span>
@endunless
