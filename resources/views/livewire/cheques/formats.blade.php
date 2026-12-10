{{-- Superadmin « Formats de chèques » (2026-12-10) --}}
@php
    $zones = \App\Support\ChequeLayout::LABELS;
    $d = fn ($v) => ($v > 0 ? '+' : '').rtrim(rtrim(number_format($v, 1, '.', ''), '0'), '.');
@endphp
<div class="p-4 sm:p-6 lg:p-8 space-y-5 max-w-7xl">
    <div>
        <p class="ind-mono text-xs text-zinc-500">Superadmin</p>
        <h1 class="ind-h text-4xl leading-none mt-1">Formats de chèques</h1>
        <p class="text-sm text-zinc-500 mt-2">Les clients envoient ici leurs positions (jamais la photo). Un format validé devient le point de départ de cette banque pour tous les clients.</p>
    </div>

    <div class="bg-white border border-zinc-200 rounded-xl overflow-hidden">
        <h2 class="px-4 py-3 text-sm font-bold text-zinc-900 border-b border-zinc-200">À vérifier ({{ $attente->count() }})</h2>
        @forelse ($attente as $f)
            @php $fr = \App\Models\Project::find($f->projet_source)?->country_code === 'FR'; $cur = \App\Support\ChequeLayout::champs(null, $f->largeur, $f->hauteur, $fr ? '' : $f->banque); @endphp
            <div wire:key="att-{{ $f->id }}" class="p-4 border-b border-zinc-100 last:border-0 space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <p class="font-semibold text-zinc-900">{{ $f->banque }} <span class="font-normal text-zinc-500">· {{ rtrim(rtrim(number_format($f->largeur, 1, '.', ''), '0'), '.') }} × {{ rtrim(rtrim(number_format($f->hauteur, 1, '.', ''), '0'), '.') }} mm{{ $fr ? ' · France' : '' }}</span></p>
                        <p class="text-xs text-zinc-500">Envoyé le {{ $f->created_at?->format('d/m/Y H:i') }} par {{ $projets[$f->projet_source] ?? 'un client' }}</p>
                    </div>
                    <div class="flex gap-2">
                        <button type="button" wire:click="valider({{ $f->id }})" wire:confirm="Valider ce format pour {{ $f->banque }} ?" class="h-9 px-4 rounded-lg bg-[#16a34a] text-sm font-semibold !text-white hover:bg-[#15803d]">Valider</button>
                        <button type="button" wire:click="refuser({{ $f->id }})" class="h-9 px-4 rounded-lg border border-zinc-300 bg-white text-sm font-semibold text-zinc-700">Refuser</button>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="text-sm">
                        <thead class="text-xs text-zinc-500"><tr><th class="py-1 pe-4 text-start font-semibold">Zone</th><th class="px-3 font-semibold">Gauche</th><th class="px-3 font-semibold">Haut</th><th class="px-3 font-semibold">Largeur</th></tr></thead>
                        <tbody>
                            @foreach ($zones as $k => $label)
                                <tr><td class="py-1 pe-4 text-zinc-800">{{ $label }}</td>
                                    @foreach (['x', 'y', 'w'] as $a)
                                        @php $v = (float) ($f->champs[$k][$a] ?? 0); $diff = $v - (float) $cur[$k][$a]; @endphp
                                        <td class="px-3 tabular-nums text-end">{{ $v }} <span class="text-xs {{ abs($diff) >= 2 ? 'text-amber-700 font-semibold' : 'text-zinc-400' }}">({{ $d($diff) }})</span></td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <p class="text-xs text-zinc-400 mt-1">Entre parenthèses : l’écart (mm) avec le format actuel de cette banque.</p>
                </div>
            </div>
        @empty
            <p class="px-4 py-6 text-sm text-zinc-500">Aucun format en attente.</p>
        @endforelse
    </div>

    <div class="bg-white border border-zinc-200 rounded-xl overflow-hidden">
        <h2 class="px-4 py-3 text-sm font-bold text-zinc-900 border-b border-zinc-200">Formats vérifiés ({{ $valides->count() }})</h2>
        @forelse ($valides as $f)
            <div wire:key="val-{{ $f->id }}" class="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5 border-b border-zinc-100 last:border-0">
                <p class="text-sm text-zinc-900"><span class="font-semibold">{{ $f->banque }}</span> <span class="text-zinc-500">· {{ rtrim(rtrim(number_format($f->largeur, 1, '.', ''), '0'), '.') }} × {{ rtrim(rtrim(number_format($f->hauteur, 1, '.', ''), '0'), '.') }} mm · validé le {{ $f->valide_at?->format('d/m/Y') }}</span></p>
                <button type="button" wire:click="retirer({{ $f->id }})" wire:confirm="Retirer ce format ?" class="text-sm text-red-600 underline">Retirer</button>
            </div>
        @empty
            <p class="px-4 py-6 text-sm text-zinc-500">Aucun format validé pour l’instant : les banques gardent le format approximatif.</p>
        @endforelse
    </div>
</div>
