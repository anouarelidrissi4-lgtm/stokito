{{-- Écrire et imprimer un chèque (2026-12-08). The preview uses the same millimetres and the same line cuts as the PDF. --}}
@php
    $field = 'w-full rounded-md border-gray-300 text-sm';
    $lbl = 'block text-xs font-medium text-zinc-700 mb-1';
    $L = max(1, (float) $largeur);
    $H = max(1, (float) $hauteur);
    // what to show in a zone that has nothing to print yet
    $vide = ['chiffres' => 'montant', 'lettres1' => 'montant en lettres', 'lettres2' => '2e ligne', 'beneficiaire' => 'bénéficiaire', 'lieu' => 'lieu', 'date' => 'date'];
@endphp
<div class="py-6 px-4 sm:px-6 lg:px-8 max-w-6xl">
    <h1 class="text-2xl font-bold text-gray-900 mb-1">Écrire un chèque</h1>
    <p class="text-sm text-gray-500 mb-4">Tapez le montant une seule fois : Stokito l’écrit en lettres et imprime le tout sur le chèque de votre banque.</p>

    <form wire:submit="remplir" class="bg-white shadow rounded-lg p-4 mb-3">
        <label for="ec-saisie" class="{{ $lbl }}">Saisie rapide : tout sur une ligne</label>
        <div class="flex flex-wrap gap-2">
            <input id="ec-saisie" wire:model="saisie" maxlength="200" autocomplete="off" placeholder="Ex. attijari 15000 dh Atlas Transport fin du mois" class="flex-1 min-w-[14rem] rounded-md border-gray-300 text-sm">
            <button type="submit" class="h-10 px-5 rounded-lg bg-zinc-900 text-white text-sm font-semibold">Remplir</button>
        </div>
        @foreach ($problemes as $p)<p class="mt-1 text-sm text-red-600">{{ $p }}</p>@endforeach
    </form>

    <div class="sp-band-card bg-white shadow rounded-lg p-4 mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <div>
            <label for="ec-banque" class="{{ $lbl }}">Banque du chèque</label>
            <input id="ec-banque" wire:model.live.debounce.500ms="banque" list="ec-banques" autocomplete="off" class="{{ $field }}">
            <datalist id="ec-banques">@foreach ($banques as $b)<option value="{{ $b }}">@endforeach</datalist>
        </div>
        <div>
            <label for="ec-montant" class="{{ $lbl }}">Montant</label>
            <input id="ec-montant" wire:model.live.debounce.500ms="montant" type="number" step="0.01" min="0" inputmode="decimal" class="{{ $field }}">
        </div>
        <div>
            <label for="ec-benef" class="{{ $lbl }}">À l’ordre de</label>
            <input id="ec-benef" wire:model.live.debounce.500ms="beneficiaire" list="ec-benefs" maxlength="80" autocomplete="off" class="{{ $field }}">
            <datalist id="ec-benefs">@foreach ($beneficiaires as $b)<option value="{{ $b }}">@endforeach</datalist>
        </div>
        <div>
            <label for="ec-lieu" class="{{ $lbl }}">Fait à</label>
            <input id="ec-lieu" wire:model.live.debounce.500ms="lieu" maxlength="40" class="{{ $field }}">
        </div>
        <div>
            <label for="ec-date" class="{{ $lbl }}">Le</label>
            <input id="ec-date" wire:model.live="date" type="date" class="{{ $field }}">
        </div>
        <div>
            <label for="ec-num" class="{{ $lbl }}">N° du chèque</label>
            <input id="ec-num" wire:model.live.debounce.500ms="numero" maxlength="30" inputmode="numeric" autocomplete="off" class="{{ $field }}">
        </div>
        <div>
            <label for="ec-ech" class="{{ $lbl }}">Échéance (si différente)</label>
            <input id="ec-ech" wire:model.live="echeance" type="date" class="{{ $field }}">
        </div>
        <div>
            <label for="ec-motif" class="{{ $lbl }}">Payé pour (facultatif)</label>
            <input id="ec-motif" wire:model.live.debounce.500ms="motif" maxlength="150" placeholder="Ex. Facture 2026-118" class="{{ $field }}">
        </div>
    </div>

    @if ($apercu['figures'] !== '')
        <div class="bg-white shadow rounded-lg px-4 py-3 mb-4">
            <p class="text-xs text-gray-500">Vérifiez avant d’imprimer</p>
            <p class="mt-1 text-2xl font-bold tabular-nums text-gray-900">{{ $apercu['figures'] }}</p>
            <p class="text-base font-semibold text-gray-800">{{ $apercu['words'] }}</p>
            <p class="mt-1 text-sm text-gray-600">{{ implode(' · ', array_filter([
                $banque, trim($beneficiaire) !== '' ? 'à l’ordre de '.trim($beneficiaire) : null,
                $date ? 'le '.\Illuminate\Support\Carbon::parse($date)->format('d/m/Y') : null,
                $echeance ? 'échéance '.\Illuminate\Support\Carbon::parse($echeance)->format('d/m/Y') : null,
                trim($numero) !== '' ? 'n° '.trim($numero) : null, trim($motif) ?: null,
            ])) }}</p>
        </div>
    @endif

    {{-- the cheque --}}
    <div class="bg-white shadow rounded-lg p-3 sm:p-4 mb-3 overflow-x-auto">
        <div class="relative mx-auto select-none overflow-hidden rounded border border-zinc-300 min-w-[560px] max-w-[880px]"
             style="aspect-ratio: {{ $L }} / {{ $H }}; container-type: inline-size; background: #fdfdf7;"
             x-data="{
                d: null,
                start(e, key) {
                    if (! $wire.reglage) return;
                    e.preventDefault();
                    const el = e.currentTarget;
                    this.d = { key, el, box: el.parentElement, px: e.clientX, py: e.clientY, x: parseFloat(el.dataset.x), y: parseFloat(el.dataset.y) };
                    el.setPointerCapture(e.pointerId);
                },
                move(e) {
                    if (! this.d) return;
                    const k = {{ $L }} / this.d.box.clientWidth;
                    this.d.nx = Math.round((this.d.x + (e.clientX - this.d.px) * k) * 2) / 2;
                    this.d.ny = Math.round((this.d.y + (e.clientY - this.d.py) * k) * 2) / 2;
                    this.d.el.style.left = (this.d.nx / {{ $L }} * 100) + '%';
                    this.d.el.style.top = (this.d.ny / {{ $H }} * 100) + '%';
                },
                stop() {
                    if (this.d && this.d.nx !== undefined) $wire.deplacer(this.d.key, this.d.nx, this.d.ny);
                    this.d = null;
                },
             }">
            @if ($photoUrl)
                <img src="{{ $photoUrl }}" alt="Votre chèque vierge" class="absolute inset-0 h-full w-full object-fill" draggable="false">
            @endif
            @foreach ($zones as $k => $z)
                @php $t = $apercu['texts'][$k] ?? null; $pt = $t['pt'] ?? 10; @endphp
                <div wire:key="zone-{{ $k }}-{{ $z['x'] }}-{{ $z['y'] }}-{{ $z['w'] }}-{{ $reglage ? 1 : 0 }}"
                     data-x="{{ $z['x'] }}" data-y="{{ $z['y'] }}" title="{{ \App\Support\ChequeLayout::LABELS[$k] }}"
                     @if ($reglage) tabindex="0" wire:keydown.arrow-left.prevent="pousser('{{ $k }}', -0.5, 0)" wire:keydown.arrow-right.prevent="pousser('{{ $k }}', 0.5, 0)" wire:keydown.arrow-up.prevent="pousser('{{ $k }}', 0, -0.5)" wire:keydown.arrow-down.prevent="pousser('{{ $k }}', 0, 0.5)" @endif
                     x-on:pointerdown="start($event, '{{ $k }}')" x-on:pointermove="move($event)" x-on:pointerup="stop()" x-on:pointercancel="stop()"
                     class="absolute whitespace-pre leading-none {{ $reglage ? 'cursor-move touch-none outline outline-1 outline-dashed outline-amber-500' : '' }}"
                     style="left: {{ $z['x'] / $L * 100 }}%; top: {{ $z['y'] / $H * 100 }}%; width: {{ $z['w'] / $L * 100 }}%; font-family: 'DejaVu Sans Mono', ui-monospace, Menlo, Consolas, monospace; font-size: {{ round($pt * 25.4 / 72 / $L * 100, 3) }}cqw; color: {{ $t ? '#000' : '#a1a1aa' }};{{ $reglage ? ' background: rgba(255, 204, 0, .25);' : '' }}">{{ $t['text'] ?? $vide[$k] }}</div>
            @endforeach
        </div>
    </div>

    @if ($apercu['errors'])
        <ul class="mb-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-2 text-sm text-amber-900">
            @foreach ($apercu['errors'] as $e)<li>{{ $e }}</li>@endforeach
        </ul>
    @endif

    <div class="flex flex-wrap items-center gap-2 mb-5">
        @if (! $apercu['errors'])
            @if ($modele)
                <a href="{{ $printUrl }}" target="_blank" rel="noopener" x-on:click="$wire.enregistrer()" class="inline-flex items-center gap-1.5 h-10 px-5 rounded-lg bg-[#d92d20] text-white text-sm font-semibold hover:bg-[#b42318]"><x-sp-icon name="printer" class="w-4 h-4" /> Imprimer sur le chèque</a>
            @endif
            <a href="{{ $essaiUrl }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 h-10 px-4 rounded-lg border border-zinc-300 bg-white text-sm font-semibold text-zinc-800 hover:border-zinc-900">Essai sur papier blanc</a>
        @endif
        <button type="button" wire:click="$toggle('reglage')" class="h-10 px-4 rounded-lg bg-[#ffcc00] text-sm font-semibold text-zinc-900 hover:bg-[#ffd633]">{{ $reglage ? 'Fermer le réglage' : 'Régler les positions' }}</button>
        <button type="button" wire:click="nouveau" class="h-10 px-3 text-sm text-gray-600 underline">Nouveau chèque</button>
        <a href="{{ route('cheques-fournisseurs.index') }}" wire:navigate class="h-10 inline-flex items-center px-2 text-sm text-gray-600 underline">Mes chèques</a>
    </div>

    @if (! $chequeId && ! $apercu['errors'])
        @if (! $fournisseurConnu)
            <p class="mb-4 text-sm text-gray-600">« {{ trim($beneficiaire) }} » n’est pas dans vos fournisseurs : le chèque s’imprime, mais ne sera pas gardé dans la liste.
                @if (auth()->user()->hasPermission('gestion_fournisseurs'))<button type="button" wire:click="creerFournisseur" class="font-semibold underline">L’ajouter aux fournisseurs</button>@endif</p>
        @elseif (trim($numero) === '')
            <p class="mb-4 text-sm text-gray-600">Ajoutez le n° du chèque pour le garder dans la liste des chèques.</p>
        @else
            <p class="mb-4 text-sm text-gray-600">À l’impression, le chèque est ajouté à « Chèques / effets fournisseurs ».</p>
        @endif
    @endif

    @if (! $modele)
        <p class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">Première fois avec « {{ $banque }} » : chaque banque place ses zones différemment. Faites un <b>essai sur papier blanc</b>, ajustez avec « Régler les positions », puis enregistrez le réglage. Le bouton « Imprimer sur le chèque » apparaît ensuite.</p>
    @endif

    @if ($reglage)
        <div class="bg-white shadow rounded-lg p-4 space-y-4">
            <p class="text-sm text-gray-600">Glissez les zones sur le chèque ci-dessus (ou flèches du clavier : 0,5 mm). Pour voir les vraies cases, ajoutez une photo ou un scan d’un chèque vierge, recadré exactement aux bords.</p>

            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                <div><label for="ec-l" class="{{ $lbl }}">Largeur du chèque (mm)</label><input id="ec-l" wire:model.live.debounce.600ms="largeur" type="number" step="0.5" class="{{ $field }}">@error('largeur')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
                <div><label for="ec-h" class="{{ $lbl }}">Hauteur (mm)</label><input id="ec-h" wire:model.live.debounce.600ms="hauteur" type="number" step="0.5" class="{{ $field }}">@error('hauteur')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
                <div><label for="ec-p" class="{{ $lbl }}">Papier dans l’imprimante</label><select id="ec-p" wire:model="papier" class="{{ $field }}">@foreach (\App\Support\ChequeLayout::PAPIERS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
                <div><label for="ec-dx" class="{{ $lbl }}">Décalage → (mm)</label><input id="ec-dx" wire:model="decalage_x" type="number" step="0.5" class="{{ $field }}">@error('decalage_x')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
                <div><label for="ec-dy" class="{{ $lbl }}">Décalage ↓ (mm)</label><input id="ec-dy" wire:model="decalage_y" type="number" step="0.5" class="{{ $field }}">@error('decalage_y')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
            </div>

            <div class="overflow-x-auto">
                <table class="text-sm">
                    <thead class="text-xs text-gray-500"><tr><th class="py-1 pe-4 text-start font-semibold">Zone</th><th class="px-2 font-semibold">Gauche (mm)</th><th class="px-2 font-semibold">Haut (mm)</th><th class="px-2 font-semibold">Largeur (mm)</th></tr></thead>
                    <tbody>
                        @foreach (\App\Support\ChequeLayout::LABELS as $k => $l)
                            <tr>
                                <td class="py-1 pe-4 text-gray-800">{{ $l }}</td>
                                @foreach (['x', 'y', 'w'] as $axe)
                                    <td class="px-2"><input wire:model.live.debounce.600ms="champs.{{ $k }}.{{ $axe }}" type="number" step="0.5" aria-label="{{ $l }} {{ $axe }}" class="w-24 rounded-md border-gray-300 text-sm"></td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @unless (auth()->user()->isDemo())
                <div>
                    <label for="ec-photo" class="{{ $lbl }}">Photo du chèque vierge (gardée en privé, jamais imprimée)</label>
                    <input id="ec-photo" wire:model="photo" type="file" accept="image/*" class="text-sm">
                    <p wire:loading wire:target="photo" class="text-xs text-gray-500">Envoi…</p>
                    @error('photo')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                    @if ($photoUrl)<button type="button" wire:click="supprimerPhoto" class="mt-1 block text-xs text-red-600 underline">Retirer la photo</button>@endif
                </div>
            @endunless

            <div class="flex flex-wrap justify-end gap-2">
                <button type="button" wire:click="positionsParDefaut" class="h-10 px-4 rounded-lg border border-zinc-300 bg-white text-sm font-semibold text-zinc-700">Positions de départ</button>
                <button type="button" wire:click="enregistrerModele" wire:loading.attr="disabled" wire:target="photo,enregistrerModele" class="h-10 px-5 rounded-lg bg-[#16a34a] text-white text-sm font-semibold hover:bg-[#15803d]">Enregistrer le réglage</button>
            </div>
        </div>
    @endif
</div>
