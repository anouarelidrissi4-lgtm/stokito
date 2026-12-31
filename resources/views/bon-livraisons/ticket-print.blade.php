@php
    $money = fn ($v) => \App\Support\Fmt::money($v);
    $cur = $s->currency ?: 'EUR';
    $sit = $bl->situationPaiement();
    $prices = (bool) $bl->show_prices;
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $bl->numero }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #e6e3dc; font: 12px/1.35 'DejaVu Sans Mono', 'Courier New', monospace; color: #000; }
        .tk { width: 80mm; margin: 12px auto; background: #fff; padding: 4mm 4mm 6mm; }
        .c { text-align: center; } .r { text-align: right; } .b { font-weight: bold; }
        .big { font-size: 16px; } .sep { border-top: 1px dashed #000; margin: 6px 0; }
        table { width: 100%; border-collapse: collapse; } td { vertical-align: top; padding: 1px 0; }
        .bar { text-align: center; margin: 10px auto 0; display: flex; gap: 8px; justify-content: center; }
        .bar button { font: bold 14px sans-serif; padding: 8px 14px; border: 2px solid #111; background: #ffcc00; cursor: pointer; }
        @media print { body { background: #fff; } .tk { margin: 0; width: auto; padding: 0 1mm; } .bar { display: none; } @page { size: 80mm auto; margin: 2mm; } }
    </style>
</head>
<body>
<div class="tk">
    <div class="c b big">{{ $s->name }}</div>
    @if ($s->address)<div class="c">{{ $s->address }}@if ($s->city && ! str_contains(mb_strtolower($s->address), mb_strtolower($s->city))), {{ $s->city }}@endif</div>@endif
    @if ($s->phone)<div class="c">Tél. {{ $s->phone }}</div>@endif
    <div class="sep"></div>
    <div class="c b">BON DE LIVRAISON</div>
    <table>
        <tr><td>{{ $bl->numero }}</td><td class="r">{{ $bl->date->format('d/m/Y') }}</td></tr>
        @if ($bl->client)<tr><td colspan="2">Client : {{ \App\Support\SalesLists::clientLabel($bl->client) }}</td></tr>@endif
    </table>
    <div class="sep"></div>
    <table>
        @foreach ($bl->items as $i)
            <tr><td colspan="2">{{ $i->product->name ?? '-' }}@if ($d = \App\Support\Units::detail($i)) · {{ $d }}@endif</td></tr>
            @if ($prices)
                <tr><td>&nbsp;&nbsp;{{ \App\Support\Fmt::qty($i->quantity) }} x {{ $money($i->unit_price) }}@if ($i->remiseLabel()) ({{ $i->remiseLabel() }})@endif</td><td class="r">{{ $money($i->net()) }}</td></tr>
            @else
                <tr><td colspan="2">&nbsp;&nbsp;Quantité : {{ \App\Support\Fmt::qty($i->quantity) }} {{ \App\Support\Units::short($i->product->unit ?? '') }}</td></tr>
            @endif
        @endforeach
    </table>
    @if ($prices)
        <div class="sep"></div>
        <table>
            @if (! $bl->sans_tva)<tr><td colspan="2">Prix unitaires HT</td></tr>@endif
            @if ($bl->montantRemiseGlobale() > 0)<tr><td>Remise</td><td class="r">- {{ $money($bl->montantRemiseGlobale()) }}</td></tr>@endif
            <tr class="b big"><td>TOTAL{{ $bl->sans_tva ? '' : ' TTC' }}</td><td class="r">{{ $money($bl->total) }} {{ $cur }}</td></tr>
            @if (isset($sit['retour']))<tr><td>Retours</td><td class="r">- {{ $money($sit['retour']) }}</td></tr>@endif
            @if ($sit['paye'] > 0.009)<tr><td>Déjà réglé</td><td class="r">{{ $money($sit['paye']) }}</td></tr>@endif
            <tr class="b"><td>Reste à payer</td><td class="r">{{ $money($sit['reste']) }}</td></tr>
        </table>
    @endif
    <div class="sep"></div>
    <div class="c" style="margin-top:18px">Reçu par le client (signature)</div>
    <div style="height:48px"></div>
    <div class="sep"></div>
    <div class="c">Merci</div>
</div>
@include('partials.ticket-bluetooth')
<div class="bar"><button type="button" onclick="window.print()">Imprimer</button><button type="button" onclick="window.close()" style="background:#fff">Fermer</button></div>
<script>window.addEventListener('load', function () { setTimeout(function () { if (! window.ticketBluetooth) window.print(); }, 250); });</script>
</body>
</html>
