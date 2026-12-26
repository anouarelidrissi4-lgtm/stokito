{{-- Relevé mensuel d'un prévendeur (2026-12-26): delivered orders of the month and the commission to pay. --}}
@php
    $money = fn ($v) => number_format((float) $v, 2, ',', ' ');
    $c2 = $societe->pdfColors();
    $ar = fn ($t) => \App\Support\PdfText::html((string) $t);
    $devise = $societe->currency === 'MAD' ? 'DH' : $societe->currency;
@endphp
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="utf-8"><title>Relevé de commission</title>
<style>
    @page { margin: 26px 30px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #222; }
    .soc { font-size: 13px; font-weight: bold; } .muted { color: #666; }
    h1 { text-align: center; font-size: 17px; margin: 18px 0 4px; }
    .bar { height: 3px; width: 120px; margin: 0 auto 14px; background: {{ $c2['accent'] }}; }
    table { width: 100%; border-collapse: collapse; }
    th { background: {{ $c2['accent'] }}; color: {{ $c2['on'] }}; text-align: left; padding: 6px 7px; }
    td { padding: 5px 7px; border-bottom: 1px solid #e5e5e5; }
    .r { text-align: right; } th.r { text-align: right; }
    tr.tot td { font-weight: bold; background: {{ $c2['tint'] }}; border-bottom: 0; font-size: 12px; }
    .sig td { border: 0; padding-top: 40px; width: 50%; }
</style></head>
<body>
<div class="soc">{!! $ar($societe->name) !!}</div>
<div class="muted">{!! $ar(collect([$societe->address, $societe->city, $societe->phone])->filter()->implode(' · ')) !!}</div>
<h1>Relevé de commission</h1>
<div class="bar"></div>
<p style="text-align:center"><b>{!! $ar($nom) !!}</b><br><span class="muted">Du {{ $du->format('d/m/Y') }} au {{ $au->format('d/m/Y') }}</span></p>
<table>
    <tr><th>Livrée le</th><th>BL</th><th>Client</th><th class="r">Montant ({{ $devise }})</th><th class="r">%</th><th class="r">Commission ({{ $devise }})</th></tr>
    @forelse ($lignes as $l)
        <tr><td>{{ $l->bonLivraison->date->format('d/m/Y') }}</td><td>{{ $l->bonLivraison->numero }}</td><td>{!! $ar(\App\Support\SalesLists::clientLabel($l->client)) !!}</td><td class="r">{{ $money($l->montant_net) }}</td><td class="r">{{ \App\Support\Fmt::qty($l->commission_pct) }}</td><td class="r">{{ $money($l->commission) }}</td></tr>
    @empty
        <tr><td colspan="6">Aucune commande livrée sur cette période.</td></tr>
    @endforelse
    <tr class="tot"><td colspan="3">Total : {{ $lignes->count() }} commande(s) livrée(s)</td><td class="r">{{ $money($lignes->sum('montant_net')) }}</td><td></td><td class="r">{{ $money($lignes->sum('commission')) }}</td></tr>
</table>
<p class="muted">Montants après retours de marchandise. Seules les commandes livrées comptent.</p>
<table class="sig"><tr><td>Signature du responsable</td><td class="r">Signature du prévendeur</td></tr></table>
</body>
</html>
