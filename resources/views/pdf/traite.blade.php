{{-- Traite (lettre de change) to print, A4 landscape (2026-12-16) --}}
@php
    $pc = $societe->pdfColors();
    $fmt = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->format('d/m/Y') : '';
    $money = fn ($v) => \App\Support\Fmt::money($v);
    $cur = $societe->currency;
@endphp
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Traite {{ $numero }}</title>
<style>
    @page { margin: 28px 34px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #111; }
    table { border-collapse: collapse; width: 100%; }
    .tr { border: 2px solid #111; }
    .tr td { padding: 8px 10px; vertical-align: top; }
    .bd { border: 1px solid #111; }
    .lab { font-size: 8.5px; text-transform: uppercase; color: #555; letter-spacing: .4px; }
    .big { font-size: 20px; font-weight: bold; letter-spacing: 1px; }
    .box { border: 1.5px solid #111; padding: 6px 10px; text-align: center; }
    .box b { font-size: 15px; }
    .words { border: 1px solid #111; background: {{ $pc['tint'] }}; padding: 9px 12px; font-size: 12px; font-weight: bold; }
    .sig { height: 90px; border: 1px dashed #777; padding: 6px 8px; font-size: 9px; color: #555; text-align: center; }
    .head { background: {{ $pc['accent'] }}; color: {{ $pc['on'] }}; }
    .small { font-size: 9px; color: #555; margin-top: 8px; }
</style>
</head>
<body>
<table class="tr">
    <tr class="head">
        <td style="width:40%;"><span class="big">LETTRE DE CHANGE</span><br><span style="font-size:10px;">Traite</span></td>
        <td style="width:20%; text-align:center;"><span class="lab" style="color:inherit;">N°</span><br><b style="font-size:15px;">{{ $numero ?: '—' }}</b></td>
        <td style="width:20%;"><div class="box" style="background:#fff; color:#111;"><span class="lab">Échéance</span><br><b>{{ $fmt($echeance) }}</b></div></td>
        <td style="width:20%;"><div class="box" style="background:#fff; color:#111;"><span class="lab">Bon pour</span><br><b>{{ $money($montant) }}</b><br><span style="font-size:9px;">{{ $cur }}</span></div></td>
    </tr>
    <tr>
        <td colspan="4">À {{ $lieu ?: '………………' }}, le <b>{{ $fmt($date) }}</b>
            <br><br>Contre cette lettre de change, payable à l’échéance du <b>{{ $fmt($echeance) }}</b>, veuillez payer à l’ordre de <b>{{ $societe->name }}</b> la somme de :</td>
    </tr>
    <tr>
        <td colspan="4"><div class="words">{{ $enLettres }}</div></td>
    </tr>
    <tr>
        <td colspan="2" style="width:50%;">
            <span class="lab">Tireur</span><br>
            <b>{{ $societe->name }}</b><br>
            @if ($societe->address){{ $societe->address }}<br>@endif
            @if ($societe->city){{ $societe->city }}<br>@endif
            @if ($societe->ice)ICE : {{ $societe->ice }}<br>@endif
            @if ($societe->rib)RIB : {{ $societe->rib }}@endif
        </td>
        <td colspan="2" style="width:50%;">
            <span class="lab">Tiré</span><br>
            <b>{{ $tire }}</b><br>
            @if ($adresse){{ $adresse }}<br>@endif
            @if ($ice)ICE : {{ $ice }}<br>@endif
            @if ($banque)Domiciliation : {{ $banque }}@endif
        </td>
    </tr>
    @if ($motif)
        <tr><td colspan="4"><span class="lab">Valeur en</span> {{ $motif }}</td></tr>
    @endif
    <tr>
        <td colspan="2"><div class="sig">Signature et cachet du tireur</div></td>
        <td style="width:25%;"><div class="sig">Acceptation du tiré<br>(signature et cachet)</div></td>
        <td style="width:25%;"><div class="sig">Aval</div></td>
    </tr>
</table>
<p class="small">Traite établie avec Stokito le {{ now()->format('d/m/Y') }}.</p>
</body>
</html>
