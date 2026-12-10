{{-- one loading slip, model of the Bendib « BON DE CHARGE » (2026-12-10): title + logo, two boxes, three boxes, company, table, signatures --}}
@php
    $bl = $bc->bonLivraison;
    $bls = $bl ? collect([$bl]) : $bc->bonLivraisons;      // manual slip: several delivery notes
    $clientsList = $bls->map(fn ($b) => $b->client)->filter()->unique('id');
    $client = $clientsList->count() === 1 ? $clientsList->first() : null;
    $clientNames = $clientsList->map(fn ($c) => trim(($c->name ?? '').' '.($c->prenom ?? '')))->filter()->implode(', ');
    $blDates = $bls->map(fn ($b) => $b->date?->format('d/m/Y'))->filter()->unique()->implode(', ');
    $phones = implode(' / ', array_filter([$societe->phone, $societe->phone2]));
    $qty = fn ($v) => $v === null ? '' : \App\Support\Fmt::qty($v);
    $dash = fn ($v) => filled($v) ? $v : '-';
@endphp
<table class="bc-top">
    <tr>
        <td class="bc-title">BON DE CHARGE</td>
        <td class="bc-logo">@if ($societe->logoDataUri())<img src="{{ $societe->logoDataUri() }}">@endif</td>
    </tr>
</table>

<table class="bc-boxes">
    <tr>
        <td style="width:50%; padding-right:6px;">
            <div class="bc-box">
                <p><span class="k">N° Bon :</span> <b>{{ $bc->numero }}</b></p>
                <p><span class="k">Date :</span> <b>{{ $bc->date?->format('d/m/Y') }}</b></p>
                <p><span class="k">{{ $bls->count() > 1 ? 'Bons de livraison :' : 'Bon de livraison :' }}</span> {{ $dash($bls->pluck('numero')->implode(', ')) }}</p>
                <p><span class="k">Date bon de livraison :</span> {{ $dash($blDates) }}</p>
            </div>
        </td>
        <td style="width:50%; padding-left:6px;">
            <div class="bc-box">
                <p><span class="k">{{ $clientsList->count() > 1 ? 'Clients :' : 'Client :' }}</span> <b>{{ $dash($clientNames) }}</b></p>
                <p><span class="k">ICE :</span> {{ $dash($client?->ice) }}</p>
                <p><span class="k">Tél :</span> {{ $dash($client?->phone) }}</p>
                <p><span class="k">Adresse :</span> {{ $dash($client?->address) }}</p>
            </div>
        </td>
    </tr>
</table>

<table class="bc-boxes" style="margin-top:8px;">
    <tr>
        <td style="width:33.3%; padding-right:5px;"><div class="bc-box bc-small"><span class="k">Chauffeur :</span> {{ $dash($bc->chauffeur) }}</div></td>
        <td style="width:33.3%; padding:0 2px;"><div class="bc-box bc-small"><span class="k">Immatriculation :</span> {{ $dash($bc->vehicule) }}</div></td>
        <td style="width:33.3%; padding-left:5px;"><div class="bc-box bc-small"><span class="k">Commercial :</span> {{ $dash($bc->commercial) }}</div></td>
    </tr>
</table>

<div class="bc-co">
    <p class="n">{{ $societe->name }}</p>
    @if ($societe->address)<p>{{ $societe->address }}</p>@endif
    @if ($societe->city && ! str_contains(mb_strtolower((string) $societe->address), mb_strtolower($societe->city)))<p>{{ $societe->city }}</p>@endif
    <p>Tél : {{ $phones ?: '' }}</p>
</div>

<table class="bc-items">
    <thead>
        <tr>
            <th style="width:6%;">#</th>
            <th>Désignation</th>
            <th style="width:16%;">Qté demandée</th>
            <th style="width:11%;">Unité</th>
            <th style="width:16%;">Qté chargée</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($bc->lignes as $l)
            <tr>
                <td class="c">{{ $loop->iteration }}</td>
                <td>{{ $l->designation }}@if ($l->detail)<br><small>{{ $l->detail }}</small>@endif</td>
                <td class="c">{{ $qty($l->quantite_commandee) }}</td>
                <td class="c">{{ \App\Support\Units::short($l->unite) ?: '-' }}</td>
                <td class="c"><b>{{ $qty($l->quantite_chargee) }}</b></td>
            </tr>
        @endforeach
    </tbody>
</table>

@if ($bc->notes)<div class="small"><strong>Notes :</strong> {{ $bc->notes }}</div>@endif

<table class="bc-sign">
    <tr>
        <td style="width:50%;"><div class="line"></div>Signature chauffeur</td>
        <td style="width:50%;"><div class="line"></div>Signature responsable</td>
    </tr>
</table>
