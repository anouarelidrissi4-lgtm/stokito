{{-- Traite on the bank's own LCN paper, 200 x 105 mm (Bank Al-Maghrib lettre circulaire 41/DOMC/07). Positions follow the official model's zones;
     $dx / $dy (mm) shift everything to match a given bank's paper; $modele draws the zones to test on plain paper (2026-12-16) --}}
@php
    $fmt = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->format('d/m/Y') : '';
    $money = fn ($v) => \App\Support\Fmt::money($v);
    $dx = (float) ($dx ?? 0);
    $dy = (float) ($dy ?? 0);
    // zone => [left, top, width, height] in mm from the top-left corner of the paper (official model, annex of the circular)
    $zones = [
        '1 N°' => [6, 6, 52, 16], '3 Tireur' => [4, 31, 75, 19], '4 Bénéficiaire' => [81, 31, 113, 9], '5 Lieu et date de création' => [81, 42, 62, 7],
        '6 Échéance' => [150, 42, 44, 7], '9 La cause' => [81, 51, 62, 7], '7 Montant en chiffres' => [150, 51, 44, 7], '12 Le tiré' => [81, 61, 62, 18],
        '8 Montant en lettres' => [150, 61, 44, 18], '10 Acceptation' => [4, 52, 75, 17], '11 Aval' => [4, 71, 75, 10], '13 Compte n°' => [81, 80, 62, 9],
        '14 Cachet et signature du tireur' => [150, 80, 44, 9], '16 Ligne magnétique (16 mm)' => [0, 89, 200, 16],
    ];
    $tireurAdresse = trim(implode(' ', array_filter([$societe->address, $societe->city])));
@endphp
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>LCN {{ $numero }}</title>
<style>
    @page { margin: 0; size: 200mm 105mm; }
    html, body { margin: 0; padding: 0; }
    body { font-family: DejaVu Sans, sans-serif; color: #000; width: 200mm; height: 105mm; position: relative; }
    .t { position: absolute; white-space: nowrap; font-size: 8.5pt; line-height: 1.1; }
    .s { font-size: 6.5pt; }
    .z { position: absolute; border: 0.2mm solid #7aa07a; }
    .zl { position: absolute; font-size: 4.5pt; color: #7a8f7a; }
    .band { position: absolute; background: #eef3ee; }
</style>
</head>
<body>
@if (! empty($modele))
    <div class="band" style="left:0; top:89mm; width:200mm; height:16mm;"></div>
    @foreach ($zones as $name => [$l, $tp, $w, $h])
        <div class="z" style="left:{{ $l }}mm; top:{{ $tp }}mm; width:{{ $w }}mm; height:{{ $h }}mm;"></div>
        <div class="zl" style="left:{{ $l + 0.8 }}mm; top:{{ $tp + $h - 2.4 }}mm;">{{ $name }}</div>
    @endforeach
@endif

{{-- zone 3: tireur --}}
<div class="t s" style="left:{{ 30 + $dx }}mm; top:{{ 34.5 + $dy }}mm; font-weight:bold;">{{ \Illuminate\Support\Str::limit($societe->name, 38, '') }}</div>
<div class="t s" style="left:{{ 30 + $dx }}mm; top:{{ 40 + $dy }}mm;">{{ \Illuminate\Support\Str::limit($tireurAdresse, 44, '') }}</div>
{{-- zone 4: bénéficiaire --}}
<div class="t" style="left:{{ 105 + $dx }}mm; top:{{ 33 + $dy }}mm; font-weight:bold;">{{ \Illuminate\Support\Str::limit($beneficiaire, 40, '') }}</div>
{{-- zone 5: lieu et date de création --}}
<div class="t" style="left:{{ 83 + $dx }}mm; top:{{ 43 + $dy }}mm;">{{ $lieu }}{{ $lieu ? ', le ' : '' }}{{ $fmt($date) }}</div>
{{-- zone 6: échéance --}}
<div class="t" style="left:{{ 153 + $dx }}mm; top:{{ 43 + $dy }}mm; font-weight:bold;">{{ $fmt($echeance) }}</div>
{{-- zone 9: la cause --}}
<div class="t" style="left:{{ 83 + $dx }}mm; top:{{ 52 + $dy }}mm;">{{ \Illuminate\Support\Str::limit($motif, 34, '') }}</div>
{{-- zone 7: montant en chiffres --}}
<div class="t" style="left:{{ 157 + $dx }}mm; top:{{ 52 + $dy }}mm; font-weight:bold; font-size:10pt;">{{ $money($montant) }}</div>
{{-- zone 12: le tiré --}}
<div class="t" style="left:{{ 105 + $dx }}mm; top:{{ 63 + $dy }}mm; font-weight:bold;">{{ \Illuminate\Support\Str::limit($tire, 34, '') }}</div>
<div class="t s" style="left:{{ 105 + $dx }}mm; top:{{ 68 + $dy }}mm;">{{ \Illuminate\Support\Str::limit($adresse, 40, '') }}</div>
@if ($ice)<div class="t s" style="left:{{ 105 + $dx }}mm; top:{{ 72 + $dy }}mm;">ICE : {{ $ice }}</div>@endif
{{-- zone 8: montant en lettres, 3 or 4 short lines in the narrow box --}}
<div class="t s" style="left:{{ 152 + $dx }}mm; top:{{ 62.5 + $dy }}mm; width:41mm; white-space:normal; line-height:1.25; font-weight:bold;">{{ $enLettres }}</div>
</body>
</html>
