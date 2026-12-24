{{-- Bon de livraison / bon d'achat « à encadrés » (model of the Yordis documents, 2026-12-24). Same variables as pdf._body. --}}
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
    $legal = \App\Support\Countries::legalParts($societe);
    $partyName = trim(($party->full_name ?? null) ?: ($party->name ?? ''));
    $rows = collect($items)->values();
    $blank = max(0, 12 - $rows->count());
    $net = ($showPrices && $totals) ? ($totals['ttc'] ?? null) : null;
    $cur = $societe->currency ?: 'MAD';
@endphp
<style>
    .cd { font-family: Helvetica, Arial, sans-serif; color: #111; font-size: 11px; }
    .cd table { border-collapse: collapse; }
    .cd-big { font-size: 27px; font-weight: bold; color: {{ $bigCol }}; letter-spacing: 1px; text-align: right; }
    .cd-sub { text-align: right; font-size: 11.5px; font-weight: bold; margin-top: 2px; }
    .cd-rule { border-top: 2px solid {{ $ink }}; margin: 10px 0 8px; }
    .cd-box { border: 1px solid {{ $line }}; border-radius: 7px; padding: 8px 12px; height: 70px; }
    .cd-box td { padding: 2px 0; font-size: 11px; vertical-align: top; }
    .cd-box td.k { font-weight: bold; color: {{ $ink }}; text-transform: uppercase; }
    .cd-box td.v { text-align: right; font-weight: bold; }
    .cd-pn { font-size: 14px; font-weight: bold; margin-bottom: 4px; }
    .cd-party p { margin: 2px 0; font-size: 11.5px; color: #333; font-weight: normal; }
    table.cd-items { width: 100%; margin-top: 14px; border: 1px solid {{ $line }}; }
    table.cd-items th { background: {{ $headBg }}; color: {{ $headFg }}; font-size: 11px; padding: 7px 6px; border: 1px solid {{ $line }}; text-align: center; }
    table.cd-items td { height: 21px; padding: 2px 6px; border: 1px solid {{ $line }}; font-size: 11px; }
    table.cd-items td.c { text-align: center; }
    table.cd-items td.r { text-align: right; white-space: nowrap; }
    table.cd-bottom { width: 100%; margin-top: 16px; }
    table.cd-bottom td { vertical-align: top; padding: 0; }
    .cd-bh { background: {{ $headBg }}; color: {{ $headFg }}; border: 1px solid {{ $line }}; border-radius: 6px 6px 0 0; text-align: center; font-weight: bold; font-size: 10.5px; padding: 6px 4px; text-transform: uppercase; }
    .cd-bb { border: 1px solid {{ $line }}; border-top: 0; border-radius: 0 0 6px 6px; height: 64px; text-align: center; padding-top: 10px; font-size: 13px; font-weight: bold; }
    .cd-bb small { display: block; font-size: 8.5px; font-weight: normal; color: #555; margin-top: 3px; }
</style>
<div class="cd">
    <table style="width:100%;">
        <tr>
            <td style="width:52%; vertical-align:top;">
                @if ($societe->logoDataUri())<img src="{{ $societe->logoDataUri() }}" style="max-height:78px; max-width:250px;">@endif
                @if ($achat)
                    <div style="font-size:11px; color:#444; margin-top:4px;">{{ trim(($societe->address ?? '').(($societe->city && ! str_contains(mb_strtolower((string) $societe->address), mb_strtolower($societe->city))) ? ' '.$societe->city : '')) }}</div>
                    <div style="font-size:10.5px; color:#444; margin-top:2px;">{{ implode(' | ', array_filter([$legal[0] ?? null, $phones ? 'Tél. : '.$phones : null])) }}</div>
                @endif
            </td>
            <td style="vertical-align:top;">
                <div class="cd-big" style="{{ $achat ? '' : 'margin-top:14px;' }}">{{ $achat ? 'Bon d’Achat' : $societe->name }}</div>
                @if ($achat)<div class="cd-sub">{{ $societe->city ?: '' }} le : {{ $date }}</div>@endif
            </td>
        </tr>
    </table>
    <div class="cd-rule"></div>
    @if (! $achat)<div class="cd-sub" style="margin-bottom:6px;">{{ $societe->city ? $societe->city.' le : ' : 'Le : ' }}{{ $date }}</div>@endif

    <table style="width:100%;">
        <tr>
            <td style="width:50%; padding-right:9px; vertical-align:top;">
                <div class="cd-box">
                    <table style="width:100%;">
                        <tr><td class="k">{{ $achat ? 'Bon d’achat' : 'Bon livraison' }} N° :</td><td class="v">{{ $numero }}</td></tr>
                        @if (! empty($party->code))<tr><td class="k">Code {{ $partyLabel }} :</td><td class="v">{{ $party->code }}</td></tr>@endif
                        @if (! empty($party->ice))<tr><td class="k">ICE :</td><td class="v">{{ $party->ice }}</td></tr>@endif
                        @if (! empty($magasin))<tr><td class="k">Magasin :</td><td class="v">{{ $magasin }}</td></tr>@endif
                    </table>
                </div>
            </td>
            <td style="width:50%; padding-left:9px; vertical-align:top;">
                <div class="cd-box cd-party">
                    <div class="cd-pn">{!! \App\Support\PdfText::html($partyName) !!}</div>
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
                <th style="width:15%;">Qté</th>
                @if ($showPrices)
                    <th style="width:15%;">PU. {{ $hasHt ? 'HT' : 'TTC' }}</th>
                    <th style="width:17%;">Total {{ $hasHt ? 'HT' : 'TTC' }}</th>
                @else
                    <th style="width:12%;">Unité</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $item)
                <tr>
                    <td>{!! \App\Support\PdfText::html($item['name']) !!}</td>
                    <td class="c">{{ \App\Support\Fmt::qty($item['quantity']) }}@if ($showPrices && ! empty($item['unit'])) {{ $item['unit'] }}@endif</td>
                    @if ($showPrices)
                        <td class="r">{{ $item['unit_price'] !== null ? $money($item['unit_price']) : '' }}</td>
                        <td class="r">{{ $item['total'] !== null ? $money($item['total']) : '' }}</td>
                    @else
                        <td class="c">{{ $item['unit'] ?: '' }}</td>
                    @endif
                </tr>
            @endforeach
            @for ($b = 0; $b < $blank; $b++)
                <tr><td>&nbsp;</td><td></td><td></td>@if ($showPrices)<td></td>@endif</tr>
            @endfor
        </tbody>
    </table>

    <table class="cd-bottom" style="page-break-inside:avoid;">
        <tr>
            <td style="width:30%; padding-right:9px;"><div class="cd-bh">Magasinier</div><div class="cd-bb">&nbsp;</div></td>
            <td style="width:30%; padding-right:9px;"><div class="cd-bh">Livreur</div><div class="cd-bb">&nbsp;</div></td>
            <td style="width:40%;">
                <div class="cd-bh">Net à payer</div>
                <div class="cd-bb">
                    @if ($net !== null)
                        {{ $money($net) }} {{ $cur }}
                        @if ($hasHt)<small>Total HT {{ $money($totals['ht']) }} · TVA {{ $money($net - $totals['ht']) }}</small>@endif
                    @else
                        ________ {{ $cur }}
                    @endif
                </div>
            </td>
        </tr>
    </table>
</div>
