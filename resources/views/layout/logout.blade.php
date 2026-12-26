{{-- last line of the sidebar (2026-12-26: moved here from the header, which was too full) --}}
<form method="POST" action="{{ route('logout') }}">
    @csrf
    <button type="submit" class="w-full {{ $linkClass(false) }}">
        <x-sp-icon name="logout" class="w-[18px] h-[18px]" /> {{ __('Deconnexion') }}
    </button>
</form>
