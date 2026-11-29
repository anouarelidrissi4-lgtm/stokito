<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One online payment of a plan (2026-11-29). Platform data: always filtered by project_id by the caller. Never deleted. */
class SubscriptionPayment extends Model
{
    protected $fillable = [
        'project_id', 'user_id', 'plan', 'period', 'amount', 'currency', 'mode', 'status',
        'paypal_order_id', 'paypal_capture_id', 'payer_email', 'plan_ends_at', 'paid_at',
    ];

    protected $casts = ['amount' => 'float', 'plan_ends_at' => 'datetime', 'paid_at' => 'datetime'];
}
