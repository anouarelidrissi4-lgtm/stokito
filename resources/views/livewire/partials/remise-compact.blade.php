{{-- document discount next to the tariff switch, companies in Morocco (2026-12-02) --}}
<div>
    <label class="block text-xs font-medium text-gray-700 mb-1">Remise</label>
    <div class="flex gap-1">
        <select wire:model.live="remise_type" aria-label="Type de remise" class="rounded-md border-gray-300 text-sm ps-2 pe-7">
            <option value="fixed">{{ \App\Models\Societe::current()->currency }}</option>
            <option value="percent">%</option>
        </select>
        <input wire:model.live="remise_value" type="number" step="0.01" min="0" inputmode="decimal" aria-label="Remise" class="w-20 rounded-md border-gray-300 text-sm text-right">
    </div>
    @error('remise_value') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
</div>
