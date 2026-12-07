<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Sign-up with a WhatsApp number only, and the confirmation code (email or WhatsApp). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('email')->nullable()->change();
            $t->string('phone', 20)->nullable()->unique();      // international digits: 212612345678
            $t->timestamp('phone_verified_at')->nullable();
            $t->string('verify_channel', 10)->nullable();        // set while a code is awaited
            $t->string('verify_code')->nullable();
            $t->timestamp('verify_expires_at')->nullable();
            $t->unsignedTinyInteger('verify_attempts')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->dropUnique(['phone']);
            $t->dropColumn(['phone', 'phone_verified_at', 'verify_channel', 'verify_code', 'verify_expires_at', 'verify_attempts']);
        });
    }
};
