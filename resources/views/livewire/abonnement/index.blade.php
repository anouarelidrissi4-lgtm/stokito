{{-- Administration › Abonnement (2026-11-27): current plan, usage this month, the 3 plans and how to pay (WhatsApp / transfer now, PayPal later) --}}
@php
    $L = \App\Support\Plans::LABELS;
    $ma = $currency === 'MAD';                                       // Morocco: bank transfer only (2026-11-30)
    $bank = $ma && filled(config('services.bank.rib')) ? config('services.bank') : null;
    $online = \App\Support\Checkout::availableFor(auth()->user());   // PayPal checkout (2026-11-29)
    $ends = $project?->plan_ends_at;
    $daysLeft = $ends && $plan !== 'free' ? max(0, (int) now()->startOfDay()->diffInDays($ends->copy()->startOfDay(), false)) : null;
    $fmtLimit = fn ($used, $limit, $none = 'Non inclus') => $limit === null ? $used.' · illimité' : ($limit === 0 ? $none : $used.' / '.$limit);
    $prices = [];
    foreach (['pro', 'premium'] as $p) {
        foreach (\App\Support\Plans::PERIODS as $k => $per) {
            $prices[$p][$k] = \App\Support\Plans::price($p, $k, $currency);
        }
    }
    $wa = function ($plan, $period) use ($societe, $currency) {
        return 'https://wa.me/212676035777?text='.rawurlencode('Bonjour, je souhaite passer au plan '.\App\Support\Plans::LABELS[$plan].' ('.\App\Support\Plans::PERIODS[$period]['label'].', '.\App\Support\Plans::price($plan, $period, $currency).') pour la société '.($societe?->name ?? '').' (compte : '.auth()->user()->identifiant().').');
    };
    // PayPal.me (2026-11-27): PayPal has no MAD, so PayPal amounts are always in euros
    $paypal = fn ($plan, $period) => 'https://paypal.me/'.\App\Support\Plans::PAYPAL_ME.'/'.\App\Support\Plans::PRICES[$plan][$period]['EUR'].'EUR';
    $features = [
        'free' => [['Devis, bons de livraison, stock et caisse', true], [\App\Support\Plans::FREE_INVOICES_PER_MONTH.' factures par mois', true], ['Module Personnel', false], ['Copilot IA et scanner', false], ['Écrire et imprimer des chèques', false]],
        'pro' => [['Devis, bons de livraison, stock et caisse', true], ['Factures illimitées', true], ['Module Personnel (pointage, avances, paie)', true], ['Copilot IA et scanner', false], ['Écrire et imprimer des chèques', false]],
        'premium' => [['Devis, bons de livraison, stock et caisse', true], ['Factures illimitées', true], ['Module Personnel (pointage, avances, paie)', true], ['Copilot IA et scanner illimités', true], ['Écrire et imprimer des chèques', true]],
    ];
@endphp
<div class="py-6 px-4 sm:px-6 lg:px-8 max-w-6xl" x-data="{ period: 'annee' }">
    <h1 class="text-2xl font-bold text-zinc-900">Abonnement</h1>

    {{-- current plan + usage --}}
    <div class="mt-5 grid grid-cols-1 lg:grid-cols-[1.1fr_2fr] gap-4">
        <div class="rounded-2xl bg-zinc-900 text-white p-6">
            <p class="text-sm text-zinc-400">Votre plan</p>
            <p class="mt-1 flex items-center gap-3 text-3xl font-extrabold">
                {{ $L[$plan] }}
                @if ($project?->plan_trial && $plan !== 'free')<span class="rounded-full bg-[#ffcc00] px-3 py-1 text-xs font-bold text-zinc-900">Essai gratuit</span>@endif
            </p>
            @if ($plan !== 'free' && $ends)
                <p class="mt-3 text-sm text-zinc-300">Jusqu’au <strong class="text-white">{{ $ends->format('d/m/Y') }}</strong>{{ $daysLeft !== null ? ' · '.$daysLeft.' jour'.($daysLeft > 1 ? 's' : '').' restant'.($daysLeft > 1 ? 's' : '') : '' }}</p>
                <p class="mt-1 text-xs text-zinc-400">Ensuite, votre compte passe au plan Free : vos données restent là.</p>
            @elseif ($plan === 'free')
                <p class="mt-3 text-sm text-zinc-300">Gratuit, sans carte bancaire.</p>
            @endif
        </div>
        <div class="rounded-2xl border border-zinc-200 bg-white p-6">
            <p class="text-sm font-semibold text-zinc-900">Ce mois-ci</p>
            <div class="mt-3 grid grid-cols-1 sm:grid-cols-3 gap-3">
                @foreach ([['Factures', $usage['factures'], $limits['factures'], 'illimitées'], ['Messages Copilot', $usage['copilot'], $limits['copilot'], null], ['Scans IA', $usage['scans'], $limits['scans'], null]] as [$label, $used, $limit])
                    @php $pct = $limit ? min(100, round($used / $limit * 100)) : 0; @endphp
                    <div class="rounded-xl bg-zinc-50 p-4">
                        <p class="text-xs font-medium text-zinc-500">{{ $label }}</p>
                        <p class="mt-1 text-lg font-bold {{ $limit === 0 ? 'text-zinc-400' : 'text-zinc-900' }}">{{ $fmtLimit($used, $limit) }}</p>
                        @if ($limit)
                            <div class="mt-2 h-2 rounded-full bg-zinc-200"><div class="h-2 rounded-full {{ $pct >= 100 ? 'bg-red-500' : 'bg-[#ffcc00]' }}" style="width: {{ $pct }}%"></div></div>
                        @endif
                    </div>
                @endforeach
            </div>
            <p class="mt-3 text-xs text-zinc-400">Les compteurs repartent à zéro le 1er de chaque mois.</p>
        </div>
    </div>

    {{-- period switch --}}
    <div class="mt-10 flex flex-col items-center gap-3 text-center">
        <h2 class="text-xl font-bold text-zinc-900">Choisir un plan</h2>
        <div class="inline-flex rounded-xl bg-zinc-100 p-1" role="radiogroup" aria-label="Durée">
            <button type="button" @click="period = 'trimestre'" :class="period === 'trimestre' ? 'bg-white shadow text-zinc-900' : 'text-zinc-500'" class="h-9 px-4 rounded-lg text-sm font-semibold">3 mois</button>
            <button type="button" @click="period = 'annee'" :class="period === 'annee' ? 'bg-white shadow text-zinc-900' : 'text-zinc-500'" class="h-9 px-4 rounded-lg text-sm font-semibold">1 an <span class="ms-1 rounded-full bg-[#ffcc00] px-2 py-0.5 text-[11px] font-bold text-zinc-900">économique</span></button>
        </div>
    </div>

    <div class="mt-5 grid grid-cols-1 md:grid-cols-3 gap-4">
        @foreach (['free', 'pro', 'premium'] as $p)
            @php $isCurrent = $p === $plan; $top = $p === 'premium'; @endphp
            <div class="relative flex flex-col rounded-2xl p-6 {{ $top ? 'text-white' : 'border border-zinc-200 bg-white' }}" @if ($top) style="background: radial-gradient(120% 70% at 100% 0%, rgba(212,175,55,.20), transparent 55%), linear-gradient(165deg, #1c1c1e 0%, #0b0b0c 100%); border: 1px solid rgba(212,175,55,.65); box-shadow: 0 0 0 1px rgba(212,175,55,.12) inset, 0 30px 60px -25px rgba(0,0,0,.65);" @endif>
                @if ($top)<span class="absolute -top-3 start-6 rounded-full bg-gradient-to-r from-[#f6e27a] via-[#d4af37] to-[#b8862b] px-3 py-1 text-xs font-bold text-zinc-900 shadow">Le plus complet</span>@endif
                <p class="text-lg font-extrabold {{ $top ? 'bg-gradient-to-r from-[#f6e27a] via-[#d4af37] to-[#b8862b] bg-clip-text text-transparent' : 'text-zinc-900' }}">{{ $L[$p] }}</p>
                <p class="mt-3 min-h-[3.5rem]">
                    @if ($p === 'free')
                        <span class="text-3xl font-extrabold text-zinc-900">0</span> <span class="text-sm text-zinc-500">pour toujours</span>
                    @else
                        <span class="text-3xl font-extrabold {{ $top ? 'bg-gradient-to-r from-[#f6e27a] via-[#d4af37] to-[#b8862b] bg-clip-text text-transparent' : 'text-zinc-900' }}" x-text="period === 'annee' ? @js($prices[$p]['annee']) : @js($prices[$p]['trimestre'])"></span>
                        <span class="text-sm {{ $top ? 'text-zinc-400' : 'text-zinc-500' }}" x-text="period === 'annee' ? '/ an' : '/ 3 mois'"></span>
                    @endif
                </p>
                <ul class="mt-4 space-y-2 text-sm flex-1">
                    @foreach ($features[$p] as [$f, $ok])
                        <li class="flex items-start gap-2 {{ $top ? 'text-zinc-100' : ($ok ? 'text-zinc-800' : 'text-zinc-400 line-through') }}">
                            <span class="mt-0.5 grid place-items-center w-5 h-5 shrink-0 rounded-full {{ $top ? 'bg-gradient-to-r from-[#f6e27a] via-[#d4af37] to-[#b8862b] text-zinc-900' : ($ok ? 'bg-[#ffcc00] text-zinc-900' : 'bg-zinc-100 text-zinc-400') }}"><x-sp-icon :name="$ok ? 'check' : 'plus'" class="w-3 h-3 {{ $ok ? '' : 'rotate-45' }}" /></span>{{ $f }}
                        </li>
                    @endforeach
                </ul>
                <div class="mt-6">
                    @php $renew = $isCurrent && ! ($project?->plan_trial); @endphp
                    @if ($p === 'free')
                        <span class="flex h-11 items-center justify-center rounded-lg border border-zinc-200 text-sm {{ $isCurrent ? 'font-semibold text-zinc-600' : 'text-zinc-400' }}">{{ $isCurrent ? 'Votre plan actuel' : 'Toujours disponible' }}</span>
                    @else
                        @if ($renew)<p class="mb-2 text-center text-xs font-semibold {{ $top ? 'text-[#d4af37]' : 'text-zinc-500' }}">Votre plan actuel</p>@endif
                        @if ($online)
                            <a :href="period === 'annee' ? @js(route('abonnement.checkout', ['plan' => $p, 'period' => 'annee'])) : @js(route('abonnement.checkout', ['plan' => $p, 'period' => 'trimestre']))"
                               class="flex h-12 items-center justify-center gap-2 rounded-lg text-sm font-bold {{ $top ? 'bg-gradient-to-r from-[#f6e27a] via-[#d4af37] to-[#b8862b] text-zinc-900 shadow-lg hover:brightness-110' : 'bg-[#ffcc00] text-zinc-900 hover:bg-[#ffd633]' }}">
                                {{ $renew ? 'Renouveler' : 'Choisir' }} {{ $L[$p] }}
                            </a>
                            <a :href="period === 'annee' ? @js($wa($p, 'annee')) : @js($wa($p, 'trimestre'))" target="_blank" rel="noopener"
                               class="mt-3 flex items-center justify-center gap-1.5 text-xs font-medium underline {{ $top ? 'text-zinc-400 hover:text-white' : 'text-zinc-500 hover:text-zinc-900' }}">
                                <x-sp-icon name="whatsapp" class="w-3.5 h-3.5" /> ou payer par virement
                            </a>
                        @else
                        <a :href="period === 'annee' ? @js($wa($p, 'annee')) : @js($wa($p, 'trimestre'))" target="_blank" rel="noopener"
                           class="flex h-11 items-center justify-center gap-2 rounded-lg text-sm font-semibold {{ $top ? 'bg-gradient-to-r from-[#f6e27a] via-[#d4af37] to-[#b8862b] text-zinc-900 font-bold shadow-lg hover:brightness-110' : 'bg-[#ffcc00] text-zinc-900 hover:bg-[#ffd633]' }}">
                            <x-sp-icon name="whatsapp" class="w-4 h-4" /> {{ $renew ? 'Renouveler' : 'Choisir' }} {{ $L[$p] }}
                        </a>
                        @if (! $ma)
                        <a :href="period === 'annee' ? @js($paypal($p, 'annee')) : @js($paypal($p, 'trimestre'))" target="_blank" rel="noopener"
                           class="mt-2 flex h-11 items-center justify-center gap-1.5 rounded-lg border text-sm font-semibold {{ $top ? 'border-[#d4af37]/60 bg-transparent text-[#e9cf6a] hover:border-[#d4af37]' : 'border-zinc-300 bg-white text-zinc-800 hover:border-zinc-900' }}">
                            Payer avec PayPal · <span x-text="period === 'annee' ? @js(\App\Support\Plans::PRICES[$p]['annee']['EUR'].' €') : @js(\App\Support\Plans::PRICES[$p]['trimestre']['EUR'].' €')"></span>
                        </a>
                        @endif
                        @endif
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    <div class="mt-6 rounded-2xl border border-zinc-200 bg-zinc-50 p-5 text-sm text-zinc-600 leading-relaxed">
        @if ($bank)
        <p><strong class="text-zinc-900">Comment payer ?</strong> Faites un virement ou un versement sur le compte ci-dessous, puis cliquez sur « {{ $online ? 'ou payer par virement' : 'Choisir' }} » et envoyez-nous le reçu sur WhatsApp : votre plan est activé dès réception du paiement.</p>
        <dl class="mt-3 rounded-xl border border-zinc-200 bg-white p-4 grid gap-2 sm:grid-cols-[auto_1fr] sm:gap-x-4">
            @if (filled($bank['name']))<dt class="text-zinc-500">Banque</dt><dd class="font-semibold text-zinc-900">{{ $bank['name'] }}</dd>@endif
            @if (filled($bank['holder']))<dt class="text-zinc-500">Titulaire</dt><dd class="font-semibold text-zinc-900">{{ $bank['holder'] }}</dd>@endif
            <dt class="text-zinc-500">RIB</dt><dd class="font-mono font-semibold text-zinc-900 break-all select-all">{{ $bank['rib'] }}</dd>
        </dl>
        @else
        <p><strong class="text-zinc-900">{{ $online ? 'Par virement ?' : 'Comment payer ?' }}</strong> Cliquez sur « {{ $online ? 'ou payer par virement' : 'Choisir' }} » : votre demande part sur WhatsApp. Nous vous envoyons les coordonnées pour payer par virement ou versement bancaire, et votre plan est activé dès réception du paiement.</p>
        @endif
        @if ($online)<p class="mt-2"><strong class="text-zinc-900">En ligne.</strong> « Choisir » ouvre le paiement par PayPal ou carte bancaire (montant en euros) : le plan est activé dès que PayPal confirme.</p>@endif
        @if (! $ma)
        <p class="mt-2 {{ $online ? 'hidden' : '' }}"><strong class="text-zinc-900">PayPal ?</strong> Cliquez sur « Payer avec PayPal » (montant en euros) et choisissez « Biens et services ». Envoyez ensuite la confirmation sur WhatsApp : votre plan est activé dans la journée.</p>
        @endif
        <p class="mt-2"><strong class="text-zinc-900">Sans engagement.</strong> Pas de renouvellement automatique : à la fin de la période, votre compte repasse au plan Free et vos données restent là. Premier paiement remboursé sur simple demande dans les 14 jours. Voir les <a href="{{ route('legal.terms') }}" target="_blank" class="font-semibold text-zinc-900 underline decoration-amber-400 decoration-2 underline-offset-2">conditions générales de vente</a>.</p>
    </div>
</div>
