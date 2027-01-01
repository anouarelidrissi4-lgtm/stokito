{{-- « Changer de caissier » (2027-01-01): pick a name, type the 4-digit code --}}
<div wire:key="caissiers" data-sp="caissiers" class="fixed inset-0 z-50 bg-black/50 flex items-end sm:items-center justify-center p-0 sm:p-4"
    x-data="{ id: null, nom: '', code: '', envoi: false, bd: false, aCode: true, mdp: '', neuf: '',
        choisir(i, n, a) { this.id = i; this.nom = n; this.code = ''; this.aCode = a; this.mdp = ''; this.neuf = '' },
        creer() { if (this.envoi) return; this.envoi = true; $wire.creerCodeEtEntrer(this.id, this.mdp, this.neuf).finally(() => { this.mdp = ''; this.envoi = false }) },
        taper(c) { if (this.envoi || this.code.length >= 4) return; this.code += c; if (this.code.length === 4) this.envoyer() },
        effacer() { this.code = this.code.slice(0, -1) },
        envoyer() { this.envoi = true; $wire.changerCaissier(this.id, this.code).finally(() => { this.code = ''; this.envoi = false }) },
        touche(e) {
            if (! this.id || ! this.aCode || e.target.matches('input')) return;
            if (/^\d$/.test(e.key)) { e.preventDefault(); this.taper(e.key) }
            else if (e.key === 'Backspace') { e.preventDefault(); this.effacer() }
        } }"
    x-init="document.activeElement && document.activeElement.blur()"
    x-on:keydown.window="touche($event)"
    x-on:keydown.escape.window="$wire.set('caissierOpen', false)"
    x-on:mousedown="bd = $event.target === $el"
    x-on:click.self="if (bd) $wire.set('caissierOpen', false); bd = false">
    <div class="w-full sm:max-w-md bg-white border border-zinc-200 shadow-xl max-h-[95vh] overflow-y-auto rounded-xl">
        <div class="bg-zinc-900 text-white px-4 py-3">
            <span class="ind-h text-lg text-white">Qui est à la caisse ?</span>
        </div>
        <div class="p-4 space-y-3">
            @if (auth()->user()->is_demo)
                <p class="text-xs text-center text-zinc-500">Démo : le code est affiché sous chaque nom.</p>
            @endif
            <div class="grid grid-cols-2 gap-2">
                @foreach ($equipe as $m)
                    @continue($m->id === auth()->id())
                    <button type="button" wire:key="cs-{{ $m->id }}" x-on:click="choisir({{ $m->id }}, @js($m->name), {{ $m->pin_code ? 'true' : 'false' }})"
                        :class="id === {{ $m->id }} ? 'bg-[#ffcc00] border-[#111]' : 'bg-white border-zinc-200'"
                        class="border rounded-lg px-3 py-3 text-start font-semibold leading-snug">
                        {{ $m->name }}
                        @if (! $m->pin_code)<span class="block text-xs font-normal text-zinc-500">pas encore de code</span>@endif
                        @if ($code = \App\Support\CodeCaisse::codeDemo($m))<span class="block text-xs font-normal text-zinc-500">code {{ $code }}</span>@endif
                    </button>
                @endforeach
            </div>

            <div x-show="id && aCode" style="display:none">
                <p class="text-sm font-semibold text-center">Code de <span x-text="nom"></span></p>
                <div class="my-3 flex justify-center gap-3" aria-hidden="true">
                    @for ($n = 1; $n <= 4; $n++)
                        <span class="w-4 h-4 rounded-full border-2 border-zinc-900" :class="code.length >= {{ $n }} ? 'bg-zinc-900' : 'bg-white'"></span>
                    @endfor
                </div>
                <div class="grid grid-cols-3 gap-2 max-w-[260px] mx-auto" dir="ltr">
                    @foreach (range(1, 9) as $n)
                        <button type="button" x-on:click="taper('{{ $n }}')" class="h-14 border border-zinc-200 rounded-lg text-2xl font-bold bg-white active:bg-[#ffcc00]">{{ $n }}</button>
                    @endforeach
                    <span></span>
                    <button type="button" x-on:click="taper('0')" class="h-14 border border-zinc-200 rounded-lg text-2xl font-bold bg-white active:bg-[#ffcc00]">0</button>
                    <button type="button" x-on:click="effacer()" class="h-14 border border-zinc-200 rounded-lg text-sm font-semibold bg-zinc-50">Effacer</button>
                </div>
            </div>
            <div x-show="id && ! aCode" style="display:none" class="space-y-2">
                <p class="text-sm font-semibold">Créer le code de <span x-text="nom"></span></p>
                <label class="block text-xs text-zinc-600">Son mot de passe, ou celui de l’administrateur
                    <input type="password" autocomplete="new-password" readonly x-on:pointerdown="$el.removeAttribute('readonly')" x-on:focus="$el.removeAttribute('readonly')" x-model="mdp" x-on:keydown.enter="creer()" class="mt-1 w-full rounded-md border-gray-300 text-sm"></label>
                <label class="block text-xs text-zinc-600">Nouveau code à 4 chiffres
                    <input type="password" inputmode="numeric" maxlength="4" autocomplete="new-password" x-model="neuf" x-on:keydown.enter="creer()" class="mt-1 w-full rounded-md border-gray-300 text-sm"></label>
                <button type="button" x-on:click="creer()" :disabled="envoi" class="w-full bg-[#16a34a] text-white px-4 py-2.5 rounded-lg text-sm font-semibold hover:bg-[#15803d] disabled:opacity-50">Créer le code et entrer</button>
            </div>
            @error('caissier') <p class="text-sm font-semibold text-center text-[#b42318]">{{ $message }}</p> @enderror

            @unless (auth()->user()->is_demo)
            <div class="border-t border-zinc-200 pt-3">
                @php $moi = auth()->user(); @endphp
                @if ($codeEnregistre)
                    <p class="mb-2 text-sm font-semibold text-[#166534]">Code enregistré.</p>
                @elseif (! $moi->pin_code)
                    <p class="mb-2 text-sm text-[#92400e]">Vous n’avez pas encore de code : pour revenir à votre compte, il faudra votre mot de passe.</p>
                @endif
                <button type="button" wire:click="$toggle('monCodeOuvert')" class="text-sm font-semibold underline decoration-amber-400 decoration-2">Mon code à 4 chiffres</button>
                @if ($monCodeOuvert)
                    <div class="mt-2 grid grid-cols-2 gap-2">
                        <label class="text-xs text-zinc-600">Nouveau code
                            <input type="password" inputmode="numeric" maxlength="4" autocomplete="new-password" wire:model="monCode" class="mt-1 w-full rounded-md border-gray-300 text-sm"></label>
                        <label class="text-xs text-zinc-600">Mon mot de passe
                            <input type="password" autocomplete="new-password" readonly x-on:pointerdown="$el.removeAttribute('readonly')" x-on:focus="$el.removeAttribute('readonly')" wire:model="monMotDePasse" wire:keydown.enter="enregistrerMonCode" class="mt-1 w-full rounded-md border-gray-300 text-sm"></label>
                    </div>
                    @error('monCode') <p class="mt-1 text-sm font-semibold text-[#b42318]">{{ $message }}</p> @enderror
                    <button type="button" wire:click="enregistrerMonCode" class="mt-2 bg-[#16a34a] text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-[#15803d]">Enregistrer</button>
                @endif
                @if ($moi->hasPermission('gestion_utilisateurs'))
                    <p class="mt-2 text-xs text-zinc-500">Les codes des autres : Administration → Utilisateurs.</p>
                @endif
            </div>
            @endunless
        </div>
        <div class="p-4 pt-0">
            <button type="button" wire:click="$set('caissierOpen', false)" class="w-full ind-h border border-zinc-200 bg-white px-4 py-3 rounded-lg">Retour</button>
        </div>
    </div>
</div>
