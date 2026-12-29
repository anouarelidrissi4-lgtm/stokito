@php $me = auth()->user(); @endphp
<x-row-actions>
    <button type="button" wire:click="toggleDetails({{ $c->id }})" class="md:!hidden"><x-sp-icon name="eye" class="w-4 h-4 shrink-0 text-zinc-500" /> {{ in_array($c->id, $openDetails) ? 'Cacher les articles' : 'Voir les articles' }}</button>
    <a href="{{ route('commandes-clients.pdf', $c->id) }}" target="_blank" rel="noopener"><x-sp-icon name="printer" class="w-4 h-4 shrink-0 text-zinc-500" /> Imprimer</a>
    <a href="{{ route('commandes-clients.pdf', [$c->id, 'format' => 'a5']) }}" target="_blank" rel="noopener"><x-sp-icon name="printer" class="w-4 h-4 shrink-0 text-zinc-500" /> Imprimer A5</a>
    @if ($c->status === 'attente' && $me->hasPermission('bl_creer'))
    <a href="{{ route('bon-livraisons.create', ['commande' => $c->id]) }}" wire:navigate class="!font-semibold"><x-sp-icon name="truck" class="w-4 h-4 shrink-0 text-zinc-500" /> Livrer</a>
    <a href="{{ route('commandes-clients.edit', $c->id) }}" wire:navigate><x-sp-icon name="pencil" class="w-4 h-4 shrink-0 text-zinc-500" /> Modifier</a>
    <button type="button" wire:click="changer({{ $c->id }}, 'annulee')" wire:confirm="Annuler cette commande ?"><x-sp-icon name="doc" class="w-4 h-4 shrink-0 text-zinc-500" /> Annuler la commande</button>
    @elseif ($c->status === 'annulee' && $me->hasPermission('bl_creer'))
    <button type="button" wire:click="changer({{ $c->id }}, 'attente')"><x-sp-icon name="check" class="w-4 h-4 shrink-0 text-zinc-500" /> Rouvrir</button>
    @endif
    @if ($me->hasPermission('bl_supprimer'))
    <button type="button" wire:click="supprimer({{ $c->id }})" wire:confirm="Supprimer cette commande ?" class="!text-[#b42318] border-t border-[#e3e0d8]"><x-sp-icon name="trash" class="w-4 h-4 shrink-0" /> Supprimer</button>
    @endif
</x-row-actions>
