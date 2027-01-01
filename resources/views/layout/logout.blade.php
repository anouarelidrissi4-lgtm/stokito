{{-- last line of the sidebar (2026-12-26: moved here from the header, which was too full) --}}
@if (\App\Support\VerrouCaisse::bouton())
    <form method="POST" action="{{ route('caisse.verrou.poser') }}">
        @csrf
        <button type="submit" data-sp="changer-utilisateur" class="w-full {{ $linkClass(false) }}">
            <x-sp-icon name="user" class="w-[18px] h-[18px]" /> {{ __('Changer d’utilisateur') }}
        </button>
    </form>
@endif
<form method="POST" action="{{ route('logout') }}">
    @csrf
    <button type="submit" class="w-full {{ $linkClass(false) }}">
        <x-sp-icon name="logout" class="w-[18px] h-[18px]" /> {{ __('Deconnexion') }}
    </button>
</form>
