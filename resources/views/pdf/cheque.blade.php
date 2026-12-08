{{-- The handwritten part of a cheque, to print on the bank's own cheque (2026-12-08). Millimetres.
     The drawn model ($decor) is only for « Aperçu PDF »: a real cheque already has its own lines. --}}
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Chèque</title>
<style>
    @page { margin: 0; }
    body { margin: 0; font-family: 'DejaVu Sans Mono', monospace; color: #000; }
    .f { position: absolute; white-space: pre; line-height: 1; }
    .d { position: absolute; white-space: nowrap; line-height: 1; font-family: DejaVu Sans, sans-serif; }
    .b { position: absolute; }
    .edge { position: absolute; border: 0.3mm dashed #888; }
    .note { position: absolute; font-family: DejaVu Sans, sans-serif; font-size: 6.5pt; color: #666; }
</style>
</head>
<body>
@foreach ($decor ?? [] as $e)
    @if ($e['type'] === 'bloc')
        <div class="b" style="left:{{ $e['x'] }}mm; top:{{ $e['y'] }}mm; width:{{ $e['w'] }}mm; height:{{ $e['h'] }}mm; background:{{ $e['fond'] }}; border:{{ str_replace('1px', '0.25mm', $e['bord']) }};"></div>
    @else
        <div class="d" style="left:{{ $e['x'] }}mm; top:{{ $e['y'] }}mm; font-size:{{ round($e['taille'] * 72 / 25.4, 2) }}pt; color:{{ $e['couleur'] }}; font-weight:{{ $e['gras'] ? 'bold' : 'normal' }}; @if (! empty($e['angle'])) transform: rotate({{ $e['angle'] }}deg); @endif">{{ $e['texte'] }}</div>
    @endif
@endforeach
@if ($essai)
    <div class="edge" style="left:{{ $ox }}mm; top:{{ $oy }}mm; width:{{ $largeur - 0.6 }}mm; height:{{ $hauteur - 0.6 }}mm;"></div>
    <div class="note" style="left:{{ $ox + 3 }}mm; top:{{ $oy + $hauteur - 6 }}mm;">ESSAI sur papier blanc : posez-le sur un chèque, devant une fenêtre, et vérifiez que chaque texte tombe à sa place.</div>
@endif
@foreach ($texts as $t)
    <div class="f" style="left:{{ round($ox + $t['x'], 2) }}mm; top:{{ round($oy + $t['y'], 2) }}mm; font-size:{{ $t['pt'] }}pt;">{{ $t['text'] }}</div>
@endforeach
</body>
</html>
