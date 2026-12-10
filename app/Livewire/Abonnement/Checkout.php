<?php

namespace App\Livewire\Abonnement;

use App\Models\SubscriptionPayment;
use App\Support\Checkout as CheckoutRules;
use App\Support\PayPal;
use App\Support\Plans;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

/** Administration > Abonnement > payer (2026-11-29): checkout page with the PayPal buttons, on its own bare layout. */
class Checkout extends Component
{
    public string $plan = 'pro';

    public string $period = 'annee';

    /** set after a payment: ['state' => completed|pending|test, 'until' => 'dd/mm/yyyy'] */
    public ?array $result = null;

    public ?string $problem = null;

    public function mount()
    {
        if (auth()->user()->project_id && Plans::currency() === 'MAD' && ! auth()->user()->isSuperAdmin()) {
            return redirect()->route('abonnement');                  // bank transfer, details shown there
        }
        abort_unless(CheckoutRules::availableFor(auth()->user()), 404);
        $plan = (string) request()->query('plan', 'pro');
        $period = (string) request()->query('period', 'annee');
        $this->plan = in_array($plan, CheckoutRules::PLANS, true) ? $plan : 'pro';
        $this->period = in_array($period, Plans::SELLABLE, true) ? $period : 'annee';
    }

    public function choose(string $plan, string $period): void
    {
        if (in_array($plan, CheckoutRules::PLANS, true) && in_array($period, Plans::SELLABLE, true)) {
            [$this->plan, $this->period] = [$plan, $period];
        }
        $this->problem = null;
    }

    /** called by the PayPal button: returns the PayPal order id (null = refused, see $problem) */
    public function createOrder(): ?string
    {
        $u = auth()->user();
        abort_unless(CheckoutRules::availableFor($u), 403);
        $this->problem = null;
        if (! RateLimiter::attempt('checkout:'.$u->id, 20, fn () => true, 3600)) {
            $this->problem = 'Trop de tentatives. Réessayez dans une heure.';

            return null;
        }

        $amount = CheckoutRules::amount($this->plan, $this->period);
        $payment = SubscriptionPayment::create([
            'project_id' => $u->project_id, 'user_id' => $u->id, 'plan' => $this->plan, 'period' => $this->period,
            'amount' => $amount, 'currency' => CheckoutRules::CURRENCY, 'mode' => PayPal::mode(), 'status' => 'created',
        ]);

        try {
            $orderId = PayPal::createOrder($amount, CheckoutRules::CURRENCY, (string) $payment->id,
                'Stokito '.Plans::LABELS[$this->plan].' - '.Plans::PERIODS[$this->period]['label']);
        } catch (\Throwable $e) {
            Log::error('checkout create: '.$e->getMessage());
            $payment->update(['status' => 'failed']);
            $this->problem = 'Le paiement n’a pas pu démarrer. Aucun montant n’a été débité. Réessayez ou contactez-nous.';

            return null;
        }
        $payment->update(['paypal_order_id' => $orderId]);

        return $orderId;
    }

    /** called once the customer approved the payment in the PayPal window */
    public function capture(string $orderId): void
    {
        $u = auth()->user();
        abort_unless(CheckoutRules::availableFor($u), 403);
        $this->problem = null;

        // only an order this company created here
        $payment = SubscriptionPayment::where('paypal_order_id', $orderId)->where('project_id', $u->project_id)->first();
        abort_unless($payment, 404);

        try {
            $state = CheckoutRules::settle($payment, PayPal::capture($orderId));
        } catch (\Throwable $e) {
            Log::error('checkout capture #'.$payment->id.': '.$e->getMessage());
            CheckoutRules::notifyOwner('Paiement à vérifier #'.$payment->id, "Société (projet) {$payment->project_id}, {$u->email}\nCommande PayPal {$orderId}\n{$e->getMessage()}");
            $this->problem = 'Le paiement n’a pas pu être confirmé. Ne payez pas une deuxième fois : contactez-nous sur WhatsApp, nous vérifions (référence '.$payment->id.').';

            return;
        }

        $payment->refresh();
        $this->result = [
            'state' => $payment->mode === 'live' ? $state : 'test',
            'until' => $payment->plan_ends_at?->format('d/m/Y'),
            'plan' => Plans::LABELS[$payment->plan],
            'reference' => $payment->id,
        ];
        CheckoutRules::notifyOwner(
            ($payment->mode === 'live' ? '' : '[TEST] ').($state === 'completed' ? 'Paiement reçu' : 'Paiement en attente').' : '.Plans::LABELS[$payment->plan].' '.$payment->amount.' '.$payment->currency,
            "Référence #{$payment->id}\nCompte : {$u->email} (projet {$payment->project_id})\nPlan : {$payment->plan} / {$payment->period}\nPayeur PayPal : {$payment->payer_email}\nCapture : {$payment->paypal_capture_id}\nÉtat : {$state}"
        );
    }

    public function render()
    {
        $project = auth()->user()->project;

        return view('livewire.abonnement.checkout', [
            'amount' => CheckoutRules::amount($this->plan, $this->period),
            'until' => CheckoutRules::endsAt($project, $this->plan, $this->period),
            'replacesTrial' => $project->plan_trial && $project->plan_ends_at?->isFuture() && $project->plan !== $this->plan,
            'live' => PayPal::live(),
            'clientId' => config('services.paypal.client_id'),
            'email' => auth()->user()->identifiant(),
            'preview' => Plans::currency() === 'MAD',   // only the superadmin gets this far with a DH company
        ])->layout('layouts.checkout');
    }
}
