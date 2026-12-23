{{-- Rapport de chantier (2026-12-23): what the site brought in and cost, with the lines behind. --}}
@php
    $money = fn ($v) => number_format((float) $v, 2, ',', ' ');
    $c2 = $societe->pdfColors();
    $num = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', ' '), '0'), ',');
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Rapport de chantier — {{ $c->nom }}</title>
<style>
    @page { margin: 26px 30px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #222; }
    .soc { font-size: 13px; font-weight: bold; }
    .muted { color: #666; }
    h1 { text-align: center; font-size: 17px; margin: 18px 0 4px; }
    .bar { height: 3px; width: 120px; margin: 0 auto 14px; background: {{ $c2['accent'] }}; }
    h2 { font-size: 12px; margin: 16px 0 4px; }
    table { width: 100%; border-collapse: collapse; }
    th { background: {{ $c2['accent'] }}; color: {{ $c2['on'] }}; text-align: left; padding: 6px 7px; font-size: 10.5px; }
    td { padding: 5px 7px; border-bottom: 1px solid #e5e5e5; }
    .r { text-align: right; }
    tr.tot td { font-weight: bold; background: {{ $c2['tint'] }}; border-bottom: 0; }
    .neg { color: #b91c1c; }
</style>
</head>
<body>
<div class="soc">{{ $societe->name }}</div>
<div class="muted">{{ collect([$societe->address, $societe->city, $societe->phone])->filter()->implode(' · ') }}</div>
<h1>Rapport de chantier</h1>
<div class="bar"></div>
<p style="text-align:center"><b>{{ $c->nom }}</b><br><span class="muted">{{ collect([$c->client?->name, $c->adresse, $c->date_debut?->format('d/m/Y'), $c->date_fin?->format('d/m/Y')])->filter()->implode(' · ') }}</span></p>

<h2>Résumé (HT, {{ $societe->currency }})</h2>
<table>
    <tr><td>Facturé</td><td class="r">{{ $money($s['revenus_ht']) }}</td></tr>
    <tr><td>Encaissé (TTC)</td><td class="r">{{ $money($s['encaisse']) }}</td></tr>
    <tr><td>Reste à encaisser (TTC)</td><td class="r">{{ $money($s['reste']) }}</td></tr>
    <tr><td>Achats fournisseurs</td><td class="r">{{ $money($s['achats']) }}</td></tr>
    <tr><td>Dépenses</td><td class="r">{{ $money($s['depenses']) }}</td></tr>
    <tr><td>Main d’œuvre</td><td class="r">{{ $money($s['main_oeuvre']) }}</td></tr>
    <tr><td>Sorties de stock</td><td class="r">{{ $money($s['sorties']) }}</td></tr>
    <tr class="tot"><td>Coûts</td><td class="r">{{ $money($s['couts']) }}</td></tr>
    <tr class="tot"><td>Marge</td><td class="r {{ $s['marge'] < 0 ? 'neg' : '' }}">{{ $money($s['marge']) }}</td></tr>
    @if ($s['budget'] !== null)
    <tr><td>Budget</td><td class="r">{{ $money($s['budget']) }} @if ($s['budget_pct'] !== null)({{ $num($s['budget_pct']) }} % utilisé)@endif</td></tr>
    @endif
</table>

@if ($factures->isNotEmpty())
<h2>Factures de vente</h2>
<table><tr><th>N°</th><th>Date</th><th>Client</th><th class="r">HT</th><th class="r">TTC</th></tr>
@foreach ($factures as $f)<tr><td>{{ $f->numero }}</td><td>{{ $f->date?->format('d/m/Y') }}</td><td>{{ $f->client?->name }}</td><td class="r">{{ $money($f->total_ht) }}</td><td class="r">{{ $money($f->total_ttc) }}</td></tr>@endforeach
</table>
@endif

@if ($achats->isNotEmpty())
<h2>Achats fournisseurs</h2>
<table><tr><th>N°</th><th>Date</th><th>Fournisseur</th><th class="r">HT</th><th class="r">TTC</th></tr>
@foreach ($achats as $a)<tr><td>{{ $a->numero }}</td><td>{{ $a->date?->format('d/m/Y') }}</td><td>{{ $a->fournisseur?->name }}</td><td class="r">{{ $money($a->total_ht) }}</td><td class="r">{{ $money($a->total_ttc) }}</td></tr>@endforeach
</table>
@endif

@if ($depenses->isNotEmpty())
<h2>Dépenses</h2>
<table><tr><th>Date</th><th>Libellé</th><th>Catégorie</th><th class="r">HT</th><th class="r">TTC</th></tr>
@foreach ($depenses as $d)<tr><td>{{ $d->date?->format('d/m/Y') }}</td><td>{{ $d->libelle }}</td><td>{{ $d->categorieLabel() }}</td><td class="r">{{ $money($d->montant_ht) }}</td><td class="r">{{ $money($d->montant_ttc) }}</td></tr>@endforeach
</table>
@endif

@if (count($mo['rows']))
<h2>Main d’œuvre</h2>
<table><tr><th>Employé</th><th class="r">Jours</th><th class="r">Tarif / jour</th><th class="r">Coût</th></tr>
@foreach ($mo['rows'] as $r)<tr><td>{{ $r['nom'] }}</td><td class="r">{{ $num($r['jours']) }}</td><td class="r">{{ $money($r['tarif']) }}</td><td class="r">{{ $money($r['cout']) }}</td></tr>@endforeach
</table>
@endif

@if ($sorties->isNotEmpty())
<h2>Sorties de stock</h2>
<table><tr><th>Date</th><th>Produit</th><th class="r">Quantité</th><th class="r">Coût unitaire</th><th class="r">Coût</th></tr>
@foreach ($sorties as $so)<tr><td>{{ $so->date?->format('d/m/Y') }}</td><td>{{ $so->product?->name }}</td><td class="r">{{ $num($so->quantity) }}</td><td class="r">{{ $money($so->cout_unitaire) }}</td><td class="r">{{ $money($so->cout) }}</td></tr>@endforeach
</table>
@endif

<p class="muted" style="margin-top:14px">Rapport du {{ now()->format('d/m/Y') }}. Montants hors taxes sauf mention contraire ; main d’œuvre estimée d’après les jours pointés sur le chantier.</p>
</body>
</html>
