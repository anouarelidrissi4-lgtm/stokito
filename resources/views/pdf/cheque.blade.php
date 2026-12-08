{{-- Only the handwritten part of a cheque, to print on the bank's own cheque (2026-12-08). Millimetres. --}}
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Chèque</title>
<style>
    @page { margin: 0; }
    body { margin: 0; font-family: 'DejaVu Sans Mono', monospace; color: #000; }
    .f { position: absolute; white-space: pre; line-height: 1; }
    .edge { position: absolute; border: 0.3mm dashed #888; }
    .note { position: absolute; font-family: DejaVu Sans, sans-serif; font-size: 6.5pt; color: #666; }
</style>
</head>
<body>
@if ($essai)
    <div class="edge" style="left:{{ $ox }}mm; top:{{ $oy }}mm; width:{{ $largeur - 0.6 }}mm; height:{{ $hauteur - 0.6 }}mm;"></div>
    <div class="note" style="left:{{ $ox + 3 }}mm; top:{{ $oy + $hauteur - 6 }}mm;">ESSAI sur papier blanc : posez-le sur un chèque, devant une fenêtre, et vérifiez que chaque texte tombe à sa place.</div>
@endif
@foreach ($texts as $t)
    <div class="f" style="left:{{ round($ox + $t['x'], 2) }}mm; top:{{ round($oy + $t['y'], 2) }}mm; font-size:{{ $t['pt'] }}pt;">{{ $t['text'] }}</div>
@endforeach
</body>
</html>
