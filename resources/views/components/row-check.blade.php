{{-- selects one row of a list (2026-12-05), see « rows » in resources/js/app.js --}}
@props(['id'])
<input type="checkbox" value="{{ $id }}" x-data x-model="$store.rows.ids" x-on:click.stop aria-label="Sélectionner" class="sp-pick me-3 h-4 w-4 shrink-0 rounded border-gray-300 text-zinc-900 focus:ring-zinc-900 align-middle print:hidden">
