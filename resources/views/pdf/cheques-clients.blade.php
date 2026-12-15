{{-- État des chèques / effets clients, printable (2026-12-08) — same layout as the supplier one, A4 landscape --}}
@php
    $money = fn ($v) => \App\Support\Fmt::money($v);
    $fmt = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->format('d/m/Y') : null;
    $periode = $from && $from === $to ? 'Échéance du '.$fmt($from)
        : ($from || $to ? 'Échéance '.($from ? 'du '.$fmt($from).' ' : '').($to ? 'au '.$fmt($to) : '') : 'Toutes les échéances');
    $today = now()->startOfDay();
@endphp
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>État des chèques / effets clients</title>
<style>
    @page { margin: 26px 30px 40px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 9.5px; color: #1f2328; }
    table { border-collapse: collapse; width: 100%; }
    h1 { font-size: 18px; margin: 0 0 4px; }
    .meta { color: #6b7280; font-size: 9px; line-height: 1.5; }
    .co { text-align: right; font-size: 9.5px; line-height: 1.45; vertical-align: top; }
    .stats { margin: 12px 0 14px; border: 1px solid #d9dce1; }
    .stats td { padding: 6px 9px; width: 25%; border-right: 1px solid #d9dce1; }
    .stats b { display: block; font-size: 9.5px; }
    .items th { background: #f1f2f5; border: 1px solid #d9dce1; padding: 7px 5px; font-size: 9.5px; }
    .items td { border: 1px solid #d9dce1; padding: 5px; }
    .sum td { font-weight: bold; font-size: 10.5px; background: #f1f2f5; }
    .r { text-align: right; }
    .late { color: #b42318; font-weight: bold; }
    .paid { color: #0f7a4f; }
    .foot { position: fixed; bottom: -26px; left: 0; right: 0; font-size: 8px; color: #6b7280; border-top: 1px solid #d1d5db; padding-top: 5px; }
</style>
</head>
<body>
<div class="foot"><table><tr><td>Imprimé le {{ now()->format('d/m/Y H:i') }} · Stokito</td><td class="r">{{ $societe->name }} - Chèques / effets clients</td></tr></table></div>

<table>
    <tr>
        <td>
            <h1>État des chèques / effets clients</h1>
            <div class="meta">{{ $periode }} · Liste : {{ \App\Livewire\ChequesClients\Index::FILTRES[$statut] }}@if ($search) · Recherche : « {{ $search }} »@endif</div>
        </td>
        <td class="co"><b>{{ $societe->name }}</b>@if ($societe->address)<br>{{ $societe->address }}@endif @if ($societe->phone)<br>{{ $societe->phone }}@endif</td>
    </tr>
</table>

<table class="stats">
    <tr>
        <td><b>Total ({{ $stats['tous'][0] }})</b>{{ $money($stats['tous'][1]) }}</td>
        <td><b>À encaisser ({{ $stats['attente'][0] }})</b>{{ $money($stats['attente'][1]) }}</td>
        <td><b>Échéance dépassée ({{ $stats['retard'][0] }})</b>{{ $money($stats['retard'][1]) }}</td>
        <td style="border-right:0;"><b>Encaissés ({{ $stats['encaisses'][0] }})</b>{{ $money($stats['encaisses'][1]) }}</td>
    </tr>
</table>

<table class="items">
    <thead>
        <tr>
            <th style="width:8%;">Échéance</th>
            <th style="width:8%;">Reçu le</th>
            <th style="width:8%;">Jours restants</th>
            <th style="width:15%;">Client</th>
            <th style="width:6%;">Type</th>
            <th style="width:10%;">N° CH/EFF</th>
            <th style="width:13%;">Banque / tireur</th>
            <th style="width:10%;">Document</th>
            <th class="r" style="width:11%;">Montant</th>
            <th style="width:15%;">État</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($cheques as $r)
            @php $late = ! $r->encaisse_le && $r->date_echeance && $r->date_echeance->lt($today); @endphp
            <tr>
                <td class="{{ $late ? 'late' : '' }}">{{ $r->date_echeance?->format('d/m/Y') ?? 'Sans date' }}</td>
                <td>{{ $r->date?->format('d/m/Y') }}</td>
                @php
                    // days left before the due date of a cheque / bill not cashed yet (2026-12-15)
                    $reste = (! $r->encaisse_le && $r->date_echeance) ? (int) $today->diffInDays($r->date_echeance->copy()->startOfDay(), false) : null;
                @endphp
                <td class="{{ $reste !== null && $reste < 0 ? 'late' : '' }}" style="text-align:center;">{{ $reste === null ? '' : ($reste > 0 ? $reste.' j' : ($reste === 0 ? 'Aujourd’hui' : 'Retard '.abs($reste).' j')) }}</td>
                <td>{{ \App\Support\SalesLists::clientLabel($r->client) }}</td>
                <td>{{ $r->modeLabel() }}</td>
                <td>{{ $r->numero_cheque }}</td>
                <td>{{ implode(' · ', array_filter([$r->banque, $r->tireur])) }}</td>
                <td>{{ $r->documentNumero() }}</td>
                <td class="r">{{ $money($r->montant) }}</td>
                <td class="{{ $r->encaisse_le ? 'paid' : ($late ? 'late' : '') }}">{{ $r->encaisse_le ? 'Encaissé le '.$r->encaisse_le->format('d/m/Y') : ($late ? 'En retard' : 'À encaisser') }}</td>
            </tr>
        @empty
            <tr><td colspan="10" style="text-align:center; color:#9ca3af; padding:14px;">Aucun chèque ni effet.</td></tr>
        @endforelse
        @if ($cheques->count())
            <tr class="sum"><td colspan="8" class="r">Total de la liste ({{ $cheques->count() }})</td><td class="r">{{ $money($cheques->sum('montant')) }}</td><td></td></tr>
        @endif
    </tbody>
</table>
</body>
</html>
