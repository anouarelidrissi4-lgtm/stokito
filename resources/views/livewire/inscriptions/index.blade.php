<div class="p-4 sm:p-6 lg:p-8 space-y-6 max-w-7xl">
    @php
        $card = 'bg-white border-2 border-zinc-200 p-4 sm:p-5';
        $pct = fn ($a, $b) => $b > 0 ? round($a / $b * 100) : 0;
        $flags = \App\Support\Countries::ALL;
    @endphp
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="ind-mono text-xs text-zinc-500">Superadmin</p>
            <h1 class="ind-h text-4xl leading-none mt-1">Inscriptions</h1>
        </div>
        <button type="button" wire:click="nouveauCompte" class="h-10 px-4 rounded-lg bg-[#16a34a] text-sm font-semibold !text-white hover:bg-[#15803d]">+ Ajouter un compte</button>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="{{ $card }}">
            <div class="ind-mono text-[11px] text-zinc-500">Sociétés inscrites</div>
            <div class="mt-2 ind-h text-4xl leading-none">{{ (int) $stats->total }}</div>
            <div class="mt-1 text-xs text-slate-500">{{ (int) $stats->self }} en libre-service</div>
        </div>
        <div class="{{ $card }}">
            <div class="ind-mono text-[11px] text-zinc-500">Nouvelles</div>
            <div class="mt-2 ind-h text-4xl leading-none">{{ (int) $stats->d7 }} <span class="text-sm font-medium text-slate-400">7 j</span></div>
            <div class="mt-1 text-xs text-slate-500">{{ (int) $stats->d30 }} sur 30 jours</div>
        </div>
        <div class="{{ $card }}">
            <div class="ind-mono text-[11px] text-zinc-500">Actives</div>
            <div class="mt-2 ind-h text-4xl leading-none text-emerald-700">{{ $pct((int) $stats->actifs, (int) $stats->total) }} %</div>
            <div class="mt-1 text-xs text-slate-500">{{ (int) $stats->actifs }} ont fait un devis ou une facture</div>
        </div>
        <div class="{{ $card }}">
            <div class="ind-mono text-[11px] text-zinc-500">Pays</div>
            <div class="mt-2 flex flex-wrap gap-1.5">
                @foreach ($pays as $cc => $n)
                    <span class="border border-zinc-200 px-2 py-0.5 text-sm font-semibold rounded-lg">{{ $flags[$cc]['name'] ?? $cc }} · {{ $n }}</span>
                @endforeach
            </div>
            <div class="mt-1 text-xs text-slate-500">{{ $pct((int) $stats->verifies, (int) $stats->total) }} % ont confirmé leur compte</div>
        </div>
    </div>


    <div class="bg-white border border-zinc-200 p-4 flex flex-wrap items-center gap-3 rounded-xl">
        <x-search-input type="search" placeholder="Société, nom ou email…" class="flex-1 min-w-[220px] rounded-md border-gray-300 text-sm" />
        <select wire:model.live="periode" class="rounded-md border-gray-300 text-sm">
            <option value="all">Toutes les dates</option>
            <option value="7">7 derniers jours</option>
            <option value="30">30 derniers jours</option>
            <option value="90">90 derniers jours</option>
        </select>
        <label class="inline-flex items-center gap-2 text-sm"><input wire:model.live="actifs" type="checkbox" class="rounded border-gray-300"> Actives seulement</label>
    </div>

    {{-- the dots follow who is connected; no refresh while a panel is open --}}
    <div class="bg-white border border-zinc-200 overflow-x-auto rounded-lg" @if (! $gererId && ! $cOpen) wire:poll.visible.60s @endif>
        <table class="min-w-full text-sm">
            <thead class="bg-zinc-50 text-zinc-500 text-xs border-b border-zinc-200">
                <tr>
                    <th class="text-start px-2.5 py-3">Société</th>
                    <th class="text-start px-2.5 py-3">Contact</th>
                    <th class="text-start px-2.5 py-3"><button type="button" wire:click="trier('inscription')" class="font-semibold underline decoration-dotted select-none whitespace-nowrap">Inscription {{ $tri === 'inscription' ? ($sens === 'desc' ? '▼' : '▲') : '' }}</button></th>
                    <th class="text-end px-2.5 py-3">Produits</th>
                    <th class="text-end px-2.5 py-3">Clients</th>
                    <th class="text-end px-2.5 py-3">Devis</th>
                    <th class="text-end px-2.5 py-3">Factures</th>
                    <th class="text-start px-2.5 py-3">Plan</th>
                    <th class="text-start px-2.5 py-3"><button type="button" wire:click="trier('activite')" class="font-semibold underline decoration-dotted select-none whitespace-nowrap">Dernière activité {{ $tri === 'activite' ? ($sens === 'desc' ? '▼' : '▲') : '' }}</button></th>
                    <th class="px-2.5 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($rows as $r)
                    @php
                        $last = collect([$r->last_facture, $r->last_devis])->filter()->max();
                        $wa = $r->contact_phone ? \App\Support\Relance::phone($r->contact_phone, $r->country_code ?: 'MA') : null;
                        $actif = ($r->nb_devis + $r->nb_factures) > 0;
                        // last_seen_at is written at most every 5 minutes: under 6 minutes means connected now
                        $vu = $r->last_seen ? \Illuminate\Support\Carbon::parse($r->last_seen) : null;
                        $enLigne = $vu && $vu->gt(now()->subMinutes(6));
                    @endphp
                    <tr class="{{ $r->is_active ? '' : 'opacity-50' }}">
                        <td class="px-2.5 py-3">
                            <div class="font-semibold text-slate-900">@if ($enLigne)<span class="relative inline-flex me-1.5 align-middle" style="width:10px;height:10px" title="En ligne" data-sp="en-ligne"><span class="animate-ping absolute inset-0 rounded-full opacity-75" style="background:#22c55e"></span><span class="relative inline-flex rounded-full" style="width:10px;height:10px;background:#16a34a"></span></span>@endif{{ $r->societe ?: $r->name }}</div>
                            <div class="text-xs text-slate-500">{{ $flags[$r->country_code ?: 'MA']['name'] ?? '—' }} · {{ $r->signup_source === 'self' ? 'libre-service' : 'créé par admin' }}@if ($r->signup_activite) · {{ $r->signup_activite }}@endif @if (! $r->is_active) · désactivé @endif</div>
                            @if ($r->notes)<div class="mt-0.5 max-w-[18rem] truncate text-xs text-slate-600" title="{{ $r->notes }}">{{ $r->notes }}</div>@endif
                        </td>
                        <td class="px-2.5 py-3">
                            <div class="text-slate-800">{{ $r->admin_name ?: '—' }}</div>
                            @if ($r->admin_email)
                                <a href="mailto:{{ $r->admin_email }}" class="text-xs underline decoration-amber-400 decoration-2">{{ $r->admin_email }}</a>
                                @if (! $r->verified_at)<span class="ms-1 text-[10px] font-semibold text-amber-700">non confirmé</span>@endif
                            @endif
                            @if ($wa)<div><a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener" class="text-xs text-emerald-700 underline">WhatsApp {{ $r->contact_phone }}</a>@if (! $r->admin_email && ! $r->phone_verified_at)<span class="ms-1 text-[10px] font-semibold text-amber-700">non confirmé</span>@endif</div>@endif
                        </td>
                        <td class="px-2.5 py-3 whitespace-nowrap text-slate-700">{{ \Illuminate\Support\Carbon::parse($r->created_at)->format('d/m/Y') }}<div class="text-xs text-slate-400">{{ \Illuminate\Support\Carbon::parse($r->created_at)->locale('fr')->diffForHumans() }}</div></td>
                        <td class="px-2.5 py-3 text-end">{{ $r->nb_products }}</td>
                        <td class="px-2.5 py-3 text-end">{{ $r->nb_clients }}</td>
                        <td class="px-2.5 py-3 text-end">{{ $r->nb_devis }}</td>
                        <td class="px-2.5 py-3 text-end font-semibold {{ $r->nb_factures ? 'text-emerald-700' : '' }}">{{ $r->nb_factures }}</td>
                        @php
                            $ends = $r->plan_ends_at ? \Illuminate\Support\Carbon::parse($r->plan_ends_at) : null;
                            $paid = $r->plan && $r->plan !== 'free';
                            $eff = $paid && (! $ends || $ends->isFuture()) ? $r->plan : 'free';
                        @endphp
                        <td class="px-2.5 py-3 whitespace-nowrap">
                            <button type="button" wire:click="gerer({{ $r->id }})" title="Changer le plan ou la date" class="text-start group">
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $eff === 'premium' ? 'bg-zinc-900 text-amber-300' : ($eff === 'pro' ? 'bg-[#ffcc00] text-zinc-900' : 'bg-gray-100 text-gray-600') }}">{{ \App\Support\Plans::LABELS[$eff] }}{{ $r->plan_trial && $eff !== 'free' ? ' · essai' : '' }}</span>
                                <span class="block mt-0.5 text-xs underline decoration-dotted group-hover:text-zinc-900 {{ $paid && $eff === 'free' ? 'text-rose-600' : 'text-slate-500' }}">{{ $eff !== 'free' ? ($ends ? '→ '.$ends->format('d/m/Y') : 'sans fin') : ($paid && $ends ? 'expiré le '.$ends->format('d/m/Y') : 'changer') }}</span>
                            </button>
                        </td>
                        <td class="px-2.5 py-3 whitespace-nowrap">
                            @if ($enLigne)<div class="text-xs font-semibold" style="color:#16a34a">En ligne</div>
                            @elseif ($vu)<div class="text-xs text-slate-500" title="{{ $vu->copy()->timezone('Africa/Casablanca')->format('d/m/Y H:i') }}">Vu {{ $vu->locale('fr')->diffForHumans() }}</div>@endif
                            @if ($last)
                                {{ \Illuminate\Support\Carbon::parse($last)->format('d/m/Y') }}
                            @else
                                <span class="text-xs font-semibold {{ $actif ? '' : 'text-rose-600' }}">Aucun document</span>
                            @endif
                        </td>
                        <td class="px-2.5 py-3 text-end">
                            <div class="flex items-center justify-end gap-1.5">
                                <button type="button" wire:click="gerer({{ $r->id }})" class="h-8 px-3 rounded-md bg-[#ffcc00] text-xs font-semibold text-zinc-900 hover:bg-[#ffd633] whitespace-nowrap">Gérer</button>
                                @unless (in_array($r->id, $mine))
                                    <button type="button" wire:key="jeter-{{ $r->id }}-{{ $actif ? 'a' : 'v' }}" wire:click="jeter({{ $r->id }})"
                                        @if (! $actif) wire:confirm="Supprimer {{ trim($r->societe ?: $r->name) }} ({{ $r->admin_email ?: ($r->contact_phone ?: 'sans email') }}) ? {{ (int) $r->nb_products }} produit(s), {{ (int) $r->nb_clients }} client(s), aucun devis ni facture. La société et ses utilisateurs seront effacés." @endif
                                        title="Supprimer" aria-label="Supprimer {{ trim($r->societe ?: $r->name) }}" class="h-8 w-8 shrink-0 inline-flex items-center justify-center rounded-md bg-[#d92d20] text-white hover:bg-[#b42318]">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M10 11v6M14 11v6M5 7l1 12a2 2 0 002 2h8a2 2 0 002-2l1-12M9 7V4h6v3"/></svg>
                                    </button>
                                @endunless
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="px-4 py-10 text-center text-slate-400">Aucune inscription.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-scroll-more :list="$rows" />

    {{-- « Ajouter un compte » (2026-12-07) --}}
    @if ($cOpen)
        @php
            $cl = 'block text-xs font-medium text-slate-500 mb-1';
            $ci = 'w-full rounded-md border-gray-300 text-sm';
        @endphp
        <div class="fixed inset-0 z-50 bg-black/40 flex items-start sm:items-center justify-center overflow-y-auto p-3 sm:p-6" @keydown.escape.window="$wire.fermerCompte()">
            <div class="bg-white w-full max-w-lg rounded-xl shadow-2xl max-h-full overflow-y-auto">
                <div class="sp-band flex items-start justify-between gap-3 p-5 border-b">
                    <h2 class="text-xl font-bold text-slate-900">{{ $cree ? 'Compte créé' : 'Ajouter un compte' }}</h2>
                    <button type="button" wire:click="fermerCompte" class="h-9 w-9 shrink-0 rounded-lg border border-gray-300 text-gray-600 hover:border-zinc-900" title="Fermer">✕</button>
                </div>

                @if ($cree)
                    <div class="p-5 space-y-4" x-data="{ copie: false }">
                        <p class="text-sm text-slate-700">Le compte de <strong>{{ $cree['nom'] }}</strong> est prêt. Envoyez-lui ses accès maintenant : le mot de passe ne sera plus affiché après la fermeture.</p>
                        <pre x-ref="msg" class="whitespace-pre-wrap break-words rounded-lg border bg-zinc-50 p-3 text-sm font-sans text-slate-800">{{ $cree['message'] }}</pre>
                        @if ($cree['mail_voulu'])
                            <p class="text-xs {{ $cree['mail'] ? 'text-slate-500' : 'text-rose-600' }}">{{ $cree['mail'] ? 'Email de bienvenue envoyé à '.$cree['email'].' (sans le mot de passe).' : 'L’email de bienvenue n’est pas parti : envoyez les accès par WhatsApp.' }}</p>
                        @endif
                        <a href="{{ $cree['wa'] }}" target="_blank" rel="noopener" class="flex w-full h-11 items-center justify-center rounded-lg bg-[#16a34a] text-sm font-semibold !text-white hover:bg-[#15803d]">Envoyer par WhatsApp</a>
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" @click="navigator.clipboard.writeText($refs.msg.textContent).then(() => copie = true)" class="h-10 rounded-lg border border-gray-300 text-sm font-semibold text-gray-700 hover:border-zinc-900" x-text="copie ? 'Copié ✓' : 'Copier le message'">Copier le message</button>
                            <button type="button" wire:click="nouveauCompte" class="h-10 rounded-lg border border-gray-300 text-sm font-semibold text-gray-700 hover:border-zinc-900">Ajouter un autre</button>
                        </div>
                    </div>
                @else
                    <form wire:submit="creerCompte" class="p-5 space-y-3" autocomplete="off">
                        <div>
                            <label class="{{ $cl }}" for="cName">Nom</label>
                            <input wire:model="cName" id="cName" type="text" class="{{ $ci }}" autocomplete="off" required>
                            @error('cName') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="{{ $cl }}" for="cEmail">Email (facultatif : sans email, il se connecte avec son numéro)</label>
                            <input wire:model="cEmail" id="cEmail" type="email" class="{{ $ci }}" autocomplete="off">
                            @error('cEmail') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div class="grid sm:grid-cols-2 gap-3">
                            <div>
                                <label class="{{ $cl }}" for="cPhone">Numéro WhatsApp</label>
                                <input wire:model="cPhone" id="cPhone" type="tel" class="{{ $ci }}" autocomplete="off" placeholder="06 12 34 56 78" required>
                                @error('cPhone') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="{{ $cl }}" for="cPays">Pays</label>
                                <select wire:model="cPays" id="cPays" class="{{ $ci }}">
                                    @foreach ($pays_liste as $code => $label)
                                        <option value="{{ $code }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="grid sm:grid-cols-2 gap-3">
                            <div>
                                <label class="{{ $cl }}" for="cSociete">Société (facultatif)</label>
                                <input wire:model="cSociete" id="cSociete" type="text" class="{{ $ci }}" autocomplete="off" placeholder="sinon : son nom">
                                @error('cSociete') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="{{ $cl }}" for="cPassword">Mot de passe</label>
                                <input wire:model="cPassword" id="cPassword" type="text" class="{{ $ci }} font-mono" autocomplete="off" required>
                                @error('cPassword') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>
                        <div>
                            <label class="{{ $cl }}" for="cActivite">Type d'activité (facultatif)</label>
                            <select wire:model.live="cActivite" id="cActivite" class="{{ $ci }}">
                                <option value="">Choisir son activité</option>
                                @foreach (\App\Support\ProductFormFields::activites() as $ak => $al)
                                    <option value="{{ $ak }}">{{ $al }}</option>
                                @endforeach
                                <option value="autre">Autre (écrire mon activité)</option>
                            </select>
                            @if ($cActivite === 'autre')
                                <input wire:model="cActiviteLibre" type="text" maxlength="100" class="{{ $ci }} mt-2" autocomplete="off" aria-label="Votre type d'activité" placeholder="Ex. : Électronique, Papeterie, Jouets…">
                                @error('cActiviteLibre') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                            @endif
                        </div>
                        <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="cMail" class="rounded border-gray-300"> Envoyer aussi l’email de bienvenue</label>
                        <p class="text-xs text-slate-500">Comme une inscription normale : Premium d’essai pendant {{ \App\Support\Plans::TRIAL_DAYS }} jours.</p>
                        <button type="submit" wire:loading.attr="disabled" wire:target="creerCompte" class="w-full h-11 rounded-lg bg-[#16a34a] text-sm font-semibold !text-white hover:bg-[#15803d] disabled:opacity-60">Créer le compte</button>
                    </form>
                @endif
            </div>
        </div>
    @endif

    {{-- « Gérer » panel (2026-11-28; tabs and full control 2026-12-05) --}}
    @if ($g)
        @php
            $p = $g['project'];
            $planBadge = fn ($eff) => $eff === 'premium' ? 'bg-zinc-900 text-amber-300' : ($eff === 'pro' ? 'bg-[#ffcc00] text-zinc-900' : 'bg-gray-100 text-gray-600');
            $nom = $g['societe'] ?: $p->name;
            $btn = 'h-9 px-3 rounded-md border border-gray-300 text-xs font-semibold text-gray-700 hover:border-zinc-900';
            $lbl = 'block text-xs font-medium text-slate-500 mb-1';
            $inp = 'w-full rounded-md border-gray-300 text-sm';
        @endphp
        <div class="fixed inset-0 z-50 bg-black/40 flex items-start sm:items-center justify-center overflow-y-auto p-3 sm:p-6" x-data="{ bd: false }" @mousedown="bd = $event.target === $el" @click.self="if (bd) $wire.fermer(); bd = false" @keydown.escape.window="$wire.fermer()">
            <div class="bg-white w-full max-w-2xl rounded-xl shadow-2xl max-h-full overflow-y-auto">
                <div class="sp-band flex items-start justify-between gap-3 p-5 border-b">
                    <div>
                        <div class="text-xs font-semibold text-slate-500">Gérer le client</div>
                        <h2 class="text-xl font-bold text-slate-900">{{ $nom }}</h2>
                        <div class="text-sm text-slate-500">{{ $flags[$p->country_code ?: 'MA']['name'] ?? '—' }} · {{ $p->signup_source === 'self' ? 'inscrit seul (libre-service)' : 'créé par vous' }}@if ($p->signup_activite) · {{ $p->signup_activite }}@endif · inscrit le {{ $p->created_at->format('d/m/Y à H:i') }}</div>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        @if ($g['users']->where('is_superadmin', false)->isNotEmpty())
                            <button type="button" wire:click="entrer" wire:confirm="Entrer dans le compte de {{ $nom }} ? Tout ce que vous y faites est réel." class="h-9 px-3 rounded-lg bg-zinc-900 text-white text-xs font-semibold hover:bg-zinc-700">Entrer dans son compte</button>
                        @endif
                        <button type="button" wire:click="fermer" class="h-9 w-9 rounded-lg border border-gray-300 text-gray-600 hover:border-zinc-900" title="Fermer">✕</button>
                    </div>
                </div>

                <div class="flex gap-1 px-5 pt-3 border-b overflow-x-auto">
                    @foreach (['abo' => 'Abonnement', 'societe' => 'Société', 'users' => 'Utilisateurs ('.$g['users']->count().')', 'activite' => 'Activité'] as $k => $lab)
                        <button type="button" wire:click="$set('tab', '{{ $k }}')" class="px-3 py-2 text-sm font-semibold rounded-t-lg whitespace-nowrap {{ $tab === $k ? 'bg-[#ffcc00] text-zinc-900' : 'text-slate-500 hover:text-zinc-900' }}">{{ $lab }}</button>
                    @endforeach
                </div>

                @if (session('success'))<p class="mx-5 mt-4 rounded-lg bg-emerald-50 px-3 py-2 text-sm font-medium text-emerald-800">{{ session('success') }}</p>@endif
                @if (session('error'))<p class="mx-5 mt-4 rounded-lg bg-rose-50 px-3 py-2 text-sm font-medium text-rose-800">{{ session('error') }}</p>@endif

                <div class="p-5 space-y-4">
                    @if ($tab === 'abo')
                        <div class="rounded-lg border p-3 text-sm">
                            Actuellement : <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $planBadge($g['effectif']) }}">{{ \App\Support\Plans::LABELS[$g['effectif']] }}{{ $p->plan_trial && $g['effectif'] !== 'free' ? ' · essai' : '' }}</span>
                            @if ($g['effectif'] !== 'free')
                                @if ($p->plan_ends_at) jusqu’au <strong>{{ $p->plan_ends_at->format('d/m/Y') }}</strong> ({{ (int) today()->diffInDays($p->plan_ends_at->copy()->startOfDay()) }} jours restants)
                                @else <strong>sans date de fin</strong>@endif
                            @endif
                            @if ($p->plan !== 'free' && $g['effectif'] === 'free' && $p->plan_ends_at)<div class="text-xs text-rose-600 mt-1">Son plan {{ \App\Support\Plans::LABELS[$p->plan] ?? $p->plan }} a expiré le {{ $p->plan_ends_at->format('d/m/Y') }}.</div>@endif
                        </div>

                        <div>
                            <label class="{{ $lbl }}">1. Le plan</label>
                            <div class="grid grid-cols-3 gap-2">
                                @foreach (\App\Support\Plans::LABELS as $k => $lab)
                                    <button type="button" wire:click="$set('mPlan', '{{ $k }}')" class="h-10 rounded-lg border text-sm font-semibold {{ $mPlan === $k ? 'border-zinc-900 '.$planBadge($k) : 'border-gray-200 text-gray-700 hover:border-zinc-900' }}">{{ $lab }}</button>
                                @endforeach
                            </div>
                        </div>

                        @if ($mPlan !== 'free')
                            <div>
                                <label class="{{ $lbl }}">2. La date de fin (écrivez la date que vous voulez)</label>
                                <input wire:model="mUntil" type="date" class="{{ $inp }} h-11 text-base font-semibold disabled:opacity-40" @disabled($mNoEnd)>
                                @error('mUntil') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                                <div class="mt-2 flex flex-wrap gap-2">
                                    @foreach ([1 => '+ 1 mois', 6 => '+ 6 mois', 12 => '+ 1 an', -1 => '− 1 mois'] as $m => $lab)
                                        <button type="button" wire:click="duree({{ $m }})" class="{{ $btn }}">{{ $lab }}</button>
                                    @endforeach
                                    @foreach ([7 => '+ 7 jours', -7 => '− 7 jours'] as $d => $lab)
                                        <button type="button" wire:click="jours({{ $d }})" class="{{ $btn }}">{{ $lab }}</button>
                                    @endforeach
                                </div>
                                <label class="mt-3 flex items-center gap-2 text-sm"><input type="checkbox" wire:model.live="mNoEnd" class="rounded border-gray-300"> Sans date de fin (n’expire jamais)</label>
                            </div>
                            @unless ($mNoEnd)
                                <label class="flex items-start gap-2 text-sm">
                                    <input type="checkbox" wire:model.live="mTrial" class="mt-0.5 rounded border-gray-300">
                                    <span>Essai gratuit <span class="block text-xs text-slate-500">Coché : affiché « essai » (pas encore payé). Décoché : abonnement payé.</span></span>
                                </label>
                            @endunless
                        @else
                            <p class="text-xs text-slate-500">Free : 5 factures par mois, sans Copilot IA, scanner ni module Personnel. Ses données restent. Pour choisir une date, prenez d’abord Pro ou Premium.</p>
                        @endif

                        <button type="button" wire:click="enregistrerPlan" wire:confirm="Appliquer à {{ $nom }} ?" class="w-full h-11 rounded-lg bg-[#16a34a] text-white text-sm font-semibold hover:bg-[#15803d]">Enregistrer l’abonnement</button>
                        @if ($g['effectif'] !== 'free')
                            <button type="button" wire:click="expirer" wire:confirm="Arrêter maintenant l’abonnement de {{ $nom }} ? Il passe en Free." class="w-full h-10 rounded-lg border border-[#d92d20] text-sm font-semibold text-[#d92d20] hover:bg-rose-50">Arrêter l’abonnement maintenant</button>
                        @endif

                    @elseif ($tab === 'societe')
                        <div>
                            <label class="{{ $lbl }}">Nom de la société (sur ses documents)</label>
                            <input wire:model="sSociete" type="text" class="{{ $inp }}">
                            @error('sSociete') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div class="grid sm:grid-cols-2 gap-3">
                            <div>
                                <label class="{{ $lbl }}">Nom du projet (liste interne)</label>
                                <input wire:model="sName" type="text" class="{{ $inp }}">
                                @error('sName') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="{{ $lbl }}">Téléphone / WhatsApp</label>
                                <input wire:model="sPhone" type="text" class="{{ $inp }}">
                                @error('sPhone') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>
                        @if ($g['contact'])
                            <div>
                                <label class="{{ $lbl }}">Email de {{ $g['contact']->name }} (pour se connecter)</label>
                                <input wire:model="sEmail" type="email" class="{{ $inp }}" autocomplete="off" placeholder="nom@exemple.com">
                                @error('sEmail') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>
                        @endif
                        <div>
                            <label class="{{ $lbl }}">Notes (privées : vous seul les voyez)</label>
                            <textarea wire:model="sNotes" rows="3" class="{{ $inp }}" placeholder="Ville, ce qu’il vend, ce qu’il a demandé…"></textarea>
                            @error('sNotes') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                        <button type="button" wire:click="enregistrerSociete" class="w-full h-11 rounded-lg bg-[#16a34a] text-white text-sm font-semibold hover:bg-[#15803d]">Enregistrer</button>

                        <div class="rounded-lg border p-3 text-sm flex items-center justify-between gap-3">
                            <span>{{ $p->is_active ? 'Compte actif : il peut se connecter.' : 'Compte désactivé : personne ne peut se connecter.' }}</span>
                            <button type="button" wire:click="basculerCompte" wire:confirm="{{ $p->is_active ? 'Désactiver' : 'Réactiver' }} le compte de {{ $nom }} ?" class="h-9 px-3 rounded-lg text-sm font-semibold shrink-0 {{ $p->is_active ? 'bg-[#d92d20] text-white hover:bg-[#b42318]' : 'bg-[#16a34a] text-white hover:bg-[#15803d]' }}">{{ $p->is_active ? 'Désactiver' : 'Réactiver' }}</button>
                        </div>

                        <div class="rounded-lg border border-rose-300 p-3 text-sm space-y-2" wire:key="del-{{ $p->id }}-{{ $delOpen ? 1 : 0 }}" @if ($delOpen) x-init="$nextTick(() => $el.scrollIntoView({ block: 'center' }))" @endif>
                            <div class="font-semibold text-[#d92d20]">Supprimer définitivement</div>
                            @if ($g['refus'])
                                <p class="text-xs text-slate-600">{{ $g['refus'] }}</p>
                            @elseif (! $delOpen)
                                <p class="text-xs text-slate-600">Efface la société, ses utilisateurs et toutes ses données.</p>
                                <button type="button" wire:click="$set('delOpen', true)" class="{{ $btn }} !text-[#d92d20] !border-rose-300">Supprimer cette société…</button>
                            @else
                                <p class="text-xs text-slate-600">Seront effacés : {{ collect($g['counts'])->filter()->map(fn ($n, $l) => $n.' '.mb_strtolower($l))->implode(', ') ?: 'aucun document' }}, et {{ $g['users']->count() }} utilisateur(s).</p>
                                <div><label class="{{ $lbl }}">Écrivez le nom : <strong class="select-all">{{ trim($nom) }}</strong></label><input wire:model="delNom" type="text" class="{{ $inp }}" autocomplete="off"></div>
                                <div><label class="{{ $lbl }}">Votre mot de passe</label><input wire:model="delPassword" type="password" class="{{ $inp }}" autocomplete="new-password"></div>
                                @error('delPassword') <p class="text-red-600 text-xs">{{ $message }}</p> @enderror
                                <div class="flex gap-2">
                                    <button type="button" wire:click="supprimer" wire:confirm="Dernière confirmation : supprimer {{ $nom }} ?" class="h-9 px-4 rounded-lg bg-[#d92d20] text-white text-xs font-semibold hover:bg-[#b42318]">Supprimer pour toujours</button>
                                    <button type="button" wire:click="$set('delOpen', false)" class="{{ $btn }}">Annuler</button>
                                </div>
                            @endif
                            @error('delNom') <p class="text-red-600 text-xs">{{ $message }}</p> @enderror
                        </div>

                    @elseif ($tab === 'users')
                        @foreach ($g['users'] as $u)
                            <div class="rounded-lg border p-3 text-sm space-y-2" wire:key="gu-{{ $u->id }}">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="font-semibold">{{ $u->name }} <span class="text-xs font-normal text-slate-500">{{ $u->role === 'admin' ? 'administrateur' : 'utilisateur' }}</span>
                                        @if (! $u->isActive())<span class="ms-1 text-xs font-semibold text-rose-600">désactivé</span>@endif</span>
                                    @if ($u->email_verified_at || $u->phone_verified_at)
                                        <span class="text-xs font-semibold text-emerald-700">{{ $u->email_verified_at ? 'email confirmé' : 'numéro confirmé' }}</span>
                                    @else
                                        <span class="text-xs font-semibold text-amber-700">{{ $u->verify_channel ? 'attend son code' : ($u->email ? 'email non confirmé' : 'numéro non confirmé') }}</span>
                                    @endif
                                </div>
                                @if ($u->email)<a href="mailto:{{ $u->email }}" class="text-xs underline decoration-amber-400 decoration-2">{{ $u->email }}</a>@endif
                                @if ($u->phone)<div class="text-xs text-slate-600">Se connecte aussi avec +{{ $u->phone }}</div>@endif

                                @if ($u->is_superadmin)
                                    <p class="text-xs text-slate-500">Votre compte superadmin : à modifier depuis « Profil ».</p>
                                @elseif ($uId === $u->id)
                                    <div class="grid sm:grid-cols-2 gap-2 border-t pt-2">
                                        <div><label class="{{ $lbl }}">Nom</label><input wire:model="uName" type="text" class="{{ $inp }}">@error('uName') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror</div>
                                        <div><label class="{{ $lbl }}">Email (pour se connecter)</label><input wire:model="uEmail" type="email" class="{{ $inp }}" autocomplete="off">@error('uEmail') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror</div>
                                        <div><label class="{{ $lbl }}">Numéro (pour se connecter)</label><input wire:model="uPhone" type="tel" class="{{ $inp }}" autocomplete="off">@error('uPhone') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror</div>
                                        <div><label class="{{ $lbl }}">Rôle</label><select wire:model="uRole" class="{{ $inp }}"><option value="admin">Administrateur</option><option value="user">Utilisateur</option></select>@error('uRole') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror</div>
                                        <div><label class="{{ $lbl }}">Nouveau mot de passe (facultatif)</label><input wire:model="uPassword" type="text" class="{{ $inp }}" autocomplete="off" placeholder="8 caractères au moins">@error('uPassword') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror</div>
                                    </div>
                                    <div class="flex gap-2">
                                        <button type="button" wire:click="enregistrerUser" class="h-9 px-4 rounded-lg bg-[#16a34a] text-white text-xs font-semibold hover:bg-[#15803d]">Enregistrer</button>
                                        <button type="button" wire:click="annulerUser" class="{{ $btn }}">Annuler</button>
                                    </div>
                                @else
                                    <div class="flex flex-wrap gap-2">
                                        <button type="button" wire:click="entrer({{ $u->id }})" wire:confirm="Entrer dans Stokito en tant que {{ $u->name }} ? Tout ce que vous y faites est réel." class="{{ $btn }}">Entrer en tant que</button>
                                        <button type="button" wire:click="editerUser({{ $u->id }})" class="{{ $btn }}">Modifier / mot de passe</button>
                                        @if ($u->email)
                                            <button type="button" wire:click="envoyerLien({{ $u->id }})" wire:confirm="Envoyer à {{ $u->email }} un lien pour changer son mot de passe ?" class="{{ $btn }}">Envoyer le lien mot de passe</button>
                                        @endif
                                        @if ($u->verify_channel || (! $u->email_verified_at && ! $u->phone_verified_at))
                                            <button type="button" wire:click="confirmerEmail({{ $u->id }})" wire:confirm="Marquer le compte de {{ $u->name }} comme confirmé ?" class="{{ $btn }}">Marquer confirmé</button>
                                        @endif
                                        <button type="button" wire:click="basculerUser({{ $u->id }})" wire:confirm="{{ $u->isActive() ? 'Désactiver' : 'Réactiver' }} {{ $u->name }} ?" class="{{ $btn }} {{ $u->isActive() ? '!text-[#d92d20]' : '!text-[#16a34a]' }}">{{ $u->isActive() ? 'Désactiver' : 'Réactiver' }}</button>
                                    </div>
                                @endif
                            </div>
                        @endforeach

                    @else
                        <div class="rounded-lg border p-3 text-sm space-y-1">
                            <div class="flex justify-between gap-3"><span class="text-slate-500">Dernière visite</span>
                                <span class="font-semibold">{{ $g['lastSeen'] ? $g['lastSeen']->format('d/m/Y H:i').' ('.$g['lastSeen']->locale('fr')->diffForHumans().')' : 'pas encore suivie' }}</span></div>
                            <div class="flex justify-between gap-3"><span class="text-slate-500">Dernier document</span>
                                <span class="font-semibold {{ $g['lastDoc'] ? '' : 'text-rose-600' }}">{{ $g['lastDoc'] ? $g['lastDoc']->format('d/m/Y').' ('.$g['lastDoc']->locale('fr')->diffForHumans().')' : 'aucun' }}</span></div>
                        </div>
                        <h3 class="font-semibold text-slate-900">Au total</h3>
                        <div class="grid grid-cols-2 gap-2 text-sm">
                            @foreach ($g['counts'] as $lab => $nb)
                                <div class="rounded-lg border px-3 py-1.5 flex justify-between"><span class="text-slate-500">{{ $lab }}</span><span class="font-semibold {{ $nb ? 'text-emerald-700' : 'text-slate-400' }}">{{ $nb }}</span></div>
                            @endforeach
                        </div>
                        <h3 class="font-semibold text-slate-900">Ce mois-ci</h3>
                        <div class="grid grid-cols-3 gap-2 text-sm">
                            @foreach ($g['mois'] as $lab => $nb)
                                <div class="rounded-lg border px-3 py-1.5"><div class="text-xs text-slate-500">{{ $lab }}</div><div class="font-semibold">{{ $nb }}</div></div>
                            @endforeach
                        </div>
                        <h3 class="font-semibold text-slate-900">Paiements en ligne</h3>
                        @forelse ($g['paiements'] as $pay)
                            <div class="rounded-lg border px-3 py-1.5 text-sm flex flex-wrap justify-between gap-2">
                                <span>{{ $pay->created_at->format('d/m/Y') }} · {{ \App\Support\Plans::LABELS[$pay->plan] ?? $pay->plan }}</span>
                                <span class="font-semibold">{{ number_format($pay->amount, 2, ',', ' ') }} {{ $pay->currency }} · {{ ['completed' => 'payé', 'pending' => 'en attente', 'failed' => 'échoué'][$pay->status] ?? $pay->status }}{{ $pay->mode === 'sandbox' ? ' (test)' : '' }}</span>
                            </div>
                        @empty
                            <p class="text-sm text-slate-500">Aucun paiement PayPal.</p>
                        @endforelse
                    @endif

                    @if ($g['whatsapp'])
                        <a href="https://wa.me/{{ $g['whatsapp'] }}?text={{ rawurlencode('Bonjour, c’est l’équipe Stokito. Merci pour votre inscription ! Avez-vous besoin d’aide pour démarrer (produits, devis, factures) ?') }}" target="_blank" rel="noopener"
                            class="inline-flex items-center gap-2 h-10 px-4 rounded-lg bg-[#16a34a] text-white text-sm font-semibold hover:bg-[#15803d]">WhatsApp {{ $p->contact_phone }}</a>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
