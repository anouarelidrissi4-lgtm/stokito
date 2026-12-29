{{-- footer of the « à encadrés » documents, position: fixed -> repeated on every page (2026-12-25) --}}
@php
    $achatF = in_array($title ?? '', ['Bon de commande', 'Bon de livraison fournisseur'], true);
    $phonesF = implode(' / ', array_filter([$societe->phone, $societe->phone2]));
    $numF = isset($numero) ? str_pad(preg_replace('/^[A-Za-z]+-/', '', (string) $numero), 7, '0', STR_PAD_LEFT) : null;
@endphp
<style>
    .cd-pg:before { content: counter(page); }
</style>
<div style="position: fixed; bottom: -76px; left: 0; right: 0; font-family: Helvetica, Arial, sans-serif;">
    @if ($achatF)
        <div style="border-top: 1px solid #c9d1d6; padding-top: 8px;">
            <div style="font-size: 12.5px; font-weight: bold; color: #0f6d36;">{{ $societe->name }}{{ $societe->address ? ', '.$societe->address : '' }}</div>
            <div style="font-size: 11px; color: #444; margin-top: 3px;">{{ implode(' | ', array_filter([$societe->ice ? 'ICE: '.$societe->ice : null, $phonesF ? 'Tél.: '.$phonesF : null])) }}</div>
        </div>
        <table style="width: 100%; margin-top: 12px; border-collapse: collapse; border-top: 1px solid #e5e7eb;"><tr>
            <td style="font-size: 9.5px; color: #6b7280; padding-top: 6px;">Bon d’Achat{{ $numF ? ' N° '.$numF : '' }} - {{ mb_strtoupper(trim(preg_replace('/^Société\s+/iu', '', (string) $societe->name))) }}</td>
            <td style="font-size: 9.5px; color: #6b7280; text-align: right; padding-top: 6px;">Page <span class="cd-pg"></span></td>
        </tr></table>
    @else
        <div style="border: 1px solid #55607a; border-radius: 4px; padding: 20px 12px;">
            <table style="width: 100%; border-collapse: collapse;"><tr>
                <td style="font-size: 13.5px; color: #6b7280;">{{ $societe->name }}{{ $societe->address ? ' , '.$societe->address : '' }}</td>
                <td style="font-size: 13.5px; color: #6b7280; text-align: right;">{{ $phonesF ? 'TéL:'.str_replace(' / ', ' / ', $phonesF) : '' }}</td>
            </tr></table>
        </div>
    @endif
    <div style="margin-top: 4px; text-align: center; font-size: 7px; color: #a1a1aa;">Document généré par Stokito le {{ now()->format('d/m/Y H:i') }}</div>
</div>
