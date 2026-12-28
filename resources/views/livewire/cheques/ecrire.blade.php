{{-- Écrire un chèque (2026-12-08): the cheque on the left fills while the assistant asks. The texts use the same millimetres and line cuts as the PDF. --}}
@php
    $field = 'w-full rounded-md border-gray-300 text-sm';
    $lbl = 'block text-xs font-medium text-zinc-700 mb-1';
    $L = max(1, (float) $largeur);
    $H = max(1, (float) $hauteur);
    $cqw = fn ($mm) => round($mm / $L * 100, 3).'cqw';
    $px = fn ($mm) => round($mm / $L * 100, 3).'%';
    $py = fn ($mm) => round($mm / $H * 100, 3).'%';
    $mono = "'DejaVu Sans Mono', ui-monospace, Menlo, Consolas, monospace";
    $chip = 'rounded-full border border-zinc-300 bg-white px-3 py-1.5 text-xs font-semibold text-zinc-800 hover:border-zinc-900';
    $chipOn = 'rounded-full bg-zinc-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-zinc-700';
@endphp
<div class="py-6 pb-24 lg:pb-6 px-4 sm:px-6 lg:px-8 max-w-7xl">
    <h1 class="text-2xl font-bold text-gray-900 mb-1">Écrire un chèque</h1>
    <p class="text-sm text-gray-500 mb-4">Répondez à l’assistant : le chèque se remplit devant vous, le montant en lettres est calculé, puis vous imprimez.</p>

    <div class="grid gap-3 xl:grid-cols-[minmax(0,1fr)_24rem] xl:grid-rows-[auto_1fr] items-start">
        {{-- the cheque --}}
        <div class="min-w-0 xl:col-start-1 xl:row-start-1">
            <div class="bg-white shadow rounded-lg p-2 sm:p-3">
                <div class="relative mx-auto w-full max-w-[880px] select-none overflow-hidden rounded-md border border-zinc-300 bg-white"
                     style="aspect-ratio: {{ $L }} / {{ $H }}; container-type: inline-size;"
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
                    @else
                        {{-- a drawn model: shown on screen only, never printed on your cheque --}}
                        @foreach ($decor as $e)
                            @if ($e['type'] === 'bloc')
                                <div class="absolute" style="left: {{ $px($e['x']) }}; top: {{ $py($e['y']) }}; width: {{ $px($e['w']) }}; height: {{ $py($e['h']) }}; background: {{ $e['fond'] }}; border: {{ $e['bord'] }};"></div>
                            @else
                                <div class="absolute whitespace-nowrap leading-none" style="left: {{ $px($e['x']) }}; top: {{ $py($e['y']) }}; font-size: {{ $cqw($e['taille']) }}; color: {{ $e['couleur'] }}; font-weight: {{ $e['gras'] ? 700 : 400 }}; letter-spacing: {{ $e['espace'] ?? 0 }}em; @if (! empty($e['angle'])) transform: rotate({{ $e['angle'] }}deg); @endif">{{ $e['texte'] }}</div>
                            @endif
                        @endforeach
                    @endif
                    @foreach ($zones as $k => $z)
                        @php $t = $apercu['texts'][$k] ?? null; $pt = $t['pt'] ?? 10; @endphp
                        <div wire:key="zone-{{ $k }}-{{ $z['x'] }}-{{ $z['y'] }}-{{ $z['w'] }}-{{ $reglage ? 1 : 0 }}"
                             data-x="{{ $z['x'] }}" data-y="{{ $z['y'] }}" title="{{ \App\Support\ChequeLayout::LABELS[$k] }}"
                             @if ($reglage) tabindex="0" wire:keydown.arrow-left.prevent="pousser('{{ $k }}', -0.5, 0)" wire:keydown.arrow-right.prevent="pousser('{{ $k }}', 0.5, 0)" wire:keydown.arrow-up.prevent="pousser('{{ $k }}', 0, -0.5)" wire:keydown.arrow-down.prevent="pousser('{{ $k }}', 0, 0.5)" @endif
                             x-on:pointerdown="start($event, '{{ $k }}')" x-on:pointermove="move($event)" x-on:pointerup="stop()" x-on:pointercancel="stop()"
                             class="absolute whitespace-pre {{ $reglage ? 'cursor-move touch-none' : '' }}"
                             style="left: {{ $px($z['x']) }}; top: {{ $py($z['y']) }}; width: {{ $px($z['w']) }}; height: {{ $py(5) }}; line-height: 1; font-family: {{ $mono }}; font-size: {{ $cqw($pt * 25.4 / 72) }}; color: #111;{{ $reglage ? ' background: rgba(255, 204, 0, .35); outline: 1px dashed #d97706;' : '' }}">{{ $t['text'] ?? '' }}</div>
                    @endforeach
                </div>
            </div>

        </div>

        {{-- the assistant --}}
        <div class="bg-white shadow rounded-xl overflow-hidden flex flex-col max-w-xl w-full xl:col-start-2 xl:row-start-1 xl:row-span-2" data-sp="cheque-assistant">
            <div class="flex items-center justify-between gap-2 bg-zinc-900 px-4 py-3">
                <div>
                    <p class="text-sm font-bold text-white">Assistant chèque</p>
                    <p class="text-xs text-[#ffcc00]">Il remplit le chèque avec vous</p>
                </div>
                <button type="button" wire:click="nouveau" title="Recommencer" class="h-8 px-3 rounded-md bg-white/10 text-xs font-semibold text-white hover:bg-white/20">Recommencer</button>
            </div>
            <div class="h-72 sm:h-[26rem] overflow-y-auto bg-zinc-50 px-3 py-3 space-y-2" role="log" aria-live="polite"
                 x-data x-init="$el.scrollTop = $el.scrollHeight; new MutationObserver(() => $el.scrollTop = $el.scrollHeight).observe($el, { childList: true, subtree: true })">
                @foreach ($fil as $i => $m)
                    <div wire:key="msg-{{ $i }}-{{ md5($m['texte']) }}" class="flex {{ $m['qui'] === 'moi' ? 'justify-end' : '' }}">
                        <div class="max-w-[88%] rounded-2xl px-3 py-2 text-sm {{ $m['qui'] === 'moi' ? 'bg-zinc-900 text-white' : 'bg-white border border-zinc-200 text-zinc-900' }}">
                            <p>{{ $m['texte'] }}</p>
                            @if (! empty($m['recap']))
                                <dl class="mt-2 grid grid-cols-[auto_1fr] gap-x-3 gap-y-1 rounded-lg bg-amber-50 border border-amber-200 p-2 text-xs">
                                    @foreach ($m['recap'] as $k => $v)<dt class="text-zinc-500">{{ $k }}</dt><dd class="font-semibold">{{ $v }}</dd>@endforeach
                                </dl>
                            @endif
                        </div>
                    </div>
                @endforeach
                <div wire:loading.delay wire:target="repondre,corriger,nouveau" class="text-xs text-zinc-400">…</div>
            </div>
            <div class="border-t border-zinc-200 p-3 space-y-2">
                <div class="flex flex-wrap gap-1.5">
                    @if ($etape === 'recap')
                        @if (! $apercu['errors'] && $modele)
                            <a href="{{ $printUrl }}" target="_blank" rel="noopener" x-on:click="$wire.imprime()" class="{{ $chipOn }}">Imprimer</a>
                        @elseif (! $apercu['errors'])
                            <a href="{{ $essaiUrl }}" target="_blank" rel="noopener" class="{{ $chipOn }}">Essai sur papier blanc</a>
                            <button type="button" wire:click="$set('reglage', true)" class="{{ $chip }}">Régler les positions</button>
                        @endif
                        <button type="button" wire:click="corriger" class="{{ $chip }}">Modifier</button>
                    @elseif ($etape === 'modifier')
                        @foreach (\App\Livewire\Cheques\Ecrire::ETAPES as $k => $l)<button type="button" wire:click="corriger('{{ $k }}')" class="{{ $chip }}">{{ $l }}</button>@endforeach
                    @elseif ($etape === 'fini')
                        <button type="button" wire:click="nouveau" class="{{ $chipOn }}">+ Nouveau chèque</button>
                        <button type="button" wire:click="nouveau(true)" class="{{ $chip }}">Même bénéficiaire</button>
                    @else
                        @foreach ($choix as $n => [$libelle, $valeur])
                            <button type="button" wire:key="choix-{{ $etape }}-{{ $n }}" wire:click="repondre(@js($valeur))" class="{{ $n === 0 ? $chipOn : $chip }}">{{ $libelle }}</button>
                        @endforeach
                    @endif
                </div>
                @if ($etape === 'beneficiaire' && $tiers->isNotEmpty())
                    <div wire:key="liste-tiers" data-sp="cheque-liste" class="max-h-64 overflow-y-auto rounded-lg border border-zinc-200 divide-y divide-zinc-100"
                         x-data="{ list: @js($tiers),
                            norm(s) { return (s || '').toString().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '') },
                            get results() { const q = this.norm($wire.reponse).trim(); return this.list.filter(o => !q || this.norm(o.label + ' ' + (o.search || '')).includes(q)).slice(0, 60) } }"
                         x-show="results.length">
                        <template x-for="o in results" :key="o.key">
                            <button type="button" @click="$wire.choisirBeneficiaire(o.label)" class="flex w-full items-center justify-between gap-2 px-3 py-2 text-start hover:bg-zinc-100">
                                <span class="min-w-0"><span class="block truncate text-sm font-medium text-zinc-900" x-text="o.label"></span><span x-show="o.sub" class="block text-xs text-zinc-500" x-text="o.sub"></span></span>
                                <span class="shrink-0 rounded-full px-2 py-0.5 text-[11px] font-semibold" :class="o.type === 'Client' ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-900'" x-text="o.type"></span>
                            </button>
                        </template>
                    </div>
                @endif
                <form wire:submit="repondre" class="flex gap-2">
                    <input wire:model="reponse" maxlength="200" autocomplete="off" aria-label="Votre réponse" placeholder="{{ $etape === 'beneficiaire' ? 'Cherchez un nom, ou écrivez-le…' : 'Écrivez ici… (ex. attijari 15000 dh Atlas)' }}" class="min-w-0 flex-1 rounded-full border-gray-300 text-sm">
                    <button type="submit" aria-label="Envoyer" class="h-10 w-10 shrink-0 rounded-full bg-[#ffcc00] text-lg font-bold text-zinc-900 hover:bg-[#ffd633]">➤</button>
                </form>
            </div>
        </div>

        <div class="min-w-0 space-y-3 xl:col-start-1 xl:row-start-2">
            <div class="flex flex-wrap items-center gap-2">
                @if (! $apercu['errors'])
                    @if ($modele)
                        <a href="{{ $printUrl }}" target="_blank" rel="noopener" x-on:click="$wire.imprime()" class="inline-flex items-center gap-1.5 h-11 px-6 rounded-lg bg-[#d92d20] text-white text-sm font-bold hover:bg-[#b42318]"><x-sp-icon name="printer" class="w-4 h-4" /> Imprimer sur le chèque</a>
                    @endif
                    <a href="{{ $essaiUrl }}" target="_blank" rel="noopener" class="inline-flex items-center h-11 px-4 rounded-lg border border-zinc-300 bg-white text-sm font-semibold text-zinc-800 hover:border-zinc-900">Essai sur papier blanc</a>
                    <a href="{{ $modeleUrl }}" target="_blank" rel="noopener" class="inline-flex items-center h-11 px-4 rounded-lg border border-zinc-300 bg-white text-sm font-semibold text-zinc-800 hover:border-zinc-900">Aperçu PDF</a>
                @endif
                <button type="button" wire:click="$toggle('reglage')" class="h-11 px-4 rounded-lg bg-[#ffcc00] text-sm font-semibold text-zinc-900 hover:bg-[#ffd633]">{{ $reglage ? 'Fermer le réglage' : 'Régler les positions' }}</button>
                <button type="button" wire:click="$toggle('manuel')" class="h-11 px-2 text-sm text-gray-600 underline">{{ $manuel ? 'Cacher les champs' : 'Remplir à la main' }}</button>
            </div>

            @if (! $modele)
                <p class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-2 text-sm text-amber-900">Première fois avec « {{ $banque }} » : faites un <b>essai sur papier blanc</b>, placez les zones avec « Régler les positions », puis enregistrez. Le bouton « Imprimer sur le chèque » apparaît ensuite. Sur votre vrai chèque, seul le texte s’imprime.</p>
            @endif

            @if (! $chequeId && ! $apercu['errors'] && $estClient)
                <p class="text-sm text-gray-600">« {{ trim($beneficiaire) }} » est un client : le chèque s’imprime, mais il n’est pas gardé dans la liste des chèques fournisseurs.</p>
            @elseif (! $chequeId && ! $apercu['errors'] && ! $fournisseurConnu)
                <p class="text-sm text-gray-600">« {{ trim($beneficiaire) }} » n’est pas dans vos fournisseurs : le chèque s’imprime, mais ne sera pas gardé dans la liste.
                    @if (auth()->user()->hasPermission('gestion_fournisseurs'))<button type="button" wire:click="creerFournisseur" class="font-semibold underline">L’ajouter aux fournisseurs</button>@endif</p>
            @endif

            @if ($manuel)
                <div class="sp-band-card bg-white shadow rounded-lg p-4 grid gap-3 sm:grid-cols-2">
                    <div><label for="ec-banque" class="{{ $lbl }}">Banque du chèque</label>
                        <input id="ec-banque" wire:model.live.debounce.500ms="banque" list="ec-banques" autocomplete="off" class="{{ $field }}">
                        <datalist id="ec-banques">@foreach ($banques as $b)<option value="{{ $b }}">@endforeach</datalist></div>
                    <div><label for="ec-montant" class="{{ $lbl }}">Montant</label><input id="ec-montant" wire:model.live.debounce.500ms="montant" type="number" step="0.01" min="0" inputmode="decimal" class="{{ $field }}"></div>
                    <div><label for="ec-benef" class="{{ $lbl }}">À l’ordre de</label>
                        <x-name-picker id="ec-benef" model="beneficiaire" :options="$tiers" class="{{ $field }}" /></div>
                    <div><label for="ec-lieu" class="{{ $lbl }}">Fait à</label><input id="ec-lieu" wire:model.live.debounce.500ms="lieu" maxlength="40" class="{{ $field }}"></div>
                    <div><label for="ec-date" class="{{ $lbl }}">Le</label><input id="ec-date" wire:model.live="date" type="date" class="{{ $field }}"></div>
                    <div><label for="ec-num" class="{{ $lbl }}">N° du chèque</label><input id="ec-num" wire:model.live.debounce.500ms="numero" maxlength="30" inputmode="numeric" autocomplete="off" class="{{ $field }}"></div>
                    <div><label for="ec-ech" class="{{ $lbl }}">Échéance (si différente)</label><input id="ec-ech" wire:model.live="echeance" type="date" class="{{ $field }}"></div>
                    <div><label for="ec-motif" class="{{ $lbl }}">Payé pour (facultatif)</label><input id="ec-motif" wire:model.live.debounce.500ms="motif" maxlength="150" class="{{ $field }}"></div>
                    @if ($apercu['errors'])<ul class="sm:col-span-2 text-sm text-amber-900">@foreach ($apercu['errors'] as $e)<li>{{ $e }}</li>@endforeach</ul>@endif
                </div>
            @endif

            @if ($formatStatut)
                <p class="mt-2 text-xs {{ ['perso' => 'text-green-700', 'verifie' => 'text-green-700', 'approximatif' => 'text-amber-700', 'norme' => 'text-amber-700', 'generique' => 'text-zinc-500'][$formatStatut] }}" data-sp="format-statut">
                    @switch ($formatStatut)
                        @case ('perso') ✓ Votre réglage enregistré pour cette banque est utilisé. @break
                        @case ('verifie') ✓ Format vérifié par Stokito pour cette banque. @break
                        @case ('norme') Chèque français (norme NF K11-111, 175 × 80 mm) : le format est le même pour toutes les banques, mais les positions sont approximatives. Faites un essai sur une feuille blanche, ajustez dans « Réglage », puis « Partager mon réglage ». @break
                        @case ('approximatif') Format approximatif pour cette banque : faites un essai sur une feuille blanche avant d’imprimer sur le vrai chèque, puis ajustez dans « Réglage ». @break
                        @default Format générique : réglez les zones dans « Réglage » avec un chèque vierge de votre banque.
                    @endswitch
                </p>
            @endif

            @if ($reglage)
                <div class="bg-white shadow rounded-lg p-4 space-y-4">
                    <p class="text-sm text-gray-600">Glissez les zones sur le chèque ci-dessus (ou flèches du clavier : 0,5 mm). Pour voir les vraies cases de votre banque, ajoutez une photo ou un scan d’un chèque vierge, recadré exactement aux bords.</p>
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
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
                                    <tr><td class="py-1 pe-4 text-gray-800">{{ $l }}</td>
                                        @foreach (['x', 'y', 'w'] as $axe)<td class="px-2"><input wire:model.live.debounce.600ms="champs.{{ $k }}.{{ $axe }}" type="number" step="0.5" aria-label="{{ $l }} {{ $axe }}" class="w-20 rounded-md border-gray-300 text-sm"></td>@endforeach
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
                        @if ($modele)
                            <button type="button" @if (! $dejaPartage) wire:click="partager" wire:confirm="Envoyer vos positions (sans la photo) à Stokito ? Si elles sont validées, elles serviront de point de départ à tous les clients de cette banque." @else disabled @endif class="h-10 px-4 rounded-lg border border-zinc-300 bg-white text-sm font-semibold text-zinc-700 disabled:opacity-60" title="Envoie le dernier réglage enregistré">{{ $dejaPartage ? 'Réglage envoyé, en attente' : 'Partager mon réglage' }}</button>
                        @endif
                        <button type="button" wire:click="positionsParDefaut" class="h-10 px-4 rounded-lg border border-zinc-300 bg-white text-sm font-semibold text-zinc-700">Positions de départ</button>
                        <button type="button" wire:click="enregistrerModele" wire:loading.attr="disabled" wire:target="photo,enregistrerModele" class="h-10 px-5 rounded-lg bg-[#16a34a] text-white text-sm font-semibold hover:bg-[#15803d]">Enregistrer le réglage</button>
                    </div>
                </div>
            @endif
        </div>

    </div>

    @if ($derniers->isNotEmpty())
        <div class="mt-5 bg-white shadow rounded-lg overflow-hidden">
            <div class="sp-band flex items-center justify-between gap-2 border-b px-4 py-2">
                <h2 class="text-sm font-bold text-gray-900">Derniers chèques</h2>
                <a href="{{ route('cheques-fournisseurs.index') }}" wire:navigate class="text-sm text-gray-600 underline">Mes chèques</a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($derniers as $c)
                            <tr wire:key="dernier-{{ $c->id }}">
                                <td class="px-4 py-2 whitespace-nowrap text-gray-600">{{ $c->date_emission?->format('d/m/Y') }}</td>
                                <td class="px-4 py-2 font-mono">{{ $c->numero_cheque }}</td>
                                <td class="px-4 py-2 text-gray-900">{{ $c->fournisseur->name ?? '—' }}</td>
                                <td class="px-4 py-2 text-gray-600">{{ $c->banque }}</td>
                                <td class="px-4 py-2 text-end font-semibold tabular-nums whitespace-nowrap">{{ \App\Support\Fmt::money($c->montant) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
