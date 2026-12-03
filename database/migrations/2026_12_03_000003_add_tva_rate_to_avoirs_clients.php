<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** VAT rate of a partial credit note on a multi-rate invoice (2026-12-03). Null = taken from the invoice. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('avoirs_clients', 'tva_rate')) {
            Schema::table('avoirs_clients', fn (Blueprint $t) => $t->decimal('tva_rate', 5, 2)->nullable()->after('montant'));
        }
    }

    public function down(): void
    {
        Schema::table('avoirs_clients', fn (Blueprint $t) => $t->dropColumn('tva_rate'));
    }
};
