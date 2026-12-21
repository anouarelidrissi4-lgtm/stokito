<?php

use App\Models\User;
use App\Support\CompanySignup;
use App\Support\MetaCapi;
use App\Support\Countries;
use App\Support\ProductFormFields;
use App\Support\PhoneLogin;
use App\Support\VerificationCode;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

/**
 * Free self-service sign-up (2026-11-23). One form creates the company space:
 * Project + its Societe (country presets) + the admin user, then logs in.
 */
new #[Layout('layouts.guest')] class extends Component
{
    public string $company = '';
    public string $country = 'FR';
    public string $email = '';
    public string $phone = '';
    public string $password = '';
    public string $activite = '';
    public string $activite_libre = '';
    public bool $terms = false;
    public string $website = ''; // honeypot, must stay empty

    public function register(): void
    {
        $key = 'signup:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('email', __('Trop de tentatives. Réessayez dans une heure.'));

            return;
        }
        RateLimiter::hit($key, 3600);
        abort_if($this->website !== '', 422);

        $this->email = trim($this->email);
        $this->phone = trim($this->phone);
        $v = $this->validate([
            'company' => ['required', 'string', 'max:120'],
            'country' => ['required', Rule::in(array_keys(Countries::ALL))],
            // one of the two is enough (2026-12-07)
            'email' => ['nullable', 'required_without:phone', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'phone' => ['nullable', 'string', 'max:40'],
            'password' => ['required', 'string', Rules\Password::defaults()],
            'activite' => ['nullable', Rule::in(array_merge(array_keys(ProductFormFields::activites()), ['autre']))],
            'activite_libre' => ['nullable', 'string', 'max:100'],
            'terms' => ['accepted'],
        ], ['email.required_without' => __('Donnez un numéro WhatsApp ou un email.')]);

        if ($v['email'] === '') {
            // the number is then the only way to sign in: it must be complete and free
            $number = PhoneLogin::normalize($v['phone'], $v['country']);
            if (! $number) {
                $this->addError('phone', __('Numéro WhatsApp incomplet.'));

                return;
            }
            if (User::where('phone', $number)->exists()) {
                $this->addError('phone', __('Un compte existe déjà avec ce numéro.'));

                return;
            }
        }

        // short form (2026-12-18): the contact name is asked later, the company name stands in until then
        $v['name'] = $v['company'];
        $v['phone'] = $v['phone'] ?? '';
        $user = CompanySignup::create($v, 'self');

        event(new Registered($user));
        Auth::login($user);
        session()->regenerate();
        session()->flash('welcome', true);

        $metaEventId = (string) \Illuminate\Support\Str::uuid();   // same id for the pixel and the Conversions API: Meta counts the sign-up once
        session()->flash('gtm_event', ['event' => 'sign_up', 'method' => 'email', 'meta_event_id' => $metaEventId]);   // GA4 conversion (sent only with consent)
        MetaCapi::registration($user, request(), $metaEventId);                                                         // server side, only with consent
        // confirmation code first: email when given, else WhatsApp. No code sent = nobody is blocked.
        $channel = VerificationCode::channels($user)[0] ?? null;
        if ($channel && VerificationCode::send($user, $channel) === null) {
            $this->redirect(route('verification.code', absolute: false), navigate: false);

            return;
        }
        VerificationCode::welcome($user);
        // came from « Payer maintenant » (2026-11-29): go to the checkout instead of the dashboard
        $this->redirect(session()->pull('checkout_intent') ?: route('dashboard', absolute: false), navigate: false);
    }

    public function with(): array
    {
        return ['countries' => Countries::options(), 'activites' => ProductFormFields::activites()];
    }
}; ?>

<div>
    <h2 class="ind-h text-3xl leading-none mb-2">{{ __('Créer un compte gratuit') }}</h2>
    <p class="text-sm text-zinc-500 mb-6">{{ __('Essai Premium de 15 jours, puis plan gratuit. Pas de carte bancaire.') }}</p>

    <form wire:submit="register" data-clarity-mask="True" class="space-y-4" x-data="{ byPhone: {{ $errors->has('phone') ? 'true' : 'false' }}, show: false }" x-init="(() => { const z = { 'Africa/Casablanca': 'MA', 'Europe/Paris': 'FR', 'Europe/Brussels': 'BE', 'Europe/Zurich': 'CH', 'Europe/Luxembourg': 'LU', 'Africa/Dakar': 'SN', 'Africa/Abidjan': 'CI', 'Africa/Douala': 'CM', 'Africa/Tunis': 'TN', 'Africa/Algiers': 'DZ' }[Intl.DateTimeFormat().resolvedOptions().timeZone]; if (z) $wire.set('country', z) })()">
        <input type="text" wire:model="website" name="website" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">

        <div>
            <x-input-label for="email" :value="__('Email')" />
            <div x-show="!byPhone">
                <x-text-input wire:model="email" id="email" class="block mt-1 w-full" type="email" autocomplete="username" autofocus />
                <button type="button" class="mt-1 text-xs text-zinc-500 underline" x-on:click="byPhone = true; $nextTick(() => document.getElementById('phone').focus())">{{ __('Pas d’email ? Utiliser mon numéro WhatsApp') }}</button>
            </div>
            <div x-show="byPhone" x-cloak>
                <x-text-input wire:model="phone" id="phone" class="block mt-1 w-full" type="tel" autocomplete="tel" placeholder="06 12 34 56 78" />
                <button type="button" class="mt-1 text-xs text-zinc-500 underline" x-on:click="byPhone = false; $wire.set('phone', '')">{{ __('Utiliser plutôt mon email') }}</button>
            </div>
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
            <x-input-error :messages="$errors->get('phone')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password" :value="__('Password')" />
            <div class="relative">
                <input wire:model="password" id="password" x-bind:type="show ? 'text' : 'password'" required autocomplete="new-password" class="border-gray-300 focus:border-[#111] focus:ring-[#ffcc00] rounded-md shadow-sm block mt-1 w-full pr-20">
                <button type="button" class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-semibold text-zinc-600" x-on:click="show = !show" x-text="show ? '{{ __('Masquer') }}' : '{{ __('Afficher') }}'"></button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="company" :value="__('Nom de l’entreprise')" />
            <x-text-input wire:model="company" id="company" class="block mt-1 w-full" type="text" required />
            <x-input-error :messages="$errors->get('company')" class="mt-2" />
        </div>

        <div x-data="{ act: $wire.entangle('activite') }">
            <x-input-label for="activite" :value="__('Type d’activité')" />
            <select id="activite" x-model="act" class="border-gray-300 focus:border-[#111] focus:ring-[#ffcc00] rounded-md shadow-sm block mt-1 w-full text-sm">
                <option value="">{{ __('Choisir mon activité') }}</option>
                @foreach ($activites as $k => $label)
                    <option value="{{ $k }}">{{ __($label) }}</option>
                @endforeach
                <option value="autre">{{ __('Autre (écrire mon activité)') }}</option>
            </select>
            <div x-show="act === 'autre'" x-cloak>
                <x-text-input wire:model="activite_libre" id="activite_libre" class="block mt-2 w-full" type="text" maxlength="100" :placeholder="__('Ex. : Électronique, Papeterie, Jouets…')" aria-label="{{ __('Votre type d’activité') }}" />
            </div>
            <p class="mt-1 text-xs text-zinc-500">{{ __('Facultatif : on n’affiche que les champs utiles à votre métier.') }}</p>
            <x-input-error :messages="$errors->get('activite_libre')" class="mt-2" />
        </div>

        <label class="flex items-start gap-2 text-sm text-zinc-700 normal-case font-sans" style="font-family:inherit;text-transform:none;font-size:14px!important">
            <input type="checkbox" wire:model="terms" class="mt-1 border border-zinc-200 rounded-lg">
            <span>{!! __('J’accepte les :cgu et la :privacy.', ['cgu' => '<a href="'.route('legal.terms').'" target="_blank" class="underline decoration-amber-400 decoration-2">'.__('conditions d’utilisation').'</a>', 'privacy' => '<a href="'.route('legal.privacy').'" target="_blank" class="underline decoration-amber-400 decoration-2">'.__('politique de confidentialité').'</a>']) !!}</span>
        </label>
        <x-input-error :messages="$errors->get('terms')" class="mt-1" />

        <div class="flex items-center justify-between gap-3 pt-2">
            <a class="underline text-sm text-zinc-500" href="{{ route('login') }}" wire:navigate>{{ __('Déjà un compte ? Se connecter') }}</a>
            <x-primary-button>{{ __('Commencer l’essai gratuit') }}</x-primary-button>
        </div>
    </form>
</div>
