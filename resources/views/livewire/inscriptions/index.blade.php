<div class="p-4 sm:p-6 lg:p-8 space-y-6 max-w-7xl">
    @php
        $card = 'bg-white border-2 border-zinc-200 p-4 sm:p-5';
        $pct = fn ($a, $b) => $b > 0 ? round($a / $b * 100) : 0;
        $flags = \App\Support\Countries::ALL;
    @endphp
    <div>
        <p class="ind-mono text-xs text-zinc-500">Superadmin</p>
        <h1 class="ind-h text-4xl leading-none mt-1">Inscriptions</h1>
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
            <div class="mt-1 text-xs text-slate-500">{{ $pct((int) $stats->verifies, (int) $stats->total) }} % ont confirmé leur email</div>
        </div>
    </div>


    <div class="bg-white border border-zinc-200 p-4 flex flex-wrap items-center gap-3 rounded-xl">
        <input wire:model.live.debounce.400ms="search" type="search" placeholder="Société, nom ou email…" class="flex-1 min-w-[220px] rounded-md border-gray-300 text-sm">
        <select wire:model.live="periode" class="rounded-md border-gray-300 text-sm">
            <option value="all">Toutes les dates</option>
            <option value="7">7 derniers jours</option>
            <option value="30">30 derniers jours</option>
            <option value="90">90 derniers jours</option>
        </select>
        <label class="inline-flex items-center gap-2 text-sm"><input wire:model.live="actifs" type="checkbox" class="rounded border-gray-300"> Actives seulement</label>
    </div>

    <div class="bg-white border border-zinc-200 overflow-x-auto rounded-lg">
        <table class="min-w-full text-sm">
            <thead class="bg-zinc-50 text-zinc-500 text-xs border-b border-zinc-200">
                <tr>
                    <th class="text-start px-4 py-3">Société</th>
                    <th class="text-start px-4 py-3">Contact</th>
                    <th class="text-start px-4 py-3">Inscription</th>
                    <th class="text-end px-4 py-3">Produits</th>
                    <th class="text-end px-4 py-3">Clients</th>
                    <th class="text-end px-4 py-3">Devis</th>
                    <th class="text-end px-4 py-3">Factures</th>
                    <th class="text-start px-4 py-3">Plan</th>
                    <th class="text-start px-4 py-3">Dernière activité</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($rows as $r)
                    @php
                        $last = collect([$r->last_facture, $r->last_devis])->filter()->max();
                        $wa = $r->contact_phone ? \App\Support\Relance::phone($r->contact_phone, $r->country_code ?: 'MA') : null;
                        $actif = ($r->nb_devis + $r->nb_factures) > 0;
                    @endphp
                    <tr class="{{ $r->is_active ? '' : 'opacity-50' }}">
                        <td class="px-4 py-3">
                            <div class="font-semibold text-slate-900">{{ $r->societe ?: $r->name }}</div>
                            <div class="text-xs text-slate-500">{{ $flags[$r->country_code ?: 'MA']['name'] ?? '—' }} · {{ $r->signup_source === 'self' ? 'libre-service' : 'créé par admin' }}@if (! $r->is_active) · désactivé @endif</div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="text-slate-800">{{ $r->admin_name ?: '—' }}</div>
                            @if ($r->admin_email)
                                <a href="mailto:{{ $r->admin_email }}" class="text-xs underline decoration-amber-400 decoration-2">{{ $r->admin_email }}</a>
                                @if (! $r->verified_at)<span class="ms-1 text-[10px] font-semibold text-amber-700">non confirmé</span>@endif
                            @endif
                            @if ($wa)<div><a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener" class="text-xs text-emerald-700 underline">WhatsApp {{ $r->contact_phone }}</a></div>@endif
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap text-slate-700">{{ \Illuminate\Support\Carbon::parse($r->created_at)->format('d/m/Y') }}<div class="text-xs text-slate-400">{{ \Illuminate\Support\Carbon::parse($r->created_at)->locale('fr')->diffForHumans() }}</div></td>
                        <td class="px-4 py-3 text-end">{{ $r->nb_products }}</td>
                        <td class="px-4 py-3 text-end">{{ $r->nb_clients }}</td>
                        <td class="px-4 py-3 text-end">{{ $r->nb_devis }}</td>
                        <td class="px-4 py-3 text-end font-semibold {{ $r->nb_factures ? 'text-emerald-700' : '' }}">{{ $r->nb_factures }}</td>
                        @php
                            $eff = ($r->plan && $r->plan !== 'free' && $r->plan_ends_at && \Illuminate\Support\Carbon::parse($r->plan_ends_at)->isFuture()) ? $r->plan : 'free';
                        @endphp
                        <td class="px-4 py-3 whitespace-nowrap">
                            <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $eff === 'premium' ? 'bg-zinc-900 text-amber-300' : ($eff === 'pro' ? 'bg-[#ffcc00] text-zinc-900' : 'bg-gray-100 text-gray-600') }}">{{ \App\Support\Plans::LABELS[$eff] }}{{ $r->plan_trial && $eff !== 'free' ? ' · essai' : '' }}</span>
                            @if ($eff !== 'free')<div class="text-xs text-slate-400 mt-0.5">→ {{ \Illuminate\Support\Carbon::parse($r->plan_ends_at)->format('d/m/Y') }}</div>@endif
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            @if ($r->last_seen)<div class="text-xs text-slate-500">Vu {{ \Illuminate\Support\Carbon::parse($r->last_seen)->locale('fr')->diffForHumans() }}</div>@endif
                            @if ($last)
                                {{ \Illuminate\Support\Carbon::parse($last)->format('d/m/Y') }}
                            @else
                                <span class="text-xs font-semibold {{ $actif ? '' : 'text-rose-600' }}">Aucun document</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-end">
                            <button type="button" wire:click="gerer({{ $r->id }})" class="h-8 px-3 rounded-md bg-[#ffcc00] text-xs font-semibold text-zinc-900 hover:bg-[#ffd633] whitespace-nowrap">Gérer</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="px-4 py-10 text-center text-slate-400">Aucune inscription.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $rows->links() }}</div>

    {{-- « Gérer » panel (2026-11-28) --}}
    @if ($g)
        @php
            $p = $g['project'];
            $planBadge = fn ($eff) => $eff === 'premium' ? 'bg-zinc-900 text-amber-300' : ($eff === 'pro' ? 'bg-[#ffcc00] text-zinc-900' : 'bg-gray-100 text-gray-600');
        @endphp
        <div class="fixed inset-0 z-50 bg-black/40 flex items-start sm:items-center justify-center overflow-y-auto p-3 sm:p-6" x-data="{ bd: false }" @mousedown="bd = $event.target === $el" @click.self="if (bd) $wire.fermer(); bd = false" @keydown.escape.window="$wire.fermer()">
            <div class="bg-white w-full max-w-3xl rounded-xl shadow-2xl">
                <div class="sp-band flex items-start justify-between gap-3 p-5 border-b">
                    <div>
                        <div class="text-xs font-semibold text-slate-500">Gérer le client</div>
                        <h2 class="text-xl font-bold text-slate-900">{{ $g['societe'] ?: $p->name }}</h2>
                        <div class="text-sm text-slate-500">{{ $flags[$p->country_code ?: 'MA']['name'] ?? '—' }} · {{ $p->signup_source === 'self' ? 'inscrit seul (libre-service)' : 'créé par vous' }} · inscrit le {{ $p->created_at->format('d/m/Y à H:i') }}</div>
                    </div>
                    <button type="button" wire:click="fermer" class="h-9 w-9 shrink-0 rounded-lg border border-gray-300 text-gray-600 hover:border-zinc-900" title="Fermer">✕</button>
                </div>

                <div class="p-5 grid grid-cols-1 md:grid-cols-2 gap-5">
                    {{-- activity --}}
                    <div class="space-y-3">
                        <h3 class="font-semibold text-slate-900">Activité</h3>
                        <div class="rounded-lg border p-3 text-sm space-y-1">
                            <div class="flex justify-between gap-3"><span class="text-slate-500">Dernière visite</span>
                                <span class="font-semibold">{{ $g['lastSeen'] ? $g['lastSeen']->format('d/m/Y H:i').' ('.$g['lastSeen']->locale('fr')->diffForHumans().')' : 'pas encore suivie' }}</span></div>
                            <div class="flex justify-between gap-3"><span class="text-slate-500">Dernier document</span>
                                <span class="font-semibold {{ $g['lastDoc'] ? '' : 'text-rose-600' }}">{{ $g['lastDoc'] ? $g['lastDoc']->format('d/m/Y').' ('.$g['lastDoc']->locale('fr')->diffForHumans().')' : 'aucun' }}</span></div>
                        </div>
                        <div class="grid grid-cols-2 gap-2 text-sm">
                            @foreach ($g['counts'] as $lab => $nb)
                                <div class="rounded-lg border px-3 py-1.5 flex justify-between"><span class="text-slate-500">{{ $lab }}</span><span class="font-semibold {{ $nb ? 'text-emerald-700' : 'text-slate-400' }}">{{ $nb }}</span></div>
                            @endforeach
                        </div>
                        <p class="text-xs text-slate-500">« Dernière visite » est notée depuis le 28/11/2026, à chaque utilisation de l’application (toutes les 5 minutes au plus).</p>

                        <h3 class="font-semibold text-slate-900 pt-2">Utilisateurs</h3>
                        <div class="space-y-2">
                            @foreach ($g['users'] as $u)
                                <div class="rounded-lg border p-3 text-sm" wire:key="gu-{{ $u->id }}">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="font-semibold">{{ $u->name }} <span class="text-xs font-normal text-slate-500">{{ $u->role === 'admin' ? 'administrateur' : 'utilisateur' }}</span></span>
                                        @if ($u->email_verified_at)
                                            <span class="text-xs font-semibold text-emerald-700">email confirmé</span>
                                        @else
                                            <span class="text-xs font-semibold text-amber-700">email non confirmé</span>
                                        @endif
                                    </div>
                                    <a href="mailto:{{ $u->email }}" class="text-xs underline decoration-amber-400 decoration-2">{{ $u->email }}</a>
                                    @if (! $u->email_verified_at)
                                        <p class="mt-1 text-xs text-slate-500">Il n’a pas cliqué le lien reçu par email. Ça ne le bloque pas : il peut utiliser Stokito normalement.</p>
                                        <button type="button" wire:click="confirmerEmail({{ $u->id }})" wire:confirm="Marquer l’email de {{ $u->name }} comme confirmé ?" class="mt-1 text-xs font-semibold underline">Marquer comme confirmé</button>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                        @if ($g['whatsapp'])
                            <a href="https://wa.me/{{ $g['whatsapp'] }}?text={{ rawurlencode('Bonjour, c’est l’équipe Stokito. Merci pour votre inscription ! Avez-vous besoin d’aide pour démarrer (produits, devis, factures) ?') }}" target="_blank" rel="noopener"
                                class="inline-flex items-center gap-2 h-10 px-4 rounded-lg bg-[#16a34a] text-white text-sm font-semibold hover:bg-[#15803d]">WhatsApp {{ $p->contact_phone }}</a>
                        @endif
                    </div>

                    {{-- plan --}}
                    <div class="space-y-3">
                        <h3 class="font-semibold text-slate-900">Abonnement</h3>
                        <div class="rounded-lg border p-3 text-sm">
                            Actuellement : <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $planBadge($g['effectif']) }}">{{ \App\Support\Plans::LABELS[$g['effectif']] }}{{ $p->plan_trial && $g['effectif'] !== 'free' ? ' · essai' : '' }}</span>
                            @if ($g['effectif'] !== 'free' && $p->plan_ends_at) jusqu’au <strong>{{ $p->plan_ends_at->format('d/m/Y') }}</strong>@endif
                            @if ($p->plan !== 'free' && $g['effectif'] === 'free' && $p->plan_ends_at)<div class="text-xs text-rose-600 mt-1">Son plan {{ \App\Support\Plans::LABELS[$p->plan] ?? $p->plan }} a expiré le {{ $p->plan_ends_at->format('d/m/Y') }}.</div>@endif
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-500 mb-1">Nouveau plan</label>
                            <div class="grid grid-cols-3 gap-2">
                                @foreach (\App\Support\Plans::LABELS as $k => $lab)
                                    <button type="button" wire:click="$set('mPlan', '{{ $k }}')" class="h-10 rounded-lg border text-sm font-semibold {{ $mPlan === $k ? 'border-zinc-900 '.$planBadge($k) : 'border-gray-200 text-gray-700 hover:border-zinc-900' }}">{{ $lab }}</button>
                                @endforeach
                            </div>
                        </div>
                        @if ($mPlan !== 'free')
                            <div>
                                <label class="block text-xs font-medium text-slate-500 mb-1">Jusqu’au</label>
                                <input wire:model="mUntil" type="date" class="w-full rounded-md border-gray-300 text-sm">
                                @error('mUntil') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                                <div class="mt-2 flex flex-wrap gap-2">
                                    @foreach ([1 => '+ 1 mois', 3 => '+ 3 mois', 6 => '+ 6 mois', 12 => '+ 1 an'] as $m => $lab)
                                        <button type="button" wire:click="duree({{ $m }})" class="h-8 px-3 rounded-md border border-gray-300 text-xs font-semibold text-gray-700 hover:border-zinc-900">{{ $lab }}</button>
                                    @endforeach
                                </div>
                            </div>
                            <label class="flex items-start gap-2 text-sm">
                                <input type="checkbox" wire:model="mTrial" class="mt-0.5 rounded border-gray-300">
                                <span>Essai gratuit <span class="block text-xs text-slate-500">Coché : affiché « essai » (pas encore payé). Décoché : abonnement payé.</span></span>
                            </label>
                        @else
                            <p class="text-xs text-slate-500">Free : 5 factures par mois, sans Copilot IA, scanner ni module Personnel. Ses données restent.</p>
                        @endif
                        <button type="button" wire:click="enregistrerPlan" wire:confirm="Appliquer ce plan à {{ $g['societe'] ?: $p->name }} ?" class="w-full h-11 rounded-lg bg-[#16a34a] text-white text-sm font-semibold hover:bg-[#15803d]">Appliquer le plan</button>

                        <h3 class="font-semibold text-slate-900 pt-3">Compte</h3>
                        <div class="rounded-lg border p-3 text-sm flex items-center justify-between gap-3">
                            <span>{{ $p->is_active ? 'Actif : il peut se connecter.' : 'Désactivé : il ne peut plus se connecter.' }}</span>
                            <button type="button" wire:click="basculerCompte" wire:confirm="{{ $p->is_active ? 'Désactiver' : 'Réactiver' }} le compte de {{ $g['societe'] ?: $p->name }} ?" class="h-9 px-3 rounded-lg text-sm font-semibold {{ $p->is_active ? 'bg-[#d92d20] text-white hover:bg-[#b42318]' : 'bg-[#16a34a] text-white hover:bg-[#15803d]' }}">{{ $p->is_active ? 'Désactiver' : 'Réactiver' }}</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
