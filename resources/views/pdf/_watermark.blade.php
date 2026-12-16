{{-- big faint logo at the bottom-left of every page, like the Longometal invoice (owner, 2026-12-16); needs a logo and a letterhead --}}
@php $wmUri = ($showHeader ?? true) ? $societe->watermarkDataUri() : null; @endphp
@if ($wmUri)
    <div class="wm"><img src="{{ $wmUri }}"></div>
@endif
