<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Online payments of plans (2026-11-29). No foreign keys on purpose: the money trail must survive a deleted account. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_payments', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('project_id')->index();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->string('plan', 20);
            $t->string('period', 20);
            $t->decimal('amount', 10, 2);
            $t->string('currency', 3);
            $t->string('mode', 10);                       // sandbox | live
            $t->string('status', 20)->default('created');  // created | pending | completed | failed
            $t->string('paypal_order_id', 64)->nullable()->unique();
            $t->string('paypal_capture_id', 64)->nullable()->unique();
            $t->string('payer_email')->nullable();
            $t->timestamp('plan_ends_at')->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_payments');
    }
};
