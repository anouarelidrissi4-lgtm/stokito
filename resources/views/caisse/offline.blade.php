<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#111111">
    <link rel="manifest" href="/site.webmanifest">
    <link rel="icon" href="/images/brand/icon-192.png">
    <title>Caisse hors ligne · Stokito</title>
    {{-- Caisse hors ligne (2026-12-16): self-contained page (no Livewire, no Vite) so the service worker can keep it. --}}
    <style>
        *{box-sizing:border-box} html,body{margin:0}
        body{font:15px/1.4 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:#f6f3ea;color:#111}
        button,input{font:inherit} button{cursor:pointer}
        .top{background:#111;color:#fff;padding:10px 14px;display:flex;flex-wrap:wrap;gap:8px 14px;align-items:center}
        .top h1{margin:0;font-size:18px;font-weight:800}
        .top .co{color:#ffcc00;font-weight:600}
        .top .sp{flex:1}
        .pill{display:inline-flex;align-items:center;gap:6px;padding:3px 10px;border-radius:99px;font-size:13px;font-weight:700}
        .pill:before{content:"";width:8px;height:8px;border-radius:50%;background:currentColor}
        .on{background:#dff3e6;color:#13703a}.off{background:#fde2e1;color:#b42318}
        .top a{color:#fff;font-size:14px}
        .bar{display:none;align-items:center;gap:10px;flex-wrap:wrap;padding:9px 14px;background:#fff4c2;border-bottom:1px solid #ecd98a;font-size:14px}
        .bar.show{display:flex}
        .bar.err{background:#fde2e1;border-color:#f3b7b2}
        .btn{border:2px solid #111;background:#ffcc00;color:#111;font-weight:800;padding:9px 16px;border-radius:10px}
        .btn.dark{background:#111;color:#fff}.btn.light{background:#fff}
        .btn:disabled{opacity:.45;cursor:default}
        .wrap{display:grid;grid-template-columns:1fr 400px;gap:14px;padding:14px;max-width:1280px;margin:0 auto}
        @media(max-width:900px){.wrap{grid-template-columns:1fr;padding:10px}}
        .card{background:#fff;border:1px solid #e4e0d6;border-radius:14px;padding:12px}
        .search{width:100%;padding:12px 14px;font-size:16px;border:2px solid #111;border-radius:10px;background:#fff}
        .grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:8px;margin-top:10px}
        .prod{text-align:left;border:1px solid #e4e0d6;background:#fff;border-radius:10px;padding:10px;min-height:78px;display:flex;flex-direction:column;justify-content:space-between}
        .prod:hover{border-color:#111;background:#fffbe6}
        .prod b{font-size:14px;font-weight:600;overflow:hidden;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical}
        .prod span{font-weight:800;margin-top:6px}
        .prod small{color:#777;font-size:12px}
        .muted{color:#777;font-size:13px}
        .cart h2,.hist h2{margin:0 0 8px;font-size:17px}
        .line{display:grid;grid-template-columns:1fr auto;gap:4px 8px;padding:8px 0;border-bottom:1px solid #eee}
        .line .n{font-weight:600;font-size:14px}
        .line .q{display:flex;align-items:center;gap:6px}
        .line .q button{width:32px;height:32px;border:1px solid #ccc;background:#fff;border-radius:8px;font-weight:800}
        .line .q input{width:70px;padding:5px;border:1px solid #ccc;border-radius:8px;text-align:center}
        .line .t{text-align:right;font-weight:800}
        .line .x{border:0;background:none;color:#b42318;font-size:13px;padding:0;text-align:right}
        .tot{display:flex;justify-content:space-between;align-items:baseline;margin:12px 0;font-size:24px;font-weight:900}
        .modes{display:grid;grid-template-columns:1fr 1fr;gap:8px}
        .modes button{padding:10px;border:2px solid #ddd;background:#fff;border-radius:10px;font-weight:700}
        .modes button.sel{border-color:#111;background:#fffbe6}
        .cash{margin-top:10px}
        .cash input{width:100%;padding:10px;font-size:18px;border:2px solid #111;border-radius:10px}
        .quick{display:flex;flex-wrap:wrap;gap:6px;margin-top:6px}
        .quick button{border:1px solid #ccc;background:#fff;border-radius:8px;padding:5px 10px;font-weight:600}
        .rendu{margin-top:8px;font-size:18px;font-weight:800}
        .error{color:#b42318;font-weight:600;margin-top:8px;font-size:14px}
        .go{width:100%;margin-top:12px;padding:14px;font-size:18px}
        .done{background:#dff3e6;border:1px solid #b9e2c7;border-radius:14px;padding:14px;margin-bottom:12px}
        .done h3{margin:0 0 4px;font-size:18px}
        .done .acts{display:flex;gap:8px;flex-wrap:wrap;margin-top:10px}
        .hist{margin:0 14px 30px;max-width:1252px}
        @media(min-width:1281px){.hist{margin:0 auto 30px}}
        table{width:100%;border-collapse:collapse;font-size:14px}
        th{background:#ffcc00;text-align:left;padding:7px 8px;font-size:13px}
        td{padding:7px 8px;border-bottom:1px solid #eee;vertical-align:top}
        .st-wait{color:#9a6700;font-weight:700}.st-ok{color:#13703a;font-weight:700}.st-err{color:#b42318;font-weight:700}
        .empty{padding:24px;text-align:center;color:#777}
    </style>
</head>
<body>
<script id="stk-cfg" type="application/json">@json($cfg)</script>
<div class="top">
    <h1>Caisse hors ligne</h1>
    <span class="co" id="co"></span>
    <span class="pill" id="net"></span>
    <span class="sp"></span>
    <a id="back" href="#">← Caisse normale</a>
</div>
<div class="bar" id="bar"></div>
<div class="wrap">
    <div class="card">
        <input id="q" class="search" type="search" placeholder="Chercher un produit ou scanner un code-barres" autocomplete="off" autofocus>
        <div id="grid" class="grid"></div>
        <p id="catinfo" class="muted"></p>
    </div>
    <div>
        <div id="done"></div>
        <div class="card cart">
            <h2>Ticket</h2>
            <div id="lines"></div>
            <div class="tot"><span>Total</span><span id="total">0</span></div>
            <div class="modes">
                <button type="button" data-mode="especes" class="sel">Espèces</button>
                <button type="button" data-mode="carte">Carte bancaire</button>
            </div>
            <div class="cash" id="cashbox">
                <input id="recu" type="number" inputmode="decimal" step="0.01" min="0" placeholder="Montant reçu (vide = montant exact)">
                <div class="quick" id="quick"></div>
                <div class="rendu" id="rendu"></div>
            </div>
            <div class="error" id="err"></div>
            <button type="button" class="btn go" id="go">Encaisser</button>
            <p class="muted">La vente est gardée sur cet appareil. Elle reçoit son numéro de ticket définitif dès que la connexion revient.</p>
        </div>
    </div>
</div>
<div class="card hist">
    <h2>Ventes hors ligne de cet appareil</h2>
    <div id="hist"></div>
</div>
<script src="/js/caisse-hors-ligne.js?v=1"></script>
</body>
</html>
