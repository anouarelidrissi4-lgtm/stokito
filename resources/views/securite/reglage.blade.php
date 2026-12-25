@extends('securite._page')
@section('contenu')
    <h1>Deuxième code à la connexion</h1>
    @if ($actif)
        <p class="ok">Activé.</p>
        @if ($codes)
            <p><strong>Codes de secours</strong> : notez-les sur papier maintenant, ils ne seront plus affichés. Chacun sert une seule fois.</p>
            <span class="key">@foreach ($codes as $c){{ $c }}<br>@endforeach</span>
        @else
            <p>Codes de secours restants : {{ $left }}.</p>
        @endif
        <form method="post" action="{{ route('securite.2fa.couper') }}">
            @csrf
            <p>Pour désactiver, tapez un code :</p>
            <input type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="20" required>
            @error('code') <p class="err">{{ $message }}</p> @enderror
            <button type="submit" class="alt">Désactiver</button>
        </form>
    @else
        <ol>
            <li>Installez <strong>Google Authenticator</strong> sur votre téléphone.</li>
            <li>Sur le téléphone, ouvrez cette page et touchez « Ajouter à Authenticator ». Sinon, dans l’application : + puis « Saisir une clé de configuration », et recopiez la clé.</li>
            <li>Tapez ici les 6 chiffres affichés.</li>
        </ol>
        <span class="key">{{ trim(chunk_split($secret, 4, ' ')) }}</span>
        <a class="btn alt" href="{{ $url }}">Ajouter à Authenticator</a>
        <form method="post" action="{{ route('securite.2fa.activer') }}" style="margin-top:16px">
            @csrf
            <input type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="20" required>
            @error('code') <p class="err">{{ $message }}</p> @enderror
            <button type="submit">Activer</button>
        </form>
    @endif
    <a class="btn lien" href="{{ route('profile') }}">Retour</a>
@endsection
