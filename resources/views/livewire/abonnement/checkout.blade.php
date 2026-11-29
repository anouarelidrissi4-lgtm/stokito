{{-- Checkout (2026-11-29): pick the plan and the duration, pay with the PayPal buttons. The price shown is the one the server charges. --}}
@php
    $L = \App\Support\Plans::LABELS;
    $P = \App\Support\Plans::PERIODS;
    $pick = fn (bool $on) => $on ? 'border-zinc-900 bg-[#ffcc00] text-zinc-900' : 'border-zinc-300 bg-white text-zinc-700 hover:border-zinc-900';
@endphp
<div class="py-6 px-4 sm:px-6 lg:px-8 max-w-xl">
    <a href="{{ route('abonnement') }}" wire:navigate class="text-sm text-zinc-500 hover:underline">&larr; Abonnement</a>
    <h1 class="mt-2 text-2xl font-bold text-zinc-900">Finaliser votre abonnement</h1>

    @unless ($live)
        <p class="mt-3 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900"><strong>Mode test (sandbox).</strong> Visible par vous seul. Aucun argent réel n’est débité et aucun plan n’est modifié.</p>
    @endunless

    @if ($result)
        <div class="mt-5 rounded-2xl border {{ $result['state'] === 'pending' ? 'border-amber-300 bg-amber-50' : 'border-green-300 bg-green-50' }} p-6">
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
        <div class="mt-5 rounded-2xl border border-zinc-200 bg-white overflow-hidden">
            <div class="sp-band px-5 py-3 text-sm font-semibold text-zinc-900">Votre choix</div>
            <div class="p-5 space-y-4">
                <div>
                    <p class="text-xs font-medium text-zinc-500 mb-1">Plan</p>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach (\App\Support\Checkout::PLANS as $p)
                            <button type="button" wire:click="choose('{{ $p }}', '{{ $period }}')" class="h-11 rounded-lg border text-sm font-bold {{ $pick($plan === $p) }}" aria-pressed="{{ $plan === $p ? 'true' : 'false' }}">{{ $L[$p] }}</button>
                        @endforeach
                    </div>
                </div>
                <div>
                    <p class="text-xs font-medium text-zinc-500 mb-1">Durée</p>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach ($P as $k => $per)
                            <button type="button" wire:click="choose('{{ $plan }}', '{{ $k }}')" class="h-11 rounded-lg border text-sm font-bold {{ $pick($period === $k) }}" aria-pressed="{{ $period === $k ? 'true' : 'false' }}">{{ $per['label'] }}</button>
                        @endforeach
                    </div>
                </div>

                <dl class="border-t border-zinc-200 pt-4 text-sm space-y-1">
                    <div class="flex justify-between gap-4"><dt class="text-zinc-500">{{ $L[$plan] }} · {{ $P[$period]['label'] }}</dt><dd class="tabular-nums">{{ number_format($amount, 2, ',', ' ') }} €</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-zinc-500">Actif jusqu’au</dt><dd class="tabular-nums">{{ $until->format('d/m/Y') }}</dd></div>
                    <div class="flex justify-between gap-4 pt-2 text-lg font-extrabold text-zinc-900"><dt>Total à payer</dt><dd class="tabular-nums">{{ number_format($amount, 2, ',', ' ') }} €</dd></div>
                </dl>

                @if ($replacesTrial)
                    <p class="rounded-lg bg-amber-50 border border-amber-200 px-3 py-2 text-xs text-amber-900">Ce plan remplace votre essai gratuit dès le paiement : les jours d’essai restants ne sont pas ajoutés.</p>
                @endif
                @if ($problem)
                    <p class="rounded-lg bg-red-50 border border-red-200 px-3 py-2 text-sm text-red-800" role="alert">{{ $problem }}</p>
                @endif

                {{-- PayPal draws its own buttons here; Livewire must not touch them --}}
                <div wire:ignore x-data="{ ready: false, failed: false,
                        init() {
                            const draw = () => { this.ready = true; window.paypal.Buttons({
                                style: { layout: 'vertical', shape: 'rect', label: 'pay' },
                                createOrder: async () => { const id = await $wire.createOrder(); if (!id) { throw new Error('order refused') } return id },
                                onApprove: async (data) => { await $wire.capture(data.orderID) },
                                onError: () => { this.failed = true },
                            }).render(this.$refs.buttons) };
                            if (window.paypal) { draw(); return }
                            const s = document.createElement('script');
                            s.src = 'https://www.paypal.com/sdk/js?client-id=' + encodeURIComponent(@js($clientId)) + '&currency=EUR&intent=capture';
                            s.onload = draw; s.onerror = () => { this.failed = true };
                            document.head.appendChild(s);
                        } }">
                    <p x-show="!ready && !failed" class="text-center text-sm text-zinc-400">Chargement de PayPal…</p>
                    <p x-show="failed" x-cloak class="text-center text-sm text-red-700">PayPal ne répond pas (un bloqueur de publicité peut l’empêcher). Rechargez la page ou contactez-nous.</p>
                    <div x-ref="buttons" class="min-h-[3rem]"></div>
                </div>

                <p class="text-xs text-zinc-500 leading-relaxed">Paiement sécurisé par PayPal : Stokito ne voit pas vos données bancaires. Sans renouvellement automatique. Premier paiement remboursé sur demande dans les 14 jours (<a href="{{ route('legal.terms') }}" target="_blank" class="underline">conditions de vente</a>).</p>
            </div>
        </div>
    @endif
</div>
