{{-- one-time pop-up « 15 jours offerts » after sign-up (2026-12-22), see App\Support\TrialWelcome --}}
@php $trialEnd = \App\Support\TrialWelcome::pending(); @endphp
@if ($trialEnd)
    <div x-data="{ open: true }" x-show="open" x-cloak @keydown.escape.window="open = false" data-sp="trial-welcome"
         class="fixed inset-0 z-[80] flex items-center justify-center p-4 bg-zinc-900/60" role="dialog" aria-modal="true" aria-labelledby="trial-welcome-title">
        <div class="w-full max-w-md bg-white rounded-2xl shadow-xl overflow-hidden" @click.outside="open = false">
            <div class="bg-[#ffcc00] px-6 py-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-zinc-800">{{ __('Bienvenue sur Stokito') }}</p>
                <h2 id="trial-welcome-title" class="mt-1 text-2xl font-bold leading-tight text-zinc-900">{{ __('15 jours Premium offerts') }}</h2>
            </div>
            <div class="px-6 py-5 text-sm text-zinc-700 space-y-3">
                <p>{{ __('Votre essai gratuit dure jusqu’au') }} <strong class="text-zinc-900">{{ $trialEnd->copy()->locale(app()->getLocale())->isoFormat('D MMMM YYYY') }}</strong></p>
                <p>{{ __('Pendant l’essai, tout est débloqué : factures illimitées, assistant IA, scan de factures fournisseur, chèques et traites.') }}</p>
                <p class="text-zinc-500">{{ __('Ensuite votre compte reste gratuit (Free, 5 factures par mois). Rien n’est supprimé et aucune carte n’est demandée.') }}</p>
            </div>
            <div class="px-6 pb-6">
                <button type="button" @click="open = false" class="w-full rounded-lg bg-zinc-900 px-4 py-3 text-sm font-semibold text-white hover:bg-zinc-700">{{ __('Commencer') }}</button>
            </div>
        </div>
    </div>
@endif
