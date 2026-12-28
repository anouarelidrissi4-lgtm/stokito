{{-- Facture on the company's own letterhead (Yordis, 2026-12-27). Positions in points, taken from the company's model. --}}
<!DOCTYPE html>
<html>
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<style>
    @foreach ([['dm', 'dmsans-400', 'normal', 'normal'], ['dm', 'dmsans-700', 'bold', 'normal'], ['dm', 'dmsans-400i', 'normal', 'italic'], ['dm', 'dmsans-700i', 'bold', 'italic'], ['os', 'opensans-400', 'normal', 'normal'], ['os', 'opensans-700', 'bold', 'normal']] as [$fam, $file, $w, $st])
    @@font-face { font-family: '{{ $fam }}'; font-weight: {{ $w }}; font-style: {{ $st }}; src: url("{{ resource_path('fonts/pdf/'.$file.'.ttf') }}") format('truetype'); }
    @endforeach
    @@page { margin: 0; }
    body { margin: 0; color: #000; }
    div, img { position: absolute; margin: 0; padding: 0; }
    div { line-height: 1; white-space: nowrap; }
    .saut { position: static; page-break-before: always; height: 0; }
</style>
</head>
<body>
@php
    // text placed by its baseline, as measured on the model: dompdf wants the top of the line
    $asc = ['dm' => 1.143, 'os' => 1.197];
    $t = function (string $txt, float $x, float $base, float $taille, string $fam = 'dm', string $style = '', ?float $largeur = null, string $align = 'left', bool $html = false) use ($asc) {
        $css = sprintf('left:%.2fpt; top:%.2fpt; font-family:%s; font-size:%.2fpt;', $x, $base - $asc[$fam] * $taille, $fam, $taille).$style;
        if ($largeur !== null) { $css .= sprintf('width:%.2fpt; text-align:%s;', $largeur, $align); }

        return '<div style="'.$css.'">'.($html ? $txt : \App\Support\PdfText::html($txt)).'</div>';
    };
    $box = fn (float $x, float $y, float $w, float $h, string $c) => sprintf('<div style="left:%.2fpt; top:%.2fpt; width:%.2fpt; height:%.2fpt; background-color:%s; font-size:1pt;"></div>', $x, $y, $w, $h, $c);
    $gras = 'font-weight:bold;';
    $pleine = 0;
@endphp
@foreach ($docs as $doc)
    @foreach ($doc['pages'] as $page)
        @if ($pleine++) <div class="saut"></div> @endif
        @php
            $n = count($page['lignes']);
            $finLignes = 259.7 + 31.5 * $n;
            $fin = $finLignes + ($page['fin'] ? 31.5 * count($doc['totaux']) : 0);
        @endphp
        <img src="{{ $fond }}" style="left:0; top:0; width:595.2pt; height:841.8pt;">

        {!! $t('MOHAMMADIA : '.$doc['date'], 273, 64.1, 14, 'os', $gras, 300, 'right') !!}
        {!! $t('<span style="color:#383838;">'.e($doc['titre']).'</span> '.e($doc['numero']), 93.5, 112.8, 18.65, 'os', $gras, 400, 'right', true) !!}

        {!! $t('CLIENT', 40.6, 145.7, 14, 'os', $gras) !!}{!! $t(':', 93.1, 145.7, 14, 'os') !!}{!! $t($doc['client']['nom'], 111.4, 145.7, 14, 'os', $gras) !!}
        {!! $t('ADERSSE', 40.6, 170.1, 14, 'os', $gras) !!}{!! $t(':', 101, 170.1, 14, 'os') !!}{!! $t($doc['client']['adresse'], 122.9, 170.1, mb_strlen($doc['client']['adresse']) > 48 ? 10 : 14, 'os', $gras) !!}
        {!! $t('TEL', 40.6, 194.6, 14, 'os', $gras) !!}{!! $t(':', 68.1, 194.6, 14, 'os') !!}{!! $t($doc['client']['tel'], 108.2, 194.6, 14, 'os', $gras) !!}
        {!! $t('ICE :', 40.6, 215.8, 14, 'os', $gras) !!}{!! $t($doc['client']['ice'], 106, 215.8, 14, 'os', $gras) !!}

        {{-- the table: head, then the lines, then the grey totals --}}
        {!! $box(23.2, 229.7, 545.8, 30, '#6105b6') !!}
        @foreach ([['AR', 29.2], ['Description', 83.3], ['Quantité', 237.8], ['Prix unitaire', 338.3], ['Total', 456.4]] as [$lib, $x])
            {!! $t($lib, $x, 249.2, 13.35, 'dm', $gras.'color:#fff;') !!}
        @endforeach
        @if ($page['fin']){!! $box(23.2, $finLignes, 427.6, 31.5 * count($doc['totaux']), '#d9d9d9') !!}@endif

        @foreach ($page['lignes'] as $i => $l)
            @php $b = 280 + 31.5 * $i; @endphp
            @if ($l)
                {!! $t((string) ($loop->parent->index ? $loop->parent->index * 14 + $i + 1 : $i + 1), 29.2, $b, 14) !!}
                @php $long = mb_strlen($l['desc']); $plain = ! \App\Support\PdfText::hasArabic($l['desc']); @endphp
                @if ($long <= 17)
                    {!! $t($l['desc'], 83.3, $b, 14) !!}
                @elseif ($long <= 22 || ! $plain)
                    {!! $t($l['desc'], 83.3, $b, $long <= 22 ? 11 : 9) !!}
                @else
                    {{-- a long name: two smaller lines inside the row (dompdf's own wrapping cut the second one) --}}
                    @php $deux = explode("\n", wordwrap($l['desc'], 27, "\n", true)); if (count($deux) > 2) { $deux[1] = mb_substr($deux[1], 0, 25).'…'; } @endphp
                    {!! $t($deux[0], 83.3, $b - 6.5, 10.5) !!}
                    @isset($deux[1]){!! $t($deux[1], 83.3, $b + 5.5, 10.5) !!}@endisset
                @endif
                {!! $t($l['qte'], 231.8, $b, 14, 'dm', '', 100.5, 'center') !!}
                {!! $t($l['pu'], 332.3, $b, 14, 'dm', '', 118.5, 'center') !!}
                {!! $t($l['total'], 450.8, $b, 14, 'dm', 'font-style:italic;', 118.2, 'center') !!}
            @else
                {!! $t('0,00', 450.8, $b, 14, 'dm', 'font-style:italic;', 118.2, 'center') !!}
            @endif
        @endforeach

        @if ($page['fin'])
            @foreach ($doc['totaux'] as $k => [$lib, $val])
                @php $b = $finLignes + 20.2 + 31.5 * $k; @endphp
                {!! $t($lib, 144.4, $b, 14, 'dm', $gras, 300, 'right') !!}
                {!! $t($val, 450.8, $b, 14, 'dm', $gras.'font-style:italic;', 118.2, 'center') !!}
            @endforeach
        @endif

        {{-- grid --}}
        @for ($y = 259.7; $y <= $fin + 0.1; $y += 31.5){!! $box(22.8, $y - 0.375, 546.1, 0.75, '#d9d9d9') !!}@endfor
        @foreach ([23.2, 450.4, 568.5] as $x){!! $box($x - 0.375, 230.1, 0.75, $fin - 230.1, '#d9d9d9') !!}@endforeach
        @foreach ([77.3, 231.8, 332.3] as $x){!! $box($x - 0.375, 260.1, 0.75, $finLignes - 260.1, '#d9d9d9') !!}@endforeach
        @foreach ([77.3, 231.8, 332.3, 450.4] as $x){!! $box($x - 0.375, 229.7, 0.75, 29.6, '#992bff') !!}@endforeach
        {!! $box(22.8, 229.35, 546.1, 0.75, '#992bff') !!}

        {{-- the stamp, in the free left part of the grey totals: it follows the table, so it never covers a line --}}
        @if ($page['fin'] && ($cachet ?? null))
            @php $hc = 91.5; $lc = min(240, $hc * $cachetRatio); @endphp
            <img src="{{ $cachet }}" style="left:{{ round(167.5 - $lc / 2, 2) }}pt; top:{{ round($finLignes + 1.8, 2) }}pt; width:{{ round($lc, 2) }}pt; height:{{ $hc }}pt;">
        @endif
        @if ($page['fin'] && $doc['lettres'] !== '')
            {!! $t('ARRETE LA PRESENTE FACTURE A LA SOMME DE :', 60.2, $fin + 39.3, 12.57, 'os', $gras) !!}
            <div style="left:54.2pt; top:{{ $fin + 54.7 }}pt; width:500pt; white-space:normal; font-family:os; font-weight:bold; font-size:12.57pt; line-height:16pt;">{{ $doc['lettres'] }}</div>
        @endif
    @endforeach
@endforeach
</body>
</html>
