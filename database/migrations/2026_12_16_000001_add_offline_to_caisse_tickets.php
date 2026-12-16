<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Caisse hors ligne (2026-12-16): a sale made without internet is kept on the device and sent later.
 * offline_uuid = id made by the device (the same sale sent twice is recorded once),
 * offline_at = when the sale really happened (created_at stays the time it entered the chain).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('caisse_tickets', function (Blueprint $t) {
            $t->string('offline_uuid', 36)->nullable()->unique();
            $t->dateTime('offline_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('caisse_tickets', function (Blueprint $t) {
            $t->dropUnique(['offline_uuid']);
            $t->dropColumn(['offline_uuid', 'offline_at']);
        });
    }
};
