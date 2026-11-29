{{--
    Search box owned by Alpine, not by Livewire (2026-11-29). With wire:model.live, a slow connection made the server answer re-write the box with an
    older value while the user kept typing (the cursor jumped, letters disappeared). Here the box is wire:ignore'd: the text stays whatever the user
    typed, the value is sent to the Livewire property after a pause, and the server value is only copied back (reset button...) when the box is not focused.
--}}
@props(['model' => 'search', 'delay' => 300])
<input wire:ignore x-data="{ q: $wire.{{ $model }} ?? '', t: null }" x-model="q"
       x-init="$watch('q', v => { clearTimeout(t); t = setTimeout(() => $wire.$set('{{ $model }}', v), {{ (int) $delay }}) });
               $wire.$watch('{{ $model }}', v => { if ((v ?? '') !== q && document.activeElement !== $el) q = v ?? '' })"
       {{ $attributes->merge(['type' => 'search', 'autocomplete' => 'off']) }}>
