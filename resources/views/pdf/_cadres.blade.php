{{-- Bon de livraison / bon d'achat « à encadrés » = the Yordis documents, same layout as their old software (2026-12-25). Same variables as pdf._body. --}}
@php
    $achat = in_array($title, ['Bon de commande', 'Bon de livraison fournisseur'], true);
    $fact = $title === 'Facture';
    $words = null;
    if ($fact && ! empty($totals['ttc']) && class_exists(\NumberFormatter::class)) {
        $nf = new \NumberFormatter('fr', \NumberFormatter::SPELLOUT);
        $ttcW = round((float) $totals['ttc'], 2);
        $dhW = (int) floor($ttcW);
        $ctsW = (int) round(($ttcW - $dhW) * 100);
        [$oneW, $manyW, $subW] = \App\Support\Countries::words($societe->currency ?: 'MAD');
        $words = ucfirst($nf->format($dhW)).' '.($dhW > 1 ? $manyW : $oneW).($subW && $ctsW ? ' et '.$nf->format($ctsW).' '.$subW : '').(($sansTva ?? false) ? '' : ' TTC');
    }
    $ink = $achat ? '#0f6d36' : '#1e2a44';
    $headBg = $achat ? '#0f7a3a' : '#e4eaf5';
    $headFg = $achat ? '#ffffff' : '#1e2a44';
    $line = $achat ? '#c9d1d6' : '#55607a';
    $bigCol = $achat ? '#c0221f' : '#1e2a44';
    $money = fn ($v) => \App\Support\Fmt::money($v);
    $hasHt = isset($totals['ht']) && ! ($sansTva ?? false);
    $tvaAmt = $hasHt ? round((float) ($totals['ttc'] ?? 0) - (float) $totals['ht'], 2) : 0;
    $phones = implode(' / ', array_filter([$societe->phone, $societe->phone2]));
    $partyName = trim(($party->full_name ?? null) ?: ($party->name ?? ''));
    $rows = collect($items)->values();
    // « Imprimer A5 »: the small sheet holds fewer empty lines, or the boxes fall on a second page
    $a5 = config('dompdf.options.default_paper_size') === 'a5';
    $blank = max(0, ($a5 ? 8 : ($achat ? 14 : 13)) - $rows->count());
    $net = ($showPrices && $totals) ? ($totals['ttc'] ?? null) : null;
    $cur = $societe->currency ?: 'MAD';
    $cur = $cur === 'MAD' ? 'DH' : $cur;
    $netTxt = $net !== null ? number_format((float) $net, 2, '.', '').' '.$cur : null;
    // their numbers are 7 digits without prefix (0000289)
    $num = str_pad(preg_replace('/^[A-Za-z]+-/', '', (string) $numero), 7, '0', STR_PAD_LEFT);
    $cachet = $societe->cachetDataUri();
    $stamp = $achat ? 'background:#f6f8f7;' : '';
@endphp
<style>
    .cd { font-family: Helvetica, Arial, sans-serif; color: #111; font-size: 11px; }
    .cd table { border-collapse: collapse; }
    .cd-big { font-size: 29px; font-weight: bold; color: {{ $bigCol }}; letter-spacing: 1.5px; text-align: right; }
    .cd-sub { text-align: right; font-size: 12px; font-weight: bold; margin-top: 2px; }
    .cd-rule { border-top: 2px solid {{ $ink }}; margin: 10px 0 8px; }
    .cd-box { border: 1px solid {{ $line }}; border-radius: 7px; padding: 12px 16px; height: 112px; }
    .cd-box td { padding: 3px 0; font-size: 11.5px; vertical-align: top; }
    .cd-box td.k { font-weight: bold; color: #1f2937; }
    .cd-box td.v { text-align: right; font-weight: bold; }
    .cd-pn { font-size: 15px; font-weight: bold; margin-bottom: 5px; }
    .cd-party p { margin: 3px 0; font-size: 12px; color: #4b5563; font-weight: normal; }
    table.cd-grid { width: 100%; border: 1px solid {{ $line }}; }
    table.cd-grid td { border: 1px solid {{ $line }}; padding: 11px 10px; font-size: 12px; }
    table.cd-grid td.k { background: #f1f5f4; color: {{ $ink }}; font-weight: bold; width: 42%; }
    table.cd-grid td.v { font-weight: bold; }
    table.cd-items { width: 100%; margin-top: 26px; border: 1px solid {{ $line }}; }
    table.cd-items th { background: {{ $headBg }}; color: {{ $headFg }}; font-size: 11px; padding: {{ $achat ? 7 : 13 }}px 5px; border: 1px solid {{ $line }}; text-align: center; }
    table.cd-items td { height: {{ $achat ? 30 : 27 }}px; padding: 2px 6px; border: 1px solid {{ $line }}; @if (! $achat) border-top-color: #dde3ee; border-bottom-color: #dde3ee; @endif font-size: {{ $achat ? 14 : 12 }}px; }
    table.cd-items td.n { text-align: center; {{ $achat ? 'font-weight: bold;' : '' }} }
    table.cd-items td.c { text-align: center; }
    table.cd-items td.r { text-align: right; white-space: nowrap; }
    table.cd-items tr.last td { border-bottom: 1px solid {{ $line }}; }
    table.cd-items tr.z td { background: #f3f6f9; }
    table.cd-bottom { width: 100%; margin-top: {{ $achat ? 22 : 30 }}px; }
    table.cd-bottom td { vertical-align: top; padding: 0; }
    .cd-bh { background: {{ $headBg }}; color: {{ $headFg }}; border: 1px solid {{ $line }}; border-radius: 6px 6px 0 0; text-align: center; font-weight: bold; font-size: 11px; padding: 7px 4px; text-transform: {{ $achat ? 'uppercase' : 'uppercase' }}; }
    .cd-bb { border: 1px solid {{ $line }}; border-top: 0; border-radius: 0 0 6px 6px; height: 92px; text-align: center; padding-top: 12px; font-size: 16px; font-weight: bold; }
    .cd-bb img { max-height: 72px; max-width: 170px; }
    .cd-bb small { display: block; font-size: 10px; font-weight: bold; color: {{ $ink }}; margin-bottom: 4px; }
    @if ($a5)
    .cd-box { height: 96px; }
    table.cd-items { margin-top: 14px; }
    table.cd-items th { padding: 6px 4px; }
    table.cd-items td { height: 22px; }
    table.cd-bottom { margin-top: 14px; }
    .cd-bb { height: 74px; padding-top: 8px; }
    .cd-bb img { max-height: 60px; }
    @endif
</style>
<div class="cd" @if (! $achat) style="margin-top:22px;" @endif>
    <table style="width:100%;">
        <tr>
            <td style="width:50%; vertical-align:top;">
                @if ($societe->logoDataUri())<img src="{{ $societe->logoDataUri() }}" style="max-height:{{ $achat ? 70 : 92 }}px; max-width:{{ $achat ? 200 : 260 }}px;">@endif
                @if ($achat)
                    <div style="font-size:11px; color:#444; margin-top:4px;">{{ trim(($societe->address ?? '').(($societe->city && ! str_contains(mb_strtolower((string) $societe->address), mb_strtolower($societe->city))) ? ' '.$societe->city : '')) }}</div>
                    <div style="font-size:10.5px; color:#444; margin-top:2px;">{{ implode(' | ', array_filter([$societe->ice ? 'ICE: '.$societe->ice : null, $phones ? 'Tél.: '.$phones : null])) }}</div>
                @endif
            </td>
            <td style="vertical-align:top;">
                <div class="cd-big" style="{{ $achat ? '' : 'margin-top:20px;' }}">{{ $achat ? 'Bon d’Achat' : $societe->name }}</div>
                @if ($achat)<div class="cd-sub">{{ $societe->city ?: '' }} le : {{ $date }}</div>@endif
            </td>
        </tr>
    </table>
    <div class="cd-rule"></div>
    @if (! $achat)<div class="cd-sub" style="margin-bottom:8px;">{{ $societe->city ? $societe->city.' le : ' : 'Le : ' }}{{ $date }}</div>@endif

    <table style="width:100%;">
        <tr>
            <td style="width:50%; padding-right:9px; vertical-align:top;">
                @if ($achat)
                    <table class="cd-grid">
                        <tr><td class="k">BON D’ACHAT N° :</td><td class="v" style="color:#c0221f;">{{ $num }}</td></tr>
                        <tr><td class="k">Code Client :</td><td class="v">{{ $societe->identifiant_fiscal }}</td></tr>
                        <tr><td class="k">ICE :</td><td class="v">{{ $societe->ice }}</td></tr>
                    </table>
                @else
                    <div class="cd-box">
                        <table style="width:100%;">
                            <tr><td class="k">{{ $fact ? 'FACTURE N° :' : 'BON LIVRAISON N° :' }}</td><td class="v">{{ $num }}</td></tr>
                            <tr><td class="k">Code Client :</td><td class="v">{{ $societe->identifiant_fiscal }}</td></tr>
                            <tr><td class="k">ICE :</td><td class="v">{{ $societe->ice }}</td></tr>
                            @if ($fact && ! empty($dueDate))<tr><td class="k">Échéance :</td><td class="v">{{ $dueDate }}</td></tr>@endif
                        </table>
                    </div>
                @endif
            </td>
            <td style="width:50%; padding-left:9px; vertical-align:top;">
                <div class="cd-box cd-party" style="{{ $stamp }}">
                    @if ($achat)
                        <div class="cd-pn"><span style="text-decoration:underline;">Fournisseur</span> : <span style="color:#c0221f;">{!! \App\Support\PdfText::html($partyName) !!}</span></div>
                    @else
                        <div class="cd-pn">{!! \App\Support\PdfText::html($partyName) !!}</div>
                    @endif
                    @if (! empty($party->address))<p>{!! \App\Support\PdfText::html($party->address) !!}</p>@endif
                    @if (! empty($party->phone))<p>Tél : {{ $party->phone }}</p>@endif
                </div>
            </td>
        </tr>
    </table>

    <table class="cd-items">
        <thead>
            <tr>
                <th>Désignation</th>
                <th style="width:{{ ($achat || $fact) ? 12 : 9 }}%;">{{ ($achat || $fact) ? 'Qté.' : 'Qté. Carton' }}</th>
                @if (! $fact)<th style="width:11%;">Qté. Pcs</th>@endif
                <th style="width:12%;">PU. {{ $hasHt ? 'HT' : 'TTC' }}</th>
                <th style="width:{{ $achat ? 10 : 8 }}%;">Remise %</th>
                <th style="width:13%;">Total {{ $hasHt ? 'HT' : 'TTC' }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $item)
                <tr @if ($achat && $loop->even) class="z" @endif>
                    <td class="n">{!! \App\Support\PdfText::html($item['name']) !!}</td>
                    <td class="c">{{ \App\Support\Fmt::qty($item['quantity']) }}@if (($achat || $fact) && ! empty($item['unit']) && $item['unit'] !== 'Unité') {{ $item['unit'] }}@endif</td>
                    @if (! $fact)<td></td>@endif
                    <td class="r">{{ $showPrices && $item['unit_price'] !== null ? $money($item['unit_price']) : ($achat ? '____' : '') }}</td>
                    <td class="c">{{ $showPrices ? ($item['remise'] ?? '') : '' }}</td>
                    <td class="r">{{ $showPrices && $item['total'] !== null ? $money($item['total']) : '' }}</td>
                </tr>
            @endforeach
            @for ($b = 0; $b < $blank; $b++)
                <tr class="{{ ($achat && (($rows->count() + $b) % 2 === 1)) ? 'z' : '' }} {{ $b === $blank - 1 ? 'last' : '' }}"><td>&nbsp;</td><td></td>@if (! $fact)<td></td>@endif<td></td><td></td><td></td></tr>
            @endfor
        </tbody>
    </table>

    @if ($words)<div style="margin-top:12px; font-size:11.5px;"><b>Arrêtée la présente facture à la somme de :</b> {{ $words }}.</div>@endif

    @if (! empty($credit))
        <div style="margin-top:12px; font-size:12.5px; page-break-inside:avoid;">
            Ancien crédit : <b>{{ $money($credit['ancien']) }}</b> &nbsp;·&nbsp; Ce bon : <b>{{ $money($credit['bon']) }}</b>
            @if ($credit['verse'] > 0.009) &nbsp;·&nbsp; Versé : <b>{{ $money($credit['verse']) }}</b>@endif
            &nbsp;·&nbsp; Nouveau crédit : <b>{{ $money($credit['nouveau']) }} {{ $cur }}</b>
        </div>
    @endif

    <table class="cd-bottom" style="page-break-inside:avoid;">
        <tr>
            <td style="width:25%; padding-right:9px;"><div class="cd-bh">{{ $fact ? 'Cachet et signature' : 'Magasinier' }}</div><div class="cd-bb">@if ($cachet)<img src="{{ $cachet }}">@else &nbsp;@endif</div></td>
            <td style="width:25%; padding-right:9px;"><div class="cd-bh">{{ $fact ? 'Visa client' : 'Livreur' }}</div><div class="cd-bb">&nbsp;</div></td>
            <td style="width:50%;">
                <div class="cd-bh" @if (! $achat) style="text-transform:none;" @endif>Net à payer</div>
                <div class="cd-bb">
                    @if ($fact && $hasHt)
                        <table style="width:88%; margin:-4px auto 0; font-size:12px;">
                            <tr><td style="text-align:left; padding:1px 0;">Total HT</td><td style="text-align:right; padding:1px 0;">{{ $money($totals['ht']) }}</td></tr>
                            <tr><td style="text-align:left; padding:1px 0;">TVA{{ ! empty($totals['tva_rate']) ? ' '.\App\Support\DocTotals::label($totals['tva_rate']).' %' : '' }}</td><td style="text-align:right; padding:1px 0;">{{ $money($tvaAmt) }}</td></tr>
                            <tr><td style="text-align:left; padding:3px 0 0; font-size:15px; border-top:1px solid #55607a;">Net à payer</td><td style="text-align:right; padding:3px 0 0; font-size:15px; border-top:1px solid #55607a;">{{ $netTxt }}</td></tr>
                        </table>
                    @else
                        @if ($achat)<small>Net à payer</small>@endif
                        @if ($netTxt){{ $netTxt }}@elseif ($achat)________.00 {{ $cur }}@endif
                    @endif
                </div>
            </td>
        </tr>
    </table>
</div>
