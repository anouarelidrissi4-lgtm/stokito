<x-row-actions>
    <button type="button" wire:click="toggleDetails({{ $commande->id }})" class="md:!hidden"><x-sp-icon name="eye" class="w-4 h-4 shrink-0 text-zinc-500" /> {{ in_array($commande->id, $openDetails) ? 'Cacher les articles' : 'Voir les articles' }}</button>
    <a href="{{ route('commande-fournisseurs.pdf', $commande->id) }}" target="_blank" rel="noopener"><x-sp-icon name="printer" class="w-4 h-4 shrink-0 text-zinc-500" /> Imprimer</a>
    <a href="{{ route('commande-fournisseurs.pdf', [$commande->id, 'format' => 'a5']) }}" target="_blank" rel="noopener"><x-sp-icon name="printer" class="w-4 h-4 shrink-0 text-zinc-500" /> Imprimer A5</a>
    <a href="{{ route($commande->est_bl ? 'bl-achats.edit' : 'commande-fournisseurs.edit', $commande->id) }}" wire:navigate><x-sp-icon name="pencil" class="w-4 h-4 shrink-0 text-zinc-500" /> Modifier</a>
    @if ($commande->status === 'received' && ! $commande->facture_achat_id)
    <a href="{{ route('factures-achat.create', ['bc' => $commande->id]) }}" wire:navigate class="!font-semibold"><x-sp-icon name="doc" class="w-4 h-4 shrink-0 text-zinc-500" /> Facturer (facture d’achat)</a>
    @elseif ($commande->facture_achat_id)
    <a href="{{ route('factures-achat.edit', $commande->facture_achat_id) }}" wire:navigate><x-sp-icon name="doc" class="w-4 h-4 shrink-0 text-zinc-500" /> Voir la facture d’achat {{ $commande->factureAchat->numero ?? '' }}</a>
    @endif
    @if (! $commande->est_bl && ! $commande->facture_achat_id)
    <button type="button" wire:click="transformer({{ $commande->id }})" wire:confirm="Transformer ce bon de commande en bon de livraison ? La marchandise est reçue ; le stock n’est compté qu’une fois."><x-sp-icon name="truck" class="w-4 h-4 shrink-0 text-zinc-500" /> Transformer en bon de livraison</button>
    @endif
    @if ($commande->status !== 'received')
    <button type="button" wire:click="markReceived({{ $commande->id }})" wire:confirm="Marquer cette commande comme reçue ? Le stock sera mis à jour." class="!font-semibold"><x-sp-icon name="check" class="w-4 h-4 shrink-0 text-zinc-500" /> Marquer reçue</button>
    @endif
    <button type="button" wire:click="delete({{ $commande->id }})" wire:confirm="{{ $commande->est_bl ? 'Supprimer ce bon de livraison ?' : 'Supprimer cette commande ?' }}" class="!text-[#b42318] border-t border-[#e3e0d8]"><x-sp-icon name="trash" class="w-4 h-4 shrink-0" /> Supprimer</button>
</x-row-actions>
