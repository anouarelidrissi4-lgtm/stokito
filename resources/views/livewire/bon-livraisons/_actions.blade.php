<x-row-actions :compact="$compact ?? false">
    <button type="button" wire:click="toggleDetails({{ $bl->id }})" class="md:!hidden"><x-sp-icon name="eye" class="w-4 h-4 shrink-0 text-zinc-500" /> {{ in_array($bl->id, $openDetails) ? 'Cacher les articles' : 'Voir les articles' }}</button>
    @php
        $duBl = $bl->situationPaiement()['reste'];
        $regler = $bl->facture
            ? (auth()->user()->hasPermission('gestion_reglements_clients') ? route('reglements-clients.create', $bl->facture->id) : null)
            : (auth()->user()->hasPermission('bl_edition') ? route('bon-livraisons.edit', [$bl->id, 'regler' => 1]) : null);
    @endphp
    @if ($duBl > 0.009 && $regler)
        <a href="{{ $regler }}" wire:navigate data-sp="bl-regler" class="!font-semibold"><x-sp-icon name="coins" class="w-4 h-4 shrink-0 text-zinc-500" /> Régler</a>
    @endif
    @if (\App\Support\Chargement::enabled() && $bl->chargementAuto && auth()->user()->hasPermission('bons_chargement'))
        <a href="{{ route('bons-de-chargement.show', $bl->chargementAuto->id) }}" wire:navigate><x-sp-icon name="truck" class="w-4 h-4 shrink-0 text-zinc-500" /> Bon de chargement</a>
    @endif
    @if ($bl->status === 'draft')
        <button type="button" wire:click="markDelivered({{ $bl->id }})" wire:confirm="Marquer ce bon comme livré ? Les quantités seront retirées du stock." class="!font-semibold"><x-sp-icon name="check" class="w-4 h-4 shrink-0 text-zinc-500" /> Marquer livré</button>
    @endif
    @if ($bl->facture)
        <a href="{{ route('factures.edit', $bl->facture->id) }}" wire:navigate><x-sp-icon name="doc" class="w-4 h-4 shrink-0 text-zinc-500" /> Voir la facture {{ $bl->facture->numero }}</a>
        @if (auth()->user()->hasPermission('bl_facturer') && $bl->facture->peutEtreRefacturee())
            <a href="{{ route('factures.create', ['blId' => $bl->id]) }}" wire:navigate class="!font-semibold" title="La facture est entièrement annulée par un avoir"><x-sp-icon name="doc" class="w-4 h-4 shrink-0 text-zinc-500" /> Refacturer</a>
        @endif
    @elseif (auth()->user()->hasPermission('bl_facturer'))
        <a href="{{ route('factures.create', ['blId' => $bl->id]) }}" wire:navigate class="!font-semibold"><x-sp-icon name="doc" class="w-4 h-4 shrink-0 text-zinc-500" /> Facturer</a>
    @endif
    @if (auth()->user()->hasPermission('bl_creer'))
        <button type="button" wire:click="duplicate({{ $bl->id }})"><x-sp-icon name="copy" class="w-4 h-4 shrink-0 text-zinc-500" /> Dupliquer</button>
    @endif
    <a href="{{ route('bon-livraisons.edit', $bl->id) }}" wire:navigate><x-sp-icon name="pencil" class="w-4 h-4 shrink-0 text-zinc-500" /> Modifier</a>
    <a href="{{ route('bon-livraisons.pdf', $bl->id) }}" target="_blank" rel="noopener"><x-sp-icon name="printer" class="w-4 h-4 shrink-0 text-zinc-500" /> Imprimer</a>
    <a href="{{ route('bon-livraisons.pdf', [$bl->id, 'format' => 'a5']) }}" target="_blank" rel="noopener"><x-sp-icon name="printer" class="w-4 h-4 shrink-0 text-zinc-500" /> Imprimer A5</a>
    <a href="{{ route('bon-livraisons.pdf', [$bl->id, 'sans_prix' => 1]) }}" target="_blank" rel="noopener"><x-sp-icon name="printer" class="w-4 h-4 shrink-0 text-zinc-500" /> Imprimer sans prix</a>
    <a href="{{ route('bon-livraisons.ticket', $bl->id) }}" target="_blank" rel="noopener"><x-sp-icon name="receipt" class="w-4 h-4 shrink-0 text-zinc-500" /> Ticket 80 mm</a>
    @if (! $bl->facture && $bl->status === 'delivered' && auth()->user()->hasPermission('bl_creer'))
        <a href="{{ route('retours-clients.index', ['bl' => $bl->id]) }}" wire:navigate><x-sp-icon name="truck" class="w-4 h-4 shrink-0 text-zinc-500" /> Retour de marchandise</a>
    @endif
    @if (auth()->user()->hasPermission('bl_supprimer'))
        <button type="button" wire:click="delete({{ $bl->id }})" wire:confirm="Supprimer ce bon de livraison ?" class="!text-[#b42318] border-t border-[#e3e0d8]"><x-sp-icon name="trash" class="w-4 h-4 shrink-0" /> Supprimer</button>
    @endif
</x-row-actions>
