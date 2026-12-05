<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** An invoice made again from the same delivery note remembers the cancelled one it replaces (2026-12-05). */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('factures', 'remplace_facture_id')) {
            Schema::table('factures', fn (Blueprint $t) => $t->unsignedBigInteger('remplace_facture_id')->nullable()->index());
        }
    }

    public function down(): void
    {
        Schema::table('factures', function (Blueprint $t) {
            $t->dropIndex(['remplace_facture_id']);
            $t->dropColumn('remplace_facture_id');
        });
    }
};
