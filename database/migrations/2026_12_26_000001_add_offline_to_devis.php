<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Caisse hors ligne (2026-12-26): a quote made without internet; the device id keeps it from being recorded twice. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('devis', function (Blueprint $t) {
            $t->string('offline_uuid', 36)->nullable()->unique();
            $t->dateTime('offline_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('devis', function (Blueprint $t) {
            $t->dropUnique(['offline_uuid']);
            $t->dropColumn(['offline_uuid', 'offline_at']);
        });
    }
};
