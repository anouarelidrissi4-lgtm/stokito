<div class="py-6 px-4 sm:px-6 lg:px-8 space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">{{ $fournisseur->name }}</h1>
            <p class="text-sm text-gray-500">{{ $fournisseur->phone }} {{ $fournisseur->email ? '· '.$fournisseur->email : '' }}</p>
        </div>
        <a href="{{ route('soldes-fournisseurs.index') }}" wire:navigate class="text-sm text-gray-500 hover:underline">&larr; Retour</a>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="bg-white rounded-xl shadow p-5">
            <div class="text-sm text-gray-500 mb-1">Solde du (par nous)</div>
            <div class="text-2xl font-bold {{ $fournisseur->solde() > 0 ? 'text-red-600' : 'text-gray-900' }}">{{ \App\Support\Fmt::money($fournisseur->solde()) }}</div>
        </div>
        <div class="bg-white rounded-xl shadow p-5">
            <div class="text-sm text-gray-500 mb-1">{{ \App\Support\Countries::for(\App\Models\Societe::current())['client'] }}</div>
            <div class="text-lg font-semibold text-gray-900">{{ $fournisseur->ice ?: '-' }}</div>
        </div>
    </div>

    @php $u = auth()->user(); $field = 'rounded-md border-gray-300 text-sm'; $btn = 'inline-flex items-center gap-1.5 h-10 px-4 rounded-lg text-sm font-semibold'; $money = fn ($v) => \App\Support\Fmt::money($v); $droit = $u->hasPermission('gestion_reglements_fournisseurs'); @endphp
    <div class="flex flex-wrap gap-2">
        @if ($droit)<button type="button" wire:click="toggleOperation" data-sp="operation-open" class="{{ $btn }} border border-zinc-300 bg-white text-zinc-900 hover:border-zinc-900">+ Opération</button>@endif
        <a href="{{ route('dossier-fournisseurs.pdf', $fournisseur->id) }}" target="_blank" rel="noopener" class="{{ $btn }} bg-[#d92d20] text-white hover:bg-[#b42318]"><x-sp-icon name="printer" class="w-4 h-4" /> Imprimer (PDF)</a>
    </div>

    {{-- a line typed by hand: old debt or old payment of the notebook (2027-01-01) --}}
    @if ($opOpen && $droit)
        <form wire:submit="addOperation" data-sp="operation-form" class="bg-white shadow rounded-lg p-4">
            <div class="flex flex-wrap items-start gap-3">
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">Date</label>
                    <input wire:model="opDate" type="date" class="{{ $field }}">
                    @error('opDate') <p class="text-red-600 text-xs">{{ $message }}</p> @enderror
                </div>
                <div class="flex-1 min-w-[14rem]">
                    <label class="block text-xs font-medium text-gray-500 mb-1">Détail</label>
                    <input wire:model="opLibelle" type="text" maxlength="150" placeholder="Ex. : ancien bon n° 123, avance en espèces" class="{{ $field }} w-full">
                    @error('opLibelle') <p class="text-red-600 text-xs">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">Montant</label>
                    <input wire:model="opMontant" type="number" step="0.01" min="0.01" inputmode="decimal" class="{{ $field }} w-36">
                    @error('opMontant') <p class="text-red-600 text-xs">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">Type</label>
                    <select wire:model="opSens" class="{{ $field }}">
                        <option value="debit">Je lui dois</option>
                        <option value="credit">Je l’ai payé</option>
                    </select>
                </div>
            </div>
            <div class="mt-3 flex flex-wrap items-center gap-3">
                <button type="submit" class="{{ $btn }} bg-[#16a34a] text-white hover:bg-[#15803d]">Ajouter</button>
                <button type="button" wire:click="toggleOperation" class="h-10 px-2 text-sm text-gray-600 underline">Fermer</button>
                <p class="text-xs text-gray-500">Pour l’historique : ne touche ni le stock ni la caisse. Un paiement fait aujourd’hui se saisit avec « Règlements fournisseurs ».</p>
            </div>
        </form>
    @endif

    {{-- ledger: every purchase and payment with what is left (2027-01-01) --}}
    <div class="bg-white rounded-xl shadow overflow-hidden" data-sp="ledger-supplier">
        <div class="sp-band px-5 py-3 border-b bg-gray-50"><h3 class="font-semibold text-gray-800">Grand livre</h3></div>
        <div class="hidden md:block overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-xs text-gray-500">
                    <tr>
                        <th class="px-4 py-2.5 text-start font-semibold">Date</th>
                        <th class="px-4 py-2.5 text-start font-semibold">Élément</th>
                        <th class="px-4 py-2.5 text-start font-semibold">Référence</th>
                        <th class="px-4 py-2.5 text-end font-semibold">Achats / dû</th>
                        <th class="px-4 py-2.5 text-end font-semibold">Payé</th>
                        <th class="px-4 py-2.5 text-end font-semibold">Reste à payer</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($ledger['rows'] as $r)
                        <tr wire:key="glf-{{ $r['kind'] }}-{{ $r['id'] }}">
                            <td class="px-4 py-2.5 whitespace-nowrap text-gray-700">{{ $r['date']?->format('d/m/Y') }}</td>
                            <td class="px-4 py-2.5 text-gray-900">{{ $r['element'] }}@if (! empty($r['detail']))<span class="block text-xs text-gray-400">{{ $r['detail'] }}</span>@endif
                                @if ($r['kind'] === 'operation' && $droit)<button type="button" wire:click="deleteOperation({{ $r['id'] }})" wire:confirm="Supprimer cette ligne ?" class="block text-xs text-red-600 underline">Supprimer</button>@endif
                            </td>
                            <td class="px-4 py-2.5 whitespace-nowrap text-gray-700">{{ $r['ref'] }}</td>
                            <td class="px-4 py-2.5 text-end tabular-nums font-semibold text-red-600">{{ $r['debit'] > 0 ? $money($r['debit']) : '-' }}</td>
                            <td class="px-4 py-2.5 text-end tabular-nums font-semibold text-green-700">{{ $r['credit'] > 0 ? $money($r['credit']) : '-' }}</td>
                            <td class="px-4 py-2.5 text-end tabular-nums font-bold text-gray-900">{{ $money($r['balance']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-sm text-gray-400">Aucune opération.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="md:hidden divide-y divide-gray-100">
            @forelse ($ledger['rows'] as $r)
                <div class="px-4 py-3" wire:key="glfm-{{ $r['kind'] }}-{{ $r['id'] }}">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-gray-900">{{ $r['element'] }}</p>
                            <p class="text-xs text-gray-500">{{ $r['date']?->format('d/m/Y') }} · {{ $r['ref'] }}</p>
                            @if ($r['kind'] === 'operation' && $droit)<button type="button" wire:click="deleteOperation({{ $r['id'] }})" wire:confirm="Supprimer cette ligne ?" class="text-xs text-red-600 underline">Supprimer</button>@endif
                        </div>
                        <p class="text-sm font-bold tabular-nums {{ $r['debit'] > 0 ? 'text-red-600' : 'text-green-700' }}">{{ $r['debit'] > 0 ? '+ '.$money($r['debit']) : '− '.$money($r['credit']) }}</p>
                    </div>
                    <p class="mt-1 text-right text-xs text-gray-500">Reste à payer <span class="font-semibold text-gray-900 tabular-nums">{{ $money($r['balance']) }}</span></p>
                </div>
            @empty
                <div class="px-4 py-8 text-center text-sm text-gray-400">Aucune opération.</div>
            @endforelse
        </div>
    </div>

    @foreach ([
        ['title' => 'Commandes', 'rows' => $commandes, 'cols' => ['numero', 'date', 'total', 'status']],
        ['title' => 'Factures d’achat', 'rows' => $facturesAchat, 'cols' => ['numero', 'numero_fournisseur', 'date', 'total_ttc', 'montant_paye']],
        ['title' => 'Reglements', 'rows' => $reglements, 'cols' => ['date', 'montant', 'mode']],
        ['title' => 'Avoirs', 'rows' => $avoirs, 'cols' => ['numero', 'date', 'montant', 'motif']],
        ['title' => 'Cheques / Effets', 'rows' => $cheques, 'cols' => ['numero_cheque', 'date_echeance', 'montant', 'status']],
    ] as $section)
        <div class="bg-white rounded-xl shadow overflow-hidden">
            <div class="sp-band px-5 py-3 border-b bg-gray-50">
                <h3 class="font-semibold text-gray-800">{{ $section['title'] }}</h3>
            </div>
            @if ($section['rows']->isEmpty())
                <div class="px-5 py-6 text-center text-sm text-gray-400">Aucun element.</div>
            @else
                <div class="overflow-x-auto">
<table class="min-w-full divide-y divide-gray-100 text-sm">
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($section['rows'] as $row)
                            <tr>
                                @foreach ($section['cols'] as $col)
                                    <td class="px-5 py-2 {{ in_array($col, ['total', 'montant', 'total_ttc', 'montant_paye']) ? 'text-right' : '' }}">
                                        @if (in_array($col, ['total', 'montant', 'total_ttc', 'montant_paye']))
                                            {{ \App\Support\Fmt::money($row->{$col}) }}
                                        @elseif (in_array($col, ['date', 'date_echeance']))
                                            {{ $row->{$col}->format('d/m/Y') }}
                                        @else
                                            {{ $row->{$col} }}
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
</div>
            @endif
        </div>
    @endforeach
</div>
