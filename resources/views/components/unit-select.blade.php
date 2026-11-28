{{-- Unit picker for the product forms (2026-11-28): a list (App\Support\Units) with « + Autre unité… » for a free text.
     <x-unit-select model="unit" :value="$unit" /> — model = the Livewire property. --}}
@props(['model', 'value' => null])
@php $opts = \App\Support\Units::options($value); @endphp
<div x-data="{ autre: false }">
    <select x-show="!autre" wire:model="{{ $model }}"
        x-on:change="if ($event.target.value === '__autre') { autre = true; $wire.set('{{ $model }}', '', false); $nextTick(() => $refs.autre.focus()) }"
        class="w-full rounded-md border-gray-300 text-sm">
        @foreach ($opts as $u)
            <option value="{{ $u }}">{{ $u }}</option>
        @endforeach
        <option value="__autre">+ Autre unité…</option>
    </select>
    <div x-show="autre" x-cloak class="flex gap-2">
        <input x-ref="autre" wire:model="{{ $model }}" type="text" maxlength="50" placeholder="Ex. : botte, bobine…" class="w-full rounded-md border-gray-300 text-sm">
        <button type="button" x-on:click="autre = false; $wire.set('{{ $model }}', @js($opts[0] ?? 'pièce'), false)" title="Revenir à la liste"
            class="shrink-0 rounded-md border border-gray-300 bg-white px-3 text-sm font-semibold text-gray-700 hover:border-zinc-900">✕</button>
    </div>
</div>
