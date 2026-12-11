@props(['model' => 'ice'])
{{-- ICE format check (Maroc), 2026-12-11. Format only: 15 digits. The check key is not verified (no public algorithm confirmed). --}}
<div x-data="{ v: $wire.entangle('{{ $model }}') }" x-show="String(v ?? '').trim() !== ''" x-cloak class="mt-1 text-xs">
    <template x-if="String(v ?? '').replace(/[\s.\-]/g, '') .length > 0">
        <div>
            <p x-show="/^\d{15}$/.test(String(v).replace(/[\s.\-]/g, ''))" class="text-green-700">✓ Format ICE valide (15 chiffres)</p>
            <p x-show="!/^\d{15}$/.test(String(v).replace(/[\s.\-]/g, ''))" class="text-amber-700"
               x-text="/\D/.test(String(v).replace(/[\s.\-]/g, '')) ? 'L’ICE ne contient que des chiffres.' : 'L’ICE a 15 chiffres (' + String(v).replace(/[\s.\-]/g, '').length + ' saisis).'"></p>
        </div>
    </template>
</div>
