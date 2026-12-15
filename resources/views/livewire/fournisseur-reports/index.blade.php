<div class="py-6 px-4 sm:px-6 lg:px-8">
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Soldes Fournisseurs</h1>
    </div>

    <x-solde-filter :current="$solde" />

    <div class="bg-white shadow rounded-lg overflow-hidden">
        <div class="sp-band p-4 border-b">
            <x-search-input type="text" placeholder="Rechercher un fournisseur..." class="w-full rounded-md border-gray-300 text-sm" />
        </div>
        <div class="overflow-x-auto">
<table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase"><x-row-check-all />Fournisseur</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Solde du</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Dossier</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse ($fournisseurs as $fournisseur)
                    <tr wire:key="fr-{{ $fournisseur->id }}" class="{{ $loop->even ? 'bg-[#fffbeb]' : 'bg-white' }}">
                        <td class="px-6 py-4 text-sm font-medium text-gray-900"><x-row-check :id="$fournisseur->id" />{{ $fournisseur->name }}</td>
                        <td class="px-6 py-4 text-sm text-right font-semibold {{ $fournisseur->solde_calcule > 0 ? 'text-red-600' : 'text-gray-900' }} whitespace-nowrap">{{ \App\Support\Fmt::money($fournisseur->solde_calcule) }}</td>
                        <td class="px-6 py-4 text-right text-sm">
                            <a href="{{ route('dossier-fournisseurs.show', $fournisseur->id) }}" wire:navigate title="Voir le dossier" class="inline-flex items-center justify-center w-8 h-8 rounded-md border border-zinc-300 bg-white text-zinc-700 hover:bg-[#ffcc00] hover:border-[#ffcc00] hover:text-zinc-900 align-middle"><x-sp-icon name="eye" class="w-4 h-4" /><span class="sr-only">Voir le dossier</span></a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="px-6 py-8 text-center text-sm text-gray-400">Aucun fournisseur.</td></tr>
                @endforelse
            </tbody>
        </table>
</div>
        <x-scroll-more :list="$fournisseurs" />
    </div>
</div>
