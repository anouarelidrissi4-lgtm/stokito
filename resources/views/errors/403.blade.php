{{-- A refused page must never trap someone: they can go back to their space or log out (2027-01-02). --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>403 - Stokito</title>
    <style>
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; background: #fff; color: #111; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
        main { width: 100%; max-width: 380px; padding: 24px; text-align: center; }
        .code { display: inline-block; background: #FFCC00; border-radius: 10px; padding: 6px 14px; font-weight: 700; }
        p { font-size: 18px; line-height: 1.5; margin: 20px 0 24px; }
        .btn { display: block; box-sizing: border-box; width: 100%; padding: 14px; margin-top: 12px; border-radius: 10px; border: 2px solid #111; font: inherit; font-weight: 600; text-decoration: none; cursor: pointer; }
        .plein { background: #111; color: #fff; }
        .vide { background: #fff; color: #111; }
    </style>
</head>
<body>
    <main>
        <span class="code">403</span>
        <p>{{ in_array($exception->getMessage(), ['', 'This action is unauthorized.'], true) ? __("Vous n'avez pas accès à cette page.") : __($exception->getMessage()) }}</p>
        @auth
            <a class="btn plein" href="{{ route('dashboard') }}" target="_top">{{ __('Mon espace') }}</a>
            <form method="POST" action="{{ route('logout') }}" target="_top">
                @csrf
                <button type="submit" class="btn vide">{{ __('Se déconnecter') }}</button>
            </form>
        @else
            <a class="btn plein" href="{{ url('/') }}" target="_top">Stokito</a>
        @endauth
    </main>
</body>
</html>
