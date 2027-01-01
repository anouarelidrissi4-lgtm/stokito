@php
    $t = $this->totals;
    $money = fn ($v) => \App\Support\Fmt::money($v);
    $paid = collect($pay)->sum(fn ($v) => (float) $v);
    $diff = round($paid - $t['total_ttc'], 2);
    $input = 'w-full rounded-none border-2 border-zinc-200 bg-white px-2 py-1.5 text-sm focus:ring-[#ffcc00] focus:border-[#111]';
@endphp
<div class="p-3 sm:p-5 lg:p-6 max-w-7xl pb-28 lg:pb-6">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <h1 class="ind-h text-3xl sm:text-4xl leading-none">Caisse</h1>
        <div class="flex flex-wrap gap-2 text-sm font-semibold">
            @if ($peutVerrouiller)
                <form method="POST" action="{{ route('caisse.verrou.poser') }}">@csrf<button type="submit" data-sp="verrouiller" class="border border-zinc-200 bg-white px-3 py-1.5 hover:bg-zinc-100 rounded-lg">Verrouiller</button></form>
            @endif
            @if ($peutChanger)
                <button type="button" wire:click="ouvrirCaissiers" data-sp="caissier" class="border border-[#111] bg-white px-3 py-1.5 hover:bg-[#fff3c4] rounded-lg"><x-sp-icon name="user" class="w-4 h-4 inline -mt-0.5" /> {{ auth()->user()->name }} · <span class="underline decoration-amber-400 decoration-2">Changer de caissier</span></button>
            @endif
            <a href="{{ route('caisse.offline') }}" class="border border-zinc-200 bg-white px-3 py-1.5 hover:bg-zinc-100 rounded-lg">Mode hors ligne<span id="stk-hl-count" hidden class="rounded-full px-1.5 text-xs font-bold" style="background:#ffcc00;margin-inline-start:6px"></span></a>
            <a href="{{ route('caisse.tickets') }}" wire:navigate class="border border-zinc-200 bg-white px-3 py-1.5 hover:bg-zinc-100 rounded-lg">Tickets</a>
            @if (auth()->user()->hasPermission('caisse_cloturer'))
                <a href="{{ route('caisse.clotures') }}" wire:navigate class="border border-zinc-200 bg-white px-3 py-1.5 hover:bg-zinc-100 rounded-lg">Clôtures (Z)</a>
            @endif
        </div>
    </div>

    {{-- caisse hors ligne (2026-12-16): offer it when the connection drops; keep its page + catalogue ready on this device --}}
    <div wire:offline class="mb-4 rounded-xl border border-red-200 bg-red-50 text-red-800 px-4 py-3 text-sm font-medium flex flex-wrap items-center gap-3">
        <span class="flex-1">Pas de connexion : cette caisse ne peut pas enregistrer de vente.</span>
        <a href="{{ route('caisse.offline') }}" class="ind-h bg-zinc-900 text-white px-4 py-2 rounded-lg">Passer en caisse hors ligne</a>
    </div>
    <script>
        (function () {
            var K = @json(\App\Support\CaisseHorsLigne::key());
            var q = [];
            try { q = JSON.parse(localStorage.getItem('stk_hl_q_' + K)) || []; } catch (e) {}
            var n = q.filter(function (t) { return t.status !== 'ok'; }).length, b = document.getElementById('stk-hl-count');
            if (b && n) { b.textContent = n; b.hidden = false; }
            if (!navigator.onLine) return;
            var c = null;
            try { c = JSON.parse(localStorage.getItem('stk_hl_cat_' + K)); } catch (e) {}
            var fresh = ! @json((bool) session('caisse_caissier')) && c && Date.now() - new Date(c.at).getTime() < 600000, page = @json(route('caisse.offline', [], false));
            if ('caches' in window) caches.open('stokito-offline-v2').then(function (cache) {
                return cache.match(page).then(function (hit) {
                    if (hit && fresh) return;
                    return fetch(page, { credentials: 'same-origin' }).then(function (r) { if (r.ok && !r.redirected) return cache.put(page, r); });
                });
            }).catch(function () {});
            if (fresh) return;
            fetch(@json(route('caisse.offline.catalogue')), { credentials: 'same-origin', headers: { Accept: 'application/json' } })
                .then(function (r) { return r.ok ? r.json() : null; })
                .then(function (j) { if (j && j.key === K) localStorage.setItem('stk_hl_cat_' + K, JSON.stringify(j)); })
                .catch(function () {});
        })();
    </script>

    @if ($last)
        <div class="mb-4 border border-zinc-200 bg-[#dff3e6] p-4 flex flex-col sm:flex-row sm:items-center gap-3 rounded-xl">
            <div class="flex-1">
                <div class="ind-h text-xl">Ticket {{ $last->numero }} enregistré</div>
                <div class="text-sm">Total {{ $money($last->total_ttc) }} {{ $currency }}@if ((float) $last->rendu > 0) · <b>Rendu : {{ $money($last->rendu) }} {{ $currency }}</b>@endif</div>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('caisse.tickets.print', $last->id) }}" target="_blank" class="ind-h bg-zinc-900 text-white px-4 py-2">Imprimer le ticket</a>
                <button type="button" wire:click="$set('lastTicketId', null)" class="ind-h border border-zinc-200 bg-white px-4 py-2 rounded-lg">Nouvelle vente</button>
            </div>
        </div>
    @endif

    @if ($lastBl)
        <div class="mb-4 border border-zinc-200 bg-[#dff3e6] p-4 flex flex-col sm:flex-row sm:items-center gap-3 rounded-xl">
            <div class="flex-1">
                <div class="ind-h text-xl">Vente à crédit enregistrée : {{ $lastBl->numero }}</div>
                <div class="text-sm">Total {{ $money($lastBl->total) }} {{ $currency }} · <b>Reste à payer : {{ $money($lastBl->resteAPayer()) }} {{ $currency }}</b></div>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('bon-livraisons.ticket', $lastBl->id) }}" target="_blank" class="ind-h bg-zinc-900 text-white px-4 py-2 rounded-lg">Ticket 80 mm</a>
                <a href="{{ route('bon-livraisons.pdf', [$lastBl->id, 'voir' => 1]) }}" target="_blank" class="ind-h border border-zinc-200 bg-white px-4 py-2 rounded-lg">Bon A4</a>
                <a href="{{ route('bon-livraisons.pdf', [$lastBl->id, 'voir' => 1, 'format' => 'a5']) }}" target="_blank" class="ind-h border border-zinc-200 bg-white px-4 py-2 rounded-lg">Bon A5</a>
                <button type="button" wire:click="$set('lastBlId', null)" class="ind-h border border-zinc-200 bg-white px-4 py-2 rounded-lg">Nouvelle vente</button>
            </div>
        </div>
    @endif

    @if ($attentes->isNotEmpty())
        <div class="mb-4 border border-amber-300 bg-[#fffbeb] rounded-xl p-3" data-sp="attentes">
            <p class="text-sm font-semibold mb-2">Ventes en attente ({{ $attentes->count() }})</p>
            <div class="flex flex-wrap gap-2">
                @foreach ($attentes as $a)
                    <span class="inline-flex items-stretch border border-zinc-200 bg-white rounded-lg overflow-hidden" wire:key="att-{{ $a->id }}">
                        <button type="button" wire:click="reprendre({{ $a->id }})" class="px-3 py-1.5 text-sm text-start hover:bg-[#fff3c4]"><b>{{ $a->label }}</b> · {{ $money($a->total) }} <span class="text-zinc-400">{{ $a->created_at->format('d/m H:i') }}</span></button>
                        <button type="button" wire:click="supprimerAttente({{ $a->id }})" wire:confirm="Supprimer cette vente en attente ?" class="px-2.5 border-s border-zinc-200 text-[#b42318] font-bold" aria-label="Supprimer">×</button>
                    </span>
                @endforeach
            </div>
            @error('attente') <p class="mt-2 text-sm font-semibold text-[#b42318]">{{ $message }}</p> @enderror
        </div>
    @endif

    <div class="grid lg:grid-cols-[1fr_420px] gap-4 items-start">
        {{-- products --}}
        <div>
            <div class="flex flex-wrap gap-2">
                {{-- the browser owns the text: a slow reply can no longer erase the letters typed meanwhile (2026-11-28) --}}
                <div class="basis-full min-w-0" wire:ignore x-data="{ q: @js($search), t: null }" x-on:pos-search.window="q = $event.detail.q">
                    <input type="text" x-model="q" autofocus autocomplete="off"
                        x-on:input="clearTimeout(t); t = setTimeout(() => $wire.set('search', q), 300)"
                        x-on:keydown.enter.prevent="clearTimeout(t); $wire.set('search', q, false); $wire.addByCode()"
                        placeholder="Rechercher ou scanner : désignation, référence, code-barres…" class="{{ $input }} !py-2.5 !text-base">
                </div>
                <x-barcode-scanner on-scan="addByCode" label="Scanner" />
                <x-lecteur-codes />
                <button type="button" wire:click="togglePriceMode" class="h-9 px-3 shrink-0 rounded-md border text-sm font-semibold whitespace-nowrap {{ $priceMode ? 'bg-[#ffcc00] border-[#111] text-[#111]' : 'border-gray-300 text-gray-700 hover:bg-gray-50' }}">{{ __('Vérifier un prix') }}</button>
            </div>
            {{-- PRICE-CHECK (2026-12-23) --}}
            @if ($priceMode)
                <div class="mt-3 border-2 border-[#111] bg-[#fff3c4] p-4 rounded-lg" data-sp="price-check">
                    <div class="flex items-center justify-between gap-3">
                        <p class="text-xs font-semibold">{{ __('Mode vérification : rien n’est ajouté au ticket.') }}</p>
                        <button type="button" wire:click="togglePriceMode" class="text-xs underline">{{ __('Quitter') }}</button>
                    </div>
                    @if ($priced === null)
                        <p class="mt-3 text-sm text-zinc-600">{{ __('Scannez un produit pour voir son prix.') }}</p>
                    @elseif ($priced['name'] === null)
                        <p class="mt-3 text-sm font-semibold text-red-700">{{ __('Aucun produit avec ce code.') }} <span class="ind-mono">{{ $priced['code'] }}</span></p>
                    @else
                        <p class="mt-3 text-base font-semibold leading-snug">{{ $priced['name'] }}</p>
                        <p class="ind-mono text-4xl font-bold mt-1">{{ $priced['price'] }}</p>
                        <p class="text-sm text-zinc-700 mt-1">{{ __('Prix TTC') }} · {{ __('Stock') }} : {{ $priced['stock'] }} {{ $priced['unit'] }}</p>
                    @endif
                </div>
            @endif
            <div class="mt-3 grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-2">
                @forelse ($products as $p)
                    <button type="button" wire:click="addProduct({{ $p->id }})" wire:key="p{{ $p->id }}"
                        class="text-start border border-zinc-200 bg-white p-2.5 hover:bg-[#fff3c4] active:bg-[#ffcc00] min-h-[84px] flex flex-col rounded-lg">
                        @if ($p->image_path)
                            <img src="{{ $p->imageUrl() }}" alt="" loading="lazy" class="-mx-2.5 -mt-2.5 mb-2 w-[calc(100%+1.25rem)] max-w-none rounded-t-lg aspect-[4/3] object-cover border-b border-zinc-200">
                        @endif
                        <span class="text-sm font-semibold leading-snug line-clamp-2">{{ $p->name }}</span>
                        <span class="ind-mono text-[10px] text-zinc-500 mt-0.5">{{ $p->reference }}</span>
                        @if ($p->variante() !== '')<span class="text-[11px] font-semibold text-zinc-600">{{ $p->variante() }}</span>@endif
                        <span class="mt-auto pt-1 flex items-end justify-between gap-1">
                            <b class="ind-mono text-sm">{{ $money($p->sale_price) }}</b>
                            <span class="ind-mono text-[10px] px-1 {{ (float) $p->stock_actif <= 0 ? 'bg-[#b42318] text-white' : 'text-zinc-500' }}">{{ \App\Support\Fmt::qty($p->stock_actif) }}</span>
                        </span>
                    </button>
                @empty
                    <p class="col-span-full text-sm text-zinc-500 py-6 text-center">Aucun produit pour « {{ $search }} ».</p>
                @endforelse
            </div>
        </div>

        {{-- ticket --}}
        <div id="ticket" class="scroll-mt-20 lg:sticky lg:top-4 border border-zinc-200 bg-white shadow-lg shadow-zinc-900/5 rounded-xl">
            <div class="bg-zinc-50 text-zinc-900 border-b border-zinc-200 px-4 py-2 flex items-center justify-between">
                <span class="ind-h text-lg">Ticket en cours</span>
                <span class="ind-mono text-[11px] text-[#bbb]">{{ count($cart) }} ligne(s)</span>
            </div>
            <div class="p-3 border-b border-zinc-200">
                @php $cliOptions = $clients->map(fn ($c) => ['id' => $c->id, 'label' => trim($c->name.' '.($c->prenom ?? '')), 'sub' => implode(' · ', array_filter([$c->code, $c->phone])), 'search' => trim($c->code.' '.$c->phone.' '.$c->ice.' '.$c->email)])->values(); @endphp
<x-search-select model="client_id" :options="$cliOptions" placeholder="Client comptoir (ou chercher un client…)" empty="Aucun client trouvé." />
            </div>
            <div class="max-h-[46vh] overflow-y-auto divide-y divide-[#e3e0d8]">
                @forelse ($cart as $i => $l)
                    <div class="p-3" wire:key="l{{ $i }}-{{ $l['product_id'] ?? 'x' }}">
                        <div class="flex justify-between gap-2">
                            <div class="min-w-0"><div class="font-semibold text-sm leading-snug">{{ $l['designation'] }}</div><div class="ind-mono text-[10px] text-zinc-400">{{ $l['reference'] }} · TVA {{ rtrim(rtrim(number_format($l['tva_rate'], 2, ',', ''), '0'), ',') }} %</div></div>
                            <button type="button" wire:click="remove({{ $i }})" class="shrink-0 w-7 h-7 border border-zinc-200 text-[#b42318] font-bold leading-none rounded-lg" aria-label="Retirer">×</button>
                        </div>
                        @php $pieces = ! empty($l['dims']) && (float) ($l['longueur'] ?? 0) > 0; @endphp
                        @if (! empty($l['dims']))
                            <div class="mt-2 grid grid-cols-3 gap-1 items-end">
                                @foreach (array_slice(['longueur' => 'Long. (m)', 'largeur' => 'Larg. (m)'], 0, $l['dims'], true) as $field => $label)
                                    <label class="block min-w-0 text-[10px] text-zinc-500">{{ $label }}<input type="number" step="any" min="0" inputmode="decimal" wire:model.live.debounce.500ms="cart.{{ $i }}.{{ $field }}" class="{{ $input }} !py-1 ind-mono text-right"></label>
                                @endforeach
                            </div>
                        @endif
                        <div class="mt-2 grid grid-cols-[auto_1fr_1fr] gap-2 items-end">
                            <div class="flex items-stretch">
                                <button type="button" wire:click="dec({{ $i }})" class="w-8 border border-zinc-200 bg-white font-bold rounded-lg">−</button>
                                <input wire:key="q-{{ $i }}-{{ $pieces ? 'n' : 'q' }}" type="number" step="any" min="0" wire:model.live.debounce.400ms="cart.{{ $i }}.{{ $pieces ? 'nombre' : 'quantity' }}" aria-label="Quantité" class="w-14 border-y border-zinc-200 text-center text-sm ind-mono px-0">
                                <button type="button" wire:click="inc({{ $i }})" class="w-8 border border-zinc-200 bg-white font-bold rounded-lg">+</button>
                            </div>
                            <label class="text-[10px] text-zinc-500">Prix TTC<input type="number" step="0.01" min="0" wire:model.live.debounce.400ms="cart.{{ $i }}.prix_unitaire_ttc" class="{{ $input }} !py-1 ind-mono text-right"></label>
                            <label class="text-[10px] text-zinc-500">Remise %<input type="number" step="0.01" min="0" max="100" wire:model.live.debounce.400ms="cart.{{ $i }}.remise_pct" class="{{ $input }} !py-1 ind-mono text-right"></label>
                        </div>
                        @if ($pieces)<div class="mt-1 text-xs font-semibold text-zinc-700">= {{ rtrim(rtrim(number_format((float) $l['quantity'], 2, ',', ' '), '0'), ',') }} {{ $l['dims'] === 2 ? 'm²' : 'm' }}</div>@endif
                        <div class="mt-1 text-right ind-mono text-sm font-bold">{{ $money($t['lignes'][$i]['total_ttc'] ?? 0) }}</div>
                    </div>
                @empty
                    <p class="p-6 text-center text-sm text-zinc-400">Touchez un produit ou scannez un code-barres.</p>
                @endforelse
            </div>
            <div class="border-t border-zinc-200 p-4 space-y-1">
                @foreach ($t['tva_detail'] as $d)
                    <div class="flex justify-between text-xs text-zinc-500 ind-mono"><span>TVA {{ rtrim(rtrim(number_format($d['taux'], 2, ',', ''), '0'), ',') }} % sur {{ $money($d['ht']) }}</span><span>{{ $money($d['tva']) }}</span></div>
                @endforeach
                <div class="flex justify-between items-end pt-1">
                    <span class="ind-h text-xl">Total TTC</span>
                    <span class="ind-h text-4xl leading-none">{{ $money($t['total_ttc']) }} <span class="text-base text-zinc-500">{{ $currency }}</span></span>
                </div>
            </div>
            <div class="grid {{ auth()->user()->hasPermission('bl_creer') ? 'grid-cols-2' : 'grid-cols-1' }} gap-2 px-3 pb-2">
                <button type="button" wire:click="suspendre" class="ind-h border border-zinc-200 bg-white px-3 py-2.5 rounded-lg disabled:opacity-40" @disabled(! $cart)>Suspendre</button>
                @if (auth()->user()->hasPermission('bl_creer'))
                    <button type="button" wire:click="openCredit" class="ind-h border border-zinc-900 bg-zinc-900 text-white px-3 py-2.5 rounded-lg disabled:opacity-40" @disabled(! $cart)>Vente à crédit</button>
                @endif
            </div>
            <div class="grid grid-cols-[auto_1fr] gap-2 p-3 pt-0">
                <button type="button" wire:click="clear" wire:confirm="Vider le ticket en cours ?" class="ind-h border border-zinc-200 bg-white px-4 py-3 rounded-lg" @disabled(! $cart)>Vider</button>
                <button type="button" wire:click="openPay" class="ind-h text-xl border border-zinc-200 bg-[#ffcc00] px-4 py-3 shadow-sm disabled:opacity-40 rounded-lg" @disabled(! $cart)>Encaisser</button>
            </div>
        </div>
    </div>

    {{-- phone: total + pay always at hand (the ticket sits below the product list) --}}
    @if ($cart && ! $payOpen && ! $creditOpen)
        <div class="lg:hidden fixed bottom-0 inset-x-0 z-30 bg-zinc-900 px-3 py-2.5 flex items-center gap-3">
            <a href="#ticket" class="flex-1 min-w-0 text-white">
                <span class="block ind-mono text-[11px] text-[#bbb]">{{ count($cart) }} ligne(s) · voir le ticket</span>
                <span class="block ind-h text-2xl leading-none">{{ $money($t['total_ttc']) }} <span class="text-sm text-[#bbb]">{{ $currency }}</span></span>
            </a>
            <button type="button" wire:click="openPay" class="ind-h text-lg border border-amber-300 bg-[#ffcc00] px-5 py-2.5 rounded-lg">Encaisser</button>
        </div>
    @endif

    {{-- sale on credit: becomes a delivered delivery note the customer owes (2026-12-04) --}}
    @if ($creditOpen)
        <div class="fixed inset-0 z-50 bg-black/50 flex items-end sm:items-center justify-center p-0 sm:p-4" x-data="{ bd: false }" @mousedown="bd = $event.target === $el" @click.self="if (bd) $wire.set('creditOpen', false); bd = false">
            <div class="w-full sm:max-w-md bg-white border border-zinc-200 shadow-xl max-h-[95vh] overflow-y-auto rounded-xl">
                <div class="bg-zinc-900 text-white px-4 py-3 flex justify-between items-end">
                    <span class="ind-h text-lg text-white">Vente à crédit</span>
                    <span class="ind-h text-3xl leading-none">{{ $money($creditTotal) }} <span class="text-sm text-[#bbb]">{{ $currency }}</span></span>
                </div>
                <div class="p-4 space-y-3">
                    @if ($creditClient)
                        @php $solde = $creditClient->solde(); $over = $creditClient->credit_limit > 0 && $solde + $creditTotal - (float) $acompte > (float) $creditClient->credit_limit; @endphp
                        <div class="border border-zinc-200 rounded-lg p-3 text-sm">
                            <p class="font-semibold">{{ $creditClient->full_name }}</p>
                            <p>Doit déjà : <b>{{ $money($solde) }}</b> {{ $currency }}</p>
                            @if ($over)<p class="mt-1 font-semibold text-[#b42318]">Attention : ce client dépasse son plafond de {{ $money($creditClient->credit_limit) }}.</p>@endif
                        </div>
                    @else
                        <p class="text-sm font-semibold text-[#b42318]">Choisissez d’abord le client dans le ticket.</p>
                    @endif
                    <div>
                        <label class="text-sm font-semibold" for="credit-acompte">Payé tout de suite <span class="font-normal text-zinc-400">(facultatif)</span></label>
                        <input id="credit-acompte" type="number" step="0.01" min="0" inputmode="decimal" wire:model.live.debounce.300ms="acompte" class="{{ $input }} mt-1 !text-lg text-right" placeholder="0,00">
                    </div>
                    @if ((float) $acompte > 0)
                        <div class="grid grid-cols-2 gap-2">
                            <select wire:model.live="acompteMode" class="{{ $input }}">
                                @foreach (['especes', 'cheque', 'effet', 'virement', 'versement', 'transfert'] as $m)<option value="{{ $m }}">{{ \App\Support\SalesLists::MODES[$m] }}</option>@endforeach
                            </select>
                            @if (in_array($acompteMode, \App\Support\SalesLists::MODES_PAPIER, true))
                                <input type="date" wire:model="acompteEcheance" class="{{ $input }}" aria-label="Date d’échéance">
                            @endif
                        </div>
                    @endif
                    <div class="border border-zinc-200 p-3 flex justify-between items-center bg-[#fff3c4] rounded-lg">
                        <span class="font-semibold">Restera à payer</span>
                        <span class="ind-h text-2xl">{{ $money(max(0, $creditTotal - (float) $acompte)) }}</span>
                    </div>
                    @error('credit') <p class="text-sm font-semibold text-[#b42318]">{{ $message }}</p> @enderror
                </div>
                <div class="grid grid-cols-[auto_1fr] gap-2 p-4 pt-0">
                    <button type="button" wire:click="$set('creditOpen', false)" class="ind-h border border-zinc-200 bg-white px-4 py-3 rounded-lg">Retour</button>
                    <button type="button" wire:click="vendreACredit" wire:loading.attr="disabled" class="ind-h text-xl bg-[#16a34a] !text-white hover:bg-[#15803d] px-4 py-3 shadow-sm disabled:opacity-40 rounded-lg" @disabled(! $creditClient)>Enregistrer le crédit</button>
                </div>
            </div>
        </div>
    @endif

    @if ($caissierOpen && $peutChanger)
        @include('livewire.caisse._caissier')
    @endif

    {{-- payment --}}
    @if ($payOpen)
        <div class="fixed inset-0 z-50 bg-black/50 flex items-end sm:items-center justify-center p-0 sm:p-4" x-data="{ bd: false }" @mousedown="bd = $event.target === $el" @click.self="if (bd) $wire.set('payOpen', false); bd = false">
            <div class="w-full sm:max-w-md bg-white border border-zinc-200 shadow-xl shadow-zinc-900/10 max-h-[95vh] overflow-y-auto rounded-xl">
                <div class="bg-zinc-900 text-white px-4 py-3 flex justify-between items-end">
                    <span class="ind-h text-lg text-white">Paiement</span>
                    <span class="ind-h text-3xl leading-none">{{ $money($t['total_ttc']) }} <span class="text-sm text-[#bbb]">{{ $currency }}</span></span>
                </div>
                <div class="p-4 space-y-3">
                    @foreach (\App\Support\Caisse::MODES as $mode => $label)
                        <div>
                            <div class="flex items-center justify-between"><label class="text-sm font-semibold" for="pay-{{ $mode }}">{{ $label }}</label>
                                <button type="button" wire:click="exact('{{ $mode }}')" class="text-xs font-semibold underline decoration-amber-400 decoration-2">Montant exact</button></div>
                            <input id="pay-{{ $mode }}" type="number" step="0.01" min="0" inputmode="decimal" wire:model.live.debounce.300ms="pay.{{ $mode }}" class="{{ $input }} mt-1 !text-lg ind-mono text-right" placeholder="0,00">
                            @if ($mode === 'especes')
                                <div class="mt-1.5 flex flex-wrap gap-1.5">
                                    @foreach ([5, 10, 20, 50, 100, 200] as $b)
                                        @if ($b >= $t['total_ttc'] || $b >= 20)
                                            <button type="button" wire:click="cash({{ $b }})" class="border border-zinc-200 px-2.5 py-1 text-sm ind-mono hover:bg-zinc-100 rounded-lg">{{ $b }}</button>
                                        @endif
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach
                    <div class="border border-zinc-200 p-3 flex justify-between items-center {{ $diff >= 0 ? 'bg-[#dff3e6]' : 'bg-[#fff3c4]' }} rounded-lg">
                        <span class="font-semibold">{{ $diff >= 0 ? 'Rendu de monnaie' : 'Reste à payer' }}</span>
                        <span class="ind-h text-2xl">{{ $money(abs($diff)) }}</span>
                    </div>
                    @error('pay') <p class="text-sm font-semibold text-[#b42318]">{{ $message }}</p> @enderror
                </div>
                <div class="grid grid-cols-[auto_1fr] gap-2 p-4 pt-0">
                    <button type="button" wire:click="$set('payOpen', false)" class="ind-h border border-zinc-200 bg-white px-4 py-3 rounded-lg">Retour</button>
                    <button type="button" wire:click="encaisser" wire:loading.attr="disabled" class="ind-h text-xl border border-zinc-200 bg-[#ffcc00] px-4 py-3 shadow-sm disabled:opacity-40 rounded-lg" @disabled($diff < 0)>Valider l’encaissement</button>
                </div>
            </div>
        </div>
    @endif
</div>
