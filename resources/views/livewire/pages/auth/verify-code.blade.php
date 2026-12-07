<?php

use App\Livewire\Actions\Logout;
use App\Support\VerificationCode;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public string $code = '';
    public ?string $info = null;

    public function mount(): void
    {
        if (! auth()->user()->verify_channel) {
            $this->done();
        }
    }

    public function verify(): void
    {
        $this->info = null;
        $this->validate(['code' => ['required', 'string', 'max:12']]);
        if ($error = VerificationCode::check(auth()->user(), $this->code)) {
            $this->addError('code', $error);

            return;
        }
        $this->done();
    }

    public function resend(?string $channel = null): void
    {
        $this->info = null;
        $this->resetValidation();
        $u = auth()->user();
        if ($error = VerificationCode::send($u, $channel ?: (string) $u->verify_channel)) {
            $this->addError('code', $error);

            return;
        }
        $this->reset('code');
        $this->info = __('Nouveau code envoyé.');
    }

    public function logout(Logout $logout): void
    {
        $logout();
        $this->redirect(route('login', absolute: false), navigate: false);
    }

    protected function done(): void
    {
        $this->redirect(session()->pull('checkout_intent') ?: route('dashboard', absolute: false), navigate: false);
    }

    public function with(): array
    {
        $u = auth()->user();
        $channel = (string) $u->verify_channel;

        return [
            'channel' => $channel,
            'destination' => $channel === 'whatsapp' ? '+'.$u->phone : $u->email,
            'other' => collect(VerificationCode::channels($u))->first(fn ($c) => $c !== $channel),
            'help' => 'https://wa.me/212676035777?text='.rawurlencode('Bonjour, je n’ai pas reçu mon code Stokito (compte : '.$u->identifiant().').'),
        ];
    }
}; ?>

<div>
    <h2 class="ind-h text-3xl leading-none mb-2">{{ __('Entrez votre code') }}</h2>
    <p class="text-sm text-zinc-500 mb-6">
        {{ $channel === 'whatsapp' ? __('Code à 6 chiffres envoyé sur WhatsApp au') : __('Code à 6 chiffres envoyé par email à') }}
        <strong class="text-zinc-900" dir="ltr">{{ $destination }}</strong>
        @if ($channel === 'email')<br>{{ __('Pensez à regarder dans les spams.') }}@endif
    </p>

    @if ($info)<p class="mb-4 rounded-lg bg-emerald-50 px-3 py-2 text-sm font-medium text-emerald-800">{{ $info }}</p>@endif

    <form wire:submit="verify" class="space-y-4">
        <div>
            <x-input-label for="code" :value="__('Code')" />
            <x-text-input wire:model="code" id="code" class="block mt-1 w-full text-center text-2xl font-bold tracking-[0.4em]" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="12" dir="ltr" required autofocus />
            <x-input-error :messages="$errors->get('code')" class="mt-2" />
        </div>
        <button type="submit" class="w-full h-11 rounded-lg text-sm font-semibold">{{ __('Confirmer') }}</button>
    </form>

    <div class="mt-5 flex flex-wrap items-center justify-between gap-3 text-sm">
        <button type="button" wire:click="resend" class="underline text-zinc-600 hover:text-zinc-900">{{ __('Renvoyer le code') }}</button>
        @if ($other)
            <button type="button" wire:click="resend('{{ $other }}')" class="underline text-zinc-600 hover:text-zinc-900">{{ $other === 'whatsapp' ? __('Recevoir sur WhatsApp') : __('Recevoir par email') }}</button>
        @endif
    </div>

    <div class="mt-6 pt-5 border-t border-dashed border-[#111]/30 flex flex-wrap items-center justify-between gap-3 text-sm">
        <a href="{{ $help }}" target="_blank" rel="noopener" class="underline text-emerald-700">{{ __('Pas reçu ? Écrivez-nous sur WhatsApp') }}</a>
        <button type="button" wire:click="logout" class="underline text-zinc-500 hover:text-zinc-900">{{ __('Se déconnecter') }}</button>
    </div>
</div>
