@if (\App\Models\Societe::current()->country_code === 'MA' && \App\Support\Plans::premium())
<div class="mt-1">
    <button type="button" wire:click="lookupCompany" wire:loading.attr="disabled" wire:target="lookupCompany" class="text-xs font-semibold text-zinc-900 underline decoration-amber-400 decoration-2 underline-offset-2">Chercher dans l’annuaire</button>
    <span wire:loading wire:target="lookupCompany" class="text-xs text-gray-500">Recherche en cours…</span>
    @if ($companyMsg !== '') <p class="mt-1 text-xs text-gray-600">{{ $companyMsg }}</p> @endif
    @if (str_contains($companyMsg, 'introuvable') && trim($name) !== '')
        <p class="mt-1 text-xs"><a href="https://www.google.com/search?q={{ urlencode(trim($name).' ICE RC société Maroc') }}" target="_blank" rel="noopener" class="font-semibold text-zinc-900 underline decoration-amber-400 decoration-2 underline-offset-2">Chercher « {{ trim($name) }} » sur Google</a> <span class="text-gray-500">(souvent la fiche est sur Charika), puis copiez l’ICE ici.</span></p>
    @endif
    @foreach ($companyResults as $i => $c)
        <div class="mt-1 flex items-start justify-between gap-2 rounded-md border border-gray-200 bg-white p-2 text-xs">
            <div class="min-w-0">
                <p class="font-semibold text-gray-900">{{ $c['nom'] }}@if ($c['forme_juridique']) <span class="font-normal text-gray-500">· {{ $c['forme_juridique'] }}</span>@endif</p>
                <p class="text-gray-600">ICE {{ $c['ice'] ?? 'non trouvé' }}@if ($c['ice_refused']) <span class="text-amber-700">(ICE refusé : clé incorrecte)</span>@endif @if ($c['rc']) · RC {{ $c['rc'] }}@endif</p>
                <p class="text-gray-500">{{ implode(', ', array_filter([$c['adresse'], $c['ville']])) }} · <a href="{{ $c['source'] }}" target="_blank" rel="noopener nofollow" class="underline">source</a></p>
            </div>
            <button type="button" wire:click="pickCompany({{ $i }})" class="shrink-0 rounded-md bg-[#ffcc00] px-2 py-1 font-semibold text-zinc-900">Choisir</button>
        </div>
    @endforeach
</div>
@endif
