{{-- Checkout (2026-11-29, two columns since 2026-12-05): the choice on the left, the payment on the right. The price shown is the one the server charges. --}}
@php
    $L = \App\Support\Plans::LABELS;
    $P = \App\Support\Plans::PERIODS;
    $pick = fn (bool $on) => $on ? 'bg-[#ffcc00] text-zinc-900' : 'text-zinc-300 hover:text-white';
    $money = number_format($amount, 2, ',', ' ').' €';
@endphp
<div class="min-h-screen lg:grid lg:grid-cols-2">

    {{-- what you buy --}}
    <section class="bg-[#0b0b0c] text-white px-5 py-8 sm:px-10 lg:py-14 lg:flex lg:justify-end">
        <div class="mx-auto w-full max-w-md lg:mx-0 lg:me-6">
            <a href="{{ route('abonnement') }}" class="inline-flex items-center gap-3 text-zinc-400 hover:text-white" aria-label="Retour à l’abonnement">
                <span aria-hidden="true">&larr;</span>
                <span class="grid place-items-center w-8 h-8 rounded-lg bg-[#ffcc00] text-zinc-900"><x-sp-icon name="cube" class="w-4 h-4" /></span>
                <span class="text-base font-bold text-white">{{ config('app.name', 'Stokito') }}</span>
            </a>

            <p class="mt-8 text-sm font-medium text-zinc-400">Abonnement {{ $L[$plan] }}</p>
            <p class="mt-1 flex items-baseline gap-2">
                <span class="text-4xl font-extrabold tabular-nums">{{ $money }}</span>
                <span class="text-sm text-zinc-400">/ {{ $P[$period]['label'] }}</span>
            </p>

            @unless ($result)
                <div class="mt-6 grid gap-2">
                    <div class="grid grid-cols-2 gap-1 rounded-xl bg-white/10 p-1" role="group" aria-label="Plan">
                        @foreach (\App\Support\Checkout::PLANS as $p)
                            <button type="button" wire:click="choose('{{ $p }}', '{{ $period }}')" class="h-10 rounded-lg text-sm font-bold {{ $pick($plan === $p) }}" aria-pressed="{{ $plan === $p ? 'true' : 'false' }}">{{ $L[$p] }}</button>
                        @endforeach
                    </div>
                    @if (count(\App\Support\Plans::SELLABLE) > 1)
                    <div class="grid grid-cols-2 gap-1 rounded-xl bg-white/10 p-1" role="group" aria-label="Durée">
                        @foreach (collect($P)->only(\App\Support\Plans::SELLABLE) as $k => $per)
                            <button type="button" wire:click="choose('{{ $plan }}', '{{ $k }}')" class="h-10 rounded-lg text-sm font-bold {{ $pick($period === $k) }}" aria-pressed="{{ $period === $k ? 'true' : 'false' }}">{{ $per['label'] }}</button>
                        @endforeach
                    </div>
                    @endif
                </div>

                <dl class="mt-8 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="font-semibold">{{ $L[$plan] }} · {{ $P[$period]['label'] }}</dt>
                        <dd class="font-semibold tabular-nums">{{ $money }}</dd>
                    </div>
                    <div class="mt-1 flex justify-between gap-4 text-zinc-400">
                        <dt>Actif jusqu’au</dt>
                        <dd class="tabular-nums">{{ $until->format('d/m/Y') }}</dd>
                    </div>
                    <div class="mt-4 flex justify-between gap-4 border-t border-white/15 pt-4 text-base font-extrabold">
                        <dt>Total à payer</dt>
                        <dd class="tabular-nums">{{ $money }}</dd>
                    </div>
                </dl>

                @if ($replacesTrial)
                    <p class="mt-5 rounded-lg border border-[#ffcc00]/40 bg-[#ffcc00]/10 px-3 py-2 text-xs text-[#ffe580]">Ce plan remplace votre essai gratuit dès le paiement : les jours d’essai restants ne sont pas ajoutés.</p>
                @endif
            @endunless
        </div>
    </section>

    {{-- how you pay --}}
    <section class="px-5 py-8 sm:px-10 lg:py-14">
        <div class="mx-auto w-full max-w-md lg:mx-0 lg:ms-6">
            @if ($preview && $live)
                <p class="mb-5 rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800"><strong>Aperçu superadmin.</strong> Les sociétés du Maroc ne voient pas cette page. Le paiement est réel : ne le validez pas pour un essai.</p>
            @endif
            @unless ($live)
                <p class="mb-5 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900"><strong>Mode test (sandbox).</strong> Visible par vous seul. Aucun argent réel n’est débité et aucun plan n’est modifié.</p>
            @endunless

            @if ($result)
                <div class="rounded-2xl border {{ $result['state'] === 'pending' ? 'border-amber-300 bg-amber-50' : 'border-green-300 bg-green-50' }} p-6">
                    @if ($result['state'] === 'completed')
                        <p class="text-lg font-bold text-green-800">Paiement reçu, merci !</p>
                        <p class="mt-1 text-sm text-green-900">Votre plan <strong>{{ $result['plan'] }}</strong> est actif jusqu’au <strong>{{ $result['until'] }}</strong>.</p>
                    @elseif ($result['state'] === 'test')
                        <p class="text-lg font-bold text-green-800">Test réussi</p>
                        <p class="mt-1 text-sm text-green-900">En mode réel, le plan {{ $result['plan'] }} serait actif jusqu’au {{ $result['until'] }}. Ici, rien n’a été modifié.</p>
                    @else
                        <p class="text-lg font-bold text-amber-800">Paiement en cours de vérification</p>
                        <p class="mt-1 text-sm text-amber-900">PayPal n’a pas encore confirmé la somme. Votre plan sera activé dès la confirmation. Ne payez pas une deuxième fois.</p>
                    @endif
                    <p class="mt-3 text-xs text-zinc-600">Référence : {{ $result['reference'] }}</p>
                    <a href="{{ route('abonnement') }}" class="mt-4 inline-flex h-10 items-center rounded-lg bg-zinc-900 px-4 text-sm font-semibold text-white">Voir mon abonnement</a>
                </div>
            @else
                <h1 class="text-xl font-bold">Paiement</h1>

                <p class="mt-5 text-sm font-medium text-zinc-700">Compte</p>
                <p class="mt-1 flex h-11 items-center rounded-lg border border-zinc-200 bg-zinc-50 px-3 text-sm text-zinc-700 truncate">{{ $email }}</p>

                @if ($problem)
                    <p class="mt-4 rounded-lg bg-red-50 border border-red-200 px-3 py-2 text-sm text-red-800" role="alert">{{ $problem }}</p>
                @endif

                <p class="mt-5 mb-2 text-sm font-medium text-zinc-700">Moyen de paiement</p>
                {{-- Card / Apple Pay / Google Pay on pay.stokito.com (2026-12-07). The plan is activated by hand there; ref says which company paid. --}}
                <a href="https://pay.stokito.com/payer/{{ $plan }}{{ $period === 'annee' ? '-1an' : '' }}?ref=P{{ auth()->user()->project_id }}"
                   class="flex h-12 items-center justify-center gap-3 rounded-md bg-zinc-900 px-3 text-base font-bold text-white shadow-lg hover:bg-zinc-700">
                    <span class="whitespace-nowrap">Payer par carte</span>
                    <span class="flex items-center gap-1" aria-hidden="true">
                        @foreach (['visa', 'mastercard', 'apple-pay', 'google-pay'] as $icon)
                            <img src="{{ asset('images/pay/'.$icon.'.svg') }}" alt="" class="h-5 w-auto rounded ring-1 ring-white/40">
                        @endforeach
                    </span>
                </a>
                <p class="mt-1 text-center text-xs text-zinc-500">Votre plan est activé après vérification du paiement, en général dans la journée.</p>
                <p class="my-4 text-center text-xs text-zinc-400">ou avec PayPal</p>

                {{-- PayPal draws its own button here (its card button is off: cards go through the button above); Livewire must not touch it --}}
                <div wire:ignore x-data="{ ready: false, failed: false,
                        init() {
                            const draw = () => { this.ready = true; window.paypal.Buttons({
                                style: { layout: 'vertical', shape: 'rect', label: 'pay', height: 48 },
                                createOrder: async () => { const id = await $wire.createOrder(); if (!id) { throw new Error('order refused') } return id },
                                onApprove: async (data) => { await $wire.capture(data.orderID) },
                                onError: () => { this.failed = true },
                            }).render(this.$refs.buttons) };
                            if (window.paypal) { draw(); return }
                            const s = document.createElement('script');
                            s.src = 'https://www.paypal.com/sdk/js?client-id=' + encodeURIComponent(@js($clientId)) + '&currency=EUR&intent=capture&locale=fr_FR&disable-funding=card';
                            s.onload = draw; s.onerror = () => { this.failed = true };
                            document.head.appendChild(s);
                        } }">
                    <p x-show="!ready && !failed" class="text-center text-sm text-zinc-400">Chargement du paiement…</p>
                    <p x-show="failed" x-cloak class="text-center text-sm text-red-700">PayPal ne répond pas (un bloqueur de publicité peut l’empêcher). Rechargez la page ou contactez-nous.</p>
                    <div x-ref="buttons" class="min-h-[3rem]"></div>
                </div>

                <ul class="mt-4 space-y-1.5 text-xs text-zinc-500">
                    <li class="flex gap-2"><x-sp-icon name="check" class="w-4 h-4 shrink-0 text-zinc-900" />Paiement sécurisé : Stokito ne voit pas vos données bancaires.</li>
                    <li class="flex gap-2"><x-sp-icon name="check" class="w-4 h-4 shrink-0 text-zinc-900" />Sans renouvellement automatique.</li>
                    <li class="flex gap-2"><x-sp-icon name="check" class="w-4 h-4 shrink-0 text-zinc-900" />Premier paiement remboursé sur demande dans les 14 jours.</li>
                </ul>
            @endif

            <p class="mt-8 flex flex-wrap gap-x-4 gap-y-1 border-t border-zinc-200 pt-4 text-xs text-zinc-500">
                <a href="{{ route('legal.terms') }}" target="_blank" class="hover:text-zinc-900 underline">Conditions de vente</a>
                <a href="{{ route('legal.privacy') }}" target="_blank" class="hover:text-zinc-900 underline">Confidentialité</a>
                <a href="https://wa.me/212676035777" target="_blank" rel="noopener" class="hover:text-zinc-900 underline">Aide sur WhatsApp</a>
            </p>
        </div>
    </section>
</div>
