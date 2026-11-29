<?php

namespace App\Support;

use App\Models\SubscriptionPayment;
use Illuminate\Support\Facades\Log;

/**
 * What PayPal tells the server on its own (2026-11-29): a payment completed or refused (even if the customer's browser
 * never came back), a refund, a reversal, a dispute. Only events whose signature PayPal itself confirms are read.
 * A webhook never takes money, and never removes a plan: refunds and disputes are emailed to the owner, who decides.
 */
class PayPalWebhook
{
    public const EVENTS = [
        'PAYMENT.CAPTURE.COMPLETED', 'PAYMENT.CAPTURE.PENDING', 'PAYMENT.CAPTURE.DENIED',
        'PAYMENT.CAPTURE.REFUNDED', 'PAYMENT.CAPTURE.REVERSED', 'CUSTOMER.DISPUTE.CREATED',
    ];

    public static function handle(array $event): void
    {
        $type = (string) ($event['event_type'] ?? '');
        $res = (array) ($event['resource'] ?? []);

        match ($type) {
            'PAYMENT.CAPTURE.COMPLETED' => self::completed($res),
            'PAYMENT.CAPTURE.DENIED' => self::denied($res),
            'PAYMENT.CAPTURE.REFUNDED', 'PAYMENT.CAPTURE.REVERSED' => self::refunded($type, $res),
            'CUSTOMER.DISPUTE.CREATED' => self::dispute($res),
            default => null,
        };
    }

    private static function completed(array $capture): void
    {
        $payment = self::find($capture);
        if (! $payment || $payment->status === 'completed' || $payment->status === 'refunded') {
            return;
        }
        try {
            $state = Checkout::settle($payment, ['status' => 'COMPLETED', 'purchase_units' => [['payments' => ['captures' => [$capture]]]]]);
        } catch (\RuntimeException $e) {
            // the answer doesn't match what was ordered: no point in PayPal retrying, a human has to look
            Log::error('paypal webhook: '.$e->getMessage());
            Checkout::notifyOwner('Paiement à vérifier #'.$payment->id, "PayPal annonce un paiement qui ne correspond pas à la commande.\n".$e->getMessage());

            return;
        }
        $payment->refresh();
        Checkout::notifyOwner('Paiement confirmé par PayPal : '.Plans::LABELS[$payment->plan].' '.$payment->amount.' '.$payment->currency,
            "Référence #{$payment->id} (projet {$payment->project_id})\nÉtat : {$state}\nPlan actif jusqu’au : ".$payment->plan_ends_at?->format('d/m/Y')."\nCapture : {$payment->paypal_capture_id}");
    }

    private static function denied(array $capture): void
    {
        $payment = self::find($capture);
        if (! $payment || in_array($payment->status, ['completed', 'refunded', 'failed'], true)) {
            return;
        }
        $payment->update(['status' => 'failed']);
        Checkout::notifyOwner('Paiement refusé #'.$payment->id, "PayPal a refusé le paiement (projet {$payment->project_id}). Aucun plan n’a été activé.");
    }

    private static function refunded(string $type, array $res): void
    {
        $payment = self::find($res);
        if (! $payment) {
            Checkout::notifyOwner('Remboursement PayPal sans paiement connu', $type."\n".mb_substr((string) json_encode($res), 0, 1500));

            return;
        }
        if ($payment->status === 'refunded') {
            return;                                                  // PayPal repeats its events
        }
        $payment->update(['status' => 'refunded']);
        $what = $type === 'PAYMENT.CAPTURE.REVERSED' ? 'Paiement annulé par PayPal' : 'Remboursement';
        Checkout::notifyOwner($what.' #'.$payment->id,
            "{$what} : ".($res['amount']['value'] ?? '?').' '.($res['amount']['currency_code'] ?? '')."\nProjet {$payment->project_id}, plan {$payment->plan} (payé {$payment->amount} {$payment->currency}).\n".
            'Le plan n’a PAS été retiré automatiquement : faites-le dans Inscriptions › Gérer si nécessaire.');
    }

    private static function dispute(array $res): void
    {
        $captures = collect($res['disputed_transactions'] ?? [])->pluck('seller_transaction_id')->filter()->values();
        $refs = SubscriptionPayment::whereIn('paypal_capture_id', $captures)->pluck('id')->implode(', ');
        Checkout::notifyOwner('Litige PayPal ouvert',
            'Litige '.($res['dispute_id'] ?? '?').' : '.($res['reason'] ?? '')."\nPaiements Stokito concernés : ".($refs ?: 'aucun trouvé')."\nRépondez dans le Centre de résolution PayPal avant la date limite.");
    }

    /** our payment record: by the reference we gave PayPal, else by the capture it is about */
    private static function find(array $res): ?SubscriptionPayment
    {
        $q = fn () => SubscriptionPayment::where('mode', PayPal::mode());

        $custom = (string) ($res['custom_id'] ?? '');
        if (ctype_digit($custom) && ($p = $q()->whereKey((int) $custom)->first())) {
            return $p;
        }
        $ids = [$res['id'] ?? null];
        foreach ($res['links'] ?? [] as $link) {                     // a refund points "up" to its capture
            if (($link['rel'] ?? '') === 'up' && preg_match('~/captures/([A-Za-z0-9-]+)~', (string) ($link['href'] ?? ''), $m)) {
                $ids[] = $m[1];
            }
        }

        return $q()->whereIn('paypal_capture_id', array_filter($ids))->first();
    }
}
