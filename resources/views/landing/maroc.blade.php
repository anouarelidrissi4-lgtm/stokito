{{-- Ad landing page for Morocco (2026-11-30, Meta campaigns). Standalone and light on purpose: no app.css, no menu.
     noindex: it must not compete with the SEO pages. ?utm_content=stock switches the headline and video to match the ad.
     Prices and limits come from App\Support\Plans. --}}
@php
    use App\Support\Plans;
    $stock = request('utm_content') === 'stock';
    $video = $stock ? 'stock' : 'facturation';
    $free = Plans::FREE_INVOICES_PER_MONTH;
    $trial = Plans::TRIAL_MONTHS;
    $price = fn (string $plan, string $period) => Plans::price($plan, $period, 'MAD');
    $wa = 'https://wa.me/212676035777?text='.rawurlencode('Bonjour, j’ai vu la publicité Stokito. J’ai une question : ');
    $waIcon = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21l1.7-4.9A8.5 8.5 0 1 1 8 19.4z"/><path fill="currentColor" stroke="none" d="M9.2 7.6c-.8.4-1 1.4-.7 2.4.9 2.9 3 5 5.9 5.9 1 .3 2-.1 2.3-.9l.1-.8-2.2-1.1-.9 1c-1.5-.6-2.7-1.8-3.3-3.3l1-.9-1.1-2.4z"/></svg>';
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Stokito Maroc : stock, devis, BL et factures en dirhams</title>
    <meta name="description" content="Stock, devis, bons de livraison et factures en dirhams, sur téléphone et ordinateur. Essayez la démo sans inscription.">
    <meta name="robots" content="noindex, follow">
    <x-favicons />
    <meta property="og:title" content="Stokito Maroc : stock, devis, BL et factures en dirhams">
    <meta property="og:description" content="Essayez la démo sans inscription.">
    <meta property="og:image" content="{{ asset('images/video/stokito-'.$video.'-maroc.jpg') }}">
    @include('partials.analytics')
    <style>
        *{box-sizing:border-box;margin:0;padding:0}
        body{font-family:Inter,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:#fafafa;color:#18181b;line-height:1.5;font-size:16px}
        a{color:inherit}
        .w{max-width:1040px;margin:0 auto;padding:0 16px}
        .dark{background:#18181b;color:#fff}
        header{display:flex;align-items:center;justify-content:space-between;height:56px}
        .logo{display:flex;align-items:center;gap:10px;font-weight:600;text-decoration:none}
        .logo i{display:grid;place-items:center;width:32px;height:32px;border-radius:8px;background:#ffcc00;color:#18181b}
        .login{font-size:14px;color:#d4d4d8}
        .hero{padding:14px 0 28px}
        h1{font-size:30px;line-height:1.15;font-weight:800;letter-spacing:-.02em}
        h1 em{font-style:normal;color:#ffcc00}
        .sub{margin-top:10px;color:#d4d4d8}
        .cta{display:flex;flex-direction:column;gap:10px;margin-top:18px;max-width:420px}
        .btn{display:flex;align-items:center;justify-content:center;min-height:50px;padding:8px 16px;border-radius:12px;font-weight:700;text-decoration:none;text-align:center}
        .y{background:#ffcc00;color:#18181b}
        .o{border:1.5px solid #52525b;color:#fff}
        .small{margin-top:12px;font-size:13px;color:#a1a1aa;max-width:420px}
        .small a{color:#ffcc00;font-weight:600}
        section{padding:34px 0}
        h2{font-size:23px;line-height:1.25;font-weight:800;margin-bottom:16px}
        video{display:block;width:100%;max-width:340px;margin:0 auto;aspect-ratio:9/16;border-radius:16px;background:#000}
        .icons{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;max-width:360px;margin:20px auto 0}
        .icons a{display:flex;flex-direction:column;align-items:center;gap:8px;text-align:center;text-decoration:none;font-size:13px;font-weight:600;line-height:1.3}
        .ic{display:grid;place-items:center;width:56px;height:56px;border-radius:50%;background:#18181b;color:#fff}
        .ic.y{background:#ffcc00;color:#18181b}
        .ic svg{width:26px;height:26px}
        /* WhatsApp in its green (2026-11-30) */
        .ic.wa{background:#25d366;color:#fff}
        .btn.wa{background:#25d366;color:#06240f;gap:8px}
        .btn.wa svg{width:22px;height:22px;flex:none}
        .bulle{position:fixed;right:16px;bottom:16px;z-index:55;display:grid;place-items:center;width:58px;height:58px;border-radius:50%;background:#25d366;color:#fff;box-shadow:0 8px 22px rgba(0,0,0,.3);opacity:0;visibility:hidden;transform:scale(.6);transition:opacity .2s ease,transform .2s ease,visibility .2s}
        .bulle.on{opacity:1;visibility:visible;transform:none}
        .bulle:active{transform:scale(.92)}
        .bulle svg{width:32px;height:32px}
        /* button effects: press on touch, lift on mouse, shine and pulse on the demo (yellow) buttons */
        .btn,.ic{transition:transform .15s ease,box-shadow .2s ease,border-color .2s ease,background-color .2s ease}
        .btn:active,.icons a:active .ic{transform:scale(.95)}
        .btn.y{position:relative;overflow:hidden}
        .btn.y::after{content:"";position:absolute;top:0;bottom:0;left:-60%;width:40%;background:linear-gradient(100deg,transparent,rgba(255,255,255,.4),transparent);transform:skewX(-20deg);animation:shine 3.2s ease-in-out infinite;pointer-events:none}
        @keyframes shine{0%,55%{left:-60%}100%{left:130%}}
        .ic.y{animation:pulse 2s ease-out infinite}
        @keyframes pulse{0%{box-shadow:0 0 0 0 rgba(255,204,0,.65)}70%,100%{box-shadow:0 0 0 14px rgba(255,204,0,0)}}
        @media (hover:hover){
            .btn:hover{transform:translateY(-2px);box-shadow:0 10px 22px rgba(0,0,0,.35)}
            .btn.y:hover{box-shadow:0 10px 24px rgba(255,204,0,.4)}
            .btn.wa:hover{box-shadow:0 10px 24px rgba(37,211,102,.4)}
            .btn.o:hover{border-color:#ffcc00;background:rgba(255,204,0,.08)}
            .icons a:hover .ic{transform:translateY(-4px) scale(1.08);box-shadow:0 10px 20px rgba(0,0,0,.22)}
            .btn:active,.icons a:active .ic{transform:scale(.95)}
        }
        @media (prefers-reduced-motion:reduce){
            .btn,.ic{transition:none}
            .btn.y::after{display:none}
            .ic.y{animation:none}
        }
        .card{background:#fff;border:1px solid #e4e4e7;border-radius:16px;padding:18px}
        .grid{display:grid;gap:12px}
        .card h3{font-size:17px;margin-bottom:4px}
        .card p,.card li{color:#52525b;font-size:15px}
        .card ul{margin:10px 0 0 18px}
        .inv{max-width:460px;margin:0 auto;padding:0;overflow:hidden}
        .inv .top{display:flex;justify-content:space-between;gap:10px;padding:16px 16px 10px;font-size:13px}
        .inv table{width:100%;border-collapse:collapse;font-size:13px}
        .inv th{background:#ffcc00;text-align:left;padding:8px 6px}
        .inv td{padding:8px 6px;border-bottom:1px solid #f4f4f5}
        .inv th:first-child,.inv td:first-child{padding-left:16px}
        .inv th:last-child,.inv td:last-child{padding-right:16px}
        .n{text-align:right!important;white-space:nowrap}
        .tot{margin-left:auto;width:230px;padding:10px 16px;font-size:14px}
        .tot div{display:flex;justify-content:space-between;padding:2px 0}
        .tot .ttc{border-top:2px solid #18181b;font-weight:800;margin-top:4px;padding-top:6px}
        .words{padding:0 16px 16px;font-size:12px;color:#71717a}
        .note{margin-top:8px;text-align:center;font-size:12px;color:#71717a}
        .card p.price{font-size:24px;font-weight:800;color:#18181b;margin:6px 0 0}
        .card p.price span{font-size:14px;font-weight:500;color:#71717a}
        .hl{border:2px solid #ffcc00}
        details{background:#fff;border:1px solid #e4e4e7;border-radius:12px;padding:14px 16px;margin-bottom:8px}
        summary{font-weight:600;cursor:pointer}
        details p{margin-top:8px;color:#52525b;font-size:15px}
        footer{padding:26px 0 130px;font-size:13px;color:#a1a1aa}
        footer a,footer button{margin-right:14px;color:#d4d4d8;background:none;border:0;font:inherit;text-decoration:underline;cursor:pointer;display:inline-block;padding:4px 0}
        @media (min-width:760px){
            h1{font-size:44px}
            .hero{padding:40px 0 56px}
            .cta{flex-direction:row;max-width:none}
            .g3{grid-template-columns:repeat(3,1fr)}
            .g2{grid-template-columns:repeat(2,1fr)}
        }
    </style>
</head>
<body>
    <div class="dark">
        <div class="w">
            <header>
                <a class="logo" href="{{ url('/') }}"><i><x-sp-icon name="cube" style="width:20px;height:20px" /></i>Stokito</a>
                <a class="login" href="{{ route('login') }}">Se connecter</a>
            </header>
            <div class="hero">
                @if ($stock)
                    <h1>Votre stock à jour <em>à chaque vente</em></h1>
                    <p class="sub">Stock, devis, BL et factures en dirhams, pour les commerçants et PME au Maroc. Sur téléphone et ordinateur.</p>
                @else
                    <h1>Devis, BL et factures <em>en dirhams</em></h1>
                    <p class="sub">Avec votre stock mis à jour, pour les commerçants et PME au Maroc. Sur téléphone et ordinateur.</p>
                @endif
                <div class="cta">
                    <a class="btn y" href="{{ route('demo.maroc') }}" data-ev="demo" rel="nofollow">Essayer la démo, sans inscription</a>
                    <a class="btn wa" href="{{ $wa }}" data-ev="whatsapp">{!! $waIcon !!} Une question ? WhatsApp</a>
                    <a class="btn o" href="{{ route('register') }}" data-ev="register">Créer mon compte gratuit</a>
                </div>
                <p class="small">Gratuit jusqu’à {{ $free }} factures par mois, sans carte bancaire. {{ $trial }} mois Premium offerts à l’inscription.</p>
            </div>
        </div>
    </div>

    <section>
        <div class="w">
            <h2 style="text-align:center">Voyez-le en 30 secondes</h2>
            <video controls playsinline preload="none" poster="{{ asset('images/video/stokito-'.$video.'-maroc.jpg') }}">
                <source src="{{ asset('videos/stokito-'.$video.'-maroc.mp4') }}" type="video/mp4">
            </video>
        </div>
    </section>

    <section style="padding-top:0">
        <div class="w">
            <h2 style="text-align:center">Une facture comme au Maroc</h2>
            <div class="card inv">
                <div class="top">
                    <div><strong>VOTRE SOCIÉTÉ</strong><br>ICE · RC · IF · Patente</div>
                    <div class="n"><strong>FACTURE FAC-00013</strong><br>Client : Bâti Plus SARL</div>
                </div>
                <table>
                    <thead><tr><th>Désignation</th><th class="n">Qté</th><th class="n">Total HT</th></tr></thead>
                    <tbody>
                        <tr><td>Fer rond Ø10 (12 m)</td><td class="n">120</td><td class="n">8 196,00</td></tr>
                        <tr><td>Fer rond Ø12 (12 m)</td><td class="n">60</td><td class="n">5 898,00</td></tr>
                        <tr><td>Tube carré 40×40</td><td class="n">20</td><td class="n">2 750,00</td></tr>
                    </tbody>
                </table>
                <div class="tot">
                    <div><span>Total HT</span><span>16 844,00</span></div>
                    <div><span>TVA 20 %</span><span>3 368,80</span></div>
                    <div class="ttc"><span>Total TTC</span><span>20 212,80 DH</span></div>
                </div>
                <p class="words">Arrêtée la présente facture à la somme de : vingt mille deux cent douze dirhams et quatre-vingts centimes TTC.</p>
            </div>
            <p class="note">Exemple fictif.</p>
            <div class="icons">
                <a href="{{ route('demo.maroc') }}" data-ev="demo" rel="nofollow">
                    <span class="ic y"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg></span>
                    Essayer la démo
                </a>
                <a href="{{ $wa }}" data-ev="whatsapp">
                    <span class="ic wa">{!! $waIcon !!}</span>
                    WhatsApp
                </a>
                <a href="{{ route('register') }}" data-ev="register">
                    <span class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="8" r="4"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M18.5 8v6M15.5 11h6"/></svg></span>
                    Créer un compte
                </a>
            </div>
        </div>
    </section>

    <section style="padding-top:0">
        <div class="w">
            <h2>Ce que vous gérez</h2>
            <div class="grid g2">
                <div class="card"><h3>Stock</h3><p>Alerte de stock bas, codes-barres, inventaire, import de vos produits depuis Excel.</p></div>
                <div class="card"><h3>Du devis à la facture</h3><p>Devis, bon de livraison, facture : sans recopier. Envoi en PDF par WhatsApp ou e-mail.</p></div>
                <div class="card"><h3>Règlements</h3><p>Espèces, chèque, virement : vous voyez ce que chaque client vous doit encore.</p></div>
                <div class="card"><h3>Achats et fournisseurs</h3><p>Bons de commande, factures d’achat et soldes fournisseurs.</p></div>
            </div>
        </div>
    </section>

    <section style="padding-top:0">
        <div class="w">
            <h2>Les prix en dirhams</h2>
            <div class="grid g3">
                <div class="card">
                    <h3>Gratuit</h3><p class="price">0 DH</p>
                    <ul><li>Stock, devis, bons de livraison</li><li>{{ $free }} factures par mois</li><li>Sans scanner IA, Copilot ni module Personnel</li></ul>
                </div>
                <div class="card hl">
                    <h3>Pro</h3><p class="price">{{ $price('pro', 'annee') }} <span>/ 1 an</span></p><p>ou {{ $price('pro', 'trimestre') }} pour 3 mois</p>
                    <ul><li>Factures illimitées</li><li>{{ Plans::limits('pro')['scans'] }} factures fournisseurs scannées par mois</li><li>{{ Plans::limits('pro')['copilot'] }} messages au Copilot IA par mois</li></ul>
                </div>
                <div class="card">
                    <h3>Premium</h3><p class="price">{{ $price('premium', 'annee') }} <span>/ 1 an</span></p><p>ou {{ $price('premium', 'trimestre') }} pour 3 mois</p>
                    <ul><li>Tout illimité</li><li>Scanner IA et Copilot sans quota</li></ul>
                </div>
            </div>
            <p class="note">Paiement par virement : écrivez-nous sur WhatsApp pour activer votre plan.</p>
        </div>
    </section>

    <section style="padding-top:0">
        <div class="w">
            <h2>Questions fréquentes</h2>
            <details><summary>Faut-il installer quelque chose ?</summary><p>Non. Stokito s’ouvre dans le navigateur du téléphone ou de l’ordinateur, avec une connexion Internet. Vous pouvez aussi l’ajouter à l’écran d’accueil.</p></details>
            <details><summary>La démo demande-t-elle mes informations ?</summary><p>Non. Elle s’ouvre directement, avec une société et des données fictives. La démo est partagée entre visiteurs et réinitialisée chaque nuit : n’y saisissez pas d’informations personnelles.</p></details>
            <details><summary>Mes identifiants apparaissent-ils sur les factures ?</summary><p>Oui : ICE, RC, IF, patente, CNSS et RIB, avec votre logo.</p></details>
            <details><summary>Mon équipe peut-elle l’utiliser ?</summary><p>Oui, avec des comptes séparés et des droits pour chaque personne.</p></details>
        </div>
    </section>

    <div class="dark">
        <div class="w">
            <div class="hero" style="padding-top:30px">
                <h2>Essayez avant de vous inscrire</h2>
                <div class="cta">
                    <a class="btn y" href="{{ route('demo.maroc') }}" data-ev="demo" rel="nofollow">Essayer la démo</a>
                    <a class="btn wa" href="{{ $wa }}" data-ev="whatsapp">{!! $waIcon !!} WhatsApp</a>
                    <a class="btn o" href="{{ route('register') }}" data-ev="register">Créer mon compte gratuit</a>
                </div>
            </div>
            <footer>
                <a href="{{ route('legal.mentions') }}">Mentions légales</a>
                <a href="{{ route('legal.privacy') }}">Confidentialité</a>
                <a href="{{ route('legal.terms') }}">Conditions</a>
                <button type="button" onclick="window.stkConsent && stkConsent.open()">Gérer les cookies</button>
            </footer>
        </div>
    </div>

    {{-- floating WhatsApp bubble: appears once the visitor scrolls down, sits above the cookie banner while it is open --}}
    <a id="wa-bulle" class="bulle" href="{{ $wa }}" data-ev="whatsapp" aria-label="Écrire sur WhatsApp">{!! $waIcon !!}</a>

    <script>
        // Anonymous counter (2026-11-30): what visitors do on this page. No cookie, nothing stored on the device,
        // no IP kept; the id only links the events of one page view. Each event is sent once.
        var stkCount = (function () {
            var url = @json(route('maroc.event', [], false)), token = @json(csrf_token()),
                q = new URLSearchParams(location.search), id = Math.random().toString(36).slice(2, 10), done = {};
            function send(e) {
                if (done[e]) return;
                done[e] = 1;
                var f = new FormData();
                f.append('_token', token); f.append('e', e); f.append('id', id);
                f.append('c', q.get('utm_campaign') || ''); f.append('a', q.get('utm_content') || '');
                if (navigator.sendBeacon) navigator.sendBeacon(url, f);
                else fetch(url, { method: 'POST', body: f, keepalive: true });
            }
            send('vue');
            setTimeout(function () { if (!document.hidden) send('reste_10s'); }, 10000);
            var v = document.querySelector('video');
            v.addEventListener('play', function () { send('video_play'); });
            v.addEventListener('timeupdate', function () { if (v.duration && v.currentTime >= v.duration / 2) send('video_moitie'); });
            v.addEventListener('ended', function () { send('video_fin'); });
            window.addEventListener('scroll', function () {
                var seen = (window.scrollY + window.innerHeight) / document.documentElement.scrollHeight;
                if (seen >= 0.25) send('scroll_25');
                if (seen >= 0.5) send('scroll_50');
                if (seen >= 0.95) send('scroll_fin');
            }, { passive: true });
            return send;
        })();

        (function () {
            var b = document.getElementById('wa-bulle');
            function place() {
                var c = document.getElementById('stk-cookie');
                b.style.bottom = (c && !c.hidden ? c.offsetHeight + 18 : 16) + 'px';
                b.classList.toggle('on', window.scrollY > 300);
            }
            window.addEventListener('scroll', place, { passive: true });
            document.addEventListener('click', function () { setTimeout(place, 50); });
            window.addEventListener('load', place);
        })();

        // iOS only applies :active (the press effect) when a touch listener exists
        document.addEventListener('touchstart', function () {}, { passive: true });
        // Meta events: fbq only exists after « Accepter », so nothing is sent without consent.
        document.querySelectorAll('[data-ev]').forEach(function (a) {
            a.addEventListener('click', function () {
                var e = a.getAttribute('data-ev');
                stkCount(e === 'register' ? 'clic_inscription' : 'clic_' + e);
                if (!window.fbq) return;
                if (e === 'whatsapp') { fbq('track', 'Contact'); return; }
                fbq('trackCustom', e === 'demo' ? 'DemoClick' : 'RegisterClick');
            });
        });
    </script>
    @include('partials.cookie-banner', ['compact' => true])
</body>
</html>
