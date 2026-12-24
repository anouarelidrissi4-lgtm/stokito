{{-- footer of the « à encadrés » documents, position: fixed -> repeated on every page (2026-12-24) --}}
@php
    $achatF = ($title ?? '') === 'Bon de commande';
    $inkF = $achatF ? '#0f6d36' : '#6b7280';
    $phonesF = implode(' / ', array_filter([$societe->phone, $societe->phone2]));
    $legalF = \App\Support\Countries::legalParts($societe);
@endphp
<div style="position: fixed; bottom: -72px; left: 0; right: 0; font-family: Helvetica, Arial, sans-serif;">
    @if ($achatF)
        <div style="border-top: 1px solid #c9d1d6; padding-top: 8px;">
            <div style="font-size: 12px; font-weight: bold; color: {{ $inkF }};">{{ $societe->name }}{{ $societe->address ? ', '.$societe->address : '' }}</div>
            <div style="font-size: 10.5px; color: #444; margin-top: 2px;">{{ implode(' | ', array_filter([...$legalF, $phonesF ? 'Tél. : '.$phonesF : null])) }}</div>
        </div>
    @else
        <div style="border: 1px solid #55607a; border-radius: 4px; padding: 9px 12px;">
            <table style="width: 100%; border-collapse: collapse;"><tr>
                <td style="font-size: 13px; color: {{ $inkF }};">{{ $societe->name }}{{ $societe->address ? ' , '.$societe->address : '' }}</td>
                <td style="font-size: 13px; color: {{ $inkF }}; text-align: right;">{{ $phonesF ? 'Tél : '.$phonesF : '' }}</td>
            </tr></table>
            @if ($legalF)<div style="font-size: 9.5px; color: #6b7280; margin-top: 3px;">{{ implode(' - ', $legalF) }}</div>@endif
        </div>
    @endif
    <div style="margin-top: 4px; text-align: center; font-size: 7px; color: #a1a1aa;">Document généré par Stokito le {{ now()->format('d/m/Y H:i') }}</div>
</div>
