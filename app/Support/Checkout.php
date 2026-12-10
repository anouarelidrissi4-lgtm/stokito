<?php

namespace App\Support;

use App\Models\Project;
use App\Models\SubscriptionPayment;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/** Online payment of a plan (2026-11-29): who may pay, what it costs, and what a payment changes. */
class Checkout
{
    public const PLANS = ['pro', 'premium'];

    public const CURRENCY = 'EUR';   // PayPal has no MAD

    /**
     * Online payment is offered only when the keys are set. In sandbox (test) mode it is shown to the platform
     * superadmin only, and a test payment never changes a plan: sandbox money is fake.
     */
    public static function availableFor(?User $u): bool
    {
        // Moroccan companies (prices in DH) pay by bank transfer only: PayPal charges in euros (2026-11-30).
        // The superadmin still sees the page, to check it from their own company (2026-12-05).
        if (! $u || $u->isDemo() || ! $u->project_id || ! PayPal::configured() || (Plans::currency() === 'MAD' && ! $u->isSuperAdmin())) {
            return false;
        }
        if (! ($u->isAdmin() || $u->hasPermission('gestion_societe'))) {
            return false;
        }

        return PayPal::live() || $u->isSuperAdmin();
    }

    /** « Payer maintenant » on the public pricing: for everybody once PayPal is live, for the superadmin while testing */
    public static function shownPublicly(): bool
    {
        return PayPal::configured() && (PayPal::live() || (bool) auth()->user()?->isSuperAdmin());
    }

    /** price of a plan for a period, decided here and nowhere else */
    public static function amount(string $plan, string $period): int
    {
        abort_unless(in_array($plan, self::PLANS, true) && in_array($period, Plans::SELLABLE, true), 422);

        return Plans::PRICES[$plan][$period][self::CURRENCY];
    }

    /**
     * End date once this plan is paid. Same rule as the terms of sale: renewing the plan you already have, before
     * it ends, adds the new period after it; anything else starts today.
     */
    public static function endsAt(Project $p, string $plan, string $period): CarbonInterface
    {
        $months = Plans::PERIODS[$period]['months'];
        $running = $p->plan === $plan && $p->plan_ends_at && $p->plan_ends_at->isFuture();

        return ($running ? $p->plan_ends_at->copy() : now())->addMonthsNoOverflow($months);
    }

    /** what PayPal answered about the order, reduced to what matters */
    public static function readCapture(array $order): array
    {
        $unit = $order['purchase_units'][0] ?? [];
        $cap = $unit['payments']['captures'][0] ?? [];

        return [
            'order_status' => $order['status'] ?? null,
            'capture_id' => $cap['id'] ?? null,
            'status' => $cap['status'] ?? null,
            'value' => $cap['amount']['value'] ?? null,
            'currency' => $cap['amount']['currency_code'] ?? null,
            'custom_id' => $cap['custom_id'] ?? ($unit['custom_id'] ?? null),
            'payer_email' => $order['payer']['email_address'] ?? null,
        ];
    }

    /**
     * Applies a captured order to the payment record, once. Returns 'completed' or 'pending'.
     *
     * @throws \RuntimeException when PayPal's answer doesn't match what was ordered
     */
    public static function settle(SubscriptionPayment $payment, array $order): string
    {
        $c = self::readCapture($order);

        return DB::transaction(function () use ($payment, $c) {
            $pay = SubscriptionPayment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($pay->status === 'completed') {
                return 'completed';                                     // already applied: never add the period twice
            }

            $matches = $c['capture_id']
                && (string) $c['custom_id'] === (string) $pay->id
                && $c['currency'] === $pay->currency
                && abs((float) $c['value'] - (float) $pay->amount) < 0.005;
            if (! $matches) {
                throw new \RuntimeException('PayPal answer does not match payment #'.$pay->id.': '.json_encode($c));
            }

            if ($c['status'] !== 'COMPLETED') {
                if ($c['status'] !== 'PENDING') {
                    throw new \RuntimeException('PayPal capture not completed for payment #'.$pay->id.': '.$c['status']);
                }
                $pay->update(['status' => 'pending', 'paypal_capture_id' => $c['capture_id'], 'payer_email' => $c['payer_email']]);

                return 'pending';                                       // money not confirmed yet: no plan change
            }

            $project = Project::whereKey($pay->project_id)->lockForUpdate()->firstOrFail();
            $until = self::endsAt($project, $pay->plan, $pay->period);

            if ($pay->mode === 'live') {                                // a sandbox (test) payment changes nothing
                $project->forceFill(['plan' => $pay->plan, 'plan_period' => $pay->period, 'plan_ends_at' => $until, 'plan_trial' => false])->save();
            }
            $pay->update(['status' => 'completed', 'paypal_capture_id' => $c['capture_id'], 'payer_email' => $c['payer_email'] ?? $pay->payer_email, 'plan_ends_at' => $until, 'paid_at' => now()]);

            return 'completed';
        });
    }

    /** tells the owner of the platform; never blocks the customer */
    public static function notifyOwner(string $subject, string $text): void
    {
        try {
            Mail::raw($text, fn ($m) => $m->to('contact@stokito.com')->subject('[Stokito] '.$subject));
        } catch (\Throwable $e) {
            Log::warning('checkout mail failed: '.$e->getMessage());
        }
    }
}
