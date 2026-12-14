{{-- date + hour, client + company number, number and price list of one row (2026-12-08) --}}
@props(['doc', 'party' => null, 'sousDate' => null])
@php $tiers = $party ?? $doc->client; $nom = $party ? $party->name : \App\Support\SalesLists::clientLabel($doc->client); @endphp
@php
    $country = strtoupper((string) \App\Models\Societe::current()?->country_code);
    $zone = ['MA' => 'Africa/Casablanca', 'FR' => 'Europe/Paris', 'BE' => 'Europe/Brussels', 'CH' => 'Europe/Zurich', 'LU' => 'Europe/Luxembourg',
        'SN' => 'Africa/Dakar', 'CI' => 'Africa/Abidjan', 'CM' => 'Africa/Douala', 'TN' => 'Africa/Tunis', 'DZ' => 'Africa/Algiers'][$country] ?? 'Africa/Casablanca';
    $idLabel = \App\Support\Countries::for(\App\Models\Societe::current())['client'];
@endphp
<td class="px-3 py-3 whitespace-nowrap text-gray-700">{{ $doc->date->format('d/m/Y') }}<span class="block text-xs text-gray-500">{{ $sousDate ?? $doc->created_at?->timezone($zone)->format('H:i') }}</span>@if ($par = \App\Support\Createurs::nom($doc))<span class="block text-xs text-gray-500" title="Créé par">par {{ $par }}</span>@endif</td>
<td class="px-3 py-3 min-w-[7.5rem]">
    <span class="block font-semibold text-gray-900">{{ $nom }}</span>
    <span class="block text-xs text-gray-400">{{ $tiers?->phone ?: '—' }}</span>
    <span class="block text-xs text-gray-400 whitespace-nowrap">{{ $idLabel }} : {{ $tiers?->ice ?: '—' }}</span>
</td>
