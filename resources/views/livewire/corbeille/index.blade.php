<div class="py-6 px-4 sm:px-6 lg:px-8">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Corbeille</h1>
            <p class="text-sm text-gray-500">Ce qui a été supprimé (ventes, achats, clients, fournisseurs, produits). Seul l’administrateur peut le remettre en place.</p>
        </div>
        <select wire:model.live="type" class="rounded-md border-gray-300 text-sm" aria-label="Type de document">
            <option value="">Tout</option>
            @foreach ($types as $k => [$label])<option value="{{ $k }}">{{ $label }}</option>@endforeach
        </select>
    </div>

    @if (session('success'))<p class="mb-3 rounded-md bg-green-50 px-3 py-2 text-sm font-semibold text-green-800">{{ session('success') }}</p>@endif

    <div class="bg-white border border-gray-200 rounded-xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="text-xs text-gray-500">
                    <tr><th class="px-4 py-3 text-start font-medium">Document</th><th class="px-4 py-3 text-start font-medium">Client / fournisseur</th><th class="px-4 py-3 text-end font-medium">Montant</th><th class="px-4 py-3 text-start font-medium">Supprimé</th><th class="px-4 py-3"></th></tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($rows as $r)
                        <tr wire:key="trash-{{ $r['type'] }}-{{ $r['id'] }}" class="{{ $loop->even ? 'bg-[#fffbeb]' : 'bg-white' }}">
                            <td class="px-4 py-3"><span class="block font-semibold text-gray-900">{{ $r['numero'] }}</span><span class="block text-xs text-gray-500">{{ $r['label'] }}</span></td>
                            <td class="px-4 py-3 text-gray-800">{{ $r['client'] }}</td>
                            <td class="px-4 py-3 text-end tabular-nums font-semibold">{{ $r['montant'] ? \App\Support\Fmt::money($r['montant']) : '' }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-gray-700">{{ $r['le']?->format('d/m/Y H:i') }}<span class="block text-xs text-gray-500">par {{ $noms[$r['par']] ?? '—' }}</span></td>
                            <td class="px-4 py-3 text-end">
                                <button type="button" wire:click="restaurer('{{ $r['type'] }}', {{ $r['id'] }})" wire:confirm="Remettre en place ?" data-sp="corbeille-restaurer"
                                        class="inline-flex items-center h-8 px-3 rounded-md bg-[#16a34a] text-white text-xs font-bold hover:bg-[#15803d]">Restaurer</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-10 text-center text-sm text-gray-400">La corbeille est vide.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
