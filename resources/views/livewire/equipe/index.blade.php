@php
    $money = fn ($v) => \App\Support\Fmt::money($v);
    $qte = fn ($v) => \App\Support\Fmt::qty($v);
    $th = 'px-4 py-3 text-start text-[13px] font-bold whitespace-nowrap';
    $thr = 'px-4 py-3 text-end text-[13px] font-bold whitespace-nowrap';
    $td = 'px-4 py-3 text-sm';
    $tdr = 'px-4 py-3 text-sm text-end tabular-nums whitespace-nowrap';
    $row = fn ($loop) => $loop->even ? 'bg-[#fffbeb]' : 'bg-white';
    $vert = 'inline-flex h-10 items-center rounded-md bg-[#16a34a] px-4 text-sm font-semibold text-white hover:bg-[#15803d]';
    $inactif = fn ($u) => $u && ! $u->isActive();
@endphp
<div class="py-6 px-4 sm:px-6">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3 border-b border-zinc-200 pb-3">
        <h1 class="text-2xl font-bold text-zinc-900">Équipe terrain</h1>
        <div class="flex flex-wrap items-center gap-2">
            <div class="flex items-center rounded-md border border-zinc-300 bg-white">
                <button type="button" wire:click="decaler(-1)" class="h-10 w-10 text-lg" aria-label="Mois précédent">‹</button>
                <span class="px-2 text-sm font-semibold tabular-nums" data-sp="mois">{{ $du->format('m/Y') }}</span>
                <button type="button" wire:click="decaler(1)" @disabled($estCeMois) class="h-10 w-10 text-lg disabled:opacity-30" aria-label="Mois suivant">›</button>
            </div>
            <button type="button" wire:click="nouveau" class="{{ $vert }}">+ Ajouter un membre</button>
        </div>
    </div>

    @if ($acces)
        <div class="mb-5 rounded-lg border border-green-200 bg-green-50 p-4" x-data="{ copie: false }">
            <p class="font-semibold text-green-900"><span>Accès à envoyer à</span> <span>{{ $acces['nom'] }}</span></p>
            <p class="mt-1 whitespace-pre-line break-words text-sm text-green-900">{{ $acces['message'] }}</p>
            <p class="mt-1 text-sm text-green-800">Le mot de passe ne sera plus affiché après.</p>
            <div class="mt-3 flex flex-wrap gap-2">
                <a href="{{ $acces['wa'] }}" target="_blank" rel="noopener" class="{{ $vert }}">Envoyer par WhatsApp</a>
                <button type="button" @click="navigator.clipboard.writeText(@js($acces['message'])); copie = true" class="h-10 rounded-md border border-zinc-300 bg-white px-4 text-sm font-semibold"><span x-show="! copie">Copier</span><span x-show="copie" x-cloak>Copié</span></button>
                <button type="button" wire:click="$set('acces', null)" class="h-10 px-3 text-sm font-semibold text-zinc-600">Fermer</button>
            </div>
        </div>
    @endif

    {{-- what is left at the end of the month --}}
    <section class="mb-6 rounded-lg border border-zinc-200 bg-white shadow-sm" data-sp="resultat">
        <h2 class="border-b border-zinc-100 px-5 py-3 font-bold">Résultat du mois</h2>
        <dl class="divide-y divide-zinc-100 px-5">
            @foreach ([['Ventes', $resultat['ventes'], ''], ['Prix d’achat des produits vendus', $resultat['cout'], '−'], ['Dépenses', $resultat['frais'], '−'], ['Commissions des prévendeurs', $resultat['commissions'], '−']] as [$lib, $v, $signe])
                <div class="flex justify-between gap-4 py-2.5 text-sm"><dt class="text-zinc-600">{{ $lib }}</dt><dd class="font-semibold tabular-nums whitespace-nowrap" dir="ltr">{{ $signe }} {{ $money($v) }} {{ $devise }}</dd></div>
            @endforeach
            <div class="flex items-baseline justify-between gap-4 py-3"><dt class="font-bold">Ce qu’il vous reste</dt><dd class="text-2xl font-bold tabular-nums whitespace-nowrap {{ $resultat['net'] < 0 ? 'text-red-600' : 'text-green-700' }}" dir="ltr" data-sp="net">{{ $money($resultat['net']) }} {{ $devise }}</dd></div>
        </dl>
        <div class="space-y-1 border-t border-zinc-100 px-5 py-3 text-sm text-zinc-500">
            @if ($resultat['sans_prix'])<p class="font-semibold text-amber-700"><span>Produits vendus sans prix d’achat :</span> <span>{{ $resultat['sans_prix'] }}</span>. <span>Le résultat affiché est trop haut tant qu’il manque.</span></p>@endif
            <p>Calculé avec le prix d’achat actuel des produits. Les commissions sont déjà comptées : ne les ajoutez pas aux dépenses.</p>
        </div>
    </section>

    <section class="mb-6 overflow-hidden rounded-lg bg-white shadow">
        <h2 class="px-5 py-3 font-bold">Prévendeurs</h2>
        <div class="overflow-x-auto"><table class="sp-model min-w-full">
            <thead><tr><th class="{{ $th }}">Nom</th><th class="{{ $thr }}">Commandes prises</th><th class="{{ $thr }}">Total pris</th><th class="{{ $thr }}">Livrées</th><th class="{{ $thr }}">Ventes validées</th><th class="{{ $thr }}">%</th><th class="{{ $thr }}">Commission</th><th class="{{ $thr }}">Actions</th></tr></thead>
            <tbody class="divide-y divide-zinc-200">
            @forelse ($prevendeurs as $l)
                <tr wire:key="p-{{ $l['id'] }}" class="{{ $row($loop) }}"><td class="{{ $td }} font-semibold">{{ $l['nom'] }} @if ($inactif($l['u']))<span class="text-xs font-medium text-zinc-400">Inactif</span>@endif</td>
                    <td class="{{ $tdr }}">{{ $l['prises'] }}</td><td class="{{ $tdr }}">{{ $money($l['prises_total']) }}</td><td class="{{ $tdr }}">{{ $l['livrees'] }}</td><td class="{{ $tdr }} font-semibold">{{ $money($l['livrees_total']) }}</td>
                    <td class="{{ $tdr }}">{{ $l['u']?->commission_pct !== null ? $qte($l['u']->commission_pct) : '—' }}</td><td class="{{ $tdr }} font-bold">{{ $money($l['commission']) }}</td>
                    <td class="{{ $tdr }}"><a href="{{ route('equipe.releve.pdf', [$l['id'], $mois]) }}" target="_blank" rel="noopener" class="sp-dl font-semibold underline">Relevé PDF</a>@if ($l['u']) <button type="button" wire:click="modifier({{ $l['u']->id }})" class="ms-3 font-semibold underline">Modifier</button>@endif</td></tr>
            @empty
                <tr><td colspan="8" class="px-5 py-6 text-center text-sm text-zinc-500">Aucun prévendeur. Ajoutez un membre pour commencer.</td></tr>
            @endforelse
            </tbody></table></div>
    </section>

    <section class="mb-6 overflow-hidden rounded-lg bg-white shadow">
        <h2 class="px-5 py-3 font-bold">Livreurs</h2>
        <div class="overflow-x-auto"><table class="sp-model min-w-full">
            <thead><tr><th class="{{ $th }}">Nom</th><th class="{{ $thr }}">À charger</th><th class="{{ $thr }}">À livrer</th><th class="{{ $thr }}">Livrées</th><th class="{{ $thr }}">Encaissé aujourd’hui</th><th class="{{ $thr }}">Encaissé ce mois</th><th class="{{ $th }}">Stock dans le véhicule</th><th class="{{ $thr }}">Actions</th></tr></thead>
            <tbody class="divide-y divide-zinc-200">
            @forelse ($livreurs as $l)
                <tr wire:key="l-{{ $l['u']->id }}" class="{{ $row($loop) }}"><td class="{{ $td }} font-semibold">{{ $l['u']->name }} @if ($inactif($l['u']))<span class="text-xs font-medium text-zinc-400">Inactif</span>@endif</td>
                    <td class="{{ $tdr }}">{{ $l['a_charger'] }}</td><td class="{{ $tdr }}">{{ $l['chargees'] }}</td><td class="{{ $tdr }}">{{ $l['livrees'] }}</td><td class="{{ $tdr }} font-bold">{{ $money($l['jour']) }}</td><td class="{{ $tdr }}">{{ $money($l['mois']) }}</td>
                    <td class="{{ $td }}">@if ($l['vehicule']->isEmpty())—@else<details><summary class="cursor-pointer font-semibold underline">Voir</summary><ul class="mt-1">@foreach ($l['vehicule'] as $v)<li class="flex justify-between gap-4"><span>{{ $v['nom'] }}</span><span class="font-semibold tabular-nums">{{ $qte($v['quantite']) }}</span></li>@endforeach</ul></details>@endif</td>
                    <td class="{{ $tdr }}"><button type="button" wire:click="modifier({{ $l['u']->id }})" class="font-semibold underline">Modifier</button></td></tr>
            @empty
                <tr><td colspan="8" class="px-5 py-6 text-center text-sm text-zinc-500">Aucun livreur.</td></tr>
            @endforelse
            </tbody></table></div>
    </section>

    <section class="mb-6 overflow-hidden rounded-lg bg-white shadow">
        <h2 class="px-5 py-3 font-bold">Vendeurs avec véhicule</h2>
        <div class="overflow-x-auto"><table class="sp-model min-w-full">
            <thead><tr><th class="{{ $th }}">Nom</th><th class="{{ $thr }}">Chargements (BL)</th><th class="{{ $thr }}">Total chargé</th><th class="{{ $thr }}">Payé ce mois</th><th class="{{ $thr }}">Reste dû</th><th class="{{ $thr }}">Actions</th></tr></thead>
            <tbody class="divide-y divide-zinc-200">
            @forelse ($vendeurs as $l)
                <tr wire:key="v-{{ $l['u']->id }}" class="{{ $row($loop) }}"><td class="{{ $td }} font-semibold">{{ $l['u']->name }} @if ($inactif($l['u']))<span class="text-xs font-medium text-zinc-400">Inactif</span>@endif</td>
                    <td class="{{ $tdr }}">{{ $l['bl'] }}</td><td class="{{ $tdr }}">{{ $money($l['total']) }}</td><td class="{{ $tdr }}">{{ $money($l['regle']) }}</td><td class="{{ $tdr }} font-bold {{ $l['solde'] > 0.009 ? 'text-red-600' : '' }}">{{ $money($l['solde']) }}</td>
                    <td class="{{ $tdr }}">@if ($l['client'])<a href="{{ route('bon-livraisons.create', ['client' => $l['client']->id]) }}" wire:navigate class="font-semibold underline">Faire un BL</a>@endif <button type="button" wire:click="modifier({{ $l['u']->id }})" class="ms-3 font-semibold underline">Modifier</button></td></tr>
            @empty
                <tr><td colspan="6" class="px-5 py-6 text-center text-sm text-zinc-500">Aucun vendeur.</td></tr>
            @endforelse
            </tbody></table></div>
    </section>

    <section class="mb-6 overflow-hidden rounded-lg bg-white shadow">
        <h2 class="px-5 py-3 font-bold">Commandes en cours</h2>
        <div class="overflow-x-auto"><table class="sp-model min-w-full">
            <thead><tr><th class="{{ $th }}">Date</th><th class="{{ $th }}">N°</th><th class="{{ $th }}">Client</th><th class="{{ $th }}">Prévendeur</th><th class="{{ $thr }}">Total</th><th class="{{ $th }}">Statut</th><th class="{{ $th }}">Livreur</th></tr></thead>
            <tbody class="divide-y divide-zinc-200">
            @forelse ($enCours as $c)
                <tr wire:key="c-{{ $c->id }}-{{ $c->livreur_id }}" class="{{ $row($loop) }}"><td class="{{ $td }} whitespace-nowrap">{{ $c->date->format('d/m/Y') }}</td><td class="{{ $td }} whitespace-nowrap">{{ $c->numero }}</td><td class="{{ $td }} font-semibold">{{ \App\Support\SalesLists::clientLabel($c->client) }}</td><td class="{{ $td }}">{{ $noms[$c->prevendeur_id] ?? '—' }}</td><td class="{{ $tdr }} font-bold">{{ $money($c->total) }}</td>
                    <td class="{{ $td }}">@include('livewire.terrain._statut', ['s' => $c->status])</td>
                    <td class="{{ $td }}">@if ($c->status === 'attente')<select x-on:change="$wire.attribuer({{ $c->id }}, $event.target.value)" class="h-10 rounded-md border-zinc-300 text-sm" aria-label="Livreur"><option value="">À attribuer</option>@foreach ($livreursActifs as $l)<option value="{{ $l->id }}" @selected($c->livreur_id === $l->id)>{{ $l->name }}</option>@endforeach</select>@else{{ $noms[$c->livreur_id] ?? '—' }}@endif</td></tr>
            @empty
                <tr><td colspan="7" class="px-5 py-6 text-center text-sm text-zinc-500">Aucune commande en cours.</td></tr>
            @endforelse
            </tbody></table></div>
    </section>

    @if ($faibles->isNotEmpty())
        <section class="mb-6 overflow-hidden rounded-lg bg-white shadow" data-sp="faibles">
            <div class="flex flex-wrap items-center justify-between gap-2 px-5 py-3"><h2 class="font-bold">Produits à commander</h2><a href="{{ route('commande-fournisseurs.create') }}" wire:navigate class="{{ $vert }}">+ Commande fournisseur</a></div>
            <ul class="divide-y divide-zinc-100">@foreach ($faibles as $x)<li class="flex justify-between gap-4 px-5 py-2.5 text-sm"><span class="font-semibold">{{ $x['p']->name }}</span><span class="font-bold tabular-nums {{ $x['dispo'] <= 0 ? 'text-red-600' : 'text-amber-700' }}">{{ $qte($x['dispo']) }} {{ $x['p']->unit }}</span></li>@endforeach</ul>
        </section>
    @endif

    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" x-data="{ bd: false }" @mousedown="bd = $event.target === $el" @click.self="if (bd) $wire.set('showModal', false); bd = false">
            <form wire:submit="enregistrer" class="max-h-[90vh] w-full max-w-md space-y-3 overflow-y-auto rounded-lg bg-white p-6 shadow-xl">
                <h2 class="text-lg font-bold">{{ $membreId ? 'Modifier le membre' : 'Nouveau membre' }}</h2>
                <label class="block"><span class="text-sm font-medium text-zinc-700">Rôle</span><select wire:model.live="role" class="mt-1 w-full rounded-md border-zinc-300 text-sm">@foreach (\App\Support\Prevente::ROLES as $k => $lib)<option value="{{ $k }}">{{ $lib }}</option>@endforeach</select></label>
                <p class="text-sm text-zinc-500">
                    @if ($role === 'prevendeur')Prend les commandes chez les clients. Voit le prix de vente et sa commission, pas vos marges.
                    @elseif ($role === 'livreur')Charge les commandes, les livre et encaisse. Pas de commission.
                    @else Voit seulement le stock du magasin, sans les prix. Vous lui faites un BL à chaque chargement.@endif
                </p>
                <label class="block"><span class="text-sm font-medium text-zinc-700">Nom</span><input wire:model="nom" type="text" class="mt-1 w-full rounded-md border-zinc-300 text-sm"></label>
                @error('nom')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                <label class="block"><span class="text-sm font-medium text-zinc-700">Téléphone (sert à se connecter)</span><input wire:model="telephone" type="tel" class="mt-1 w-full rounded-md border-zinc-300 text-sm"></label>
                @error('telephone')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                @if ($role === 'prevendeur')
                    <label class="block"><span class="text-sm font-medium text-zinc-700">Commission (%)</span><input wire:model="pct" type="text" inputmode="decimal" placeholder="4" class="mt-1 w-full rounded-md border-zinc-300 text-sm"></label>
                    @error('pct')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                    <p class="text-sm text-zinc-500">Un nouveau taux s’applique aux prochaines commandes, pas aux anciennes.</p>
                @endif
                <label class="block"><span class="text-sm font-medium text-zinc-700">{{ $membreId ? 'Nouveau mot de passe (laisser vide pour garder l’ancien)' : 'Mot de passe' }}</span><input wire:model="motDePasse" type="text" autocomplete="off" class="mt-1 w-full rounded-md border-zinc-300 text-sm"></label>
                @error('motDePasse')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                @if ($membreId)<label class="flex items-center gap-2 text-sm font-medium text-zinc-700"><input type="checkbox" wire:model="actif" class="rounded border-zinc-300"> <span>Peut se connecter</span></label>@endif
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="$set('showModal', false)" class="h-10 px-4 text-sm font-semibold text-zinc-600">Annuler</button>
                    <button type="submit" class="{{ $vert }}">Enregistrer</button>
                </div>
            </form>
        </div>
    @endif
</div>
