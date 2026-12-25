{{-- Bon de livraison / bon d'achat « à encadrés » = the Yordis documents, same layout as their old software (2026-12-25). Same variables as pdf._body. --}}
@php
    $achat = $title === 'Bon de commande';
    $ink = $achat ? '#0f6d36' : '#1e2a44';
    $headBg = $achat ? '#0f7a3a' : '#e4eaf5';
    $headFg = $achat ? '#ffffff' : '#1e2a44';
    $line = $achat ? '#c9d1d6' : '#55607a';
    $bigCol = $achat ? '#c0221f' : '#1e2a44';
    $money = fn ($v) => \App\Support\Fmt::money($v);
    $hasHt = isset($totals['ht']) && ! ($sansTva ?? false);
    $phones = implode(' / ', array_filter([$societe->phone, $societe->phone2]));
    $partyName = trim(($party->full_name ?? null) ?: ($party->name ?? ''));
    $rows = collect($items)->values();
    $blank = max(0, ($achat ? 14 : 13) - $rows->count());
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
    .cd-box td.k { font-weight: bold; color: #1f2937; text-transform: uppercase; }
    .cd-box td.v { text-align: right; font-weight: bold; }
    .cd-pn { font-size: 15px; font-weight: bold; margin-bottom: 5px; }
    .cd-party p { margin: 3px 0; font-size: 12px; color: #4b5563; font-weight: normal; }
    table.cd-grid { width: 100%; border: 1px solid {{ $line }}; }
    table.cd-grid td { border: 1px solid {{ $line }}; padding: 11px 10px; font-size: 12px; }
    table.cd-grid td.k { background: #f1f5f4; color: {{ $ink }}; font-weight: bold; text-transform: uppercase; width: 42%; }
    table.cd-grid td.v { font-weight: bold; }
    table.cd-items { width: 100%; margin-top: 26px; border: 1px solid {{ $line }}; }
    table.cd-items th { background: {{ $headBg }}; color: {{ $headFg }}; font-size: 11px; padding: 7px 5px; border: 1px solid {{ $line }}; text-align: center; }
    table.cd-items td { height: {{ $achat ? 30 : 33 }}px; padding: 2px 6px; border: 1px solid {{ $line }}; font-size: {{ $achat ? 13 : 12 }}px; }
    table.cd-items td.n { text-align: center; {{ $achat ? 'font-weight: bold;' : '' }} }
    table.cd-items td.c { text-align: center; }
    table.cd-items td.r { text-align: right; white-space: nowrap; }
    table.cd-items tr.z td { background: #f3f6f9; }
    table.cd-bottom { width: 100%; margin-top: 22px; }
    table.cd-bottom td { vertical-align: top; padding: 0; }
    .cd-bh { background: {{ $headBg }}; color: {{ $headFg }}; border: 1px solid {{ $line }}; border-radius: 6px 6px 0 0; text-align: center; font-weight: bold; font-size: 11px; padding: 7px 4px; text-transform: {{ $achat ? 'uppercase' : 'uppercase' }}; }
    .cd-bb { border: 1px solid {{ $line }}; border-top: 0; border-radius: 0 0 6px 6px; height: 92px; text-align: center; padding-top: 12px; font-size: 16px; font-weight: bold; }
    .cd-bb img { max-height: 72px; max-width: 170px; }
    .cd-bb small { display: block; font-size: 10px; font-weight: bold; color: {{ $ink }}; margin-bottom: 4px; }
</style>
<div class="cd">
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
                        <tr><td class="k">Bon d’achat N° :</td><td class="v" style="color:#c0221f;">{{ $num }}</td></tr>
                        <tr><td class="k">Code Client :</td><td class="v">{{ $societe->identifiant_fiscal }}</td></tr>
                        <tr><td class="k">ICE :</td><td class="v">{{ $societe->ice }}</td></tr>
                    </table>
                @else
                    <div class="cd-box">
                        <table style="width:100%;">
                            <tr><td class="k">Bon livraison N° :</td><td class="v">{{ $num }}</td></tr>
                            <tr><td class="k">Code Client :</td><td class="v">{{ $societe->identifiant_fiscal }}</td></tr>
                            <tr><td class="k">ICE :</td><td class="v">{{ $societe->ice }}</td></tr>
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
                <th style="width:12%;">{{ $achat ? 'Qté.' : 'Qté. Carton' }}</th>
                <th style="width:11%;">Qté. Pcs</th>
                <th style="width:12%;">PU. {{ $hasHt ? 'HT' : 'TTC' }}</th>
                <th style="width:10%;">Remise %</th>
                <th style="width:13%;">Total {{ $hasHt ? 'HT' : 'TTC' }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $item)
                <tr @if ($achat && $loop->even) class="z" @endif>
                    <td class="n">{!! \App\Support\PdfText::html($item['name']) !!}</td>
                    <td class="c">{{ \App\Support\Fmt::qty($item['quantity']) }}@if ($achat && ! empty($item['unit']) && $item['unit'] !== 'Unité') {{ $item['unit'] }}@endif</td>
                    <td></td>
                    <td class="r">{{ $showPrices && $item['unit_price'] !== null ? $money($item['unit_price']) : '' }}</td>
                    <td class="c">{{ $showPrices ? ($item['remise'] ?? '') : '' }}</td>
                    <td class="r">{{ $showPrices && $item['total'] !== null ? $money($item['total']) : '' }}</td>
                </tr>
            @endforeach
            @for ($b = 0; $b < $blank; $b++)
                <tr @if ($achat && (($rows->count() + $b) % 2 === 1)) class="z" @endif><td>&nbsp;</td><td></td><td></td><td></td><td></td><td></td></tr>
            @endfor
        </tbody>
    </table>

    <table class="cd-bottom" style="page-break-inside:avoid;">
        <tr>
            <td style="width:25%; padding-right:9px;"><div class="cd-bh">Magasinier</div><div class="cd-bb">@if ($cachet)<img src="{{ $cachet }}">@else &nbsp;@endif</div></td>
            <td style="width:25%; padding-right:9px;"><div class="cd-bh">Livreur</div><div class="cd-bb">&nbsp;</div></td>
            <td style="width:50%;">
                <div class="cd-bh">Net à payer</div>
                <div class="cd-bb">
                    @if ($achat)<small>Net à payer</small>@endif
                    @if ($netTxt){{ $netTxt }}@elseif ($achat)________.00 {{ $cur }}@endif
                </div>
            </td>
        </tr>
    </table>
</div>
