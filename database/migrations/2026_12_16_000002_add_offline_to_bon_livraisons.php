<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Caisse hors ligne v2 (2026-12-16): a sale on credit made without internet becomes a BL; the device id keeps it from being recorded twice. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bon_livraisons', function (Blueprint $t) {
            $t->string('offline_uuid', 36)->nullable()->unique();
            $t->dateTime('offline_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('bon_livraisons', function (Blueprint $t) {
            $t->dropUnique(['offline_uuid']);
            $t->dropColumn(['offline_uuid', 'offline_at']);
        });
    }
};
