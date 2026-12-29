<x-row-actions>
    <button type="button" wire:click="toggleDetails({{ $f->id }})" class="md:!hidden"><x-sp-icon name="eye" class="w-4 h-4 shrink-0 text-zinc-500" /> {{ in_array($f->id, $openDetails) ? 'Cacher les articles' : 'Voir les articles' }}</button>
    <a href="{{ route('factures-achat.pdf', $f->id) }}" target="_blank" rel="noopener"><x-sp-icon name="printer" class="w-4 h-4 shrink-0 text-zinc-500" /> Imprimer</a>
    <a href="{{ route('factures-achat.pdf', [$f->id, 'format' => 'a5']) }}" target="_blank" rel="noopener"><x-sp-icon name="printer" class="w-4 h-4 shrink-0 text-zinc-500" /> Imprimer A5</a>
    @if ($f->resteAPayer() > 0)
    <a href="{{ route('factures-achat.edit', ['factureId' => $f->id, 'payer' => 1]) }}" wire:navigate class="!font-semibold"><x-sp-icon name="coins" class="w-4 h-4 shrink-0 text-zinc-500" /> Payer</a>
    @endif
    <a href="{{ route('factures-achat.edit', $f->id) }}" wire:navigate><x-sp-icon name="pencil" class="w-4 h-4 shrink-0 text-zinc-500" /> Modifier</a>
    @if ($f->document_path)
    <a href="{{ route('factures-achat.document', $f->id) }}" target="_blank" rel="noopener"><x-sp-icon name="doc" class="w-4 h-4 shrink-0 text-zinc-500" /> Facture du fournisseur (photo / PDF)</a>
    @endif
    <button type="button" wire:click="delete({{ $f->id }})" wire:confirm="Supprimer la facture d’achat {{ $f->numero }} ?" class="!text-[#b42318] border-t border-[#e3e0d8]"><x-sp-icon name="trash" class="w-4 h-4 shrink-0" /> Supprimer</button>
</x-row-actions>
