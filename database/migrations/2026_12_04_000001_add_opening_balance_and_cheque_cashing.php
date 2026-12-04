<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** What a customer already owed before using the app, and the day a customer cheque / bill was cashed (2026-12-04). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $t) {
            $t->decimal('solde_ouverture', 12, 2)->default(0);   // positive = the customer owes
            $t->date('solde_ouverture_date')->nullable();
        });
        Schema::table('reglements_clients', function (Blueprint $t) {
            $t->date('encaisse_le')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('clients', fn (Blueprint $t) => $t->dropColumn(['solde_ouverture', 'solde_ouverture_date']));
        Schema::table('reglements_clients', fn (Blueprint $t) => $t->dropColumn('encaisse_le'));
    }
};
