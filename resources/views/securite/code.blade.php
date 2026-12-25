@extends('securite._page')
@section('contenu')
    <h1>Code de sécurité</h1>
    <p>Ouvrez Google Authenticator et tapez les 6 chiffres de Stokito.</p>
    <form method="post" action="{{ route('securite.code.verifier') }}">
        @csrf
        <input type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="20" required autofocus>
        @error('code') <p class="err">{{ $message }}</p> @enderror
        <label><input type="checkbox" name="appareil" value="1"> Ne plus demander sur cet appareil pendant 30 jours</label>
        <button type="submit">Entrer</button>
    </form>
    <p style="margin-top:14px;font-size:14px;color:#71717a">Téléphone perdu ? Tapez un de vos codes de secours.</p>
    <form method="post" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="lien">Se déconnecter</button>
    </form>
@endsection
