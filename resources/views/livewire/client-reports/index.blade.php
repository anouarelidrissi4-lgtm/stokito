<div class="py-6 px-4 sm:px-6 lg:px-8">
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-bold text-gray-900">{{ $pageTitle }}</h1>
    </div>

    @if ($etat !== null)
        <x-list-totals :totals="['Encours total' => \App\Support\Fmt::money($etat['encours']), 'Plafonds autorisés' => \App\Support\Fmt::money($etat['plafond']), 'Bloqués' => (string) $etat['nb_bloques'], 'En alerte' => (string) $etat['nb_alertes']]" />
    @endif

    @if ($soldesTot !== null)
        <x-list-totals :totals="$soldesTot" />
    @endif

    @if ($mode === 'soldes')<x-solde-filter :current="$solde" />@endif

    <div class="bg-white shadow rounded-lg overflow-hidden">
        <x-list-toolbar :print-url="$printUrl" placeholder="Client, prénom, code client…" :dates="false" />
        <div class="hidden md:block overflow-x-auto">
<table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase"><x-row-check-all />Client</th>
                    @if ($mode === 'plafonds')
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Plafond autorisé</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Factures échues</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Non échues</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Chèques / effets en portefeuille</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Encours total</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Solde disponible</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Statut</th>
                    @else
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Téléphone</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Total ventes</th>
                        @if ($marge)<th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Marge</th>@endif
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Total règlements</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Total avoirs</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Solde</th>
                    @endif
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Dossier</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse ($clients as $client)
                    <tr wire:key="cl-{{ $client->id }}" class="{{ $loop->even ? 'bg-[#fffbeb]' : 'bg-white' }}">
                        <td class="px-6 py-4 text-sm font-medium text-gray-900"><x-row-check :id="$client->id" />{{ \App\Support\SalesLists::clientLabel($client) }}@if ($client->code)<span class="block text-xs font-normal text-gray-400">{{ $client->code }}</span>@endif</td>
                        @if ($mode === 'plafonds')
                            @php $p = $client->plafond; @endphp
                            <td class="px-4 py-4 text-sm text-right text-gray-500 whitespace-nowrap tabular-nums">{{ \App\Support\Fmt::money($p['plafond']) }}</td>
                            <td class="px-4 py-4 text-sm text-right whitespace-nowrap tabular-nums {{ $p['echues'] > 0 ? 'text-red-600 font-semibold' : 'text-gray-500' }}">{{ \App\Support\Fmt::money($p['echues']) }}</td>
                            <td class="px-4 py-4 text-sm text-right text-gray-500 whitespace-nowrap tabular-nums">{{ \App\Support\Fmt::money($p['non_echues']) }}</td>
                            <td class="px-4 py-4 text-sm text-right text-gray-500 whitespace-nowrap tabular-nums">{{ \App\Support\Fmt::money($p['cheques']) }}</td>
                            <td class="px-4 py-4 text-sm text-right font-semibold text-gray-900 whitespace-nowrap tabular-nums">{{ \App\Support\Fmt::money($p['encours']) }}</td>
                            <td class="px-4 py-4 text-sm text-right font-semibold whitespace-nowrap tabular-nums {{ $p['dispo'] < 0 ? 'text-red-600' : 'text-green-700' }}">{{ \App\Support\SalesLists::signed($p['dispo'], fn ($v) => \App\Support\Fmt::money($v)) }}</td>
                            <td class="px-4 py-4 text-sm whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5 text-xs font-semibold px-2 py-0.5 rounded {{ ['normal' => 'bg-green-100 text-green-800', 'alerte' => 'bg-amber-100 text-amber-800', 'bloque' => 'bg-red-100 text-red-700'][$p['statut']] }}" data-sp="plafond-statut"><span class="w-2 h-2 rounded-full {{ ['normal' => 'bg-green-600', 'alerte' => 'bg-amber-500', 'bloque' => 'bg-red-600'][$p['statut']] }}"></span>{{ \App\Support\SalesLists::PLAFOND_STATUTS[$p['statut']] }}</span>
                            </td>
                        @else
                        <td class="px-4 py-4 text-sm text-gray-500 whitespace-nowrap">{{ $client->phone ?: '-' }}</td>
                        <td class="px-4 py-4 text-sm text-right text-gray-500 whitespace-nowrap tabular-nums">{{ \App\Support\Fmt::money($client->figs['ventes']) }}</td>
                        @if ($marge)<td class="px-4 py-4 text-sm text-right text-gray-500 whitespace-nowrap tabular-nums">{{ \App\Support\Fmt::money($client->figs['marge']) }}</td>@endif
                        <td class="px-4 py-4 text-sm text-right text-gray-500 whitespace-nowrap tabular-nums">{{ \App\Support\Fmt::money($client->figs['reglements']) }}</td>
                        <td class="px-4 py-4 text-sm text-right text-gray-500 whitespace-nowrap tabular-nums">{{ \App\Support\Fmt::money($client->figs['avoirs']) }}</td>
                        <td class="px-6 py-4 text-sm text-right font-semibold {{ $client->isOverCreditLimit() ? 'text-red-600' : 'text-gray-900' }}">
                            {{ \App\Support\Fmt::money($client->solde_calcule) }}
                            @if ($client->isOverCreditLimit())
                                <span class="ml-1 text-xs bg-red-100 text-red-700 px-1.5 py-0.5 rounded">Depasse</span>
                            @endif
                        </td>
                        @endif
                        <td class="px-6 py-4 text-right text-sm">
                            <a href="{{ route('dossier-clients.show', $client->id) }}" wire:navigate title="Voir le dossier" class="inline-flex items-center justify-center w-8 h-8 rounded-md border border-zinc-300 bg-white text-zinc-700 hover:bg-[#ffcc00] hover:border-[#ffcc00] hover:text-zinc-900 align-middle"><x-sp-icon name="eye" class="w-4 h-4" /><span class="sr-only">Voir le dossier</span></a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="px-6 py-8 text-center text-sm text-gray-400">Aucun client.</td></tr>
                @endforelse
            </tbody>
            @if ($etat !== null && $clients->count())
                <tfoot class="bg-gray-50 font-semibold text-sm text-gray-900" data-sp="plafonds-total">
                    <tr>
                        <td class="px-6 py-3">TOTAL</td>
                        <td class="px-4 py-3 text-right tabular-nums whitespace-nowrap">{{ \App\Support\Fmt::money($etat['plafond']) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums whitespace-nowrap">{{ \App\Support\Fmt::money($etat['echues']) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums whitespace-nowrap">{{ \App\Support\Fmt::money($etat['non_echues']) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums whitespace-nowrap">{{ \App\Support\Fmt::money($etat['cheques']) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums whitespace-nowrap">{{ \App\Support\Fmt::money($etat['encours']) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums whitespace-nowrap">{{ \App\Support\SalesLists::signed($etat['dispo'], fn ($v) => \App\Support\Fmt::money($v)) }}</td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
            @endif
        </table>
</div>

        {{-- phone (2026-11-27): one card per client --}}
        <div class="md:hidden divide-y divide-gray-100" data-sp="client-reports-phone">
            @forelse ($clients as $client)
                @php
                    $over = $client->isOverCreditLimit();
                    $limit = (float) $client->credit_limit;
                    $pct = $limit > 0 ? min(100, max(0, round($client->solde_calcule / $limit * 100))) : null;
                @endphp
                <a href="{{ route('dossier-clients.show', $client->id) }}" wire:navigate wire:key="cl-m-{{ $client->id }}" class="block p-4 active:bg-gray-50">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-semibold text-gray-900 truncate">{{ \App\Support\SalesLists::clientLabel($client) }}</p>
                            <p class="text-xs text-gray-400">{{ implode(' · ', array_filter([$client->code, $client->phone])) }}</p>
                        </div>
                        <div class="text-right shrink-0">
                            <p class="text-base font-bold tabular-nums {{ $over ? 'text-red-600' : 'text-gray-900' }}">{{ \App\Support\Fmt::money($client->solde_calcule) }}</p>
                            @if ($mode === 'plafonds')
                                <span class="text-[11px] font-semibold px-1.5 py-0.5 rounded {{ ['normal' => 'bg-green-100 text-green-800', 'alerte' => 'bg-amber-100 text-amber-800', 'bloque' => 'bg-red-100 text-red-700'][$client->plafond['statut']] }}">{{ \App\Support\SalesLists::PLAFOND_STATUTS[$client->plafond['statut']] }}</span>
                            @elseif ($over)<span class="text-[11px] font-semibold bg-red-100 text-red-700 px-1.5 py-0.5 rounded">Dépassé</span>@endif
                        </div>
                    </div>
                    @if ($pct !== null)
                        <div class="mt-3">
                            <div class="flex justify-between text-xs text-gray-500"><span>Plafond {{ \App\Support\Fmt::money($limit) }}</span><span>{{ $pct }} %</span></div>
                            <div class="mt-1 h-1.5 rounded-full bg-gray-200"><div class="h-1.5 rounded-full {{ $over ? 'bg-red-500' : 'bg-[#ffcc00]' }}" style="width: {{ $pct }}%"></div></div>
                        </div>
                    @endif
                    @if ($mode === 'plafonds')
                        <p class="mt-2 text-xs text-gray-500">Échues {{ \App\Support\Fmt::money($client->plafond['echues']) }} · Chèques en portefeuille {{ \App\Support\Fmt::money($client->plafond['cheques']) }} · Disponible {{ \App\Support\SalesLists::signed($client->plafond['dispo'], fn ($v) => \App\Support\Fmt::money($v)) }}</p>
                    @endif
                    <p class="mt-2 text-xs font-semibold text-zinc-700">Voir dossier →</p>
                </a>
            @empty
                <div class="px-6 py-8 text-center text-sm text-gray-400">Aucun client.</div>
            @endforelse
        </div>
        <x-scroll-more :list="$clients" />
    </div>
</div>
